<?php declare(strict_types=1);

use STDW\Event\EventManager;


if ( ! function_exists('events') && ! function_exists('event')) {
    /**
     * @return EventManager
     */
    function events(): EventManager
    {
        static $instance = null;
        $instance ??= new EventManager();

        return $instance;
    }

    /**
     * @param string $event
     * @param array<string, mixed> $data
     * @return void
     */
    function event(string $event, array $data = []): void
    {
        events()->dispatch($event, $data);
    }
}
