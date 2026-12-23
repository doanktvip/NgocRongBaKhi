<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Services\Guide\Hydrators\BossRefHydrator;
use App\Services\Guide\Hydrators\GuideHydrationContext;
use App\Services\Guide\Hydrators\MapDropRefHydrator;
use App\Services\Guide\Hydrators\MaterialsHydrator;
use App\Services\Guide\Hydrators\RecipeRefHydrator;
use App\Services\Guide\Hydrators\SectionHydratorInterface;
use App\Services\Guide\Hydrators\ShopRefHydrator;
use App\Services\Guide\Hydrators\TableHydrator;
use Throwable;

class GuideService
{
    public const BLOCK_TYPES = [
        'recipe_ref',
        'boss_ref',
        'map_drop_ref',
        'shop_ref',
        'materials',
        'costs',
        'steps',
        'table',
        'callout',
        'richtext',
    ];

    /**
     * Chuẩn hóa tiếng Việt có dấu -> không dấu, chữ thường, gộp khoảng trắng.
     */
    public static function toAsciiSearch(string $text): string
    {
        $text = trim(mb_strtolower($text, 'UTF-8'));
        if ($text === '') {
            return '';
        }

        $map = [
            'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'đ' => 'd',
            'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        ];

        $text = strtr($text, $map);
        $text = (string) preg_replace('/[^a-z0-9\s]+/', ' ', $text);
        $text = (string) preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Tách từ khóa tìm kiếm đã chuẩn hóa ASCII thành danh sách token duy nhất (tối đa $maxTokens, mỗi token >= 1 ký tự).
     *
     * @return array<int, string>
     */
    public static function extractSearchTokens(string $keyword, int $maxTokens = 8): array
    {
        $ascii = self::toAsciiSearch($keyword);
        if ($ascii === '') {
            return [];
        }

        $limit = max(1, $maxTokens);
        $seen = [];
        $tokens = [];
        foreach (explode(' ', $ascii) as $part) {
            if ($part === '' || isset($seen[$part])) {
                continue;
            }
            $seen[$part] = true;
            $tokens[] = $part;
            if (count($tokens) >= $limit) {
                break;
            }
        }

        return $tokens;
    }

    /**
     * Số token tối thiểu cần khớp khi fallback từ chế độ AND toàn bộ token.
     */
    public static function minMatchTokens(int $tokenCount): int
    {
        if ($tokenCount <= 1) {
            return max(0, $tokenCount);
        }

        return (int) ceil($tokenCount / 2);
    }

    public static function slugify(string $title): string
    {
        $ascii = self::toAsciiSearch($title);
        $slug  = (string) preg_replace('/\s+/', '-', $ascii);
        $slug  = trim($slug, '-');

        return $slug !== '' ? substr($slug, 0, 140) : 'huong-dan';
    }

    /**
     * @param array<int, mixed> $sections
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeSections(array $sections): array
    {
        $out = [];
        foreach ($sections as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $type = trim((string) ($raw['type'] ?? ''));
            if (!in_array($type, self::BLOCK_TYPES, true)) {
                continue;
            }
            $title = trim((string) ($raw['title'] ?? ''));

            switch ($type) {
                case 'recipe_ref':
                    $code = trim((string) ($raw['recipe_code'] ?? ''));
                    if ($code === '' || preg_match('/^[a-z0-9_]{2,64}$/i', $code) !== 1) {
                        continue 2;
                    }
                    $out[] = [
                        'type'        => 'recipe_ref',
                        'title'       => $title,
                        'recipe_code' => strtolower($code),
                    ];
                    break;

                case 'boss_ref':
                    $bossId = (int) ($raw['boss_id'] ?? 0);
                    if ($bossId === 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'boss_ref',
                        'title'   => $title,
                        'boss_id' => $bossId,
                    ];
                    break;

                case 'map_drop_ref':
                    $mapId = (int) ($raw['map_id'] ?? -1);
                    if ($mapId < 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'   => 'map_drop_ref',
                        'title'  => $title,
                        'map_id' => $mapId,
                    ];
                    break;

                case 'shop_ref':
                    $shopId = (int) ($raw['shop_id'] ?? 0);
                    if ($shopId <= 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'shop_ref',
                        'title'   => $title,
                        'shop_id' => $shopId,
                    ];
                    break;

                case 'materials':
                    $items = [];
                    foreach ((is_array($raw['items'] ?? null) ? $raw['items'] : []) as $m) {
                        if (!is_array($m)) {
                            continue;
                        }
                        $group = trim((string) ($m['group'] ?? ''));
                        $label = trim((string) ($m['label'] ?? ''));
                        if ($group !== '') {
                            if ($label === '') {
                                continue;
                            }
                            $items[] = [
                                'group'    => $group,
                                'label'    => $label,
                                'qty'      => max(0, (int) ($m['qty'] ?? 1)),
                                'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                                'note'     => trim((string) ($m['note'] ?? '')),
                            ];
                            continue;
                        }

                        $itemId = (int) ($m['item_id'] ?? -1);
                        if ($itemId < 0) {
                            continue;
                        }
                        $items[] = [
                            'item_id'  => $itemId,
                            'qty'      => max(0, (int) ($m['qty'] ?? 1)),
                            'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                            'note'     => trim((string) ($m['note'] ?? '')),
                        ];
                    }
                    if (empty($items)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'materials',
                        'title' => $title,
                        'items' => $items,
                    ];
                    break;

                case 'costs':
                    $out[] = [
                        'type'         => 'costs',
                        'title'        => $title,
                        'gold'         => max(0, (int) ($raw['gold'] ?? 0)),
                        'gem'          => max(0, (int) ($raw['gem'] ?? 0)),
                        'ruby'         => max(0, (int) ($raw['ruby'] ?? 0)),
                        'success_rate' => max(0, min(100, (int) ($raw['success_rate'] ?? 100))),
                        'note'         => trim((string) ($raw['note'] ?? '')),
                    ];
                    break;

                case 'steps':
                    $items = [];
                    foreach ((is_array($raw['items'] ?? null) ? $raw['items'] : []) as $s) {
                        $line = trim((string) $s);
                        if ($line !== '') {
                            $items[] = $line;
                        }
                    }
                    if (empty($items)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'steps',
                        'title' => $title,
                        'items' => $items,
                    ];
                    break;

                case 'table':
                    $headers = [];
                    foreach ((is_array($raw['headers'] ?? null) ? $raw['headers'] : []) as $h) {
                        $hv = trim((string) $h);
                        if ($hv !== '') {
                            $headers[] = $hv;
                        }
                    }
                    $rows = [];
                    foreach ((is_array($raw['rows'] ?? null) ? $raw['rows'] : []) as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $rows[] = array_map(static fn (mixed $c): string => trim((string) $c), array_values($row));
                    }
                    if (empty($headers) && empty($rows)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'table',
                        'title'   => $title,
                        'headers' => $headers,
                        'rows'    => $rows,
                    ];
                    break;

                case 'callout':
                    $tone = (string) ($raw['tone'] ?? 'info');
                    if (!in_array($tone, ['info', 'warn', 'success', 'danger'], true)) {
                        $tone = 'info';
                    }
                    $text = trim((string) ($raw['text'] ?? ''));
                    if ($text === '') {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'callout',
                        'tone'  => $tone,
                        'title' => $title,
                        'text'  => $text,
                    ];
                    break;

                case 'richtext':
                    $html = HtmlSanitizer::clean((string) ($raw['html'] ?? ''));
                    if ($html === '') {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'richtext',
                        'title' => $title,
                        'html'  => $html,
                    ];
                    break;
            }
        }

        return $out;
    }

    /**
     * Nạp dữ liệu sống theo batch (không N+1 query) bằng chuỗi Section Hydrators.
     *
     * @param array<int, array<string, mixed>> $sections
     * @return array<int, array<string, mixed>>
     */
    public static function hydrateSections(array $sections): array
    {
        if (empty($sections)) {
            return [];
        }

        $ctx = new GuideHydrationContext();
        $hydrators = self::createSectionHydrators();

        foreach ($sections as $sec) {
            $type = (string) ($sec['type'] ?? '');
            foreach ($hydrators as $hydrator) {
                if ($hydrator->supports($type)) {
                    $hydrator->collect($sec, $ctx);
                }
            }
        }

        try {
            $pdo = Database::getInstance();

            foreach ($hydrators as $hydrator) {
                $hydrator->preload($pdo, $ctx);
            }

            $ctx->loadSharedTemplates($pdo);

            foreach ($sections as &$sec) {
                $type = (string) ($sec['type'] ?? '');
                foreach ($hydrators as $hydrator) {
                    if ($hydrator->supports($type)) {
                        $sec = $hydrator->hydrate($sec, $ctx);
                    }
                }
            }
            unset($sec);
        } catch (Throwable $e) {
            Logger::warning('GuideService::hydrateSections error: ' . $e->getMessage());
        }

        return $sections;
    }

    /**
     * @return array<int, SectionHydratorInterface>
     */
    private static function createSectionHydrators(): array
    {
        return [
            new RecipeRefHydrator(),
            new BossRefHydrator(),
            new MapDropRefHydrator(),
            new ShopRefHydrator(),
            new MaterialsHydrator(),
            new TableHydrator(),
        ];
    }

    /**
     * Thu thập toàn bộ item_id từ requirements_json (stone_by_item_type, guaranteed_stone_by_item_type, protect_stone_id).
     *
     * @param array<string, mixed> $req
     * @return array<int, int>
     */
    public static function extractRequirementItemIds(array $req): array
    {
        $ids = [];
        foreach (['stone_by_item_type', 'guaranteed_stone_by_item_type', 'normal_formula_ids', 'vip_formula_ids', 'shard_ids', 'upgrade_stone_ids', 'lucky_stone_ids', 'chan_thien_tu_ids'] as $mapKey) {
            if (is_array($req[$mapKey] ?? null)) {
                foreach ($req[$mapKey] as $val) {
                    if (is_numeric($val) && (int) $val >= 0) {
                        $ids[] = (int) $val;
                    }
                }
            }
        }
        if (isset($req['protect_stone_id']) && is_numeric($req['protect_stone_id']) && (int) $req['protect_stone_id'] >= 0) {
            $ids[] = (int) $req['protect_stone_id'];
        }
        if (isset($req['seal_item_id']) && is_numeric($req['seal_item_id']) && (int) $req['seal_item_id'] >= 0) {
            $ids[] = (int) $req['seal_item_id'];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Format nhãn option từ item_option_template cho fixed / fixed_range / pool.
     *
     * @param array<string, mixed> $opt
     */
    public static function formatOptionLabel(string $templateName, array $opt): string
    {
        $mode = (string) ($opt['mode'] ?? 'fixed');
        if ($mode === 'fixed_range' || (isset($opt['min']) && isset($opt['max']) && $mode !== 'fixed')) {
            $min = (int) ($opt['min'] ?? 0);
            $max = max($min, (int) ($opt['max'] ?? $min));
            $valText = $min === $max ? (string) $min : "{$min}–{$max}";
        } else {
            $valText = (string) ((int) ($opt['value'] ?? $opt['min'] ?? 0));
        }

        if (str_contains($templateName, '#')) {
            return str_replace('#', $valText, $templateName);
        }

        return trim($templateName);
    }

    /** @return array<int, int> */
    public static function decodeIntList(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $v) {
            if (is_numeric($v)) {
                $out[] = (int) $v;
            }
        }

        return array_values(array_unique($out));
    }
}
