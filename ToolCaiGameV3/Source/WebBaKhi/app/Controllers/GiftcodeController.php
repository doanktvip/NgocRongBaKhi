<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\GiftcodeRepository;
use App\Services\GameIconService;

class GiftcodeController extends Controller
{
    public function index(): void
    {
        $giftcodes = GiftcodeRepository::getPublicActive();

        $this->view('giftcode/index', [
            'title'     => 'Giftcode',
            'giftcodes' => $giftcodes,
            'styles'    => ['css/pages/giftcode.css'],
            'scripts'   => ['js/pages/giftcode.js'],
        ]);
    }

    public function icon(string $id): void
    {
        // Nhả khóa session nếu trước đó có mở, cho phép trình duyệt tải song song nhiều icon
        Session::releaseLock();

        $iconId = ctype_digit($id) ? (int) $id : -1;
        if ($iconId <= 0) {
            http_response_code(404);
            return;
        }

        // Chỉ cho phép trả về icon thuộc các giftcode công khai (chống cào toàn bộ kho icon game)
        $allowedIcons = GiftcodeRepository::getPublicIconIds();
        if (!isset($allowedIcons[$iconId])) {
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

        $mtime = (int) (@filemtime($file) ?: 0);
        $size  = (int) (@filesize($file) ?: 0);
        $etag  = '"' . md5($iconId . ':' . $mtime . ':' . $size) . '"';
        $maxAge = max(3600, (int) config('cache.icon_http_max_age_sec', 86400));

        header('Content-Type: image/png');
        header('X-Robots-Tag: noindex, noimageindex');
        header('Cache-Control: public, max-age=' . $maxAge . ', immutable');
        header('ETag: ' . $etag);
        if ($mtime > 0) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        }

        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($ifNoneMatch === $etag) {
            http_response_code(304);
            return;
        }

        if ($size > 0) {
            header('Content-Length: ' . $size);
        }

        readfile($file);
    }
}