<?php

declare(strict_types=1);

namespace AIArmada\References\Enums;

enum ReferenceStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
            self::Pending => 'Pending',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::Inactive => 'Inactive',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($target === $this) {
            return true;
        }

        return in_array($target, match ($this) {
            self::Draft => [self::Published, self::Pending, self::Verified, self::Archived, self::Inactive],
            self::Published => [self::Draft, self::Pending, self::Verified, self::Rejected, self::Archived, self::Inactive],
            self::Pending => [self::Draft, self::Published, self::Verified, self::Rejected, self::Inactive, self::Archived],
            self::Verified => [self::Draft, self::Published, self::Pending, self::Rejected, self::Inactive, self::Archived],
            self::Rejected => [self::Draft, self::Pending, self::Verified, self::Inactive, self::Archived],
            self::Inactive => [self::Draft, self::Published, self::Pending, self::Verified, self::Archived],
            self::Archived => [self::Draft, self::Pending, self::Inactive],
        }, true);
    }

    public function permitsPublication(): bool
    {
        return in_array($this, [self::Published, self::Pending, self::Verified], true);
    }
}
