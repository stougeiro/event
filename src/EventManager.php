<?php declare(strict_types=1);

namespace STDW\Event;

use STDW\Contract\Event\EventManagerInterface;
use STDW\Contract\Event\EventListenerInterface;


class EventManager implements EventManagerInterface
{
    /** @var array<string, array<int, array{order: int, listener: EventListenerInterface}>> */
    protected array $events = [];

    /**
     * @var array<string, array{
     *   regex: string,
     *   listeners: array<int, array{order: int, listener: EventListenerInterface}>
     * }>
     */
    protected array $wildcards = [];

    protected int $sequence = 0;


    /**
     * @param string $file
     * @return void
     * @throws EventException
     */
    public function load(string $file): void
    {
        if ( ! is_file($file)) {
            throw new EventException("Event file '{$file}' not found");
        }

        $events = include $file;

        if ( ! is_array($events)) {
            throw new EventException("Event file '{$file}' must return an array");
        }

        $instances = [];

        foreach ($events as $event => $listeners) {
            if ( ! is_string($event)) {
                throw new EventException(
                    'Event names must be strings, got ['. get_debug_type($event) .']'
                );
            }

            $listeners = is_array($listeners) ? $listeners : [$listeners];

            foreach ($listeners as $listener) {
                if ( ! is_string($listener)) {
                    throw new EventException("Listener must be a class name string");
                }

                if ( ! is_subclass_of($listener, EventListenerInterface::class)) {
                    throw new EventException("Listener '{$listener}' must implement EventListenerInterface");
                }

                /** @var class-string<EventListenerInterface> $listener */
                $instances[$listener] ??= new $listener();

                $this->listen($event, $instances[$listener]);
            }
        }
    }

    /**
     * @param string $event
     * @param EventListenerInterface $listener
     * @return void
     * @throws EventException
     */
    public function listen(string $event, EventListenerInterface $listener): void
    {
        if ( ! $this->isValidEventName($event)) {
            throw new EventException("Invalid event name '{$event}'");
        }

        $id = spl_object_id($listener);
        $entry = ['order' => $this->sequence++, 'listener' => $listener];

        if (str_contains($event, '*')) {
            $this->wildcards[$event]['regex'] ??= $this->compilePattern($event);
            $this->wildcards[$event]['listeners'][$id] ??= $entry;

            return;
        }

        $this->events[$event][$id] ??= $entry;
    }

    /**
     * @param string $event
     * @param array<string, mixed> $data
     * @return void
     * @throws EventException
     */
    public function dispatch(string $event, array $data): void
    {
        if (str_contains($event, '*')) {
            throw new EventException("Wildcard events cannot be dispatched");
        }

        foreach ($this->resolveListeners($event) as $listener) {
            $listener($data);
        }
    }


    /**
     * @param string $event
     * @return bool
     */
    protected function isValidEventName(string $event): bool
    {
        return preg_match('/^(\*|[a-zA-Z0-9]+([.:\-][a-zA-Z0-9]+)*(?:[.:\-]\*)?)\z/', $event) === 1;
    }

    /**
     * @param string $pattern
     * @return string
     */
    protected function compilePattern(string $pattern): string
    {
        return '/^'. str_replace('\*', '.+', preg_quote($pattern, '/')) .'\z/';
    }

    /**
     * @param string $event
     * @return array<int, EventListenerInterface>
     */
    protected function resolveListeners(string $event): array
    {
        /** @var array<int, array{order: int, listener: EventListenerInterface}> $resolved */
        $resolved = $this->events[$event] ?? [];
        $matchedWildcard = false;

        foreach ($this->wildcards as $wildcard) {
            if (preg_match($wildcard['regex'], $event) !== 1) {
                continue;
            }

            $matchedWildcard = true;

            foreach ($wildcard['listeners'] as $id => $entry) {
                if ( ! isset($resolved[$id]) || $entry['order'] < $resolved[$id]['order']) {
                    $resolved[$id] = $entry;
                }
            }
        }

        if ($matchedWildcard) {
            uasort(
                $resolved,
                static fn (array $left, array $right): int => $left['order'] <=> $right['order']
            );
        }

        return array_map(
            static fn (array $entry): EventListenerInterface => $entry['listener'],
            $resolved
        );
    }
}
