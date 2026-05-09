<?php
declare(strict_types=1);

namespace App\Repositories;

final class ResourceRepository extends BaseRepository
{
    private array $statusList = ['draft', 'pending', 'approved', 'rejected'];

    public function list(array $filters, array $user): array
    {
        [$where, $params] = $this->resourceWhere($filters, $user);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(6, min(36, (int) ($filters['pageSize'] ?? 12)));
        $offset = ($page - 1) * $pageSize;
        $sort = (string) ($filters['sort'] ?? 'hot');
        $orderBy = match ($sort) {
            'newest' => 'r.created_at DESC, r.id DESC',
            'downloads' => 'r.download_count DESC, r.id DESC',
            'favorites' => 'r.favorite_count DESC, r.id DESC',
            default => '(r.download_count * 3 + r.favorite_count * 2 + r.like_count + FLOOR(r.visit_count / 5)) DESC, r.id DESC',
        };

        $total = (int) $this->value(
            'SELECT COUNT(DISTINCT r.id) FROM resources r JOIN resource_categories c ON c.id = r.category_id WHERE ' . implode(' AND ', $where),
            $params
        );

        $items = $this->all(
            'SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.display_name AS author_name
             FROM resources r
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $orderBy . '
             LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );
        $items = $this->attachTags($items);
        $items = $this->attachEngagement($items, (int) $user['id']);

        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function find(int $id, int $viewerId): ?array
    {
        $item = $this->one(
            'SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.display_name AS author_name
             FROM resources r
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE r.id = :id LIMIT 1',
            ['id' => $id]
        );
        if ($item === null) {
            return null;
        }

        $item = $this->attachTags([$item])[0];
        $item = $this->attachEngagement([$item], $viewerId)[0];
        $item['recent_downloads'] = $this->all(
            'SELECT dl.id, dl.downloaded_at, u.display_name AS user_name
             FROM download_logs dl
             JOIN users u ON u.id = dl.user_id
             WHERE dl.resource_id = :id
             ORDER BY dl.downloaded_at DESC
             LIMIT 8',
            ['id' => $id]
        );
        $item['review_logs'] = $this->all(
            'SELECT rl.*, u.display_name AS reviewer_name
             FROM review_logs rl
             LEFT JOIN users u ON u.id = rl.reviewer_id
             WHERE rl.resource_id = :id
             ORDER BY rl.created_at DESC',
            ['id' => $id]
        );
        return $item;
    }

    public function create(array $data, array $tagIds): int
    {
        $this->pdo->beginTransaction();
        try {
            $id = $this->insert(
                'INSERT INTO resources
                (category_id, author_id, title, slug, summary, description, cover_style, file_name, file_path, file_size, file_type, review_status, is_featured)
                VALUES
                (:category_id, :author_id, :title, :slug, :summary, :description, :cover_style, :file_name, :file_path, :file_size, :file_type, :review_status, :is_featured)',
                $data
            );
            $this->syncTags($id, $tagIds);
            $this->pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data, array $tagIds): int
    {
        $data['id'] = $id;
        $this->pdo->beginTransaction();
        try {
            $affected = $this->execute(
                'UPDATE resources SET
                    category_id = :category_id,
                    title = :title,
                    slug = :slug,
                    summary = :summary,
                    description = :description,
                    cover_style = :cover_style,
                    file_name = COALESCE(:file_name, file_name),
                    file_path = COALESCE(:file_path, file_path),
                    file_size = COALESCE(:file_size, file_size),
                    file_type = COALESCE(:file_type, file_type),
                    is_featured = :is_featured,
                    review_status = :review_status,
                    rejection_reason = NULL
                 WHERE id = :id',
                $data
            );
            $this->syncTags($id, $tagIds);
            $this->pdo->commit();
            return $affected;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): int
    {
        return $this->execute('DELETE FROM resources WHERE id = :id', ['id' => $id]);
    }

    public function associationCounts(int $id): array
    {
        return [
            'tags' => (int) $this->value('SELECT COUNT(*) FROM resource_tag_map WHERE resource_id = :id', ['id' => $id]),
            'downloads' => (int) $this->value('SELECT COUNT(*) FROM download_logs WHERE resource_id = :id', ['id' => $id]),
            'favorites' => (int) $this->value('SELECT COUNT(*) FROM favorites WHERE resource_id = :id', ['id' => $id]),
            'likes' => (int) $this->value('SELECT COUNT(*) FROM resource_likes WHERE resource_id = :id', ['id' => $id]),
            'reviews' => (int) $this->value('SELECT COUNT(*) FROM review_logs WHERE resource_id = :id', ['id' => $id]),
            'visits' => (int) $this->value('SELECT COUNT(*) FROM visit_stats WHERE resource_id = :id', ['id' => $id]),
        ];
    }

    public function submitForReview(int $id): int
    {
        return $this->execute(
            "UPDATE resources SET review_status = 'pending', submitted_at = NOW(), rejection_reason = NULL WHERE id = :id",
            ['id' => $id]
        );
    }

    public function pending(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(5, min(30, (int) ($filters['pageSize'] ?? 10)));
        $offset = ($page - 1) * $pageSize;
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $params = [];
        $where = ["r.review_status = 'pending'"];
        if ($keyword !== '') {
            $where[] = '(r.title LIKE :keyword OR r.summary LIKE :keyword OR c.name LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }

        $total = (int) $this->value(
            'SELECT COUNT(*) FROM resources r JOIN resource_categories c ON c.id = r.category_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $items = $this->all(
            'SELECT r.*, c.name AS category_name, u.display_name AS author_name
             FROM resources r
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.submitted_at ASC, r.id ASC
             LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );
        return [
            'items' => $this->attachTags($items),
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function review(int $id, int $reviewerId, string $action, ?string $comment): int
    {
        $approved = $action === 'approved';
        $this->pdo->beginTransaction();
        try {
            $affected = $this->execute(
                'UPDATE resources SET review_status = :status, reviewer_id = :reviewer_id, approved_at = :approved_at, published_at = :published_at, rejection_reason = :rejection_reason WHERE id = :id',
                [
                    'id' => $id,
                    'status' => $action,
                    'reviewer_id' => $reviewerId,
                    'approved_at' => $approved ? date('Y-m-d H:i:s') : null,
                    'published_at' => $approved ? date('Y-m-d H:i:s') : null,
                    'rejection_reason' => $approved ? null : $comment,
                ]
            );
            $this->execute(
                'INSERT INTO review_logs (resource_id, reviewer_id, action, comment) VALUES (:resource_id, :reviewer_id, :action, :comment)',
                ['resource_id' => $id, 'reviewer_id' => $reviewerId, 'action' => $action, 'comment' => $comment]
            );
            $this->pdo->commit();
            return $affected;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function toggleFavorite(int $resourceId, int $userId): array
    {
        $existing = $this->one(
            'SELECT id FROM favorites WHERE resource_id = :resource_id AND user_id = :user_id LIMIT 1',
            ['resource_id' => $resourceId, 'user_id' => $userId]
        );
        $this->pdo->beginTransaction();
        try {
            if ($existing) {
                $this->execute('DELETE FROM favorites WHERE id = :id', ['id' => $existing['id']]);
                $this->execute('UPDATE resources SET favorite_count = GREATEST(favorite_count - 1, 0) WHERE id = :id', ['id' => $resourceId]);
                $favorited = false;
            } else {
                $this->execute(
                    'INSERT INTO favorites (resource_id, user_id) VALUES (:resource_id, :user_id)',
                    ['resource_id' => $resourceId, 'user_id' => $userId]
                );
                $this->execute('UPDATE resources SET favorite_count = favorite_count + 1 WHERE id = :id', ['id' => $resourceId]);
                $favorited = true;
            }
            $count = (int) $this->value('SELECT favorite_count FROM resources WHERE id = :id', ['id' => $resourceId]);
            $this->pdo->commit();
            return ['favorited' => $favorited, 'favorite_count' => $count];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function toggleLike(int $resourceId, int $userId): array
    {
        $existing = $this->one(
            'SELECT id FROM resource_likes WHERE resource_id = :resource_id AND user_id = :user_id LIMIT 1',
            ['resource_id' => $resourceId, 'user_id' => $userId]
        );
        $this->pdo->beginTransaction();
        try {
            if ($existing) {
                $this->execute('DELETE FROM resource_likes WHERE id = :id', ['id' => $existing['id']]);
                $this->execute('UPDATE resources SET like_count = GREATEST(like_count - 1, 0) WHERE id = :id', ['id' => $resourceId]);
                $liked = false;
            } else {
                $this->execute(
                    'INSERT INTO resource_likes (resource_id, user_id) VALUES (:resource_id, :user_id)',
                    ['resource_id' => $resourceId, 'user_id' => $userId]
                );
                $this->execute('UPDATE resources SET like_count = like_count + 1 WHERE id = :id', ['id' => $resourceId]);
                $liked = true;
            }
            $count = (int) $this->value('SELECT like_count FROM resources WHERE id = :id', ['id' => $resourceId]);
            $this->pdo->commit();
            return ['liked' => $liked, 'like_count' => $count];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function recordDownload(int $resourceId, int $userId, string $ipAddress, string $userAgent): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->execute(
                'INSERT INTO download_logs (resource_id, user_id, ip_address, user_agent) VALUES (:resource_id, :user_id, :ip_address, :user_agent)',
                [
                    'resource_id' => $resourceId,
                    'user_id' => $userId,
                    'ip_address' => mb_substr($ipAddress, 0, 64, 'UTF-8'),
                    'user_agent' => mb_substr($userAgent, 0, 255, 'UTF-8'),
                ]
            );
            $this->execute('UPDATE resources SET download_count = download_count + 1 WHERE id = :id', ['id' => $resourceId]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function recordVisit(int $resourceId): void
    {
        $this->execute('UPDATE resources SET visit_count = visit_count + 1 WHERE id = :id', ['id' => $resourceId]);
        $this->execute(
            'INSERT INTO visit_stats (resource_id, stat_date, visit_count) VALUES (:resource_id, CURDATE(), 1)
             ON DUPLICATE KEY UPDATE visit_count = visit_count + 1',
            ['resource_id' => $resourceId]
        );
    }

    public function downloadLogs(array $filters, array $user): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($user['role'] === 'visitor') {
            $where[] = 'dl.user_id = :viewer_id';
            $params['viewer_id'] = $user['id'];
        } elseif ($user['role'] === 'editor') {
            $where[] = '(r.author_id = :viewer_id OR dl.user_id = :viewer_id)';
            $params['viewer_id'] = $user['id'];
        }
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $where[] = '(r.title LIKE :keyword OR u.display_name LIKE :keyword OR c.name LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(5, min(50, (int) ($filters['pageSize'] ?? 10)));
        $offset = ($page - 1) * $pageSize;
        $total = (int) $this->value(
            'SELECT COUNT(*) FROM download_logs dl JOIN resources r ON r.id = dl.resource_id JOIN users u ON u.id = dl.user_id JOIN resource_categories c ON c.id = r.category_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $items = $this->all(
            'SELECT dl.*, r.title AS resource_title, r.file_name, c.name AS category_name, u.display_name AS user_name
             FROM download_logs dl
             JOIN resources r ON r.id = dl.resource_id
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = dl.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY dl.downloaded_at DESC, dl.id DESC
             LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );
        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function favorites(int $userId, array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(6, min(36, (int) ($filters['pageSize'] ?? 12)));
        $offset = ($page - 1) * $pageSize;
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $where = ['f.user_id = :user_id'];
        $params = ['user_id' => $userId];
        if ($keyword !== '') {
            $where[] = '(r.title LIKE :keyword OR r.summary LIKE :keyword OR c.name LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }

        $total = (int) $this->value(
            'SELECT COUNT(*) FROM favorites f JOIN resources r ON r.id = f.resource_id JOIN resource_categories c ON c.id = r.category_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $items = $this->all(
            'SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.display_name AS author_name, f.created_at AS favorited_at
             FROM favorites f
             JOIN resources r ON r.id = f.resource_id
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY f.created_at DESC
             LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );
        $items = $this->attachTags($items);
        $items = $this->attachEngagement($items, $userId);

        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function topResources(int $limit = 5, int $viewerId = 0): array
    {
        $items = $this->all(
            "SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.display_name AS author_name
             FROM resources r
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE r.review_status = 'approved' AND c.status = 'enabled'
             ORDER BY (r.download_count * 3 + r.favorite_count * 2 + r.like_count + FLOOR(r.visit_count / 5)) DESC, r.published_at DESC
             LIMIT " . (int) $limit
        );
        $items = $this->attachTags($items);
        return $viewerId > 0 ? $this->attachEngagement($items, $viewerId) : $items;
    }

    public function latestApproved(int $limit = 5, int $viewerId = 0): array
    {
        $items = $this->all(
            "SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.display_name AS author_name
             FROM resources r
             JOIN resource_categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.author_id
             WHERE r.review_status = 'approved' AND c.status = 'enabled'
             ORDER BY r.published_at DESC, r.id DESC
             LIMIT " . (int) $limit
        );
        $items = $this->attachTags($items);
        return $viewerId > 0 ? $this->attachEngagement($items, $viewerId) : $items;
    }

    private function resourceWhere(array $filters, array $user): array
    {
        $where = ['1 = 1'];
        $params = [];
        $role = (string) $user['role'];
        $userId = (int) $user['id'];

        if ($role === 'visitor') {
            $where[] = "r.review_status = 'approved'";
            $where[] = "c.status = 'enabled'";
        } elseif ($role === 'editor') {
            if (($filters['scope'] ?? '') === 'mine') {
                $where[] = 'r.author_id = :author_id';
                $params['author_id'] = $userId;
            } else {
                $where[] = "(r.review_status = 'approved' OR r.author_id = :author_id)";
                $params['author_id'] = $userId;
            }
        } else {
            $status = trim((string) ($filters['status'] ?? ''));
            if ($status !== '' && in_array($status, $this->statusList, true)) {
                $where[] = 'r.review_status = :status';
                $params['status'] = $status;
            }
        }

        if ($role !== 'visitor' && $role !== 'editor') {
            $scope = trim((string) ($filters['scope'] ?? ''));
            if ($scope === 'mine') {
                $where[] = 'r.author_id = :author_scope_id';
                $params['author_scope_id'] = $userId;
            }
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $where[] = '(r.title LIKE :keyword OR r.summary LIKE :keyword OR r.description LIKE :keyword OR c.name LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }

        if (!empty($filters['categoryId'])) {
            $where[] = 'r.category_id = :category_id';
            $params['category_id'] = (int) $filters['categoryId'];
        }

        if (!empty($filters['tagId'])) {
            $where[] = 'EXISTS (SELECT 1 FROM resource_tag_map tm WHERE tm.resource_id = r.id AND tm.tag_id = :tag_id)';
            $params['tag_id'] = (int) $filters['tagId'];
        }

        return [$where, $params];
    }

    private function attachTags(array $items): array
    {
        if ($items === []) {
            return [];
        }
        $ids = array_values(array_map(static fn (array $item): int => (int) $item['id'], $items));
        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $key = 'id' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        $tags = $this->all(
            'SELECT m.resource_id, t.id, t.name, t.slug, t.color
             FROM resource_tag_map m
             JOIN tags t ON t.id = m.tag_id
             WHERE m.resource_id IN (' . implode(',', $placeholders) . ')
             ORDER BY t.usage_count DESC, t.name ASC',
            $params
        );
        $grouped = [];
        foreach ($tags as $tag) {
            $grouped[(int) $tag['resource_id']][] = [
                'id' => (int) $tag['id'],
                'name' => $tag['name'],
                'slug' => $tag['slug'],
                'color' => $tag['color'],
            ];
        }
        foreach ($items as &$item) {
            $resourceId = (int) $item['id'];
            $item['tags'] = $grouped[$resourceId] ?? [];
        }
        unset($item);
        return $items;
    }

    private function attachEngagement(array $items, int $userId): array
    {
        if ($items === [] || $userId <= 0) {
            foreach ($items as &$item) {
                $item['is_favorited'] = false;
                $item['is_liked'] = false;
            }
            unset($item);
            return $items;
        }
        $ids = array_values(array_map(static fn (array $item): int => (int) $item['id'], $items));
        $placeholders = [];
        $params = ['user_id' => $userId];
        foreach ($ids as $index => $id) {
            $key = 'id' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        $favoriteRows = $this->all(
            'SELECT resource_id FROM favorites WHERE user_id = :user_id AND resource_id IN (' . implode(',', $placeholders) . ')',
            $params
        );
        $likeRows = $this->all(
            'SELECT resource_id FROM resource_likes WHERE user_id = :user_id AND resource_id IN (' . implode(',', $placeholders) . ')',
            $params
        );
        $favorites = array_flip(array_map(static fn (array $row): int => (int) $row['resource_id'], $favoriteRows));
        $likes = array_flip(array_map(static fn (array $row): int => (int) $row['resource_id'], $likeRows));
        foreach ($items as &$item) {
            $resourceId = (int) $item['id'];
            $item['is_favorited'] = isset($favorites[$resourceId]);
            $item['is_liked'] = isset($likes[$resourceId]);
        }
        unset($item);
        return $items;
    }

    private function syncTags(int $resourceId, array $tagIds): void
    {
        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn (int $id): bool => $id > 0)));
        $this->execute('DELETE FROM resource_tag_map WHERE resource_id = :resource_id', ['resource_id' => $resourceId]);
        foreach ($tagIds as $tagId) {
            $this->execute(
                'INSERT INTO resource_tag_map (resource_id, tag_id) VALUES (:resource_id, :tag_id)',
                ['resource_id' => $resourceId, 'tag_id' => $tagId]
            );
        }
        $this->execute('UPDATE tags t SET usage_count = (SELECT COUNT(*) FROM resource_tag_map m WHERE m.tag_id = t.id)');
    }
}

