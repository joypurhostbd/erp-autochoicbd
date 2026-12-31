<?php

declare(strict_types=1);

namespace App\Ship\Services;

use App\Ship\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;

class EventBus implements EventBusInterface
{
    public function __construct(
        protected EventDispatcher $dispatcher
    ) {}

    public function dispatch(object|string $event, mixed $payload = [], bool $halt = false): mixed
    {
        return $this->dispatcher->dispatch($event, $payload, $halt);
    }

    public function listen(string|array $events, mixed $listener): void
    {
        $this->dispatcher->listen($events, $listener);
    }
}
