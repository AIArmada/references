<?php

declare(strict_types=1);

namespace AIArmada\References\Persistence;

use AIArmada\References\Actions\GuardReferenceContributorWrite;
use AIArmada\References\Enums\ReferenceContributorRole;
use AIArmada\References\Models\Reference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $reference_id
 * @property string $contributor_type
 * @property string $contributor_id
 * @property ReferenceContributorRole $role
 */
abstract class ReferenceContributorPersistence extends Model
{
    /**
     * @return BelongsTo<Reference, $this>
     */
    abstract public function reference(): BelongsTo;

    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            (new GuardReferenceContributorWrite)->saving($this);

            return parent::save($options);
        });
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string>|string|null  $uniqueBy
     */
    public function saveOrIgnore(array $options = [], array | string | null $uniqueBy = null): bool
    {
        return $this->getConnection()->transaction(function () use ($options, $uniqueBy): bool {
            (new GuardReferenceContributorWrite)->saving($this);

            return parent::saveOrIgnore($options, $uniqueBy);
        });
    }

    public function delete(): ?bool
    {
        if (! $this->exists) {
            return parent::delete();
        }

        return $this->getConnection()->transaction(function (): ?bool {
            (new GuardReferenceContributorWrite)->deleting($this);

            return parent::delete();
        });
    }
}
