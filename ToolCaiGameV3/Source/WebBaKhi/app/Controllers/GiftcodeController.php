<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\GiftcodeRepository;
use App\Repositories\GuideRepository;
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
        self::servePublicIcon($id);
    }

    /**
     * Phục vụ icon công khai cho /giftcode và /guide (chỉ cho phép icon trong allowlist công khai).
     */
    public static function servePublicIcon(string $id): void
    {
        // Nhả khóa session nếu trước đó có mở, cho phép trình duyệt tải song song nhiều icon
        Session::releaseLock();

        $iconId = ctype_digit($id) ? (int) $id : -1;
        if ($iconId <= 0) {
            Response::empty(404);
            return;
        }

        // Chỉ cho phép trả về icon thuộc các giftcode hoặc cẩm nang công khai (chống cào toàn bộ kho icon game)
        $allowedGiftcodeIcons = GiftcodeRepository::getPublicIconIds();
        $allowedGuideIcons    = GuideRepository::getPublicIconIds();
        if (!isset($allowedGiftcodeIcons[$iconId]) && !isset($allowedGuideIcons[$iconId])) {
            Response::empty(404);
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
            Response::empty(404);
            return;
        }

        $mtime = (int) (@filemtime($file) ?: 0);
        $size  = (int) (@filesize($file) ?: 0);
        $etag  = '"' . md5($iconId . ':' . $mtime . ':' . $size) . '"';
        $maxAge = max(3600, (int) config('cache.icon_http_max_age_sec', 86400));

        $headers = [
            'Content-Type'  => 'image/png',
            'X-Robots-Tag'  => 'noindex, noimageindex',
            'Cache-Control' => 'public, max-age=' . $maxAge . ', immutable',
            'ETag'          => $etag,
        ];
        if ($mtime > 0) {
            $headers['Last-Modified'] = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';
        }

        $ifNoneMatch = trim((string) Request::header('If-None-Match', ''));
        if ($ifNoneMatch === $etag) {
            Response::notModified($headers);
            return;
        }

        if ($size > 0) {
            $headers['Content-Length'] = (string) $size;
        }

        Response::file($file, $headers);
    }
}
