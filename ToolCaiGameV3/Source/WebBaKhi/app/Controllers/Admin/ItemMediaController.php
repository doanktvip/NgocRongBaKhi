<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\GameIconService;

class ItemMediaController extends Controller
{
    public function imgByName(string $name): void
    {
        Session::close();
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
        if ($safe === '') {
            Response::empty(404);
            return;
        }
        $reqZoom = (string) Request::query('zoom', 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $baseDir = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'img_by_name' . DIRECTORY_SEPARATOR . $reqZoom;
        $candidates = [];
        $reqFile = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) Request::query('file', ''));
        if ($reqFile !== '') {
            $candidates[] = $reqFile . '.png';
        }
        $reqLayer = (string) Request::query('layer', '');
        if ($reqLayer === '0' || $reqLayer === '1') {
            $candidates[] = 'mount_' . $safe . '_' . $reqLayer . '.png';
        }
        $candidates = array_merge($candidates, [
            'mount_' . $safe . '_0.png',
            'mount_' . $safe . '_1.png',
            $safe . '.png',
            'mount_' . $safe . '.png',
        ]);
        foreach ($candidates as $fname) {
            $filePath = $baseDir . DIRECTORY_SEPARATOR . $fname;
            if (is_file($filePath)) {
                Response::file($filePath, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'private, max-age=604800, immutable',
                    'X-Robots-Tag' => 'noindex, noimageindex',
                ]);
                return;
            }
        }
        Response::empty(404);
    }

    public function imgByNameMeta(string $name): void
    {
        Session::close();
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
        if ($safe === '') {
            $this->json(['ok' => false, 'n_frame' => 4, 'layers' => []]);
            return;
        }
        $reqZoom = (string) Request::query('zoom', 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $baseDir = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'img_by_name' . DIRECTORY_SEPARATOR . $reqZoom;

        $layerNames = [];
        foreach (['mount_' . $safe . '_0', 'mount_' . $safe . '_1'] as $lname) {
            if (is_file($baseDir . DIRECTORY_SEPARATOR . $lname . '.png')) {
                $layerNames[] = $lname;
            }
        }
        if (empty($layerNames)) {
            foreach ([$safe, 'mount_' . $safe] as $lname) {
                if (is_file($baseDir . DIRECTORY_SEPARATOR . $lname . '.png')) {
                    $layerNames[] = $lname;
                    break;
                }
            }
        }

        $queryNames = !empty($layerNames) ? $layerNames : ['mount_' . $safe . '_0', 'mount_' . $safe . '_1', $safe];
        $frameMap = AdminItemRepository::getImgByNameFrames($queryNames);

        $layers = [];
        foreach ($layerNames as $lname) {
            $fromDb = isset($frameMap[$lname]);
            $layers[] = [
                'file'    => $lname,
                'n_frame' => $fromDb ? max(1, (int) $frameMap[$lname]) : 1,
                'from_db' => $fromDb,
            ];
        }
        $nFrame = !empty($layers) ? (int) $layers[0]['n_frame'] : (!empty($frameMap) ? max(1, (int) reset($frameMap)) : 1);
        $this->json(['ok' => true, 'n_frame' => $nFrame, 'layers' => $layers]);
    }

    public function effectData(string $id): void
    {
        Session::close();
        $effectId = ctype_digit($id) ? (int) $id : -1;
        if ($effectId <= 0) {
            $this->json(['ok' => false, 'message' => 'Invalid effect id'], 404);
            return;
        }
        $filePath = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'effdata' . DIRECTORY_SEPARATOR . 'DataEffect_' . $effectId;
        if (!is_file($filePath)) {
            $this->json(['ok' => false, 'message' => 'Not found'], 404);
            return;
        }
        $bin = file_get_contents($filePath);
        if ($bin === false || strlen($bin) < 3) {
            $this->json(['ok' => false, 'message' => 'Invalid binary'], 500);
            return;
        }

        $pos = 0;
        $len = strlen($bin);
        $readByte = static function () use ($bin, &$pos, $len): int {
            if ($pos >= $len) {
                return 0;
            }
            $v = ord($bin[$pos++]);
            return $v > 127 ? $v - 256 : $v;
        };
        $readUByte = static function () use ($bin, &$pos, $len): int {
            if ($pos >= $len) {
                return 0;
            }
            return ord($bin[$pos++]);
        };
        $readShort = static function () use ($bin, &$pos, $len): int {
            if ($pos + 1 >= $len) {
                return 0;
            }
            $v = (ord($bin[$pos]) << 8) | ord($bin[$pos + 1]);
            $pos += 2;
            return $v > 32767 ? $v - 65536 : $v;
        };

        $imgCount = $readUByte();
        $imgInfo = [];
        for ($i = 0; $i < $imgCount; $i++) {
            $imgId = $readByte();
            $imgInfo[$imgId] = [
                'id' => $imgId,
                'x0' => $readUByte(),
                'y0' => $readUByte(),
                'w'  => $readUByte(),
                'h'  => $readUByte(),
            ];
        }

        $frameCount = $readShort();
        $frames = [];
        for ($j = 0; $j < $frameCount; $j++) {
            $partCount = $readUByte();
            $parts = [];
            for ($k = 0; $k < $partCount; $k++) {
                $parts[] = [
                    'dx'    => $readShort(),
                    'dy'    => $readShort(),
                    'idImg' => $readByte(),
                ];
            }
            $frames[] = $parts;
        }

        $arrCount = $readShort();
        $rawArr = [];
        for ($i = 0; $i < $arrCount; $i++) {
            $rawArr[] = $readShort();
        }

        $arrFrame = [];
        if ($effectId >= 201 && !empty($rawArr)) {
            $animData = [];
            $curState = 0;
            foreach ($rawArr as $val) {
                if ($val < 0) {
                    $curState = abs($val + 500);
                    if (!isset($animData[$curState])) {
                        $animData[$curState] = [];
                    }
                } elseif ($val < $frameCount) {
                    $animData[$curState][] = $val;
                }
            }
            if (!empty($animData[0])) {
                $arrFrame = $animData[0];
            } elseif (!empty($animData[2])) {
                $arrFrame = $animData[2];
            } else {
                foreach ($rawArr as $val) {
                    if ($val >= 0 && $val < $frameCount) {
                        $arrFrame[] = $val;
                    }
                }
            }
        } else {
            foreach ($rawArr as $val) {
                if ($val >= 0 && $val < $frameCount) {
                    $arrFrame[] = $val;
                }
            }
        }

        $this->json([
            'ok'       => true,
            'imgInfo'  => $imgInfo,
            'frames'   => $frames,
            'arrFrame' => $arrFrame,
        ]);
    }

    public function effectImage(string $id): void
    {
        Session::close();
        $effectId = ctype_digit($id) ? (int) $id : -1;
        if ($effectId <= 0) {
            Response::empty(404);
            return;
        }
        $reqZoom = (string) Request::query('zoom', 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $zoomOrder = array_values(array_unique([$reqZoom, 'x4', 'x3', 'x2', 'x1']));
        foreach ($zoomOrder as $z) {
            $filePath = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'effect' . DIRECTORY_SEPARATOR . $z . DIRECTORY_SEPARATOR . 'ImgEffect_' . $effectId . '.png';
            if (is_file($filePath)) {
                Response::file($filePath, [
                    'Content-Type' => 'image/png',
                    'X-Actual-Zoom' => $z,
                    'Cache-Control' => 'private, max-age=604800, immutable',
                    'X-Robots-Tag' => 'noindex, noimageindex',
                ]);
                return;
            }
        }
        Response::empty(404);
    }

    public function icon(string $zoom, string $id): void
    {
        Session::releaseLock();
        if (!GameIconService::isValidZoom($zoom) || !ctype_digit($id)) {
            Response::empty(404);
            return;
        }

        $file = GameIconService::resolveFile($zoom, (int) $id);
        if ($file === null && empty(Request::query('strict'))) {
            foreach (['x4', 'x3', 'x2', 'x1'] as $fallbackZoom) {
                if ($fallbackZoom === $zoom) {
                    continue;
                }
                $file = GameIconService::resolveFile($fallbackZoom, (int) $id);
                if ($file !== null) {
                    break;
                }
            }
        }
        if ($file === null) {
            Response::empty(404);
            return;
        }

        $mtime = (int) (@filemtime($file) ?: 0);
        $size  = (int) (@filesize($file) ?: 0);
        $etag  = '"' . md5($file . '|' . $mtime . '|' . $size) . '"';

        $privateHeaders = [
            'Cache-Control' => 'private, max-age=604800, immutable',
            'X-Robots-Tag' => 'noindex, noimageindex',
            'ETag' => $etag,
        ];
        if (Request::header('If-None-Match') === $etag) {
            Response::notModified($privateHeaders);
            return;
        }

        Response::file($file, array_merge($privateHeaders, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) $size,
        ]));
    }

    public function iconMeta(string $id): void
    {
        Session::close();
        if (!ctype_digit($id)) {
            $this->json(['error' => 'Invalid icon id'], 400);
            return;
        }

        $iconId = (int) $id;
        $this->json([
            'icon_id'    => $iconId,
            'configured' => GameIconService::baseDir() !== '',
            'zooms'      => GameIconService::inspectAllZooms($iconId),
        ]);
    }


    public function partPreview(): void
    {
        Session::close();
        $type   = (int) Request::query('type', 5);
        $gender = (int) Request::query('gender', 3);
        $part   = (int) Request::query('part', -1);
        $head   = (int) Request::query('head', -1);
        $body   = (int) Request::query('body', -1);
        $leg    = (int) Request::query('leg', -1);

        if ($type === 0 && $part >= 0) {
            $body = $part;
        }
        if ($type === 1 && $part >= 0) {
            $leg = $part;
        }
        if ($head < 0) {
            $head = ($gender === 1) ? 9 : (($gender === 2) ? 6 : 0);
        }
        if ($type === 6 || $body < 0) {
            $body = ($gender === 1) ? 59 : 57;
        }
        if ($type === 6 || $leg < 0) {
            $leg = ($gender === 1) ? 60 : 58;
        }

        $parts = AdminItemRepository::getPartsByIds([$head, $body, $leg]);

        $zoomCache = [];
        $resolveZoom = static function (int $iconId) use (&$zoomCache): int {
            if (isset($zoomCache[$iconId])) {
                return $zoomCache[$iconId];
            }
            foreach (['x4', 'x3', 'x2', 'x1'] as $z) {
                if (GameIconService::resolveFile($z, $iconId) !== null) {
                    return $zoomCache[$iconId] = (int) substr($z, 1);
                }
            }
            return $zoomCache[$iconId] = 4;
        };

        $extractAll = static function (int $partId) use ($parts, $resolveZoom): array {
            if ($partId < 0 || !isset($parts[$partId])) {
                return [];
            }
            $decoded = json_decode((string) ($parts[$partId]['data'] ?? '[]'), true);
            if (!is_array($decoded)) {
                return [];
            }
            $list = [];
            foreach ($decoded as $pi) {
                if (!is_array($pi)) {
                    $list[] = null;
                    continue;
                }
                $iconId = (int) ($pi[0] ?? -1);
                if ($iconId < 0) {
                    $list[] = null;
                    continue;
                }
                $zoom = $resolveZoom($iconId);
                $list[] = [
                    'icon_id' => $iconId,
                    'dx'      => (int) ($pi[1] ?? 0),
                    'dy'      => (int) ($pi[2] ?? 0),
                    'zoom'    => $zoom,
                    'url'     => url("/admin/items/icon/x{$zoom}/{$iconId}"),
                ];
            }
            return $list;
        };

        $this->json([
            'head' => $extractAll($head),
            'leg'  => $extractAll($leg),
            'body' => $extractAll($body),
        ]);
    }

}
