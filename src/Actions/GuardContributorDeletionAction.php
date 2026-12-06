<?php

declare(strict_types=1);

namespace AIArmada\References\Actions;

use AIArmada\References\Exceptions\ContributorInUseException;
use AIArmada\References\Models\ReferenceContributor;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;

final readonly class GuardContributorDeletionAction
{
    public function __construct(
        private ValidateContributorIdentity $identity = new ValidateContributorIdentity,
    ) {}

    public function handle(Model $contributor): void
    {
        if (! $contributor->exists || ! is_string($contributor->getKey())) {
            throw new InvalidArgumentException('Contributor deletion requires a persisted UUID model.');
        }

        $connection = $contributor->getConnection();

        if ($connection->transactionLevel() === 0) {
            throw new LogicException('Contributor deletion requires an active transaction.');
        }

        $type = $this->identity->type($contributor->getMorphClass());
        $id = $this->identity->id($contributor->getKey());

        $contributor->newQuery()->whereKey($id)->lockForUpdate()->firstOrFail();

        $link = new ReferenceContributor;
        $link->setConnection($connection->getName());

        if ($link->newQueryWithoutScopes()->where('contributor_type', $type)->where('contributor_id', $id)->exists()) {
            throw new ContributorInUseException('This contributor is linked to a reference.');
        }
    }
}
