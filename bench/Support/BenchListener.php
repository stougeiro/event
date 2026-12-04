<?php declare(strict_types=1);

namespace Bench\Support;

use STDW\Contract\Event\EventListenerInterface;

final class BenchListener implements EventListenerInterface
{
    public function __invoke(array $data): void
    { }
}
