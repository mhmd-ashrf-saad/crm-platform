<?php

namespace Webkul\DataTransfer\Helpers\Importers\Leads;

use Webkul\Lead\Repositories\LeadRepository;

class Storage
{
    /**
     * Items keyed by the composite title|person_id key, so two leads that
     * share a title but belong to different contacts stay distinct entries.
     */
    protected array $items = [];

    /** Composite keys by lead id, for resolving update rows. */
    protected array $keysById = [];

    /**
     * Columns which will be selected from database.
     */
    protected array $selectColumns = ['id', 'title', 'person_id'];

    /**
     * Create a new helper instance.
     *
     * @return void
     */
    public function __construct(protected LeadRepository $leadRepository) {}

    /** The composite storage key for a title and contact pair. */
    public static function keyFor(string $title, int|string|null $personId = null): string
    {
        return $title.'|'.($personId ?? '');
    }

    /**
     * Initialize storage.
     */
    public function init(): void
    {
        $this->items = [];

        $this->keysById = [];

        $this->load();
    }

    /**
     * Load the leads.
     */
    public function load(array $titles = []): void
    {
        if (empty($titles)) {
            $leads = $this->leadRepository->all($this->selectColumns);
        } else {
            $leads = $this->leadRepository->findWhereIn('title', array_values(array_unique($titles)), $this->selectColumns);
        }

        foreach ($leads as $lead) {
            $this->set(self::keyFor($lead->title, $lead->person_id), [
                'id' => $lead->id,
                'title' => $lead->title,
                'person_id' => $lead->person_id,
            ]);
        }
    }

    /**
     * Store one lead under the given key.
     */
    public function set(string $key, array $data): self
    {
        $this->items[$key] = $data;

        if (isset($data['id'])) {
            $this->keysById[(int) $data['id']] = $key;
        }

        return $this;
    }

    /**
     * Check if the given key exists.
     */
    public function has(string $key): bool
    {
        return isset($this->items[$key]);
    }

    /**
     * Get the lead stored under the given key.
     */
    public function get(string $key): ?array
    {
        if (! $this->has($key)) {
            return null;
        }

        return $this->items[$key];
    }

    /** Get the lead stored for a title and contact pair. */
    public function getByTitlePerson(string $title, int|string|null $personId = null): ?array
    {
        return $this->get(self::keyFor($title, $personId));
    }

    /** Whether any stored lead carries this title. */
    public function hasTitle(string $title): bool
    {
        return $this->findByTitle($title) !== [];
    }

    /** Every stored lead carrying this title, oldest id first. */
    public function findByTitle(string $title): array
    {
        $matches = array_values(array_filter(
            $this->items,
            fn (array $lead) => ($lead['title'] ?? null) === $title
        ));

        usort($matches, fn (array $a, array $b) => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));

        return $matches;
    }

    /** Get the lead stored under a lead id. */
    public function getById(int|string $id): ?array
    {
        $key = $this->keysById[(int) $id] ?? null;

        return $key !== null ? $this->get($key) : null;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * Is storage is empty.
     */
    public function isEmpty(): bool
    {
        return empty($this->items);
    }
}
