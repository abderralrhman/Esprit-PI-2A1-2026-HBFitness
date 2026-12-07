<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Models/Blog/Category.php';
require_once __DIR__ . '/../../Models/Blog/Tag.php';
require_once __DIR__ . '/BlogAuthAdapter.php';
require_once __DIR__ . '/BlogContentService.php';

/**
 * Controllers/Blog/CategoryTagController.php
 * Relational taxonomy controller for Blog Categories (1:N) and Tags (M:N via article_tags).
 */
class CategoryTagController
{
    private PDO $db;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth ?? new BlogAuthAdapter();
    }

    // =========================================================================
    // CATEGORIES
    // =========================================================================

    /**
     * @param bool $publicOnly When true, counts only published, non-deleted, currently available articles.
     * @return Category[]
     */
    public function getAllCategories(bool $publicOnly = true): array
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

    public function getCategoryById(int $id): ?Category
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM blog_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Category::fromArray($row) : null;
    }

    public function createCategory(array $post, array $currentUser): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can manage categories.'];
        }
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $name  = trim((string)($post['name'] ?? ''));
        $desc  = trim((string)($post['description'] ?? ''));
        $color = trim((string)($post['color'] ?? '#E8405E'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#E8405E';
        }

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return ['Category name must be between 2 and 80 characters.'];
        }

        $slug = BlogContentService::slugify($name, 95);
        $dup  = $this->db->prepare('SELECT id FROM blog_categories WHERE LOWER(name) = LOWER(:name) OR slug = :slug LIMIT 1');
        $dup->execute(['name' => $name, 'slug' => $slug]);
        if ($dup->fetch()) {
            return ['A category with that name already exists.'];
        }

        $stmt = $this->db->prepare('
            INSERT INTO blog_categories (name, slug, description, color)
            VALUES (:name, :slug, :description, :color)
        ');
        $ok = $stmt->execute([
            'name'        => $name,
            'slug'        => $slug,
            'description' => $desc !== '' ? mb_substr($desc, 0, 255) : null,
            'color'       => $color,
        ]);
        return $ok ? [] : ['Failed to create category.'];
    }

    public function updateCategory(int $id, array $post, array $currentUser): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can manage categories.'];
        }
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $name  = trim((string)($post['name'] ?? ''));
        $desc  = trim((string)($post['description'] ?? ''));
        $color = trim((string)($post['color'] ?? '#E8405E'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#E8405E';
        }
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return ['Category name must be between 2 and 80 characters.'];
        }

        $slug = BlogContentService::slugify($name, 95);
        $dup  = $this->db->prepare('SELECT id FROM blog_categories WHERE (LOWER(name) = LOWER(:name) OR slug = :slug) AND id <> :id LIMIT 1');
        $dup->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
        if ($dup->fetch()) {
            return ['Another category already uses that name.'];
        }

        $stmt = $this->db->prepare('
            UPDATE blog_categories
            SET name = :name, slug = :slug, description = :description, color = :color
            WHERE id = :id
        ');
        $ok = $stmt->execute([
            'name'        => $name,
            'slug'        => $slug,
            'description' => $desc !== '' ? mb_substr($desc, 0, 255) : null,
            'color'       => $color,
            'id'          => $id,
        ]);
        return $ok ? [] : ['Failed to update category.'];
    }

    /**
     * Deletes a category safely: FK `ON DELETE SET NULL` keeps all articles intact (uncategorized).
     */
    public function deleteCategory(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can delete categories.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        $stmt = $this->db->prepare('DELETE FROM blog_categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0 ? [] : ['Category not found.'];
    }

    // =========================================================================
    // TAGS (M:N via article_tags)
    // =========================================================================

    /**
     * @return Tag[]
     */
    public function getAllTags(bool $publicOnly = true): array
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

    public function createTag(array $post, array $currentUser): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can manage tags.'];
        }
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $name = trim((string)($post['name'] ?? ''));
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            return ['Tag name must be between 2 and 60 characters.'];
        }

        $slug = BlogContentService::slugify($name, 75);
        $dup  = $this->db->prepare('SELECT id FROM blog_tags WHERE LOWER(name) = LOWER(:name) OR slug = :slug LIMIT 1');
        $dup->execute(['name' => $name, 'slug' => $slug]);
        if ($dup->fetch()) {
            return ['A tag with that name already exists.'];
        }

        $stmt = $this->db->prepare('INSERT INTO blog_tags (name, slug) VALUES (:name, :slug)');
        $ok   = $stmt->execute(['name' => $name, 'slug' => $slug]);
        return $ok ? [] : ['Failed to create tag.'];
    }

    public function updateTag(int $id, array $post, array $currentUser): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can manage tags.'];
        }
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $name = trim((string)($post['name'] ?? ''));
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            return ['Tag name must be between 2 and 60 characters.'];
        }

        $slug = BlogContentService::slugify($name, 75);
        $dup  = $this->db->prepare('SELECT id FROM blog_tags WHERE (LOWER(name) = LOWER(:name) OR slug = :slug) AND id <> :id LIMIT 1');
        $dup->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
        if ($dup->fetch()) {
            return ['Another tag already uses that name.'];
        }

        $stmt = $this->db->prepare('UPDATE blog_tags SET name = :name, slug = :slug WHERE id = :id');
        $ok   = $stmt->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
        return $ok ? [] : ['Failed to update tag.'];
    }

    public function deleteTag(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can delete tags.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        $stmt = $this->db->prepare('DELETE FROM blog_tags WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0 ? [] : ['Tag not found.'];
    }

    /**
     * Synchronizes M:N article_tags rows safely inside the caller's transaction (or standalone).
     * @param int[] $tagIds
     */
    public function syncArticleTags(int $articleId, array $tagIds): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn(int $v): bool => $v > 0)));
        $del = $this->db->prepare('DELETE FROM article_tags WHERE article_id = :aid');
        $del->execute(['aid' => $articleId]);

        if (empty($cleanIds)) {
            return;
        }

        // Validate that selected tag IDs actually exist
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
     * Fetches tags for a batch of article IDs in one SQL JOIN query (avoids N+1).
     * @param int[] $articleIds
     * @return array<int, array<int, array{id:int,name:string,slug:string}>>
     */
    public function getTagsForArticles(array $articleIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $articleIds), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) {
            return [];
        }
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
