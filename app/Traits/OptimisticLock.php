<?php

declare(strict_types=1);

namespace App\Traits;

use App\Exceptions\StaleModelException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Adds optimistic locking to an Eloquent model.
 *
 * Requires:
 *  - An unsigned integer `version` column on the model's table (default 0).
 *
 * How it works:
 *  1. When a model is loaded, `version` is read into memory.
 *  2. On every `update()`, the trait appends `WHERE version = <in-memory>` to
 *     the UPDATE query and increments the column by 1.
 *  3. If another process updated the row between load and save, the version
 *     no longer matches → 0 rows affected → `StaleModelException` is thrown.
 */
trait OptimisticLock
{
    /**
     * Static storage for expected versions per model instance.
     */
    protected static array $__optimisticLockExpectedVersions = [];

    /**
     * Get a unique key for this model instance.
     */
    protected function getOptimisticLockKey(): string
    {
        return spl_object_id($this).'_'.$this->getKey();
    }

    /**
     * Boot the optimistic lock trait.
     */
    public static function bootOptimisticLock(): void
    {
        static::updating(function (Model $model) {
            if (! $model->isDirty('version')) {
                $currentVersion = (int) $model->getOriginal('version');
                $newVersion = $currentVersion + 1;

                // Set the new version so it's included in the UPDATE SET clause.
                $model->forceFill(['version' => $newVersion]);

                // Store expected version in static storage (not on model)
                static::$__optimisticLockExpectedVersions[$model->getOptimisticLockKey()] = $currentVersion;
            }
        });
    }

    /**
     * Override performUpdate to inject the version check into the WHERE clause.
     *
     * In Laravel 12 `Model::save()` does not fire the `updating` event itself —
     * Eloquent's native `performUpdate` does. This override must fire it up-front
     * so the expected version is captured before the version-checked UPDATE runs,
     * and must scope the UPDATE to this row (primary key) exactly like the native
     * implementation. Without these the version check never applies, every row at
     * the same version would be updated, and the expected-version cache leaks.
     */
    protected function performUpdate(Builder $query): bool
    {
        if ($this->fireModelEvent('updating') === false) {
            return false;
        }

        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }

        $key = $this->getOptimisticLockKey();
        $expected = static::$__optimisticLockExpectedVersions[$key] ?? null;

        if ($expected !== null) {
            // Clear it so it doesn't leak to subsequent operations.
            unset(static::$__optimisticLockExpectedVersions[$key]);

            $dirty = $this->getDirtyForOptimisticLock();

            if (count($dirty) > 0) {
                // Scope the UPDATE to this row only (primary key), like Eloquent's
                // native performUpdate does. Without it the version-checked UPDATE
                // hits every row at the same version and corrupts other records.
                $query = $this->setKeysForSaveQuery($query);

                $affected = $query->where('version', $expected)->update($dirty);

                if ($affected === 0) {
                    throw StaleModelException::forModel($this, $expected);
                }
            }

            $this->syncChanges();
            $this->fireModelEvent('updated', false);

            return true;
        }

        return parent::performUpdate($query);
    }

    /**
     * Get the dirty attributes that should be persisted, including version.
     */
    protected function getDirtyForOptimisticLock(): array
    {
        $dirty = $this->getDirty();

        // Ensure version is always included in the UPDATE.
        if (! array_key_exists('version', $dirty) && $this->isDirty()) {
            $dirty['version'] = $this->version;
        }

        return $dirty;
    }
}
