<?php
declare(strict_types=1);

namespace App\Repositories;

final class TagRepository extends BaseRepository
{
    public function list(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(5, min(50, (int) ($filters['pageSize'] ?? 10)));
        $offset = ($page - 1) * $pageSize;
        $keyword = trim((string) ($filters['keyword'] ?? ''));

        $where = '1 = 1';
        $params = [];
        if ($keyword !== '') {
            $where = '(t.name LIKE :keyword OR t.slug LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }

        $total = (int) $this->value('SELECT COUNT(*) FROM tags t WHERE ' . $where, $params);
        $items = $this->all(
            'SELECT t.*, (SELECT COUNT(*) FROM resource_tag_map m WHERE m.tag_id = t.id) AS resource_count FROM tags t WHERE ' . $where . ' ORDER BY t.usage_count DESC, t.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function options(bool $enabledOnly = true): array
    {
        $sql = 'SELECT id, name, slug, color, usage_count, status FROM tags';
        if ($enabledOnly) {
            $sql .= " WHERE status = 'enabled'";
        }
        return $this->all($sql . ' ORDER BY usage_count DESC, id DESC');
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM tags WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO tags (name, slug, color, status, created_by) VALUES (:name, :slug, :color, :status, :created_by)',
            $data
        );
    }

    public function update(int $id, array $data): int
    {
        $data['id'] = $id;
        return $this->execute(
            'UPDATE tags SET name = :name, slug = :slug, color = :color, status = :status WHERE id = :id',
            $data
        );
    }

    public function delete(int $id): int
    {
        return $this->execute('DELETE FROM tags WHERE id = :id', ['id' => $id]);
    }

    public function resourceCount(int $id): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM resource_tag_map WHERE tag_id = :id', ['id' => $id]);
    }
}

