<?php declare(strict_types=1);

namespace STDW\Event;

use STDW\Contract\Event\EventListenerInterface;


abstract class EventListenerAbstract implements EventListenerInterface
{
    final public function __construct()
    { }


    /**
     * @param array<string, mixed> $data
     * @return void
     */
    abstract public function __invoke(array $data): void;
}
