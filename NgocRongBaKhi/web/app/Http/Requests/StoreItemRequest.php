<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Core\Request;
use App\Repositories\Admin\AdminItemRepository;

class StoreItemRequest
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(bool $includeId): array
    {
        $data = [
            'type'        => (int) Request::post('type', 0),
            'gender'      => (int) Request::post('gender', 3),
            'name'        => trim((string) Request::post('name', '')),
            'description' => trim((string) Request::post('description', '')),
            'level'       => (int) Request::post('level', 0),
            'icon_id'     => (int) Request::post('icon_id', 0),
            'part'        => (int) Request::post('part', -1),
            'is_up_to_up' => Request::post('is_up_to_up') ? 1 : 0,
            'head'        => (int) Request::post('head', -1),
            'body'        => (int) Request::post('body', -1),
            'leg'         => (int) Request::post('leg', -1),
        ];
        if ($includeId) {
            $data['id'] = (int) Request::post('id', -1);
        }
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function validate(array $data, bool $includeId): ?string
    {
        if ($includeId && (int) ($data['id'] ?? -1) < 0) {
            return 'ID vật phẩm phải >= 0.';
        }
        if (trim((string) ($data['name'] ?? '')) === '') {
            return 'Tên vật phẩm không được để trống.';
        }
        if (!array_key_exists((int) ($data['gender'] ?? -1), AdminItemRepository::GENDERS)) {
            return 'Hành tinh không hợp lệ.';
        }
        if ((int) ($data['icon_id'] ?? -1) < 0) {
            return 'Icon ID phải >= 0.';
        }
        return null;
    }
}
