<?php

namespace Webkul\WhatsApp\Services;

use Webkul\Contact\Models\Person;

class PersonPhoneLinker
{
    public function __construct(
        protected PhoneNumberNormalizer $normalizer
    ) {}

    /**
     * Find the one person whose stored contact number exactly matches the given
     * wa_id after normalization.
     *
     * The webhook is public, so this never guesses: no match and an ambiguous
     * match (more than one person carrying the number) both stay unlinked, and
     * the message is attached to a contact later through the existing mail UI.
     * contact_numbers holds no indexable normalized form, so the scan compares
     * normalized values directly; webhook volume makes that acceptable here.
     */
    public function link(?string $waId): ?Person
    {
        $normalized = $this->normalizer->normalize($waId);

        if ($normalized === null) {
            return null;
        }

        $matchedIds = [];

        foreach (Person::query()->select(['id', 'contact_numbers'])->get() as $person) {
            foreach ((array) $person->contact_numbers as $entry) {
                $value = is_array($entry) ? ($entry['value'] ?? null) : $entry;

                if ($value !== null && $this->normalizer->normalize((string) $value) === $normalized) {
                    $matchedIds[] = $person->id;

                    break;
                }
            }
        }

        if (count($matchedIds) !== 1) {
            return null;
        }

        return Person::query()->find($matchedIds[0]);
    }
}
