<?php

namespace Webkul\DataTransfer\Helpers\Importers\Leads;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Core\Contracts\Validations\Decimal;
use Webkul\DataTransfer\Contracts\ImportBatch as ImportBatchContract;
use Webkul\DataTransfer\Helpers\Import;
use Webkul\DataTransfer\Helpers\Importers\AbstractImporter;
use Webkul\DataTransfer\Repositories\ImportBatchRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\ProductRepository as LeadProductRepository;

class Importer extends AbstractImporter
{
    /**
     * Error code for non existing id.
     */
    const ERROR_ID_NOT_FOUND_FOR_DELETE = 'id_not_found_to_delete';

    const ERROR_DUPLICATE_TITLE = 'duplicated_title';

    /**
     * Permanent entity columns.
     */
    protected array $validColumnNames = [
        'id',
        'title',
        'description',
        'lead_value',
        'status',
        'lost_reason',
        'closed_at',
        'user_id',
        'person_id',
        'lead_source_id',
        'lead_type_id',
        'lead_pipeline_id',
        'lead_pipeline_stage_id',
        'expected_close_date',
        'product',
    ];

    /**
     * Error message templates.
     */
    protected array $messages = [
        self::ERROR_ID_NOT_FOUND_FOR_DELETE => 'admin::app.settings.data-transfer.importers.leads.validation.errors.id-not-found',
        self::ERROR_DUPLICATE_TITLE => 'admin::app.settings.data-transfer.importers.leads.validation.errors.duplicate-title',
    ];

    /** Composite "title|person_id" keys already seen in the file being validated. */
    protected array $seenLeadKeys = [];

    /**
     * Permanent entity columns.
     *
     * @var string[]
     */
    protected $permanentAttributes = ['title'];

    /**
     * Permanent entity column.
     */
    protected string $masterAttributeCode = 'id';

    /**
     * Is linking required
     */
    protected bool $linkingRequired = true;

    /**
     * Create a new helper instance.
     *
     * @return void
     */
    public function __construct(
        protected ImportBatchRepository $importBatchRepository,
        protected LeadRepository $leadRepository,
        protected LeadProductRepository $leadProductRepository,
        protected AttributeRepository $attributeRepository,
        protected AttributeValueRepository $attributeValueRepository,
        protected Storage $leadsStorage,
    ) {
        parent::__construct(
            $importBatchRepository,
            $attributeRepository,
            $attributeValueRepository,
        );

        $this->initAttributes();
    }

    /**
     * Append the lead attribute codes (including user defined ones) to the list of valid columns
     * so that custom attributes can be imported alongside the built-in fields.
     */
    protected function initAttributes(): void
    {
        $attributes = $this->attributeRepository->findWhere(['entity_type' => 'leads']);

        foreach ($attributes as $attribute) {
            $this->validColumnNames[] = $attribute->code;
        }
    }

    /**
     * Initialize leads error templates.
     */
    protected function initErrorMessages(): void
    {
        foreach ($this->messages as $errorCode => $message) {
            $this->errorHelper->addErrorMessage($errorCode, trans($message));
        }

        parent::initErrorMessages();
    }

    /**
     * Validate data.
     */
    public function validateData(): void
    {
        $this->seenLeadKeys = [];

        $this->leadsStorage->init();

        parent::validateData();
    }

    /**
     * Validates row.
     */
    public function validateRow(array $rowData, int $rowNumber): bool
    {
        /**
         * If row is already validated than no need for further validation.
         */
        if (isset($this->validatedRows[$rowNumber])) {
            return ! $this->errorHelper->isRowInvalid($rowNumber);
        }

        $this->validatedRows[$rowNumber] = true;

        /**
         * If import action is delete than no need for further validation.
         */
        if ($this->import->action == Import::ACTION_DELETE) {
            if (! $this->isTitleExist($rowData['title'])) {
                $this->skipRow($rowNumber, self::ERROR_ID_NOT_FOUND_FOR_DELETE, 'id');

                return false;
            }

            return true;
        }

        if (! empty($rowData['product'])) {
            $product = $this->parseProducts($rowData['product']);

            $validator = Validator::make($product, [
                'id' => 'required|exists:products,id',
                'price' => 'required',
                'quantity' => 'required',
            ]);

            if ($validator->fails()) {
                $failedAttributes = $validator->failed();

                foreach ($validator->errors()->getMessages() as $attributeCode => $message) {
                    $errorCode = array_key_first($failedAttributes[$attributeCode] ?? []);

                    $this->skipRow($rowNumber, $errorCode, $attributeCode, current($message));
                }
            }
        }

        /**
         * Validate leads attributes.
         */
        $validator = Validator::make($rowData, [
            ...$this->getValidationRules('leads|persons', $rowData),
            'id' => 'numeric',
            'status' => 'sometimes|required|in:0,1',
            'user_id' => 'required|exists:users,id',
            'person_id' => 'required|exists:persons,id',
            'lead_source_id' => 'required|exists:lead_sources,id',
            'lead_type_id' => 'required|exists:lead_types,id',
            'lead_pipeline_id' => 'required|exists:lead_pipelines,id',
            'lead_pipeline_stage_id' => 'required|exists:lead_pipeline_stages,id',
        ]);

        if ($validator->fails()) {
            $failedAttributes = $validator->failed();

            foreach ($validator->errors()->getMessages() as $attributeCode => $message) {
                $errorCode = array_key_first($failedAttributes[$attributeCode] ?? []);

                $this->skipRow($rowNumber, $errorCode, $attributeCode, current($message));
            }
        }

        if (
            ! $this->errorHelper->isRowInvalid($rowNumber)
            && empty($rowData['id'] ?? null)
            && isset($rowData['title'], $rowData['person_id'])
            && $rowData['title'] !== ''
            && $rowData['person_id'] !== ''
        ) {
            $key = $rowData['title'].'|'.(int) $rowData['person_id'];

            if ($this->isDuplicateLead($rowData['title'], (int) $rowData['person_id']) || isset($this->seenLeadKeys[$key])) {
                $message = sprintf(
                    trans($this->messages[self::ERROR_DUPLICATE_TITLE]),
                    $rowData['title']
                );

                $this->skipRow($rowNumber, self::ERROR_DUPLICATE_TITLE, 'title', $message);
            } else {
                $this->seenLeadKeys[$key] = true;
            }
        }

        return ! $this->errorHelper->isRowInvalid($rowNumber);
    }

    /**
     * Prepare row data for lead product.
     */
    protected function parseProducts(?string $products): array
    {
        $productData = [];

        $productArray = explode(',', $products);

        foreach ($productArray as $product) {
            if (empty($product)) {
                continue;
            }

            [$key, $value] = explode('=', $product);

            $productData[$key] = $value;
        }

        if (
            isset($productData['price'])
            && isset($productData['quantity'])
        ) {
            $productData['amount'] = $productData['price'] * $productData['quantity'];
        }

        return $productData;
    }

    /**
     * Get validation rules.
     */
    public function getValidationRules(string $entityTypes, array $rowData): array
    {
        $rules = [];

        foreach (explode('|', $entityTypes) as $entityType) {
            $attributes = $this->attributeRepository->scopeQuery(fn ($query) => $query->whereIn('code', array_keys($rowData))->where('entity_type', $entityType))->get();

            foreach ($attributes as $attribute) {
                if ($entityType == 'persons') {
                    $attribute->code = 'person.'.$attribute->code;
                }

                $validations = [];

                if ($attribute->type == 'boolean') {
                    continue;
                } elseif ($attribute->type == 'address') {
                    if (! $attribute->is_required) {
                        continue;
                    }

                    $validations = [
                        $attribute->code.'.address' => 'required',
                        $attribute->code.'.country' => 'required',
                        $attribute->code.'.state' => 'required',
                        $attribute->code.'.city' => 'required',
                        $attribute->code.'.postcode' => 'required',
                    ];
                } elseif ($attribute->type == 'email') {
                    $validations = [
                        $attribute->code => [$attribute->is_required ? 'required' : 'nullable'],
                        $attribute->code.'.*.value' => [$attribute->is_required ? 'required' : 'nullable', 'email'],
                        $attribute->code.'.*.label' => $attribute->is_required ? 'required' : 'nullable',
                    ];
                } elseif ($attribute->type == 'phone') {
                    $validations = [
                        $attribute->code => [$attribute->is_required ? 'required' : 'nullable'],
                        $attribute->code.'.*.value' => [$attribute->is_required ? 'required' : 'nullable'],
                        $attribute->code.'.*.label' => $attribute->is_required ? 'required' : 'nullable',
                    ];
                } else {
                    $validations[$attribute->code] = [$attribute->is_required ? 'required' : 'nullable'];

                    if ($attribute->type == 'text' && $attribute->validation) {
                        array_push($validations[$attribute->code],
                            $attribute->validation == 'decimal'
                            ? new Decimal
                            : $attribute->validation
                        );
                    }

                    if ($attribute->type == 'price') {
                        array_push($validations[$attribute->code], new Decimal);
                    }
                }

                if ($attribute->is_unique) {
                    array_push($validations[in_array($attribute->type, ['email', 'phone'])
                        ? $attribute->code.'.*.value'
                        : $attribute->code
                    ], function ($field, $value, $fail) use ($attribute) {
                        if (! $this->attributeValueRepository->isValueUnique(
                            null,
                            $attribute->entity_type,
                            $attribute,
                            request($field)
                        )
                        ) {
                            $fail(trans('admin::app.settings.data-transfer.validation.errors.already-exists', ['attribute' => $attribute->name]));
                        }
                    });
                }

                $rules = [
                    ...$rules,
                    ...$validations,
                ];
            }
        }

        return $rules;
    }

    /**
     * Start the import process.
     */
    public function importBatch(ImportBatchContract $batch): bool
    {
        Event::dispatch('data_transfer.imports.batch.import.before', $batch);

        if ($batch->import->action == Import::ACTION_DELETE) {
            $this->deleteLeads($batch);
        } else {
            $this->saveLeads($batch);
        }

        /**
         * Update import batch summary.
         */
        $batch = $this->importBatchRepository->update([
            'state' => Import::STATE_PROCESSED,

            'summary' => [
                'created' => $this->getCreatedItemsCount(),
                'updated' => $this->getUpdatedItemsCount(),
                'deleted' => $this->getDeletedItemsCount(),
            ],
        ], $batch->id);

        Event::dispatch('data_transfer.imports.batch.import.after', $batch);

        return true;
    }

    /**
     * Start the products linking process
     */
    public function linkBatch(ImportBatchContract $batch): bool
    {
        Event::dispatch('data_transfer.imports.batch.linking.before', $batch);

        /**
         * Load leads storage with batch ids.
         */
        $this->leadsStorage->load(Arr::pluck($batch->data, 'title'));

        $products = [];

        foreach ($batch->data as $rowData) {
            /**
             * Prepare products.
             */
            $this->prepareProducts($rowData, $products);
        }

        $this->saveProducts($products);

        /**
         * Update import batch summary
         */
        $this->importBatchRepository->update([
            'state' => Import::STATE_LINKED,
        ], $batch->id);

        Event::dispatch('data_transfer.imports.batch.linking.after', $batch);

        return true;
    }

    /**
     * The storage key a batch row resolves under: the lead id for an update
     * row, otherwise the composite title|person_id key, so two rows sharing
     * a title for different contacts link to their own leads.
     */
    protected function leadStorageKey(array $rowData): string
    {
        if (! empty($rowData['id'])) {
            return 'id:'.(int) $rowData['id'];
        }

        return Storage::keyFor((string) ($rowData['title'] ?? ''), $rowData['person_id'] ?? null);
    }

    /** Resolve a leadStorageKey() back to its stored lead. */
    protected function resolveStoredLead(string $key): ?array
    {
        if (str_contains($key, '|')) {
            return $this->leadsStorage->get($key);
        }

        return $this->leadsStorage->getById(substr($key, 3));
    }

    /**
     * Prepare products.
     */
    public function prepareProducts($rowData, &$product): void
    {
        if (! empty($rowData['product'])) {
            $product[$this->leadStorageKey($rowData)] = $this->parseProducts($rowData['product']);
        }
    }

    /**
     * Save products.
     */
    public function saveProducts(array $products): void
    {
        $leadProducts = [];

        foreach ($products as $key => $product) {
            $lead = $this->resolveStoredLead((string) $key);

            if (! $lead) {
                continue;
            }

            $leadProducts['insert'][] = [
                'lead_id' => $lead['id'],
                'product_id' => $product['id'],
                'price' => $product['price'],
                'quantity' => $product['quantity'],
                'amount' => $product['amount'],
            ];
        }

        /**
         * Nothing to link when none of the rows in this batch reference a product.
         */
        if (empty($leadProducts['insert'])) {
            return;
        }

        foreach ($leadProducts['insert'] as $key => $leadProduct) {
            $this->leadProductRepository->deleteWhere([
                'lead_id' => $leadProduct['lead_id'],
                'product_id' => $leadProduct['product_id'],
            ]);
        }

        $this->leadProductRepository->upsert($leadProducts['insert'], ['lead_id', 'product_id']);
    }

    /**
     * Delete leads from current batch.
     */
    protected function deleteLeads(ImportBatchContract $batch): bool
    {
        /**
         * Load leads storage with batch ids.
         */
        $this->leadsStorage->load(Arr::pluck($batch->data, 'title'));

        $deletions = [];

        foreach ($batch->data as $rowData) {
            $lead = $this->resolveLeadToDelete($rowData);

            if (! $lead) {
                continue;
            }

            $deletions[(int) $lead['id']] = $lead['id'];
        }

        $this->deletedItemsCount = count($deletions);

        $this->leadRepository->deleteWhere([['id', 'IN', array_values($deletions)]]);

        $this->recordLedger($batch, array_map(fn ($id) => [
            'entity_type' => 'leads',
            'entity_id' => $id,
            'action' => 'delete',
            'source_identifier' => $this->leadsStorage->getById($id)['title'] ?? '',
        ], array_values($deletions)));

        return true;
    }

    /**
     * The lead one delete row names: the title|person_id match when the row
     * carries a contact, otherwise the first lead holding the title.
     */
    protected function resolveLeadToDelete(array $rowData): ?array
    {
        if (! empty($rowData['person_id'])) {
            return $this->leadsStorage->getByTitlePerson((string) $rowData['title'], $rowData['person_id']);
        }

        return $this->leadsStorage->findByTitle((string) $rowData['title'])[0] ?? null;
    }

    /**
     * Save leads from current batch.
     */
    protected function saveLeads(ImportBatchContract $batch): bool
    {
        /**
         * Load lead storage with batch unique title.
         */
        $this->leadsStorage->load(Arr::pluck($batch->data, 'title'));

        $leads = [];

        $attributeValues = [];

        $ledgerRows = [];

        /**
         * Prepare leads for import.
         */
        foreach ($batch->data as $rowData) {
            /**
             * Custom (user defined) attribute values are not columns on the leads table; they are
             * persisted separately via saveAttributeValues(). Only the native columns are written
             * to the leads table here.
             */
            $this->prepareLeads($rowData, $leads);

            $this->prepareAttributeValues($rowData, $attributeValues);
        }

        if (! empty($leads['update'])) {
            $this->updatedItemsCount += count($leads['update']);

            $this->leadRepository->upsert(
                $leads['update'],
                $this->masterAttributeCode
            );

            foreach ($leads['update'] as $id => $lead) {
                $existing = $this->leadsStorage->getById($id);

                $this->leadsStorage->set(
                    Storage::keyFor($lead['title'] ?? $existing['title'] ?? '', $lead['person_id'] ?? $existing['person_id'] ?? null),
                    [
                        'id' => (int) $id,
                        'title' => $lead['title'] ?? $existing['title'] ?? '',
                        'person_id' => $lead['person_id'] ?? $existing['person_id'] ?? null,
                    ]
                );

                $ledgerRows[] = [
                    'entity_type' => 'leads',
                    'entity_id' => $id,
                    'action' => 'update',
                    'source_identifier' => $lead['title'] ?? '',
                ];
            }
        }

        if (! empty($leads['insert'])) {
            $this->createdItemsCount += count($leads['insert']);

            // The lookup below also returns a lead that already held this title, so only rows
            // above a MAX(id) taken before the insert were created here.
            $watermark = (int) DB::table('leads')->max('id');

            $this->leadRepository->insert($leads['insert']);

            /**
             * Update the sku storage with newly created products
             */
            $newLeads = $this->leadRepository->findWhereIn(
                'title',
                array_values(array_unique(array_column($leads['insert'], 'title'))),
                [
                    'id',
                    'title',
                    'person_id',
                ]
            )->filter(fn ($lead) => $lead->id > $watermark);

            foreach ($newLeads as $lead) {
                $this->leadsStorage->set(Storage::keyFor($lead->title, $lead->person_id), [
                    'id' => $lead->id,
                    'title' => $lead->title,
                    'person_id' => $lead->person_id,
                ]);

                $ledgerRows[] = [
                    'entity_type' => 'leads',
                    'entity_id' => $lead->id,
                    'action' => 'create',
                    'source_identifier' => $lead->title,
                ];
            }
        }

        $this->saveAttributeValues($attributeValues);

        $this->recordLedger($batch, $ledgerRows);

        return true;
    }

    /** Decide whether one row creates or updates a lead. Writes nothing. */
    public function prepareLeads(array $rowData, array &$leads): void
    {
        $native = Arr::only($rowData, $this->getEntityColumns());

        if (isset($rowData['id'])) {
            $leads['update'][$rowData['id']] = $native;

            return;
        }

        if (
            isset($rowData['title'], $rowData['person_id'])
            && $this->isDuplicateLead($rowData['title'], (int) $rowData['person_id'])
        ) {
            return;
        }

        $leads['insert'][Storage::keyFor((string) $rowData['title'], $rowData['person_id'] ?? null)] = [
            ...Arr::except($native, ['id']),
            'created_at' => $rowData['created_at'] ?? now(),
            'updated_at' => $rowData['updated_at'] ?? now(),
        ];
    }

    /** Count what this batch would create, update or delete. Writes nothing. */
    public function dryRunBatch(ImportBatchContract $batch): array
    {
        $this->leadsStorage->load(Arr::pluck($batch->data, 'title'));

        if ($batch->import->action == Import::ACTION_DELETE) {
            $matched = [];

            foreach ($batch->data as $rowData) {
                $lead = $this->resolveLeadToDelete($rowData);

                if ($lead) {
                    $matched[(int) $lead['id']] = true;
                }
            }

            return ['deleted' => count($matched)];
        }

        $leads = [];

        foreach ($batch->data as $rowData) {
            $this->prepareLeads($rowData, $leads);
        }

        return [
            'created' => count($leads['insert'] ?? []),
            'updated' => count($leads['update'] ?? []),
        ];
    }

    /**
     * The native columns of the leads table (custom attribute values are stored separately).
     */
    protected function getEntityColumns(): array
    {
        static $columns;

        return $columns ??= Schema::getColumnListing('leads');
    }

    /**
     * Map each row's lead attribute values (including user defined ones), keyed
     * by the lead the row resolves to (id for updates, title|person_id otherwise).
     */
    public function prepareAttributeValues(array $rowData, array &$attributeValues): void
    {
        foreach ($rowData as $code => $value) {
            if (is_null($value)) {
                continue;
            }

            $attribute = $this->attributeRepository->findOneWhere([
                'code' => $code,
                'entity_type' => 'leads',
            ]);

            if (! $attribute) {
                continue;
            }

            $attributeTypeValues = array_fill_keys(array_values(AttributeValue::$attributeTypeFields), null);

            $attributeValues[$this->leadStorageKey($rowData)][] = array_merge($attributeTypeValues, [
                'attribute_id' => $attribute->id,
                AttributeValue::$attributeTypeFields[$attribute->type] => $value,
            ]);
        }
    }

    /**
     * Upsert the collected lead attribute values into the EAV attribute_values table.
     */
    public function saveAttributeValues(array $attributeValues): void
    {
        $leadAttributeValues = [];

        foreach ($attributeValues as $key => $values) {
            $lead = $this->resolveStoredLead((string) $key);

            if (! $lead) {
                continue;
            }

            foreach ($values as $attribute) {
                $attribute['entity_id'] = (int) $lead['id'];

                $attribute['unique_id'] = implode('|', array_filter([
                    $attribute['entity_id'],
                    $attribute['attribute_id'],
                ]));

                $attribute['entity_type'] = 'leads';

                $leadAttributeValues[$attribute['unique_id']] = $attribute;
            }
        }

        if (! empty($leadAttributeValues)) {
            $this->attributeValueRepository->upsert($leadAttributeValues, 'unique_id');
        }
    }

    /**
     * Check if title exists.
     */
    public function isTitleExist(string $title): bool
    {
        return $this->leadsStorage->hasTitle($title);
    }

    public function isDuplicateLead(string $title, int $personId): bool
    {
        return $this->leadsStorage->getByTitlePerson($title, $personId) !== null;
    }

    /**
     * Prepare row data to save into the database.
     */
    protected function prepareRowForDb(array $rowData): array
    {
        return parent::prepareRowForDb($rowData);
    }
}
