<?php declare(strict_types=1);

return [
    'post.created' => [
        \Tests\Stubs\DispatchCounter::class,
    ],
    'post.*' => [
        \Tests\Stubs\DispatchCounter::class,
    ],
];
