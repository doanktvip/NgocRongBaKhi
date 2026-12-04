<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\GiftcodeRepository;

class GiftcodeController extends Controller
{
    public function index(): void
    {
        $giftcodes = GiftcodeRepository::getPublicActive();

        $this->view('giftcode/index', [
            'title'     => 'Giftcode - ' . setting('ServerName', config('brand.name', 'Ngọc Rồng Bá Khí')),
            'giftcodes' => $giftcodes,
            'styles'    => ['css/pages/giftcode.css'],
        ]);
    }
}
