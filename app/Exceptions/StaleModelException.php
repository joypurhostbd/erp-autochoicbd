<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Thrown when an optimistic lock check fails — another process has
 * modified the model between the time it was loaded and the current save.
 */
class StaleModelException extends RuntimeException
{
    /**
     * The model that triggered the conflict.
     */
    public Model $model;

    /**
     * The version that was expected (the one that was in memory).
     */
    public int $expectedVersion;

    public function __construct(string $message, int $code, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create a StaleModelException for a specific model and expected version.
     */
    public static function forModel(Model $model, int $expectedVersion): static
    {
        $class = class_basename($model);
        $id = $model->getKey();

        $instance = new static(
            "Optimistic lock conflict on {$class} #{$id}: expected version {$expectedVersion}, "
            .'but the row was modified by another process. Please reload and retry.',
            409 // HTTP 409 Conflict
        );

        $instance->model = $model;
        $instance->expectedVersion = $expectedVersion;

        return $instance;
    }
}
