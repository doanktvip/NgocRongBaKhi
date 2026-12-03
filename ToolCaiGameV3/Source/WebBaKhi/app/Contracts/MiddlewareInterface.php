<?php

namespace App\Contracts;

use App\Core\Request;

interface MiddlewareInterface
{
    public function handle(?Request $request = null): bool;
}
