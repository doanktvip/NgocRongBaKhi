<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Core\Request;

class CreatePostRequest
{
    public string $title;
    public string $content;
    public string $category;

    public static function fromRequest(): self
    {
        $req = new self();
        $req->title = trim((string) Request::post('title', ''));
        $req->content = trim((string) Request::post('content', ''));
        $req->category = trim((string) Request::post('category', 'general'));
        return $req;
    }

    public function validate(): ?string
    {
        if (mb_strlen($this->title) < 5 || mb_strlen($this->title) > 200) {
            return 'Tiêu đề bài viết phải từ 5 đến 200 ký tự.';
        }
        if (mb_strlen($this->content) < 10) {
            return 'Nội dung bài viết phải có ít nhất 10 ký tự.';
        }
        return null;
    }
}
