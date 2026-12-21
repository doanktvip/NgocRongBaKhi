<?php

declare(strict_types=1);

namespace App\Contracts;

interface CacheInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, int $ttl): void;

    public function remember(string $key, int $ttl, callable $callback): mixed;

    public function forget(string $key): void;
}
