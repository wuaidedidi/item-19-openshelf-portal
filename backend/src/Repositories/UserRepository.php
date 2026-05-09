<?php
declare(strict_types=1);

namespace App\Repositories;

final class UserRepository extends BaseRepository
{
    public function findById(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->one('SELECT * FROM users WHERE username = :username LIMIT 1', ['username' => $username]);
    }

    public function list(array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['keyword'])) {
            $where[] = '(u.username LIKE :keyword OR u.display_name LIKE :keyword OR u.email LIKE :keyword OR u.phone LIKE :keyword)';
            $params['keyword'] = '%' . $filters['keyword'] . '%';
        }

        if (!empty($filters['role'])) {
            $where[] = 'u.role = :role';
            $params['role'] = $filters['role'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'u.status = :status';
            $params['status'] = $filters['status'];
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(5, min(50, (int) ($filters['pageSize'] ?? 10)));
        $offset = ($page - 1) * $pageSize;

        $total = (int) $this->value(
            'SELECT COUNT(*) FROM users u WHERE ' . implode(' AND ', $where),
            $params
        );

        $rows = $this->all(
            'SELECT u.* FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC, u.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items' => $rows,
            'pagination' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
            ],
        ];
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO users (username, password_hash, display_name, role, status, email, phone, avatar_color) VALUES (:username, :password_hash, :display_name, :role, :status, :email, :phone, :avatar_color)',
            $data
        );
    }

    public function update(int $id, array $data): int
    {
        $data['id'] = $id;
        return $this->execute(
            'UPDATE users SET display_name = :display_name, role = :role, status = :status, email = :email, phone = :phone, avatar_color = :avatar_color, password_hash = COALESCE(:password_hash, password_hash) WHERE id = :id',
            $data
        );
    }

    public function updatePassword(int $id, string $passwordHash): int
    {
        return $this->execute(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
            ['id' => $id, 'password_hash' => $passwordHash]
        );
    }

    public function delete(int $id): int
    {
        return $this->execute('DELETE FROM users WHERE id = :id', ['id' => $id]);
    }

    public function countAuthoredResources(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM resources WHERE author_id = :id', ['id' => $userId]);
    }

    public function countReviewLogs(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM review_logs WHERE reviewer_id = :id', ['id' => $userId]);
    }

    public function countDownloadLogs(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM download_logs WHERE user_id = :id', ['id' => $userId]);
    }

    public function countFavorites(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM favorites WHERE user_id = :id', ['id' => $userId]);
    }

    public function countLikes(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM resource_likes WHERE user_id = :id', ['id' => $userId]);
    }

    public function countAnnouncementsCreated(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM announcements WHERE created_by = :id', ['id' => $userId]);
    }

    public function countCategoryManagement(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM resource_categories WHERE created_by = :id', ['id' => $userId]);
    }
}

