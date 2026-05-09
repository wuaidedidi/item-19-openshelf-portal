<?php
declare(strict_types=1);

namespace App\Support;

use App\Repositories\UserRepository;

final class Auth
{
    public static function user(): ?array
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return null;
        }

        $user = (new UserRepository())->findById((int) $userId);
        if (!$user || $user['status'] !== 'enabled') {
            unset($_SESSION['user_id']);
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            throw new AppException('登录已过期，请重新登录', 401, 401);
        }
        return $user;
    }

    public static function requireAnyRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['role'], $roles, true)) {
            throw new AppException('暂无权限访问该功能', 403, 403);
        }
        return $user;
    }

    public static function canEditResource(array $resource, array $user): bool
    {
        return $user['role'] === 'admin'
            || ($user['role'] === 'editor' && (int) $resource['author_id'] === (int) $user['id']);
    }

    public static function canViewResource(array $resource, array $user): bool
    {
        if ($resource['review_status'] === 'approved') {
            return true;
        }
        if (in_array($user['role'], ['admin', 'reviewer'], true)) {
            return true;
        }
        return $user['role'] === 'editor' && (int) $resource['author_id'] === (int) $user['id'];
    }
}

