<?php
declare(strict_types=1);

namespace App\Repositories;

final class AnnouncementRepository extends BaseRepository
{
    public function list(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(5, min(50, (int) ($filters['pageSize'] ?? 10)));
        $offset = ($page - 1) * $pageSize;
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));

        $where = '1 = 1';
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (a.title LIKE :keyword OR a.summary LIKE :keyword OR a.content LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        if ($status !== '') {
            $where .= ' AND a.status = :status';
            $params['status'] = $status;
        }

        $total = (int) $this->value('SELECT COUNT(*) FROM announcements a WHERE ' . $where, $params);
        $items = $this->all(
            'SELECT a.*, u.display_name AS creator_name FROM announcements a LEFT JOIN users u ON u.id = a.created_by WHERE ' . $where . ' ORDER BY a.is_pinned DESC, a.published_at DESC, a.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function publishedList(int $limit = 10): array
    {
        return $this->all(
            "SELECT a.*, u.display_name AS creator_name FROM announcements a LEFT JOIN users u ON u.id = a.created_by WHERE a.status = 'published' ORDER BY a.is_pinned DESC, a.published_at DESC, a.id DESC LIMIT " . (int) $limit
        );
    }

    public function activeOne(): ?array
    {
        return $this->one(
            "SELECT a.*, u.display_name AS creator_name FROM announcements a LEFT JOIN users u ON u.id = a.created_by WHERE a.status = 'published' ORDER BY a.is_pinned DESC, a.published_at DESC, a.id DESC LIMIT 1"
        );
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM announcements WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO announcements (title, summary, content, status, is_pinned, created_by, published_at) VALUES (:title, :summary, :content, :status, :is_pinned, :created_by, :published_at)',
            $data
        );
    }

    public function update(int $id, array $data): int
    {
        $data['id'] = $id;
        return $this->execute(
            'UPDATE announcements SET title = :title, summary = :summary, content = :content, status = :status, is_pinned = :is_pinned, published_at = :published_at WHERE id = :id',
            $data
        );
    }

    public function delete(int $id): int
    {
        return $this->execute('DELETE FROM announcements WHERE id = :id', ['id' => $id]);
    }
}

