<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\Admin\AdminItemRepository;

class FlagBagController extends Controller
{
    public function flagBag(string $id): void
    {
        Session::releaseLock();
        try {
            $bagId = (int) $id;
            $row = AdminItemRepository::findFlagBag($bagId);
            if (!$row) {
                $this->json(['error' => 'Not found'], 404);
                return;
            }

            $raw = (string) ($row['icon_data'] ?? '');
            $parts = preg_split('/[\s,]+/', trim($raw)) ?: [];
            $frames = [];
            foreach ($parts as $p) {
                if ($p !== '' && is_numeric($p)) {
                    $val = (int) $p;
                    if ($val >= 0) {
                        $frames[] = $val;
                    }
                }
            }
            if (empty($frames) && (int) ($row['icon_id'] ?? -1) >= 0) {
                $frames[] = (int) $row['icon_id'];
            }

            $this->json([
                'id'      => (int) $row['id'],
                'name'    => (string) $row['name'],
                'icon_id' => (int) $row['icon_id'],
                'frames'  => $frames,
            ]);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }
}
