<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Models/Blog/Article.php';
require_once __DIR__ . '/../../Controllers/Blog/BlogAuthAdapter.php';

/**
 * Models/Blog/EngagementRepository.php
 * Data access layer for Article Engagement, Trending, and Recommendations.
 * Handles Article Engagement (Likes, Bookmarks, Deduplicated Views, Saved Articles,
 * Trending Articles) and Transparent Explainable Recommendations (native PHP + SQL).
 */
class EngagementRepository
{
    private PDO $db;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null, ?PDO $db = null)
    {
        $this->db   = $db ?? Database::getConnexion();
        $this->auth = $auth ?? new BlogAuthAdapter();
    }

    public function isPubliclyEngageable(int $articleId): bool
    {
        if ($articleId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            SELECT 1 FROM articles
            WHERE id = :id
              AND status = 'published'
              AND deleted_at IS NULL
              AND (scheduled_at IS NULL OR scheduled_at <= NOW())
            LIMIT 1
        ");
        $stmt->execute(['id' => $articleId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Toggles like for the authenticated user on a publicly visible article.
     * Enforces uniqueness via composite PK (article_id, user_id).
     * @return array{ok:bool,liked?:bool,count?:int,error?:string}
     */
    public function toggleLike(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        if (!$this->isPubliclyEngageable($articleId)) {
            return ['ok' => false, 'error' => 'This article is not available for likes.'];
        }

        $userId = (int)$currentUser['id'];
        $check  = $this->db->prepare('SELECT 1 FROM article_likes WHERE article_id = :aid AND user_id = :uid LIMIT 1');
        $check->execute(['aid' => $articleId, 'uid' => $userId]);

        if ($check->fetchColumn()) {
            $del = $this->db->prepare('DELETE FROM article_likes WHERE article_id = :aid AND user_id = :uid');
            $del->execute(['aid' => $articleId, 'uid' => $userId]);
            $liked = false;
        } else {
            $ins = $this->db->prepare('INSERT IGNORE INTO article_likes (article_id, user_id) VALUES (:aid, :uid)');
            $ins->execute(['aid' => $articleId, 'uid' => $userId]);
            $liked = true;
        }

        $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM article_likes WHERE article_id = :aid');
        $cntStmt->execute(['aid' => $articleId]);
        return ['ok' => true, 'liked' => $liked, 'count' => (int)$cntStmt->fetchColumn()];
    }

    /**
     * Toggles bookmark for the authenticated user on a publicly visible article.
     * @return array{ok:bool,bookmarked?:bool,count?:int,error?:string}
     */
    public function toggleBookmark(int $articleId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        if (!$this->isPubliclyEngageable($articleId)) {
            return ['ok' => false, 'error' => 'This article is not available for bookmarking.'];
        }

        $userId = (int)$currentUser['id'];
        $check  = $this->db->prepare('SELECT 1 FROM article_bookmarks WHERE article_id = :aid AND user_id = :uid LIMIT 1');
        $check->execute(['aid' => $articleId, 'uid' => $userId]);

        if ($check->fetchColumn()) {
            $del = $this->db->prepare('DELETE FROM article_bookmarks WHERE article_id = :aid AND user_id = :uid');
            $del->execute(['aid' => $articleId, 'uid' => $userId]);
            $bookmarked = false;
        } else {
            $ins = $this->db->prepare('INSERT IGNORE INTO article_bookmarks (article_id, user_id) VALUES (:aid, :uid)');
            $ins->execute(['aid' => $articleId, 'uid' => $userId]);
            $bookmarked = true;
        }

        $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM article_bookmarks WHERE article_id = :aid');
        $cntStmt->execute(['aid' => $articleId]);
        return ['ok' => true, 'bookmarked' => $bookmarked, 'count' => (int)$cntStmt->fetchColumn()];
    }

    /**
     * Deduplicated article view tracking (1 counted view per visitor/session per article per day).
     * Never called on drafts or authorized previews.
     */
    public function recordView(int $articleId, ?array $currentUser): bool
    {
        if (!$this->isPubliclyEngageable($articleId)) {
            return false;
        }

        // Fast session-level deduplication
        $sessionKey = 'viewed_article_' . $articleId . '_' . date('Y-m-d');
        if (!empty($_SESSION[$sessionKey])) {
            return false;
        }

        $userId = $currentUser ? (int)$currentUser['id'] : null;
        $rawFingerprint = $userId !== null
            ? ('u:' . $userId)
            : ('s:' . session_id() . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $viewerHash = hash('sha256', $rawFingerprint);
        $today      = date('Y-m-d');

        try {
            $stmt = $this->db->prepare('
                INSERT IGNORE INTO article_views (article_id, user_id, viewer_hash, viewed_date)
                VALUES (:aid, :uid, :vhash, :vdate)
            ');
            $stmt->execute([
                'aid'   => $articleId,
                'uid'   => $userId,
                'vhash' => $viewerHash,
                'vdate' => $today,
            ]);
            $_SESSION[$sessionKey] = true;

            if ($stmt->rowCount() > 0) {
                $upd = $this->db->prepare('UPDATE articles SET views_count = views_count + 1 WHERE id = :aid');
                $upd->execute(['aid' => $articleId]);
                return true;
            }
        } catch (PDOException $e) {
            error_log('[EngagementController::recordView] ' . $e->getMessage());
        }
        return false;
    }

    /**
     * Returns all publicly visible articles bookmarked by the signed-in user.
     * @return Article[]
     */
    public function getSavedArticles(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $sql = "
            SELECT a.*,
                   u.full_name AS author_name,
                   COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name,
                   bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab2 WHERE ab2.article_id = a.id) AS bookmarks_count,
                   EXISTS(SELECT 1 FROM article_likes al2 WHERE al2.article_id = a.id AND al2.user_id = :uid1) AS is_liked,
                   1 AS is_bookmarked
            FROM article_bookmarks ab
            INNER JOIN articles a ON a.id = ab.article_id
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE ab.user_id = :uid2
              AND a.status = 'published'
              AND a.deleted_at IS NULL
              AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
            ORDER BY ab.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
        return array_map(static fn(array $r): Article => Article::fromArray($r), $stmt->fetchAll());
    }

    /**
     * Returns accurate counts of publicly visible liked & saved articles for a user's Profile summary.
     * Reuses centralized public visibility rules (excludes drafts, unpublished scheduled, soft-deleted).
     * @return array{liked_count:int, saved_count:int}
     */
    public function getUserActivityCounts(int $userId): array
    {
        if ($userId <= 0) {
            return ['liked_count' => 0, 'saved_count' => 0];
        }
        $pubWhere = ArticleController::publicVisibilityWhere('a');

        $likedStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT al.article_id)
            FROM article_likes al
            INNER JOIN articles a ON a.id = al.article_id
            WHERE al.user_id = :uid AND {$pubWhere}
        ");
        $likedStmt->execute(['uid' => $userId]);

        $savedStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT ab.article_id)
            FROM article_bookmarks ab
            INNER JOIN articles a ON a.id = ab.article_id
            WHERE ab.user_id = :uid AND {$pubWhere}
        ");
        $savedStmt->execute(['uid' => $userId]);

        return [
            'liked_count' => (int)$likedStmt->fetchColumn(),
            'saved_count' => (int)$savedStmt->fetchColumn(),
        ];
    }

    /**
     * Returns publicly visible articles liked by the authenticated user along with the date liked.
     * @return array<int, array{article:Article, acted_at:string}>
     */
    public function getLikedArticlesWithDates(int $userId, int $limit = 12): array
    {
        if ($userId <= 0) {
            return [];
        }
        $limit    = max(1, min(50, $limit));
        $pubWhere = ArticleController::publicVisibilityWhere('a');

        $sql = "
            SELECT a.*,
                   al.created_at AS acted_at,
                   u.full_name AS author_name,
                   COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name,
                   bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al2 WHERE al2.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab2 WHERE ab2.article_id = a.id) AS bookmarks_count,
                   1 AS is_liked,
                   EXISTS(SELECT 1 FROM article_bookmarks ab3 WHERE ab3.article_id = a.id AND ab3.user_id = :uid1) AS is_bookmarked
            FROM article_likes al
            INNER JOIN articles a ON a.id = al.article_id
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE al.user_id = :uid2 AND {$pubWhere}
            ORDER BY al.created_at DESC, a.id DESC
            LIMIT {$limit}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
        $rows = $stmt->fetchAll();
        return array_map(static fn(array $r): array => [
            'article'  => Article::fromArray($r),
            'acted_at' => (string)($r['acted_at'] ?? ''),
        ], $rows);
    }

    /**
     * Returns publicly visible articles bookmarked by the authenticated user along with the date saved.
     * @return array<int, array{article:Article, acted_at:string}>
     */
    public function getSavedArticlesWithDates(int $userId, int $limit = 12): array
    {
        if ($userId <= 0) {
            return [];
        }
        $limit    = max(1, min(50, $limit));
        $pubWhere = ArticleController::publicVisibilityWhere('a');

        $sql = "
            SELECT a.*,
                   ab.created_at AS acted_at,
                   u.full_name AS author_name,
                   COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name,
                   bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al2 WHERE al2.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab2 WHERE ab2.article_id = a.id) AS bookmarks_count,
                   EXISTS(SELECT 1 FROM article_likes al3 WHERE al3.article_id = a.id AND al3.user_id = :uid1) AS is_liked,
                   1 AS is_bookmarked
            FROM article_bookmarks ab
            INNER JOIN articles a ON a.id = ab.article_id
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE ab.user_id = :uid2 AND {$pubWhere}
            ORDER BY ab.created_at DESC, a.id DESC
            LIMIT {$limit}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
        $rows = $stmt->fetchAll();
        return array_map(static fn(array $r): array => [
            'article'  => Article::fromArray($r),
            'acted_at' => (string)($r['acted_at'] ?? ''),
        ], $rows);
    }

    /**
     * Trending articles ranked by composite engagement score: (likes * 3) + (comments * 2) + views.
     * @return Article[]
     */
    public function getTrendingArticles(int $limit = 4, ?int $currentUserId = null): array
    {
        $limit = max(1, min(12, $limit));
        $uid   = $currentUserId ?? 0;

        $sql = "
            SELECT a.*,
                   u.full_name AS author_name,
                   COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name,
                   bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   EXISTS(SELECT 1 FROM article_likes al2 WHERE al2.article_id = a.id AND al2.user_id = :uid1) AS is_liked,
                   EXISTS(SELECT 1 FROM article_bookmarks ab2 WHERE ab2.article_id = a.id AND ab2.user_id = :uid2) AS is_bookmarked,
                   ((SELECT COUNT(*) FROM article_likes al3 WHERE al3.article_id = a.id) * 3
                    + (SELECT COUNT(*) FROM comments c2 WHERE c2.article_id = a.id AND c2.moderation_status = 'visible' AND c2.deleted_at IS NULL) * 2
                    + a.views_count) AS trend_score
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE a.status = 'published'
              AND a.deleted_at IS NULL
              AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
            ORDER BY trend_score DESC, a.published_at DESC
            LIMIT {$limit}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid1' => $uid, 'uid2' => $uid]);
        return array_map(static fn(array $r): Article => Article::fromArray($r), $stmt->fetchAll());
    }

    /**
     * Explainable Personalized Recommendations (Feature 05 — pure PHP + SQL, zero external AI):
     * Scoring formula per candidate published article:
     *   +6 if category matches user's liked/bookmarked/viewed categories
     *   +4 per overlapping tag with user's liked/bookmarked/viewed articles
     *   +2 if published within the last 14 days (recency boost)
     *   +min(5, likes*1 + views*0.1) popularity tie-breaker
     * Excludes articles already liked/bookmarked by the user; falls back to Popular (new user)
     * or Recent (guest).
     * @return Article[]
     */
    public function getRecommendedArticles(?array $currentUser, int $limit = 3): array
    {
        $limit = max(1, min(8, $limit));
        $uid   = $currentUser ? (int)$currentUser['id'] : 0;

        // Guest fallback -> recent published articles
        if ($uid <= 0) {
            $rows = $this->db->query("
                SELECT a.*, u.full_name AS author_name, COALESCE(r.name, 'user') AS author_role,
                       bc.name AS category_name, bc.color AS category_color,
                       (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                       (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                       (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count
                FROM articles a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN roles r ON r.id = u.role_id
                LEFT JOIN blog_categories bc ON bc.id = a.category_id
                WHERE a.status = 'published' AND a.deleted_at IS NULL
                  AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
                ORDER BY a.published_at DESC, a.id DESC
                LIMIT {$limit}
            ")->fetchAll();
            return array_map(static function (array $r): Article {
                $art = Article::fromArray($r);
                $art->setRecommendationReason('Recent publication');
                return $art;
            }, $rows);
        }

        // Gather user's positive interaction article IDs (likes + bookmarks + reading history)
        $sigStmt = $this->db->prepare("
            SELECT DISTINCT article_id FROM (
                SELECT article_id FROM article_likes WHERE user_id = :u1
                UNION
                SELECT article_id FROM article_bookmarks WHERE user_id = :u2
                UNION
                SELECT article_id FROM article_views WHERE user_id = :u3
            ) AS signals
        ");
        $sigStmt->execute(['u1' => $uid, 'u2' => $uid, 'u3' => $uid]);
        $interactedIds = array_map('intval', $sigStmt->fetchAll(PDO::FETCH_COLUMN));

        // New user with zero history -> Popular fallback
        if (empty($interactedIds)) {
            $trending = $this->getTrendingArticles($limit, $uid);
            foreach ($trending as $t) {
                $t->setRecommendationReason('Popular with HB FITNESS readers');
            }
            return $trending;
        }

        $ph = implode(',', array_fill(0, count($interactedIds), '?'));
        $catStmt = $this->db->prepare("SELECT DISTINCT category_id FROM articles WHERE id IN ({$ph}) AND category_id IS NOT NULL");
        $catStmt->execute($interactedIds);
        $favCatIds = array_flip(array_map('intval', $catStmt->fetchAll(PDO::FETCH_COLUMN)));

        $tagStmt = $this->db->prepare("SELECT DISTINCT tag_id FROM article_tags WHERE article_id IN ({$ph})");
        $tagStmt->execute($interactedIds);
        $favTagIds = array_flip(array_map('intval', $tagStmt->fetchAll(PDO::FETCH_COLUMN)));

        // Fetch candidate public articles not yet liked/bookmarked by user
        $candStmt = $this->db->prepare("
            SELECT a.*, u.full_name AS author_name, COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name, bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   0 AS is_liked,
                   0 AS is_bookmarked
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE a.status = 'published'
              AND a.deleted_at IS NULL
              AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
              AND a.id NOT IN (SELECT article_id FROM article_likes WHERE user_id = :u1)
              AND a.id NOT IN (SELECT article_id FROM article_bookmarks WHERE user_id = :u2)
            ORDER BY a.published_at DESC
            LIMIT 40
        ");
        $candStmt->execute(['u1' => $uid, 'u2' => $uid]);
        $candidates = $candStmt->fetchAll();

        if (empty($candidates)) {
            $trending = $this->getTrendingArticles($limit, $uid);
            foreach ($trending as $t) {
                $t->setRecommendationReason('Popular with HB FITNESS readers');
            }
            return $trending;
        }

        // Batch-fetch candidate tags
        $candIds = array_map(static fn(array $r): int => (int)$r['id'], $candidates);
        $cph     = implode(',', array_fill(0, count($candIds), '?'));
        $ctStmt  = $this->db->prepare("SELECT article_id, tag_id FROM article_tags WHERE article_id IN ({$cph})");
        $ctStmt->execute($candIds);
        $candTags = [];
        foreach ($ctStmt->fetchAll() as $row) {
            $candTags[(int)$row['article_id']][] = (int)$row['tag_id'];
        }

        $scored = [];
        $now    = time();
        foreach ($candidates as $row) {
            $art     = Article::fromArray($row);
            $score   = 0.0;
            $reasons = [];

            if ($art->getCategoryId() !== null && isset($favCatIds[$art->getCategoryId()])) {
                $score += 6.0;
                $reasons[] = 'Matches your interest in ' . ($art->getCategoryName() ?? 'this category');
            }

            $sharedTags = 0;
            foreach ($candTags[$art->getId()] ?? [] as $tid) {
                if (isset($favTagIds[$tid])) {
                    $sharedTags++;
                }
            }
            if ($sharedTags > 0) {
                $score += 4.0 * $sharedTags;
                $reasons[] = $sharedTags . ' related topic tag' . ($sharedTags > 1 ? 's' : '');
            }

            $ageDays = max(0, ($now - strtotime($art->getPublishedAt() ?: 'now')) / 86400);
            if ($ageDays <= 14) {
                $score += 2.0;
            }
            $score += min(5.0, $art->getLikesCount() + ($art->getViewsCount() * 0.1));

            $art->setRecommendationReason(!empty($reasons) ? implode(' · ', $reasons) : 'Popular in HB FITNESS');
            $scored[] = ['score' => $score, 'article' => $art];
        }

        usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_map(static fn(array $s): Article => $s['article'], array_slice($scored, 0, $limit));
    }

    /**
     * Related Articles for articleDetails.php (same category, shared tags, or same author).
     * @return Article[]
     */
    public function getRelatedArticles(Article $article, int $limit = 3): array
    {
        $limit = max(1, min(6, $limit));
        $aid   = $article->getId();
        $catId = $article->getCategoryId() ?? 0;

        $sql = "
            SELECT a.*, u.full_name AS author_name, COALESCE(r.name, 'user') AS author_role,
                   bc.name AS category_name, bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   ((CASE WHEN a.category_id = :cat_id AND :cat_id2 > 0 THEN 6 ELSE 0 END)
                    + (SELECT COUNT(*) * 4 FROM article_tags t1 INNER JOIN article_tags t2 ON t1.tag_id = t2.tag_id WHERE t1.article_id = a.id AND t2.article_id = :aid1)
                    + (CASE WHEN a.author_id = :auth_id THEN 2 ELSE 0 END)) AS rel_score
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE a.id <> :aid2
              AND a.status = 'published'
              AND a.deleted_at IS NULL
              AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
            ORDER BY rel_score DESC, a.published_at DESC
            LIMIT {$limit}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cat_id'  => $catId,
            'cat_id2' => $catId,
            'aid1'    => $aid,
            'auth_id' => $article->getAuthorId(),
            'aid2'    => $aid,
        ]);
        return array_map(static fn(array $r): Article => Article::fromArray($r), $stmt->fetchAll());
    }
}
