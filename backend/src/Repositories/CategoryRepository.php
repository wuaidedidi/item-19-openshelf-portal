<?php
declare(strict_types=1);

namespace App\Repositories;

final class CategoryRepository extends BaseRepository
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
            $where = '(c.name LIKE :keyword OR c.slug LIKE :keyword OR c.description LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }

        $total = (int) $this->value('SELECT COUNT(*) FROM resource_categories c WHERE ' . $where, $params);
        $items = $this->all(
            'SELECT c.*, (SELECT COUNT(*) FROM resources r WHERE r.category_id = c.id) AS resource_count FROM resource_categories c WHERE ' . $where . ' ORDER BY c.sort_order ASC, c.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items' => $items,
            'pagination' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total],
        ];
    }

    public function options(bool $enabledOnly = true): array
    {
        $sql = 'SELECT id, name, slug, description, sort_order, status FROM resource_categories';
        if ($enabledOnly) {
            $sql .= " WHERE status = 'enabled'";
        }
        return $this->all($sql . ' ORDER BY sort_order ASC, id DESC');
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM resource_categories WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO resource_categories (name, slug, description, sort_order, status, created_by) VALUES (:name, :slug, :description, :sort_order, :status, :created_by)',
            $data
        );
    }

    public function update(int $id, array $data): int
    {
        $data['id'] = $id;
        return $this->execute(
            'UPDATE resource_categories SET name = :name, slug = :slug, description = :description, sort_order = :sort_order, status = :status WHERE id = :id',
            $data
        );
    }

    public function delete(int $id): int
    {
        return $this->execute('DELETE FROM resource_categories WHERE id = :id', ['id' => $id]);
    }

    public function resourceCount(int $id): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM resources WHERE category_id = :id', ['id' => $id]);
    }
}

