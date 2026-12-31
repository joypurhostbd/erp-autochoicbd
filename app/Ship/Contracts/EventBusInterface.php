<?php

declare(strict_types=1);

namespace App\Ship\Contracts;

interface EventBusInterface
{
    /**
     * Dispatch an event to listeners across modules.
     *
     * @return array|mixed
     */
    public function dispatch(object|string $event, mixed $payload = [], bool $halt = false): mixed;

    /**
     * Register an event listener.
     */
    public function listen(string|array $events, mixed $listener): void;
}
