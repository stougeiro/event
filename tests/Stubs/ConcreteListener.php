<?php

declare(strict_types=1);

namespace Tests\Stubs;

use STDW\Event\EventListenerAbstract;

class ConcreteListener extends EventListenerAbstract
{
    /** @var array<int, array<string, mixed>> */
    public array $calls = [];

    public function __invoke(array $data): void
    {
        $this->calls[] = $data;
    }
}
