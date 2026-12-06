<?php

declare(strict_types=1);

namespace AIArmada\References\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ReflectionClass;
use Throwable;

final readonly class ValidateContributorIdentity
{
    private const int CHUNK_SIZE = 500;

    public function type(string $type): string
    {
        $type = mb_trim($type);

        if ($type === '') {
            throw new InvalidArgumentException('Reference contributor type must identify a concrete Eloquent model.');
        }

        $class = Relation::getMorphedModel($type) ?? $type;
        $class = mb_ltrim($class, '\\');

        if (! class_exists($class)) {
            throw new InvalidArgumentException('Reference contributor type must identify a concrete Eloquent model.');
        }

        $reflection = new ReflectionClass($class);

        if (! $reflection->isSubclassOf(Model::class) || ! $reflection->isInstantiable()) {
            throw new InvalidArgumentException('Reference contributor type must identify a concrete Eloquent model.');
        }

        try {
            /** @var Model $model */
            $model = $reflection->newInstanceWithoutConstructor();

            return $model->getMorphClass();
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Reference contributor type must identify a concrete Eloquent model.', previous: $exception);
        }
    }

    public function id(string $id): string
    {
        $id = mb_strtolower(mb_trim($id));

        if (! Str::isUuid($id)) {
            throw new InvalidArgumentException('Reference contributor IDs must be UUIDs.');
        }

        return $id;
    }

    /**
     * @param  array<array-key, mixed>  $ids
     * @return array{type: string, ids: list<string>}
     */
    public function canonicalizeTargets(string $type, array $ids, ?string $connection = null, bool $lockForWrite = false): array
    {
        $type = $this->type($type);
        $normalized = [];

        foreach ($ids as $id) {
            if (! is_string($id)) {
                throw new InvalidArgumentException('Reference contributor IDs must be UUID strings.');
            }

            $normalized[$this->id($id)] = true;
        }

        $normalized = array_keys($normalized);

        if ($normalized === []) {
            return ['type' => $type, 'ids' => []];
        }

        $class = Relation::getMorphedModel($type) ?? $type;

        if (! is_subclass_of($class, Model::class)) {
            throw new InvalidArgumentException('Reference contributor type must identify a constructible Eloquent model.');
        }

        $reflection = new ReflectionClass($class);

        try {
            /** @var Model $model */
            $model = $reflection->newInstance();
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Reference contributor type must identify a constructible Eloquent model.', previous: $exception);
        }

        if ($model->getKeyType() !== 'string') {
            throw new InvalidArgumentException('Reference contributor targets must use string UUID keys.');
        }

        if ($model->getConnectionName() === null && $connection !== null) {
            $model->setConnection($connection);
        }

        if ($lockForWrite && ($model->getConnection()->getName() !== $connection || $model->getConnection()->transactionLevel() === 0)) {
            throw new InvalidArgumentException('Contributor writes require targets on the same transactional connection.');
        }

        $found = [];
        $ordered = $normalized;
        sort($ordered);

        foreach (array_chunk($ordered, self::CHUNK_SIZE) as $chunk) {
            $query = $model->newQuery()->whereKey($chunk)->orderBy($model->getQualifiedKeyName());

            if ($lockForWrite) {
                $query->sharedLock();
            }

            foreach ($query->pluck($model->getKeyName())->all() as $key) {
                $found[mb_strtolower((string) $key)] = true;
            }
        }

        foreach ($normalized as $id) {
            if (! isset($found[$id])) {
                throw new InvalidArgumentException('Reference contributor target is missing or outside the current owner scope: ' . $id);
            }
        }

        return ['type' => $type, 'ids' => $normalized];
    }
}
