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
        $this->repo = $repo ?? new EngagementRepository();
    }

    public function toggleLike(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        return $this->repo->toggleLike($articleId, $currentUser);
    }

    public function toggleBookmark(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        return $this->repo->toggleBookmark($articleId, $currentUser);
    }

    public function recordView(int $articleId, ?array $currentUser): bool
    {
        $sessionKey = 'viewed_article_' . $articleId . '_' . date('Y-m-d');
        if (!empty($_SESSION[$sessionKey])) {
            return false;
        }

        $userId = $currentUser ? (int)$currentUser['id'] : null;
        $rawFingerprint = $userId !== null
            ? ('u:' . $userId)
            : ('s:' . session_id() . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));

        $recorded = $this->repo->recordView($articleId, $currentUser, $rawFingerprint);
        if ($recorded) {
            $_SESSION[$sessionKey] = true;
        }
        return $recorded;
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
