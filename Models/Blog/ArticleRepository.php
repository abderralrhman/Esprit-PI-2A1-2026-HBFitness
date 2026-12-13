<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Models/Blog/Article.php';
require_once __DIR__ . '/../../Controllers/Blog/BlogAuthAdapter.php';
require_once __DIR__ . '/../../Controllers/Blog/BlogContentService.php';
require_once __DIR__ . '/../../Controllers/Blog/CategoryTagController.php';

/**
 * Models/Blog/ArticleRepository.php
 * Data access layer for Blog Articles, Interactive Blocks, Analytics, and Exports.
 * Complete Article lifecycle, SQL JOINs, taxonomy, cover images, scheduled publishing,
 * featured articles, soft delete / recycle bin, interactive blocks, analytics, and exports.
 * Preserves all professor-approved baseline methods and role-based ownership rules.
 */
class ArticleRepository
{
    private PDO $db;
    private BlogAuthAdapter $auth;
    private CategoryTagController $taxonomy;
    private ?bool $usesNormalizedRolesTable = null;
    private static bool $scheduledChecked = false;

    public function __construct(?BlogAuthAdapter $auth = null)
    {
        $this->db       = Database::getConnexion();
        $this->auth     = $auth ?? new BlogAuthAdapter();
        $this->taxonomy = new CategoryTagController($this->auth);
        $this->publishDueScheduledArticles();
    }

    /**
     * Centralized public visibility SQL predicate (single source of truth).
     */
    public static function publicVisibilityWhere(string $alias = 'a'): string
    {
        return "({$alias}.status = 'published' AND {$alias}.deleted_at IS NULL AND ({$alias}.scheduled_at IS NULL OR {$alias}.scheduled_at <= NOW()))";
    }

    /**
     * Idempotent, XAMPP-compatible scheduled publishing processor (Feature 11).
     * Automatically transitions due scheduled articles to published without needing cron.
     */
    public function publishDueScheduledArticles(bool $force = false): int
    {
        if (self::$scheduledChecked && !$force) {
            return 0;
        }
        self::$scheduledChecked = true;

        try {
            $stmt = $this->db->prepare("
                UPDATE articles
                SET status = 'published',
                    published_at = COALESCE(scheduled_at, NOW()),
                    scheduled_at = NULL
                WHERE status = 'scheduled'
                  AND deleted_at IS NULL
                  AND scheduled_at IS NOT NULL
                  AND scheduled_at <= NOW()
            ");
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('[ArticleController::publishDueScheduledArticles] ' . $e->getMessage());
            return 0;
        }
    }

    private function usesNormalizedRoles(): bool
    {
        if ($this->usesNormalizedRolesTable === null) {
            try {
                $stmt = $this->db->query("SHOW COLUMNS FROM users LIKE 'role_id'");
                $this->usesNormalizedRolesTable = (bool)$stmt->fetch();
            } catch (PDOException) {
                $this->usesNormalizedRolesTable = false;
            }
        }
        return $this->usesNormalizedRolesTable;
    }

    private function buildSelectClause(int $currentUserId = 0): string
    {
        $roleSelect = $this->usesNormalizedRoles() ? "COALESCE(r.name, 'user')" : 'u.role';
        return "
            SELECT a.*,
                   u.full_name AS author_name,
                   {$roleSelect} AS author_role,
                   bc.name AS category_name,
                   bc.color AS category_color,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL) AS comments_count,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   EXISTS(SELECT 1 FROM article_likes al2 WHERE al2.article_id = a.id AND al2.user_id = {$currentUserId}) AS is_liked,
                   EXISTS(SELECT 1 FROM article_bookmarks ab2 WHERE ab2.article_id = a.id AND ab2.user_id = {$currentUserId}) AS is_bookmarked
            FROM articles a
            INNER JOIN users u ON a.author_id = u.id
            " . ($this->usesNormalizedRoles() ? 'LEFT JOIN roles r ON u.role_id = r.id' : '') . "
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
        ";
    }

    /**
     * Hydrates Article objects and attaches M:N tags in a single batch query.
     * @param array<int,array<string,mixed>> $rows
     * @return Article[]
     */
    private function hydrateArticles(array $rows): array
    {
        $articles = array_map(static fn(array $r): Article => Article::fromArray($r), $rows);
        if (empty($articles)) {
            return [];
        }
        $ids = array_map(static fn(Article $a): int => $a->getId(), $articles);
        $tagMap = $this->taxonomy->getTagsForArticles($ids);
        foreach ($articles as $art) {
            $art->setTags($tagMap[$art->getId()] ?? []);
        }
        return $articles;
    }

    // =========================================================================
    // READ: PUBLIC CATALOGUE, FEATURED, PAGINATED FILTERING, BACKOFFICE & TRASH
    // =========================================================================

    /**
     * Backwards-compatible public/filtered article list.
     * @return Article[]
     */
    public function getAllArticles(string $search = '', ?int $authorId = null, bool $includeNonPublic = false): array
    {
        $result = $this->queryArticles([
            'search'             => $search,
            'author_id'          => $authorId,
            'include_non_public' => $includeNonPublic,
            'per_page'           => 200,
            'page'               => 1,
        ]);
        return $result['items'];
    }

    /**
     * Full-featured query supporting search, category, tag, author, status, featured,
     * trash, sorting (newest, oldest, most_viewed, most_liked, most_discussed), and pagination.
     *
     * @return array{items:Article[], total:int, page:int, per_page:int, total_pages:int}
     */
    public function queryArticles(array $opts = []): array
    {
        $search           = trim((string)($opts['search'] ?? ''));
        $categoryId       = isset($opts['category_id']) && (int)$opts['category_id'] > 0 ? (int)$opts['category_id'] : null;
        $tagId            = isset($opts['tag_id']) && (int)$opts['tag_id'] > 0 ? (int)$opts['tag_id'] : null;
        $authorId         = isset($opts['author_id']) && (int)$opts['author_id'] > 0 ? (int)$opts['author_id'] : null;
        $status           = trim((string)($opts['status'] ?? ''));
        $featuredOnly     = !empty($opts['featured_only']);
        $onlyTrashed      = !empty($opts['only_trashed']);
        $includeNonPublic = !empty($opts['include_non_public']);
        $sort             = (string)($opts['sort'] ?? 'newest');
        $page             = max(1, (int)($opts['page'] ?? 1));
        $perPage          = max(1, min(200, (int)($opts['per_page'] ?? 9)));
        $currentUserId    = (int)($opts['current_user_id'] ?? 0);

        $where  = ['1 = 1'];
        $params = [];

        if ($onlyTrashed) {
            $where[] = 'a.deleted_at IS NOT NULL';
        } elseif ($includeNonPublic) {
            $where[] = 'a.deleted_at IS NULL';
            if (in_array($status, ['draft', 'scheduled', 'published'], true)) {
                $where[] = 'a.status = :status';
                $params['status'] = $status;
            }
        } else {
            $where[] = self::publicVisibilityWhere('a');
        }

        if ($featuredOnly) {
            $where[] = 'a.is_featured = 1';
        }
        if ($categoryId !== null) {
            $where[] = 'a.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($tagId !== null) {
            $where[] = 'EXISTS(SELECT 1 FROM article_tags atg WHERE atg.article_id = a.id AND atg.tag_id = :tag_id)';
            $params['tag_id'] = $tagId;
        }
        if ($authorId !== null) {
            $where[] = 'a.author_id = :author_id';
            $params['author_id'] = $authorId;
        }
        if ($search !== '') {
            $where[] = '(a.title LIKE :q_title OR a.content LIKE :q_content OR u.full_name LIKE :q_author)';
            $params['q_title']   = '%' . $search . '%';
            $params['q_content'] = '%' . $search . '%';
            $params['q_author']  = '%' . $search . '%';
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM articles a INNER JOIN users u ON a.author_id = u.id WHERE {$whereSql}";
        $cntStmt  = $this->db->prepare($countSql);
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $orderBy = match ($sort) {
            'recently_updated' => 'COALESCE(a.updated_at, a.published_at) DESC, a.id DESC',
            'oldest'           => 'a.published_at ASC, a.id ASC',
            'most_viewed'      => 'a.views_count DESC, a.published_at DESC',
            'most_liked'       => 'likes_count DESC, a.published_at DESC',
            'most_discussed'   => 'comments_count DESC, a.published_at DESC',
            'popular'          => '(likes_count * 3 + comments_count * 2 + a.views_count) DESC, a.published_at DESC',
            'deleted_recent'   => 'a.deleted_at DESC, a.id DESC',
            default            => 'a.published_at DESC, a.id DESC',
        };

        $sql = $this->buildSelectClause($currentUserId)
            . " WHERE {$whereSql} ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $this->hydrateArticles($stmt->fetchAll());

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Counts all non-deleted articles (published, draft, scheduled) authored by a specific Coach/Admin.
     */
    public function countAuthorArticles(int $authorId): int
    {
        if ($authorId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM articles WHERE author_id = :uid AND deleted_at IS NULL');
        $stmt->execute(['uid' => $authorId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Featured published articles with automatic fallback to recent published articles (Feature 01).
     * @return array{items:Article[], is_fallback:bool}
     */
    public function getFeaturedArticles(int $limit = 3, int $currentUserId = 0): array
    {
        $res = $this->queryArticles([
            'featured_only'   => true,
            'per_page'        => max(1, min(6, $limit)),
            'page'            => 1,
            'current_user_id' => $currentUserId,
        ]);
        if (!empty($res['items'])) {
            return ['items' => $res['items'], 'is_fallback' => false];
        }
        $fallback = $this->queryArticles([
            'per_page'        => max(1, min(6, $limit)),
            'page'            => 1,
            'current_user_id' => $currentUserId,
        ]);
        return ['items' => $fallback['items'], 'is_fallback' => true];
    }

    public function getArticleById(int $id, int $currentUserId = 0, bool $includeTrashed = false): ?Article
    {
        if ($id <= 0) {
            return null;
        }
        $trashCond = $includeTrashed ? '' : ' AND a.deleted_at IS NULL';
        $sql = $this->buildSelectClause($currentUserId) . " WHERE a.id = :id{$trashCond} LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $hydrated = $this->hydrateArticles([$row]);
        $article  = $hydrated[0];
        $article->setInteractiveBlocks($this->getInteractiveBlocks($article->getId()));
        return $article;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function getInteractiveBlocks(int $articleId): array
    {
        $stmt = $this->db->prepare('SELECT id, block_type, title, payload_json, sort_order FROM article_interactive_blocks WHERE article_id = :aid ORDER BY sort_order ASC, id ASC');
        $stmt->execute(['aid' => $articleId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $payload = json_decode((string)$row['payload_json'], true);
            $out[] = [
                'id'         => (int)$row['id'],
                'block_type' => (string)$row['block_type'],
                'title'      => (string)$row['title'],
                'payload'    => is_array($payload) ? $payload : [],
                'sort_order' => (int)$row['sort_order'],
            ];
        }
        return $out;
    }

    private function syncInteractiveBlocks(int $articleId, array $blocks): void
    {
        $this->db->prepare('DELETE FROM article_interactive_blocks WHERE article_id = :aid')->execute(['aid' => $articleId]);
        if (empty($blocks)) {
            return;
        }
        $ins = $this->db->prepare('
            INSERT INTO article_interactive_blocks (article_id, block_type, title, payload_json, sort_order)
            VALUES (:aid, :btype, :title, :payload, :sorder)
        ');
        foreach ($blocks as $b) {
            $ins->execute([
                'aid'     => $articleId,
                'btype'   => $b['block_type'],
                'title'   => $b['title'],
                'payload' => $b['payload_json'],
                'sorder'  => $b['sort_order'],
            ]);
        }
    }

    // =========================================================================
    // AUTHOR IDENTITY & COACH PERFORMANCE (Feature 15)
    // =========================================================================
    public function getAuthorSummary(int $authorId): ?array
    {
        if ($authorId <= 0) {
            return null;
        }
        $roleSelect = $this->usesNormalizedRoles() ? "COALESCE(r.name, 'user')" : 'u.role';
        $roleJoin   = $this->usesNormalizedRoles() ? 'LEFT JOIN roles r ON u.role_id = r.id' : '';
        $stmt = $this->db->prepare("
            SELECT u.id, u.full_name, u.created_at, {$roleSelect} AS role_name
            FROM users u
            {$roleJoin}
            WHERE u.id = :id LIMIT 1
        ");
        $stmt->execute(['id' => $authorId]);
        $u = $stmt->fetch();
        if (!$u) {
            return null;
        }

        $statsStmt = $this->db->prepare("
            SELECT COUNT(*) AS published_count,
                   COALESCE(SUM(a.views_count), 0) AS total_views,
                   COALESCE(SUM((SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id)), 0) AS total_likes,
                   COALESCE(SUM((SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL)), 0) AS total_comments
            FROM articles a
            WHERE a.author_id = :id AND " . self::publicVisibilityWhere('a')
        );
        $statsStmt->execute(['id' => $authorId]);
        $st = $statsStmt->fetch() ?: [];

        return [
            'id'              => (int)$u['id'],
            'full_name'       => (string)$u['full_name'],
            'role'            => (string)$u['role_name'],
            'joined_at'       => (string)$u['created_at'],
            'is_verified'     => BlogContentService::isCoachVerified((int)$u['id']),
            'published_count' => (int)($st['published_count'] ?? 0),
            'total_views'     => (int)($st['total_views'] ?? 0),
            'total_likes'     => (int)($st['total_likes'] ?? 0),
            'total_comments'  => (int)($st['total_comments'] ?? 0),
        ];
    }

    public function getCoachOwnStats(int $coachId): array
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total_articles,
                   SUM(CASE WHEN a.status = 'published' THEN 1 ELSE 0 END) AS published_articles,
                   SUM(CASE WHEN a.status = 'draft' THEN 1 ELSE 0 END) AS draft_articles,
                   SUM(CASE WHEN a.status = 'scheduled' THEN 1 ELSE 0 END) AS scheduled_articles,
                   COALESCE(SUM(a.views_count), 0) AS total_views,
                   COALESCE(SUM((SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id)), 0) AS total_likes,
                   COALESCE(SUM((SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id)), 0) AS total_bookmarks,
                   COALESCE(SUM((SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.moderation_status = 'visible' AND c.deleted_at IS NULL)), 0) AS total_comments
            FROM articles a
            WHERE a.author_id = :uid AND a.deleted_at IS NULL
        ");
        $stmt->execute(['uid' => $coachId]);
        $r = $stmt->fetch() ?: [];
        return [
            'total_articles'     => (int)($r['total_articles'] ?? 0),
            'published_articles' => (int)($r['published_articles'] ?? 0),
            'draft_articles'     => (int)($r['draft_articles'] ?? 0),
            'scheduled_articles' => (int)($r['scheduled_articles'] ?? 0),
            'total_views'        => (int)($r['total_views'] ?? 0),
            'total_likes'        => (int)($r['total_likes'] ?? 0),
            'total_bookmarks'    => (int)($r['total_bookmarks'] ?? 0),
            'total_comments'     => (int)($r['total_comments'] ?? 0),
        ];
    }

    // =========================================================================
    // STATS & ADVANCED ANALYTICS (Feature 10 & Feature 13)
    // =========================================================================
    public function getStats(): array
    {
        $pubWhere = self::publicVisibilityWhere('a');
        $totalArticles = (int)$this->db->query("SELECT COUNT(*) FROM articles a WHERE {$pubWhere}")->fetchColumn();
        $totalComments = (int)$this->db->query("SELECT COUNT(*) FROM comments c INNER JOIN articles a ON a.id = c.article_id WHERE c.moderation_status = 'visible' AND c.deleted_at IS NULL AND {$pubWhere}")->fetchColumn();

        $coachArticles = (int)$this->db->query("
            SELECT COUNT(*) FROM articles a
            INNER JOIN users u ON a.author_id = u.id
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE {$pubWhere} AND COALESCE(r.name, 'user') = 'coach'
        ")->fetchColumn();

        $adminArticles = (int)$this->db->query("
            SELECT COUNT(*) FROM articles a
            INNER JOIN users u ON a.author_id = u.id
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE {$pubWhere} AND COALESCE(r.name, 'user') = 'admin'
        ")->fetchColumn();

        return [
            'total_articles' => $totalArticles,
            'total_comments' => $totalComments,
            'coach_articles' => $coachArticles,
            'admin_articles' => $adminArticles,
        ];
    }

    /**
     * Real SQL-driven Blog Analytics with optional date range filtering (Feature 10).
     * Avoids Cartesian count inflation by aggregating each 1:N relation in separate subqueries.
     */
    public function getAdvancedAnalytics(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $from = ($dateFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) ? $dateFrom : null;
        $to   = ($dateTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) ? $dateTo : null;

        $artDateWhere = 'a.deleted_at IS NULL';
        $params       = [];
        if ($from) { $artDateWhere .= ' AND DATE(a.published_at) >= :d_from'; $params['d_from'] = $from; }
        if ($to)   { $artDateWhere .= ' AND DATE(a.published_at) <= :d_to';   $params['d_to']   = $to; }

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total_articles,
                   SUM(CASE WHEN a.status = 'published' THEN 1 ELSE 0 END) AS published_articles,
                   SUM(CASE WHEN a.status = 'draft' THEN 1 ELSE 0 END) AS draft_articles,
                   SUM(CASE WHEN a.status = 'scheduled' THEN 1 ELSE 0 END) AS scheduled_articles,
                   SUM(CASE WHEN a.is_featured = 1 AND a.status = 'published' THEN 1 ELSE 0 END) AS featured_articles,
                   COALESCE(SUM(a.views_count), 0) AS total_views
            FROM articles a
            WHERE {$artDateWhere}
        ");
        $stmt->execute($params);
        $kpi = $stmt->fetch() ?: [];

        $trashedCount   = (int)$this->db->query('SELECT COUNT(*) FROM articles WHERE deleted_at IS NOT NULL')->fetchColumn();
        $totalLikes     = (int)$this->db->query('SELECT COUNT(*) FROM article_likes')->fetchColumn();
        $totalBookmarks = (int)$this->db->query('SELECT COUNT(*) FROM article_bookmarks')->fetchColumn();
        $totalComments  = (int)$this->db->query('SELECT COUNT(*) FROM comments WHERE deleted_at IS NULL')->fetchColumn();
        $openReports    = (int)$this->db->query("SELECT COUNT(*) FROM comment_reports WHERE status = 'open'")->fetchColumn();

        $topArticles = $this->db->query("
            SELECT a.id, a.title, a.views_count, u.full_name AS author_name,
                   COALESCE(bc.name, 'Uncategorized') AS category_name,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.deleted_at IS NULL) AS comments_count
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE a.deleted_at IS NULL AND a.status = 'published'
            ORDER BY (a.views_count + (SELECT COUNT(*) FROM article_likes al2 WHERE al2.article_id = a.id) * 3) DESC, a.id DESC
            LIMIT 6
        ")->fetchAll();

        $byCategory = $this->db->query("
            SELECT bc.name, bc.color, COUNT(a.id) AS cnt
            FROM blog_categories bc
            LEFT JOIN articles a ON a.category_id = bc.id AND a.deleted_at IS NULL AND a.status = 'published'
            GROUP BY bc.id, bc.name, bc.color
            ORDER BY cnt DESC, bc.name ASC
        ")->fetchAll();

        $viewsByDay = $this->db->query("
            SELECT viewed_date AS day_label, COUNT(*) AS cnt
            FROM article_views
            WHERE viewed_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
            GROUP BY viewed_date
            ORDER BY viewed_date ASC
        ")->fetchAll();

        $coachPerf = $this->db->query("
            SELECT u.id, u.full_name, COALESCE(r.name, 'user') AS role_name,
                   COUNT(a.id) AS articles_count,
                   COALESCE(SUM(a.views_count), 0) AS total_views,
                   COALESCE(SUM((SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id)), 0) AS total_likes,
                   COALESCE(SUM((SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.deleted_at IS NULL)), 0) AS total_comments
            FROM users u
            INNER JOIN articles a ON a.author_id = u.id AND a.deleted_at IS NULL
            LEFT JOIN roles r ON r.id = u.role_id
            GROUP BY u.id, u.full_name, r.name
            ORDER BY articles_count DESC, total_views DESC
            LIMIT 10
        ")->fetchAll();

        return [
            'kpi' => [
                'total_articles'     => (int)($kpi['total_articles'] ?? 0),
                'published_articles' => (int)($kpi['published_articles'] ?? 0),
                'draft_articles'     => (int)($kpi['draft_articles'] ?? 0),
                'scheduled_articles' => (int)($kpi['scheduled_articles'] ?? 0),
                'featured_articles'  => (int)($kpi['featured_articles'] ?? 0),
                'trashed_articles'   => $trashedCount,
                'total_views'        => (int)($kpi['total_views'] ?? 0),
                'total_likes'        => $totalLikes,
                'total_bookmarks'    => $totalBookmarks,
                'total_comments'     => $totalComments,
                'open_reports'       => $openReports,
            ],
            'top_articles'      => $topArticles,
            'by_category'       => $byCategory,
            'views_by_day'      => $viewsByDay,
            'author_performance'=> $coachPerf,
        ];
    }

    /**
     * Rows for Admin CSV / Printable report export (Feature 13).
     * Never exposes private user emails or password hashes.
     */
    public function getExportRows(?string $dateFrom = null, ?string $dateTo = null, ?int $authorId = null): array
    {
        $where  = ['a.deleted_at IS NULL'];
        $params = [];
        if ($dateFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'DATE(a.published_at) >= :d_from';
            $params['d_from'] = $dateFrom;
        }
        if ($dateTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'DATE(a.published_at) <= :d_to';
            $params['d_to'] = $dateTo;
        }
        if ($authorId !== null && $authorId > 0) {
            $where[] = 'a.author_id = :author_id';
            $params['author_id'] = $authorId;
        }

        $sql = "
            SELECT a.id, a.title, a.status, a.is_featured, a.published_at, a.reading_time_min, a.views_count,
                   u.full_name AS author_name, COALESCE(r.name, 'user') AS author_role,
                   COALESCE(bc.name, 'Uncategorized') AS category_name,
                   (SELECT COUNT(*) FROM article_likes al WHERE al.article_id = a.id) AS likes_count,
                   (SELECT COUNT(*) FROM article_bookmarks ab WHERE ab.article_id = a.id) AS bookmarks_count,
                   (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.deleted_at IS NULL) AS comments_count
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN blog_categories bc ON bc.id = a.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.published_at DESC, a.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // =========================================================================
    // OWNERSHIP & AUTHORIZATION
    // =========================================================================
    public static function canManageArticle(Article $article, ?array $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'admin') {
            return true;
        }
        return $user['role'] === 'coach' && $article->getAuthorId() === (int)$user['id'];
    }

    public static function canPreviewArticle(Article $article, ?array $user): bool
    {
        return self::canManageArticle($article, $user);
    }

    // =========================================================================
    // VALIDATION (Relaxed for Drafts, Strict for Published & Scheduled)
    // =========================================================================
    private function validateArticleInput(array $post, string $targetStatus): array
    {
        $title     = trim((string)($post['title'] ?? ''));
        $content   = trim((string)($post['content'] ?? ''));
        $recipeIn  = trim((string)($post['recipe_id'] ?? ''));
        $catIn     = trim((string)($post['category_id'] ?? ''));
        $schedIn   = trim((string)($post['scheduled_at'] ?? ''));

        $errors = [];
        if ($targetStatus === 'draft') {
            if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 200) {
                $errors[] = 'Draft title is required (3 to 200 characters).';
            }
            if (mb_strlen($content) > 15000) {
                $errors[] = 'Article content cannot exceed 15,000 characters.';
            }
        } else {
            if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 200) {
                $errors[] = 'Article title is required and must be between 5 and 200 characters.';
            } elseif (!preg_match('/[\p{L}]{2,}/u', $title)) {
                $errors[] = 'Article title must contain meaningful text.';
            }
            if ($content === '' || mb_strlen($content) < 20 || mb_strlen($content) > 15000) {
                $errors[] = 'Article content is required and must be between 20 and 15,000 characters.';
            } elseif (!preg_match('/[\p{L}]{5,}/u', $content)) {
                $errors[] = 'Article content must contain meaningful text.';
            }
        }

        if ($recipeIn !== '') {
            if (!ctype_digit($recipeIn) || (int)$recipeIn <= 0) {
                $errors[] = 'Optional Recipe ID must be a positive integer.';
            } else {
                $recStmt = $this->db->prepare('SELECT 1 FROM recipes WHERE id = :id LIMIT 1');
                $recStmt->execute(['id' => (int)$recipeIn]);
                if ($recStmt->fetchColumn() === false) {
                    $errors[] = 'Selected recipe does not exist.';
                }
            }
        }
        if ($catIn !== '' && (!ctype_digit($catIn) || (int)$catIn <= 0 || !$this->taxonomy->getCategoryById((int)$catIn))) {
            $errors[] = 'Selected category is invalid.';
        }
        if ($targetStatus === 'scheduled') {
            $ts = strtotime($schedIn);
            if ($schedIn === '' || $ts === false) {
                $errors[] = 'Please provide a valid future publication date and time.';
            } elseif ($ts <= time() + 30) {
                $errors[] = 'Scheduled publication date and time must be in the future.';
            }
        }

        return $errors;
    }

    private function generateUniqueSlug(string $title, ?int $excludeId = null): string
    {
        $base = BlogContentService::slugify($title, 180);
        $slug = $base;
        $i    = 2;
        while (true) {
            $sql = 'SELECT id FROM articles WHERE slug = :slug' . ($excludeId ? ' AND id <> :eid' : '') . ' LIMIT 1';
            $st  = $this->db->prepare($sql);
            $params = ['slug' => $slug];
            if ($excludeId) {
                $params['eid'] = $excludeId;
            }
            $st->execute($params);
            if (!$st->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    // =========================================================================
    // CREATE (Admin & Coach — supports Draft / Scheduled / Published + Cover + Tags + Blocks)
    // =========================================================================
    public function createArticle(array $post, array $currentUser, ?array $files = null, ?int &$createdId = null): array
    {
        if (!in_array($currentUser['role'], ['admin', 'coach'], true)) {
            return ['Access denied: only administrators and coaches can publish articles.'];
        }
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please refresh and try again.'];
        }

        $targetStatus = (string)($post['publish_action'] ?? $post['status'] ?? 'published');
        if (!in_array($targetStatus, ['draft', 'scheduled', 'published'], true)) {
            $targetStatus = 'published';
        }

        $errors = $this->validateArticleInput($post, $targetStatus);
        $upload = ['filename' => null, 'error' => null];
        if ($files && isset($files['cover_image'])) {
            $upload = BlogContentService::handleCoverUpload($files['cover_image']);
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            }
        }
        if (!empty($errors)) {
            if ($upload['filename'] !== null) {
                BlogContentService::deleteCoverFile($upload['filename']);
            }
            return $errors;
        }

        $title     = trim((string)$post['title']);
        $content   = trim((string)($post['content'] ?? ''));
        $format    = ($post['content_format'] ?? 'markdown') === 'plain' ? 'plain' : 'markdown';
        $recipeIn  = trim((string)($post['recipe_id'] ?? ''));
        $recipeId  = $recipeIn !== '' ? (int)$recipeIn : null;
        $catIn     = trim((string)($post['category_id'] ?? ''));
        $catId     = $catIn !== '' ? (int)$catIn : null;
        $coverAlt  = trim((string)($post['cover_alt'] ?? ''));
        $schedAt   = $targetStatus === 'scheduled' ? date('Y-m-d H:i:s', (int)strtotime((string)$post['scheduled_at'])) : null;
        $isFeat    = ($currentUser['role'] === 'admin' && $targetStatus === 'published' && !empty($post['is_featured'])) ? 1 : 0;
        $slug      = $this->generateUniqueSlug($title);
        $readMin   = BlogContentService::estimateReadingTime($content);
        $tagIds    = is_array($post['tag_ids'] ?? null) ? $post['tag_ids'] : [];
        $blocks    = BlogContentService::parseInteractiveBlocksFromPost($post);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                INSERT INTO articles
                    (title, slug, content, content_format, status, category_id, cover_image, cover_alt,
                     is_featured, scheduled_at, reading_time_min, author_id, recipe_id)
                VALUES
                    (:title, :slug, :content, :format, :status, :cat_id, :cover, :cover_alt,
                     :is_featured, :sched_at, :read_min, :author_id, :recipe_id)
            ');
            $stmt->execute([
                'title'       => $title,
                'slug'        => $slug,
                'content'     => $content,
                'format'      => $format,
                'status'      => $targetStatus,
                'cat_id'      => $catId,
                'cover'       => $upload['filename'],
                'cover_alt'   => $coverAlt !== '' ? mb_substr($coverAlt, 0, 255) : null,
                'is_featured' => $isFeat,
                'sched_at'    => $schedAt,
                'read_min'    => $readMin,
                'author_id'   => (int)$currentUser['id'],
                'recipe_id'   => $recipeId,
            ]);
            $newId = (int)$this->db->lastInsertId();
            $createdId = $newId;

            $this->taxonomy->syncArticleTags($newId, $tagIds);
            $this->syncInteractiveBlocks($newId, $blocks);
            $this->db->commit();
            return [];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($upload['filename'] !== null) {
                BlogContentService::deleteCoverFile($upload['filename']);
            }
            error_log('[ArticleController::createArticle] ' . $e->getMessage());
            return ['A database error occurred while saving the article.'];
        }
    }

    // =========================================================================
    // UPDATE (Admin: any | Coach: own ONLY)
    // =========================================================================
    public function updateArticle(int $id, array $post, array $currentUser, ?array $files = null): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $article = $this->getArticleById($id);
        if (!$article) {
            return ['Article not found.'];
        }
        if (!self::canManageArticle($article, $currentUser)) {
            return ['Access denied: you are not authorized to edit this article.'];
        }

        $targetStatus = (string)($post['publish_action'] ?? $post['status'] ?? $article->getStatus());
        if (!in_array($targetStatus, ['draft', 'scheduled', 'published'], true)) {
            $targetStatus = $article->getStatus();
        }

        $errors = $this->validateArticleInput($post, $targetStatus);
        $upload = ['filename' => null, 'error' => null];
        if ($files && isset($files['cover_image'])) {
            $upload = BlogContentService::handleCoverUpload($files['cover_image']);
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            }
        }
        if (!empty($errors)) {
            if ($upload['filename'] !== null) {
                BlogContentService::deleteCoverFile($upload['filename']);
            }
            return $errors;
        }

        $title       = trim((string)$post['title']);
        $content     = trim((string)($post['content'] ?? ''));
        $format      = ($post['content_format'] ?? $article->getContentFormat()) === 'markdown' ? 'markdown' : 'plain';
        $recipeIn    = trim((string)($post['recipe_id'] ?? ''));
        $recipeId    = $recipeIn !== '' ? (int)$recipeIn : null;
        $catIn       = trim((string)($post['category_id'] ?? ''));
        $catId       = $catIn !== '' ? (int)$catIn : null;
        $coverAlt    = trim((string)($post['cover_alt'] ?? ''));
        $schedAt     = $targetStatus === 'scheduled' ? date('Y-m-d H:i:s', (int)strtotime((string)$post['scheduled_at'])) : null;
        $removeCover = !empty($post['remove_cover']);
        $oldCover    = $article->getCoverImage();
        $finalCover  = $upload['filename'] ?? ($removeCover ? null : $oldCover);
        $isFeat      = $targetStatus === 'published'
            ? ($currentUser['role'] === 'admin' ? (!empty($post['is_featured']) ? 1 : 0) : ($article->isFeatured() ? 1 : 0))
            : 0; // Business rule: non-published articles cannot be featured
        $slug        = $article->getSlug() !== '' ? $article->getSlug() : $this->generateUniqueSlug($title, $id);
        $readMin     = BlogContentService::estimateReadingTime($content);
        $tagIds      = is_array($post['tag_ids'] ?? null) ? $post['tag_ids'] : [];
        $blocks      = BlogContentService::parseInteractiveBlocksFromPost($post);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                UPDATE articles
                SET title = :title,
                    slug = :slug,
                    content = :content,
                    content_format = :format,
                    status = :status,
                    category_id = :cat_id,
                    cover_image = :cover,
                    cover_alt = :cover_alt,
                    is_featured = :is_featured,
                    scheduled_at = :sched_at,
                    reading_time_min = :read_min,
                    recipe_id = :recipe_id
                WHERE id = :id
            ');
            $stmt->execute([
                'title'       => $title,
                'slug'        => $slug,
                'content'     => $content,
                'format'      => $format,
                'status'      => $targetStatus,
                'cat_id'      => $catId,
                'cover'       => $finalCover,
                'cover_alt'   => $coverAlt !== '' ? mb_substr($coverAlt, 0, 255) : null,
                'is_featured' => $isFeat,
                'sched_at'    => $schedAt,
                'read_min'    => $readMin,
                'recipe_id'   => $recipeId,
                'id'          => $id,
            ]);

            $this->taxonomy->syncArticleTags($id, $tagIds);
            $this->syncInteractiveBlocks($id, $blocks);
            $this->db->commit();

            // Clean up replaced or removed cover image file after commit
            if ($oldCover !== null && $oldCover !== $finalCover) {
                BlogContentService::deleteCoverFile($oldCover);
            }
            return [];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($upload['filename'] !== null) {
                BlogContentService::deleteCoverFile($upload['filename']);
            }
            error_log('[ArticleController::updateArticle] ' . $e->getMessage());
            return ['A database error occurred while updating the article.'];
        }
    }

    // =========================================================================
    // FEATURE TOGGLE (Admin ONLY — Published, Non-Deleted Articles ONLY)
    // =========================================================================
    public function toggleFeatured(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can feature articles.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $article = $this->getArticleById($id);
        if (!$article) {
            return ['Article not found.'];
        }
        if (!$article->isPubliclyVisible() && !$article->isFeatured()) {
            return ['Only published, publicly visible articles can be marked as Featured.'];
        }
        $next = $article->isFeatured() ? 0 : 1;
        $stmt = $this->db->prepare('UPDATE articles SET is_featured = :f WHERE id = :id');
        $stmt->execute(['f' => $next, 'id' => $id]);
        return [];
    }

    // =========================================================================
    // SOFT DELETE -> TRASH, RESTORE (as Draft), & PERMANENT DELETE (Feature 12)
    // =========================================================================

    /**
     * Moves article to Trash (soft delete). Preserves comments & engagement until permanent delete.
     */
    public function deleteArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }

        $article = $this->getArticleById($id);
        if (!$article) {
            return ['Article not found.'];
        }
        if (!self::canManageArticle($article, $currentUser)) {
            return ['Access denied: you are not authorized to delete this article.'];
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE articles
                SET deleted_at = NOW(),
                    deleted_by = :uid,
                    is_featured = 0
                WHERE id = :id AND deleted_at IS NULL
            ');
            $stmt->execute(['uid' => (int)$currentUser['id'], 'id' => $id]);
            return $stmt->rowCount() > 0 ? [] : ['Failed to move article to Trash.'];
        } catch (PDOException $e) {
            error_log('[ArticleController::deleteArticle] ' . $e->getMessage());
            return ['A database error occurred while moving the article to Trash.'];
        }
    }

    /**
     * Restores a soft-deleted article back as a Draft (business rule: prevents accidental auto-publish).
     */
    public function restoreArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $article = $this->getArticleById($id, 0, true);
        if (!$article || !$article->isDeleted()) {
            return ['Trashed article not found.'];
        }
        if (!self::canManageArticle($article, $currentUser)) {
            return ['Access denied: you cannot restore this article.'];
        }
        $stmt = $this->db->prepare("
            UPDATE articles
            SET deleted_at = NULL,
                deleted_by = NULL,
                status = 'draft',
                scheduled_at = NULL,
                is_featured = 0
            WHERE id = :id
        ");
        $stmt->execute(['id' => $id]);
        return [];
    }

    /**
     * Permanently deletes a trashed article (Admin ONLY). FK cascades safely to comments/likes/tags.
     */
    public function permanentlyDeleteArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can permanently delete articles.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $article = $this->getArticleById($id, 0, true);
        if (!$article || !$article->isDeleted()) {
            return ['Only articles currently in Trash can be permanently deleted.'];
        }

        $cover = $article->getCoverImage();
        try {
            $stmt = $this->db->prepare('DELETE FROM articles WHERE id = :id AND deleted_at IS NOT NULL');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) {
                BlogContentService::deleteCoverFile($cover);
                return [];
            }
            return ['Failed to permanently delete article.'];
        } catch (PDOException $e) {
            error_log('[ArticleController::permanentlyDeleteArticle] ' . $e->getMessage());
            return ['Database error while permanently deleting article.'];
        }
    }

}
