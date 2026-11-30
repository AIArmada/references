<?php

declare(strict_types=1);

namespace AIArmada\References\Traits;

use AIArmada\References\Enums\ReferencePartType;

trait HasReferenceParts
{
    /**
     * Reference parts are stored in the reference_parts JSON attribute as
     * `{type, value}` entries. ReferencePartType is the vocabulary only.
     *
     * @return array{type?: string, value?: string}|null
     */
    public function getPart(ReferencePartType | string $type): ?array
    {
        $parts = $this->reference_parts ?? [];
        $typeValue = $type instanceof ReferencePartType ? $type->value : $type;

        foreach ($parts as $part) {
            if (($part['type'] ?? null) === $typeValue) {
                return $part;
            }
        }

        return null;
    }

    public function setPart(ReferencePartType $type, string $value): void
    {
        $parts = $this->reference_parts ?? [];
        $found = false;

        foreach ($parts as $index => $part) {
            if (($part['type'] ?? null) === $type->value) {
                $parts[$index]['value'] = $value;
                $found = true;

                break;
            }
        }

        if (! $found) {
            $parts[] = [
                'type' => $type->value,
                'value' => $value,
            ];
        }

        $this->reference_parts = $parts;
    }

    public function removePart(ReferencePartType $type): void
    {
        $parts = $this->reference_parts ?? [];

        $this->reference_parts = array_values(
            array_filter($parts, fn (array $part): bool => ($part['type'] ?? null) !== $type->value),
        );
    }

    public function hasPart(ReferencePartType $type): bool
    {
        $parts = $this->reference_parts ?? [];

        foreach ($parts as $part) {
            if (($part['type'] ?? null) === $type->value) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{type: string, label: string, value: string}> */
    public function getPartsGrouped(): array
    {
        $parts = $this->reference_parts ?? [];

        $grouped = [];

        foreach ($parts as $part) {
            $typeValue = $part['type'] ?? null;

            if ($typeValue === null) {
                continue;
            }

            $enum = ReferencePartType::tryFrom($typeValue);

            $grouped[] = [
                'type' => $typeValue,
                'label' => $enum?->label() ?? $typeValue,
                'value' => $part['value'] ?? '',
            ];
        }

        return $grouped;
    }
}
