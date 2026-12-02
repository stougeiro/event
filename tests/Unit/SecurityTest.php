<?php declare(strict_types=1);

use STDW\Event\EventException;
use STDW\Event\EventManager;
use Tests\Stubs\SimpleListener;

it('rejects event names with regex metacharacters', function (string $name) {
    $em = new EventManager();
    $em->listen($name, new SimpleListener());
})->with([
    'dollar' => ['post.$created'],
    'parentheses' => ['post.(created)'],
    'slash' => ['post/created'],
    'newline' => ["post.\ncreated"],
    'trailing newline' => ["post.created\n"],
    'wildcard in the middle' => ['post.*.detail'],
])->throws(EventException::class);

it('does not treat literal dots as wildcards', function () {
    $em = new EventManager();
    $listener = new SimpleListener();

    $em->listen('post.*', $listener);
    $em->dispatch('postxcreated', []);

    expect($listener->calls)->toHaveCount(0);
});

it('does not execute listeners for malformed dispatch names', function () {
    $em = new EventManager();
    $listener = new SimpleListener();

    $em->listen('post.*', $listener);
    $em->dispatch('post created', []);

    expect($listener->calls)->toHaveCount(0);
});

it('refuses to dispatch wildcard patterns', function () {
    $em = new EventManager();
    $em->dispatch('post.*', []);
})->throws(EventException::class, 'Wildcard events cannot be dispatched');
