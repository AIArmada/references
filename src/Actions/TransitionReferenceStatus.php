<?php

declare(strict_types=1);

namespace AIArmada\References\Actions;

use AIArmada\References\Enums\ReferenceStatus;
use AIArmada\References\Models\Reference;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final readonly class TransitionReferenceStatus
{
    public function handle(Reference $reference, ReferenceStatus $status, ?string $verifiedBy = null): Reference
    {
        if (! $reference->exists) {
            throw new InvalidArgumentException('Status transitions require a persisted reference.');
        }

        if ($verifiedBy !== null && (! Str::isUuid($verifiedBy) || $status !== ReferenceStatus::Verified)) {
            throw new InvalidArgumentException('A verifier UUID is only valid for a verification transition.');
        }

        $transition = clone $reference;
        $transition->setRawAttributes($reference->getRawOriginal(), true);
        $transition->status = $status;
        if ($verifiedBy !== null && $transition->isDirty('status')) {
            $transition->verified_by = $verifiedBy;
        }

        if (! $transition->save()) {
            throw new RuntimeException('Reference status transition was cancelled.');
        }

        $reference->setRawAttributes($transition->getAttributes());
        $reference->syncChanges();
        $reference->syncOriginal();

        return $reference;
    }
}
