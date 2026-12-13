<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/Category.php';
require_once __DIR__ . '/Tag.php';

/**
 * Models/Blog/CategoryTagRepository.php
 * Data access layer for Blog Categories (1:N) and Tags (M:N via article_tags).
 */
final class CategoryTagRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    /** @return Category[] */
    public function findAllCategories(bool $publicOnly = true): array
    {
        $cond = $publicOnly
            ? "a.status = 'published' AND a.deleted_at IS NULL AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())"
            : "a.deleted_at IS NULL";

        $sql = "
            SELECT c.id, c.name, c.slug, c.description, c.color, c.created_at,
                   COUNT(a.id) AS articles_count
            FROM blog_categories c
            LEFT JOIN articles a ON a.category_id = c.id AND {$cond}
            GROUP BY c.id, c.name, c.slug, c.description, c.color, c.created_at
            ORDER BY c.name ASC
        ";
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(static fn(array $r): Category => Category::fromArray($r), $rows);
    }

    public function findCategoryById(int $id): ?Category
    {
        if ($id <= 0) return null;
        $stmt = $this->db->prepare('SELECT * FROM blog_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Category::fromArray($row) : null;
    }

    public function categoryExists(string $name, string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT id FROM blog_categories WHERE (LOWER(name) = LOWER(:name) OR slug = :slug) AND id <> :id LIMIT 1');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM blog_categories WHERE LOWER(name) = LOWER(:name) OR slug = :slug LIMIT 1');
            $stmt->execute(['name' => $name, 'slug' => $slug]);
        }
        return (bool)$stmt->fetch();
    }

    public function insertCategory(string $name, string $slug, ?string $description, string $color): bool
    {
        $stmt = $this->db->prepare('
            INSERT INTO blog_categories (name, slug, description, color)
            VALUES (:name, :slug, :description, :color)
        ');
        return $stmt->execute([
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
            'color'       => $color,
        ]);
    }

    public function updateCategory(int $id, string $name, string $slug, ?string $description, string $color): bool
    {
        $stmt = $this->db->prepare('
            UPDATE blog_categories
            SET name = :name, slug = :slug, description = :description, color = :color
            WHERE id = :id
        ');
        return $stmt->execute([
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
            'color'       => $color,
            'id'          => $id,
        ]);
    }

    public function deleteCategory(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM blog_categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @return Tag[] */
    public function findAllTags(bool $publicOnly = true): array
    {
        $cond = $publicOnly
            ? "a.status = 'published' AND a.deleted_at IS NULL AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())"
            : "a.deleted_at IS NULL";

        $sql = "
            SELECT t.id, t.name, t.slug, t.created_at,
                   COUNT(a.id) AS articles_count
            FROM blog_tags t
            LEFT JOIN article_tags atg ON atg.tag_id = t.id
            LEFT JOIN articles a ON a.id = atg.article_id AND {$cond}
            GROUP BY t.id, t.name, t.slug, t.created_at
            ORDER BY t.name ASC
        ";
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(static fn(array $r): Tag => Tag::fromArray($r), $rows);
    }

    public function tagExists(string $name, string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT id FROM blog_tags WHERE (LOWER(name) = LOWER(:name) OR slug = :slug) AND id <> :id LIMIT 1');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM blog_tags WHERE LOWER(name) = LOWER(:name) OR slug = :slug LIMIT 1');
            $stmt->execute(['name' => $name, 'slug' => $slug]);
        }
        return (bool)$stmt->fetch();
    }

    public function insertTag(string $name, string $slug): bool
    {
        $stmt = $this->db->prepare('INSERT INTO blog_tags (name, slug) VALUES (:name, :slug)');
        return $stmt->execute(['name' => $name, 'slug' => $slug]);
    }

    public function updateTag(int $id, string $name, string $slug): bool
    {
        $stmt = $this->db->prepare('UPDATE blog_tags SET name = :name, slug = :slug WHERE id = :id');
        return $stmt->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
    }

    public function deleteTag(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM blog_tags WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @param int[] $tagIds */
    public function syncArticleTags(int $articleId, array $tagIds): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn(int $v): bool => $v > 0)));
        $del = $this->db->prepare('DELETE FROM article_tags WHERE article_id = :aid');
        $del->execute(['aid' => $articleId]);

        if (empty($cleanIds)) return;

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $validStmt = $this->db->prepare("SELECT id FROM blog_tags WHERE id IN ({$placeholders})");
        $validStmt->execute($cleanIds);
        $validIds = array_map('intval', $validStmt->fetchAll(PDO::FETCH_COLUMN));

        $ins = $this->db->prepare('INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (:aid, :tid)');
        foreach ($validIds as $tid) {
            $ins->execute(['aid' => $articleId, 'tid' => $tid]);
        }
    }

    /**
     * @param int[] $articleIds
     * @return array<int, array<int, array{id:int,name:string,slug:string}>>
     */
    public function findTagsForArticles(array $articleIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $articleIds), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) return [];

        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT atg.article_id, t.id, t.name, t.slug
            FROM article_tags atg
            INNER JOIN blog_tags t ON t.id = atg.tag_id
            WHERE atg.article_id IN ({$ph})
            ORDER BY t.name ASC
        ");
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int)$row['article_id']][] = [
                'id'   => (int)$row['id'],
                'name' => (string)$row['name'],
                'slug' => (string)$row['slug'],
            ];
        }
        return $map;
    }
}
