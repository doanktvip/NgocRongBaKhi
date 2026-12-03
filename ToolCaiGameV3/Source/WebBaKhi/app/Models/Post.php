<?php

namespace App\Models;

use App\Repositories\PostRepository;

class Post
{
    public const CATEGORIES = PostRepository::CATEGORIES;

    public static function categoryLabel(int $category): string
    {
        return self::CATEGORIES[$category] ?? 'Khác';
    }

    public static function paginatePublished(
        int $page,
        int $perPage = 10,
        ?int $category = null,
        string $keyword = '',
        string $sort = 'latest'
    ): array {
        return PostRepository::paginatePublished($page, $perPage, $category, $keyword, $sort);
    }

    public static function findPublishedById(int $id): ?array
    {
        return PostRepository::findPublishedById($id);
    }

    public static function hasLiked(int $postId, int $accountId): bool
    {
        return PostRepository::hasLiked($postId, $accountId);
    }

    public static function toggleLike(int $postId, int $accountId): array
    {
        return PostRepository::toggleLike($postId, $accountId);
    }

    public static function togglePin(int $id): bool
    {
        return PostRepository::togglePin($id);
    }

    public static function softDelete(int $id): bool
    {
        return PostRepository::softDelete($id);
    }

    public static function countComments(int $postId): int
    {
        return PostRepository::countComments($postId);
    }

    public static function paginateRootComments(int $postId, int $limit = 10, int $offset = 0): array
    {
        return PostRepository::paginateRootComments($postId, $limit, $offset);
    }

    public static function getComments(int $postId): array
    {
        return PostRepository::getComments($postId);
    }

    public static function findValidParentComment(int $commentId, int $postId): ?array
    {
        return PostRepository::findValidParentComment($commentId, $postId);
    }

    public static function deleteCommentWithReplies(int $commentId, int $actorId, bool $isAdmin): ?int
    {
        return PostRepository::deleteCommentWithReplies($commentId, $actorId, $isAdmin);
    }

    public static function countTodayByAccount(int $accountId): int
    {
        return PostRepository::countTodayByAccount($accountId);
    }

    public static function create(
        int $accountId,
        ?int $playerId,
        string $title,
        string $content,
        int $category,
        int $pinned = 0,
        int $status = 0
    ): int {
        return PostRepository::create($accountId, $playerId, $title, $content, $category, $pinned, $status);
    }

    public static function createComment(
        int $postId,
        int $accountId,
        ?int $playerId,
        string $content,
        int $parentId = 0
    ): int {
        return PostRepository::createComment($postId, $accountId, $playerId, $content, $parentId);
    }
}
