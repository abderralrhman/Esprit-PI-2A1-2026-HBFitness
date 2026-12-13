<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Blog/EngagementRepository.php';
require_once __DIR__ . '/BlogAuthAdapter.php';

/**
 * Controllers/Blog/EngagementController.php
 * MVC Controller for Article Engagement & Recommendations.
 * Delegates all SQL persistence and scoring queries to EngagementRepository.
 */
class EngagementController
{
    private EngagementRepository $repo;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null, ?EngagementRepository $repo = null)
    {
        $this->auth = $auth ?? new BlogAuthAdapter();
        $this->repo = $repo ?? new EngagementRepository($this->auth);
    }

    public function toggleLike(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        return $this->repo->toggleLike($articleId, $currentUser, $csrfToken);
    }

    public function toggleBookmark(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        return $this->repo->toggleBookmark($articleId, $currentUser, $csrfToken);
    }

    public function recordView(int $articleId, ?array $currentUser): bool
    {
        return $this->repo->recordView($articleId, $currentUser);
    }

    /** @return Article[] */
    public function getSavedArticles(int $userId): array
    {
        return $this->repo->getSavedArticles($userId);
    }

    public function getUserActivityCounts(int $userId): array
    {
        return $this->repo->getUserActivityCounts($userId);
    }

    public function getLikedArticlesWithDates(int $userId, int $limit = 12): array
    {
        return $this->repo->getLikedArticlesWithDates($userId, $limit);
    }

    public function getSavedArticlesWithDates(int $userId, int $limit = 12): array
    {
        return $this->repo->getSavedArticlesWithDates($userId, $limit);
    }

    /** @return Article[] */
    public function getTrendingArticles(int $limit = 4, ?int $currentUserId = null): array
    {
        return $this->repo->getTrendingArticles($limit, $currentUserId);
    }

    public function getRecommendedArticles(?array $currentUser, int $limit = 3): array
    {
        return $this->repo->getRecommendedArticles($currentUser, $limit);
    }

    /** @return Article[] */
    public function getRelatedArticles(Article $article, int $limit = 3): array
    {
        return $this->repo->getRelatedArticles($article, $limit);
    }
}
