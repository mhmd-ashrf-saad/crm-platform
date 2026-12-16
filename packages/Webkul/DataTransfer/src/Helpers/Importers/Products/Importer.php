<?php

namespace Webkul\DataTransfer\Helpers\Importers\Products;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\DataTransfer\Contracts\ImportBatch as ImportBatchContract;
use Webkul\DataTransfer\Helpers\Import;
use Webkul\DataTransfer\Helpers\Importers\AbstractImporter;
use Webkul\DataTransfer\Repositories\ImportBatchRepository;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;

class Importer extends AbstractImporter
{
    /**
     * Error code for non existing SKU.
     */
    const ERROR_SKU_NOT_FOUND_FOR_DELETE = 'sku_not_found_to_delete';

    /**
     * Error message templates.
     */
    protected array $messages = [
        self::ERROR_SKU_NOT_FOUND_FOR_DELETE => 'admin::app.settings.data-transfer.importers.products.validation.errors.sku-not-found',
    ];

    /**
     * Permanent entity columns.
     */
    protected array $permanentAttributes = ['sku'];

    /**
     * Permanent entity column.
     */
    protected string $masterAttributeCode = 'sku';

    /**
     * Cached attributes.
     */
    protected mixed $attributes = [];

    /**
     * Highest product id before this batch's insert; only ids above it were created here.
     */
    protected ?int $insertWatermark = null;

    /**
     * Valid csv columns.
     */
    protected array $validColumnNames = [
        'sku',
        'name',
        'description',
        'quantity',
        'price',
    ];

    /**
     * Create a new helper instance.
     *
     * @return void
     */
    public function __construct(
        protected ImportBatchRepository $importBatchRepository,
        protected AttributeRepository $attributeRepository,
        protected AttributeOptionRepository $attributeOptionRepository,
        protected ProductRepository $productRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected AttributeValueRepository $attributeValueRepository,
        protected SKUStorage $skuStorage
    ) {
        parent::__construct(
            $importBatchRepository,
            $attributeRepository,
            $attributeValueRepository
        );

        $this->initAttributes();
    }

    /**
     * Load all attributes and families to use later.
     */
    protected function initAttributes(): void
    {
        $this->attributes = $this->attributeRepository->findWhere(['entity_type' => 'products']);

        foreach ($this->attributes as $attribute) {
            $this->validColumnNames[] = $attribute->code;
        }
    }

    /**
     * Initialize Product error templates.
     */
    protected function initErrorMessages(): void
    {
        foreach ($this->messages as $errorCode => $message) {
            $this->errorHelper->addErrorMessage($errorCode, trans($message));
        }

        parent::initErrorMessages();
    }

    /**
     * Save validated batches.
     */
    protected function saveValidatedBatches(): self
    {
        $source = $this->getSource();

        $source->rewind();

        $this->skuStorage->init();

        while ($source->valid()) {
            try {
                $rowData = $source->current();
            } catch (\InvalidArgumentException $e) {
                $source->next();

                continue;
            }

            $this->validateRow($rowData, $source->getCurrentRowNumber());

            $source->next();
        }

        parent::saveValidatedBatches();

        return $this;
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
            if (! $this->isSKUExist($rowData['sku'])) {
                $this->skipRow($rowNumber, self::ERROR_SKU_NOT_FOUND_FOR_DELETE, 'sku');

                return false;
            }

            return true;
        }

        /**
         * Validate product attributes
         */
        $validator = Validator::make($rowData, $this->getValidationRules('products', $rowData));

        if ($validator->fails()) {
            foreach ($validator->errors()->getMessages() as $attributeCode => $message) {
                $failedAttributes = $validator->failed();

                $errorCode = array_key_first($failedAttributes[$attributeCode] ?? []);

                $this->skipRow($rowNumber, $errorCode, $attributeCode, current($message));
            }
        }

        return ! $this->errorHelper->isRowInvalid($rowNumber);
    }

    /**
     * Start the import process.
     */
    public function importBatch(ImportBatchContract $batch): bool
    {
        Event::dispatch('data_transfer.imports.batch.import.before', $batch);

        if ($batch->import->action == Import::ACTION_DELETE) {
            $this->deleteProducts($batch);
        } else {
            $this->saveProductsData($batch);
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

    /** Count what this batch would create, update or delete. Writes nothing. */
    public function dryRunBatch(ImportBatchContract $batch): array
    {
        $this->skuStorage->load(Arr::pluck($batch->data, 'sku'));

        if ($batch->import->action == Import::ACTION_DELETE) {
            $matched = [];

            foreach ($batch->data as $rowData) {
                if ($this->isSKUExist($rowData['sku'])) {
                    $matched[$rowData['sku']] = true;
                }
            }

            return ['deleted' => count($matched)];
        }

        $products = [];

        foreach ($batch->data as $rowData) {
            $this->prepareProducts($rowData, $products);
        }

        return [
            'created' => count($products['insert'] ?? []),
            'updated' => count($products['update'] ?? []),
        ];
    }

    /**
     * Delete products from current batch.
     */
    protected function deleteProducts(ImportBatchContract $batch): bool
    {
        /**
         * Load SKU storage with batch skus.
         */
        $this->skuStorage->load(Arr::pluck($batch->data, 'sku'));

        $deletions = [];

        foreach ($batch->data as $rowData) {
            if (! $this->isSKUExist($rowData['sku'])) {
                continue;
            }

            $product = $this->skuStorage->get($rowData['sku']);

            $deletions[$product['id']] = $rowData['sku'];
        }

        $this->deletedItemsCount = count($deletions);

        $this->productRepository->deleteWhere([['id', 'IN', array_keys($deletions)]]);

        $this->recordLedger($batch, array_map(fn ($id, $sku) => [
            'entity_type' => 'products',
            'entity_id' => $id,
            'action' => 'delete',
            'source_identifier' => $sku,
        ], array_keys($deletions), array_values($deletions)));

        return true;
    }

    /**
     * Save products from current batch.
     */
    protected function saveProductsData(ImportBatchContract $batch): bool
    {
        /**
         * Load SKU storage with batch skus.
         */
        $this->skuStorage->load(Arr::pluck($batch->data, 'sku'));

        $products = [];

        /**
         * Prepare products for import.
         */
        foreach ($batch->data as $rowData) {
            $this->prepareProducts($rowData, $products);
        }

        $this->saveProducts($products);

        $this->recordLedger($batch, $this->productLedgerRows($products));

        return true;
    }

    /** The ids the batch resolved for itself: creates were looked up by SKU after the insert. */
    protected function productLedgerRows(array $products): array
    {
        $rows = [];

        // The SKU reload also returns a product that already held this SKU, so only
        // creations above the pre-insert watermark belong to this batch (crm-rpc).
        $watermark = $this->insertWatermark ?? 0;

        foreach (['update' => 'update', 'insert' => 'create'] as $key => $action) {
            foreach (array_keys($products[$key] ?? []) as $sku) {
                $product = $this->skuStorage->get($sku);

                if (! $product) {
                    continue;
                }

                if ($action === 'create' && (int) $product['id'] <= $watermark) {
                    continue;
                }

                $rows[] = [
                    'entity_type' => 'products',
                    'entity_id' => (int) $product['id'],
                    'action' => $action,
                    'source_identifier' => $sku,
                ];
            }
        }

        return $rows;
    }

    /**
     * Prepare products from current batch.
     */
    public function prepareProducts(array $rowData, array &$products): void
    {
        if ($this->isSKUExist($rowData['sku'])) {
            $products['update'][$rowData['sku']] = $rowData;
        } else {
            $products['insert'][$rowData['sku']] = [
                ...$rowData,
                'created_at' => $rowData['created_at'] ?? now(),
                'updated_at' => $rowData['updated_at'] ?? now(),
            ];
        }
    }

    /**
     * Save products from current batch.
     */
    public function saveProducts(array $products): void
    {
        if (! empty($products['update'])) {
            $this->updatedItemsCount += count($products['update']);

            $this->productRepository->upsert(
                $products['update'],
                $this->masterAttributeCode
            );
        }

        if (! empty($products['insert'])) {
            $this->createdItemsCount += count($products['insert']);

            $this->insertWatermark = (int) DB::table('products')->max('id');

            $this->productRepository->insert($products['insert']);

            $this->skuStorage->load(array_keys($products['insert']));
        }
    }

    /**
     * Save channels from current batch.
     */
    public function saveChannels(array $channels): void
    {
        $productChannels = [];

        foreach ($channels as $sku => $channelIds) {
            $product = $this->skuStorage->get($sku);

            foreach (array_unique($channelIds) as $channelId) {
                $productChannels[] = [
                    'product_id' => $product['id'],
                    'channel_id' => $channelId,
                ];
            }
        }

        DB::table('product_channels')->upsert(
            $productChannels,
            [
                'product_id',
                'channel_id',
            ],
        );
    }

    /**
     * Save links.
     */
    public function loadUnloadedSKUs(array $skus): void
    {
        $notLoadedSkus = [];

        foreach ($skus as $sku) {
            if ($this->skuStorage->has($sku)) {
                continue;
            }

            $notLoadedSkus[] = $sku;
        }

        /**
         * Load not loaded SKUs to the sku storage.
         */
        if (! empty($notLoadedSkus)) {
            $this->skuStorage->load($notLoadedSkus);
        }
    }

    /**
     * Check if SKU exists.
     */
    public function isSKUExist(string $sku): bool
    {
        return $this->skuStorage->has($sku);
    }

    /**
     * Prepare row data to save into the database.
     */
    protected function prepareRowForDb(array $rowData): array
    {
        return parent::prepareRowForDb($rowData);
    }
}
