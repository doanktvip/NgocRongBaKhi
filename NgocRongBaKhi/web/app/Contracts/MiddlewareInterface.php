<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Core\Request;

interface MiddlewareInterface
{
    public function handle(?Request $request = null): bool;
}
