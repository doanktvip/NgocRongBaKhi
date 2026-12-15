<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\GiftcodeRepository;
use App\Services\GameIconService;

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

    public function icon(string $id): void
    {
        $iconId = ctype_digit($id) ? (int) $id : -1;
        if ($iconId <= 0) {
            http_response_code(404);
            return;
        }

        $file = null;
        foreach (['x2', 'x4', 'x1'] as $zoom) {
            $resolved = GameIconService::resolveFile($zoom, $iconId);
            if ($resolved !== null && is_file($resolved)) {
                $file = $resolved;
                break;
            }
        }

        if ($file === null) {
            http_response_code(404);
            return;
        }

        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=86400');
        readfile($file);
    }
}