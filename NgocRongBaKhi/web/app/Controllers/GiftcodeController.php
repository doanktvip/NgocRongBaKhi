<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\GiftcodeRepository;

class GiftcodeController extends Controller
{
    public function index(): void
    {
        Session::releaseLockIfReadOnly();
        $giftcodes = GiftcodeRepository::getPublicActive();

        $this->view('giftcode/index', [
            'title'     => 'Giftcode',
            'giftcodes' => $giftcodes,
            'styles'    => ['css/pages/giftcode.css'],
            'scripts'   => ['js/pages/giftcode.js'],
        ]);
    }
}
