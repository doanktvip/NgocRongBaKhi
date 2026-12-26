<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Guide\Hydrators\GuideHydrationContext;
use App\Services\Guide\Hydrators\MaterialsHydrator;
use App\Services\Guide\Hydrators\RecipeRefHydrator;
use App\Services\Guide\Hydrators\TableHydrator;
use App\Services\GuideService;
use PHPUnit\Framework\TestCase;

final class GuideServiceTest extends TestCase
{
    public function testToAsciiSearchNormalizesVietnameseAndWhitespace(): void
    {
        $this->assertSame(
            'huong dan nang cap bong tai porata c1 c3',
            GuideService::toAsciiSearch('  Hướng dẫn nâng cấp Bông Tai Porata C1 → C3!  ')
        );
        $this->assertSame(
            'dat ten nhan vat dinh cao',
            GuideService::toAsciiSearch('Đặt tên nhân vật ĐỈNH CAO')
        );
        $this->assertSame('', GuideService::toAsciiSearch('   '));
        $this->assertSame('', GuideService::toAsciiSearch('!!! --- ...'));
    }

    public function testSlugifyProducesCleanAsciiSlug(): void
    {
        $this->assertSame(
            'lam-bong-tai-porata-cap-2-cap-3',
            GuideService::slugify('Làm Bông Tai Porata Cấp 2 & Cấp 3!')
        );
        $this->assertSame(
            'huong-dan',
            GuideService::slugify('   ***   ')
        );

        $longTitle = str_repeat('hướng dẫn ', 30);
        $this->assertLessThanOrEqual(140, strlen(GuideService::slugify($longTitle)));
    }

    public function testSanitizeSectionsAcceptsValidBlocksAndDropsInvalidOnes(): void
    {
        $raw = [
            'not-an-array',
            ['type' => 'unknown_type', 'title' => 'Skip'],
            ['type' => 'recipe_ref', 'title' => 'Bông Tai C2', 'recipe_code' => 'Nang_Cap_Bong_Tai_C2'],
            ['type' => 'recipe_ref', 'title' => 'Bad code', 'recipe_code' => 'DROP TABLE;--'],
            ['type' => 'boss_ref', 'title' => 'Boss', 'boss_id' => 15],
            ['type' => 'boss_ref', 'title' => 'Boss Zero', 'boss_id' => 0],
            ['type' => 'map_drop_ref', 'title' => 'Map 0', 'map_id' => 0],
            ['type' => 'map_drop_ref', 'title' => 'Map Neg', 'map_id' => -1],
            [
                'type' => 'materials',
                'title' => 'Nguyên liệu',
                'items' => [
                    ['item_id' => 454, 'qty' => -5, 'fail_qty' => 2, 'note' => '  BT C1  '],
                    ['item_id' => -1, 'qty' => 1],
                ],
            ],
            ['type' => 'materials', 'title' => 'Empty', 'items' => []],
            [
                'type' => 'costs',
                'title' => 'Chi phí',
                'gold' => -100,
                'gem' => 500,
                'ruby' => 10,
                'success_rate' => 150,
                'note' => '  Test  ',
            ],
            ['type' => 'steps', 'title' => 'Các bước', 'items' => ['  Bước 1  ', '', 'Bước 2']],
            ['type' => 'steps', 'title' => 'Empty', 'items' => ['   ']],
            [
                'type' => 'table',
                'title' => 'Bảng',
                'headers' => ['Cột 1', ''],
                'rows' => [[' A ', ' B '], 'invalid-row'],
            ],
            ['type' => 'callout', 'tone' => 'invalid', 'title' => 'Lưu ý', 'text' => '  Nội dung  '],
            ['type' => 'callout', 'tone' => 'warn', 'title' => 'Empty', 'text' => '   '],
            ['type' => 'shop_ref', 'title' => 'Cửa hàng Santa', 'shop_id' => 5],
            ['type' => 'shop_ref', 'title' => 'Shop lỗi', 'shop_id' => 0],
            [
                'type' => 'materials',
                'title' => 'Nguyên liệu nhóm',
                'items' => [
                    ['group' => 'huy_diet', 'label' => 'Trang bị Hủy Diệt', 'qty' => 3, 'fail_qty' => 0, 'note' => 'Tùy hành tinh'],
                    ['group' => 'no_label', 'label' => '', 'qty' => 1],
                ],
            ],
        ];

        $result = GuideService::sanitizeSections($raw);

        $this->assertCount(10, $result);

        $this->assertSame([
            'type' => 'recipe_ref',
            'title' => 'Bông Tai C2',
            'recipe_code' => 'nang_cap_bong_tai_c2',
        ], $result[0]);

        $this->assertSame([
            'type' => 'boss_ref',
            'title' => 'Boss',
            'boss_id' => 15,
        ], $result[1]);

        $this->assertSame([
            'type' => 'map_drop_ref',
            'title' => 'Map 0',
            'map_id' => 0,
        ], $result[2]);

        $this->assertSame([
            'type' => 'materials',
            'title' => 'Nguyên liệu',
            'items' => [
                ['item_id' => 454, 'qty' => 0, 'fail_qty' => 2, 'note' => 'BT C1'],
            ],
        ], $result[3]);

        $this->assertSame([
            'type' => 'costs',
            'title' => 'Chi phí',
            'gold' => 0,
            'gem' => 500,
            'ruby' => 10,
            'success_rate' => 100,
            'note' => 'Test',
        ], $result[4]);

        $this->assertSame([
            'type' => 'steps',
            'title' => 'Các bước',
            'items' => ['Bước 1', 'Bước 2'],
        ], $result[5]);

        $this->assertSame([
            'type' => 'table',
            'title' => 'Bảng',
            'headers' => ['Cột 1'],
            'rows' => [['A', 'B']],
        ], $result[6]);

        $this->assertSame([
            'type' => 'callout',
            'tone' => 'info',
            'title' => 'Lưu ý',
            'text' => 'Nội dung',
        ], $result[7]);

        $this->assertSame([
            'type' => 'shop_ref',
            'title' => 'Cửa hàng Santa',
            'shop_id' => 5,
        ], $result[8]);

        $this->assertSame([
            'type' => 'materials',
            'title' => 'Nguyên liệu nhóm',
            'items' => [
                ['group' => 'huy_diet', 'label' => 'Trang bị Hủy Diệt', 'qty' => 3, 'fail_qty' => 0, 'note' => 'Tùy hành tinh'],
            ],
        ], $result[9]);
    }

    public function testSanitizeSectionsStripsXssInRichtext(): void
    {
        $raw = [
            [
                'type' => 'richtext',
                'title' => 'Chi tiết',
                'html' => '<p>Xin chào</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Bấm</a>',
            ],
            [
                'type' => 'richtext',
                'title' => 'Chỉ script',
                'html' => '<script>evil()</script>',
            ],
        ];

        $result = GuideService::sanitizeSections($raw);

        $this->assertCount(1, $result);
        $html = (string) $result[0]['html'];
        $this->assertStringContainsString('<p>Xin chào</p>', $html);
        $this->assertStringNotContainsString('<script', strtolower($html));
        $this->assertStringNotContainsString('onerror', strtolower($html));
        $this->assertStringNotContainsString('javascript:', strtolower($html));
    }

    public function testFormatOptionLabelAndDecodeIntList(): void
    {
        $this->assertSame(
            'Cấp 2',
            GuideService::formatOptionLabel('Cấp #', ['mode' => 'fixed', 'value' => 2])
        );
        $this->assertSame(
            'HP +5–15%',
            GuideService::formatOptionLabel('HP +#%', ['mode' => 'fixed_range', 'min' => 5, 'max' => 15])
        );
        $this->assertSame(
            'Chí mạng +5%',
            GuideService::formatOptionLabel('Chí mạng +#%', ['mode' => 'fixed_range', 'min' => 5, 'max' => 5])
        );
        $this->assertSame(
            'Không thể giao dịch, bán hoặc vứt bỏ',
            GuideService::formatOptionLabel('Không thể giao dịch, bán hoặc vứt bỏ', ['mode' => 'fixed', 'value' => 2])
        );

        $this->assertSame([42, 43, 44, 84], GuideService::decodeIntList('[42, 43, 44, 84, 42]'));
        $this->assertSame([], GuideService::decodeIntList('invalid-json'));
    }

    public function testMaterialsAndTableHydratorsPreserveOutputContract(): void
    {
        $ctx = new GuideHydrationContext();
        $ctx->itemsMap = [
            454 => ['id' => 454, 'name' => 'Bông tai Porata', 'icon_id' => 4387],
            933 => ['id' => 933, 'name' => 'Mảnh vỡ bông tai', 'icon_id' => 8810],
        ];

        $matHydrator = new MaterialsHydrator();
        $matSection = [
            'type'  => 'materials',
            'title' => 'Nguyên liệu',
            'items' => [
                ['item_id' => 454, 'qty' => 1],
                ['group' => 'huy_diet', 'label' => 'Trang bị Hủy Diệt', 'qty' => 3],
            ],
        ];
        $matHydrator->collect($matSection, $ctx);
        $this->assertContains(454, $ctx->itemIds);

        $hydratedMat = $matHydrator->hydrate($matSection, $ctx);
        $this->assertSame('Bông tai Porata', $hydratedMat['items'][0]['item_name']);
        $this->assertSame(4387, $hydratedMat['items'][0]['icon_id']);
        $this->assertSame('Trang bị Hủy Diệt', $hydratedMat['items'][1]['item_name']);
        $this->assertSame(0, $hydratedMat['items'][1]['icon_id']);

        $tblHydrator = new TableHydrator();
        $tblSection = [
            'type'    => 'table',
            'title'   => 'Bảng quy đổi',
            'headers' => ['Vật phẩm'],
            'rows'    => [['[item:454] + [item:933] x9999']],
        ];
        $tblHydrator->collect($tblSection, $ctx);
        $this->assertContains(933, $ctx->itemIds);

        $hydratedTbl = $tblHydrator->hydrate($tblSection, $ctx);
        $cell = $hydratedTbl['hydrated_rows'][0][0];
        $this->assertSame(4387, $cell['icon_id']);
        $this->assertSame('Bông tai Porata', $cell['item_name']);
        $this->assertSame('+ x9999', $cell['text']);
        $this->assertCount(4, $cell['segments']);
        $this->assertSame('item', $cell['segments'][0]['type']);
        $this->assertSame(454, $cell['segments'][0]['item_id']);
        $this->assertSame('item', $cell['segments'][2]['type']);
        $this->assertSame(933, $cell['segments'][2]['item_id']);
    }

    public function testExtractSearchTokensAndMinMatchThreshold(): void
    {
        $this->assertSame(
            ['bong', 'tai', 'porata', 'c2'],
            GuideService::extractSearchTokens('  Bông Tai   Porata C2 bông tai!  ')
        );
        $this->assertSame(
            ['a', '1', 'b'],
            GuideService::extractSearchTokens('A 1 B a 1')
        );
        $this->assertSame([], GuideService::extractSearchTokens('   !!!   '));

        // Giới hạn tối đa 8 token duy nhất
        $many = GuideService::extractSearchTokens('t1 t2 t3 t4 t5 t6 t7 t8 t9 t10');
        $this->assertCount(8, $many);
        $this->assertSame(['t1', 't2', 't3', 't4', 't5', 't6', 't7', 't8'], $many);

        // Ngưỡng fallback ceil(N / 2)
        $this->assertSame(0, GuideService::minMatchTokens(0));
        $this->assertSame(1, GuideService::minMatchTokens(1));
        $this->assertSame(1, GuideService::minMatchTokens(2));
        $this->assertSame(2, GuideService::minMatchTokens(3));
        $this->assertSame(2, GuideService::minMatchTokens(4));
        $this->assertSame(3, GuideService::minMatchTokens(5));
    }

    public function testExtractRequirementItemIdsIncludesProtectItemAndNgocBoiIds(): void
    {
        $ids = GuideService::extractRequirementItemIds([
            'stone_by_item_type' => ['0' => 223, '1' => 222],
            'guaranteed_stone_by_item_type' => ['0' => 543],
            'protect_stone_id' => 987,
            'protect_item_id' => 1337,
            'ngoc_boi_ids' => [1338, 1339, 1412, 1338],
            'allowed_gem_ids' => [1335, 1342, 1831],
        ]);

        $this->assertSame([223, 222, 543, 1338, 1339, 1412, 1335, 1342, 1831, 987, 1337], $ids);
    }

    public function testComputeProportionalMaxRateForGiapTapLuyenTiers(): void
    {
        $this->assertSame(99.99, RecipeRefHydrator::computeProportionalMaxRate(10.0, 1000, 9999));
        $this->assertSame(50.0, RecipeRefHydrator::computeProportionalMaxRate(10.0, 2000, 9999));
        $this->assertSame(33.33, RecipeRefHydrator::computeProportionalMaxRate(10.0, 3000, 9999));
        $this->assertSame(25.0, RecipeRefHydrator::computeProportionalMaxRate(10.0, 4000, 9999));
        $this->assertSame(100.0, RecipeRefHydrator::computeProportionalMaxRate(10.0, 1000, 15000));
        $this->assertSame(0.0, RecipeRefHydrator::computeProportionalMaxRate(10.0, 0, 9999));
    }
}
