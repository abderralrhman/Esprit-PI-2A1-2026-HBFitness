<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Blog/CategoryTagRepository.php';
require_once __DIR__ . '/BlogAuthAdapter.php';
require_once __DIR__ . '/../../Models/Blog/BlogContentService.php';

/**
 * Controllers/Blog/CategoryTagController.php
 * MVC Controller for Blog Categories (1:N) and Tags (M:N).
 * Handles authorization, CSRF, and validation; delegates all SQL to CategoryTagRepository.
 */
class CategoryTagController
{
    private CategoryTagRepository $repo;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null, ?CategoryTagRepository $repo = null)
    {
        $this->auth = $auth ?? new BlogAuthAdapter();
        $this->repo = $repo ?? new CategoryTagRepository();
    }

    /** @return Category[] */
    public function getAllCategories(bool $publicOnly = true): array
    {
        return $this->repo->findAllCategories($publicOnly);
    }

    public function getCategoryById(int $id): ?Category
    {
        return $this->repo->findCategoryById($id);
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
        if ($this->repo->categoryExists($name, $slug)) {
            return ['A category with that name already exists.'];
        }

        $ok = $this->repo->insertCategory($name, $slug, $desc !== '' ? mb_substr($desc, 0, 255) : null, $color);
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
        if ($this->repo->categoryExists($name, $slug, $id)) {
            return ['Another category already uses that name.'];
        }

        $ok = $this->repo->updateCategory($id, $name, $slug, $desc !== '' ? mb_substr($desc, 0, 255) : null, $color);
        return $ok ? [] : ['Failed to update category.'];
    }

    public function deleteCategory(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can delete categories.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        return $this->repo->deleteCategory($id) ? [] : ['Category not found.'];
    }

    /** @return Tag[] */
    public function getAllTags(bool $publicOnly = true): array
    {
        return $this->repo->findAllTags($publicOnly);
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
        if ($this->repo->tagExists($name, $slug)) {
            return ['A tag with that name already exists.'];
        }

        return $this->repo->insertTag($name, $slug) ? [] : ['Failed to create tag.'];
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
        if ($this->repo->tagExists($name, $slug, $id)) {
            return ['Another tag already uses that name.'];
        }

        return $this->repo->updateTag($id, $name, $slug) ? [] : ['Failed to update tag.'];
    }

    public function deleteTag(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can delete tags.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        return $this->repo->deleteTag($id) ? [] : ['Tag not found.'];
    }

    /** @param int[] $tagIds */
    public function syncArticleTags(int $articleId, array $tagIds): void
    {
        $this->repo->syncArticleTags($articleId, $tagIds);
    }

    /**
     * @param int[] $articleIds
     * @return array<int, array<int, array{id:int,name:string,slug:string}>>
     */
    public function getTagsForArticles(array $articleIds): array
    {
        return $this->repo->findTagsForArticles($articleIds);
    }
}
