<?php declare(strict_types=1);

use Bench\Support\BenchListener;
use STDW\Bench\Scenario;
use STDW\Event\EventManager;

$listener = static fn (): BenchListener => new BenchListener();

return [
    'event.listen' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): EventManager => new EventManager(),
        run: static function (EventManager $manager, int $i): void {
            $manager->listen("event.{$i}", new BenchListener());
        },
    ),
    'event.dispatch.exact' => Scenario::make(
        iterations: 10_000,
        setup: static function () use ($listener): EventManager {
            $manager = new EventManager();
            $manager->listen('order.created', $listener());

            return $manager;
        },
        run: static fn (EventManager $manager, int $i): mixed => $manager->dispatch('order.created', ['id' => $i]),
    ),
    'event.dispatch.wildcard' => Scenario::make(
        iterations: 10_000,
        setup: static function () use ($listener): EventManager {
            $manager = new EventManager();
            $manager->listen('order.*', $listener());

            return $manager;
        },
        run: static fn (EventManager $manager, int $i): mixed => $manager->dispatch('order.created', ['id' => $i]),
    ),
    'event.dispatch.many_listeners' => Scenario::make(
        iterations: 10_000,
        setup: static function (): EventManager {
            $manager = new EventManager();

            for ($i = 0; $i < 50; $i++) {
                $manager->listen('order.created', new BenchListener());
            }

            return $manager;
        },
        run: static fn (EventManager $manager, int $i): mixed => $manager->dispatch('order.created', ['id' => $i]),
    ),
    'event.load' => Scenario::make(
        iterations: 1000,
        setup: static function (): string {
            $file = sys_get_temp_dir() . '/stougeiro_event_bench_' . uniqid('', true) . '.php';

            if ( ! copy(__DIR__ . '/Support/events.php', $file)) {
                throw new RuntimeException('Could not create benchmark event fixture');
            }

            return $file;
        },
        run: static fn (string $file, int $i): mixed => (new EventManager())->load($file),
        teardown: static function (string $file): void { @unlink($file); },
    ),
    'event.dedup' => Scenario::make(
        iterations: 10_000,
        setup: static function () use ($listener): EventManager {
            $manager = new EventManager();
            $shared = $listener();
            $manager->listen('order.created', $shared);
            $manager->listen('order.*', $shared);

            return $manager;
        },
        run: static fn (EventManager $manager, int $i): mixed => $manager->dispatch('order.created', ['id' => $i]),
    ),
];
