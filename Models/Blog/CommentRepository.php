<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Models/Blog/Comment.php';
require_once __DIR__ . '/../../Controllers/Blog/BlogAuthAdapter.php';

/**
 * Models/Blog/CommentRepository.php
 * Data access layer for Blog Comments, Replies, Likes, Reports, and Moderation Logs.
 * Complete Comment CRUD, Threaded Replies (2-level cap), Comment Likes,
 * Comment Reporting, Anti-Spam Cooldown, Pinning, and Admin Moderation Queue.
 */
class CommentRepository
{
    public const VALID_REPORT_REASONS = [
        'spam'           => 'Spam or self-promotion',
        'harassment'     => 'Harassment or abusive language',
        'misinformation' => 'Dangerous fitness/medical misinformation',
        'off_topic'      => 'Off-topic or irrelevant',
        'inappropriate'  => 'Inappropriate content',
    ];

    private PDO $db;
    private BlogAuthAdapter $auth;
    private ?bool $usesNormalizedRolesTable = null;

    public function __construct(?BlogAuthAdapter $auth = null)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth ?? new BlogAuthAdapter();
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

    private function buildSelect(int $currentUserId = 0): string
    {
        $roleSelect = $this->usesNormalizedRoles() ? "COALESCE(r.name, 'user')" : 'u.role';
        $roleJoin   = $this->usesNormalizedRoles() ? 'LEFT JOIN roles r ON u.role_id = r.id' : '';
        return "
            SELECT c.id, c.content, c.created_at, c.updated_at, c.article_id, c.user_id,
                   c.parent_id, c.moderation_status, c.is_pinned, c.deleted_at,
                   u.full_name AS author_name,
                   {$roleSelect} AS author_role,
                   a.title AS article_title,
                   (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id) AS likes_count,
                   EXISTS(SELECT 1 FROM comment_likes cl2 WHERE cl2.comment_id = c.id AND cl2.user_id = {$currentUserId}) AS is_liked,
                   (SELECT COUNT(*) FROM comment_reports cr WHERE cr.comment_id = c.id AND cr.status = 'open') AS open_reports_count
            FROM comments c
            INNER JOIN articles a ON c.article_id = a.id
            INNER JOIN users u ON c.user_id = u.id
            {$roleJoin}
        ";
    }

    // =========================================================================
    // READ: THREADED ARTICLE COMMENTS, ADMIN MODERATION QUEUE, MY COMMENTS
    // =========================================================================

    /**
     * Returns threaded comments for one public article (pinned first, then sorted).
     * Only visible, non-deleted comments (or soft-deleted parents that still have visible replies) appear.
     * @return Comment[]
     */
    public function getCommentsByArticle(int $articleId, int $currentUserId = 0, string $sort = 'oldest'): array
    {
        if ($articleId <= 0) {
            return [];
        }
        $orderBy = match ($sort) {
            'newest'     => 'c.is_pinned DESC, c.created_at DESC, c.id DESC',
            'most_liked' => 'c.is_pinned DESC, likes_count DESC, c.created_at ASC',
            default      => 'c.is_pinned DESC, c.created_at ASC, c.id ASC',
        };

        $sql = $this->buildSelect($currentUserId) . "
            WHERE c.article_id = :article_id
              AND c.moderation_status = 'visible'
              AND (c.deleted_at IS NULL OR EXISTS(
                    SELECT 1 FROM comments r2
                    WHERE r2.parent_id = c.id AND r2.moderation_status = 'visible' AND r2.deleted_at IS NULL
                  ))
            ORDER BY {$orderBy}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['article_id' => $articleId]);
        $all = array_map(static fn(array $r): Comment => Comment::fromArray($r), $stmt->fetchAll());

        // Assemble 2-level threaded tree
        $byId  = [];
        $roots = [];
        foreach ($all as $c) {
            $byId[$c->getId()] = $c;
        }
        foreach ($all as $c) {
            $pid = $c->getParentId();
            if ($pid !== null && isset($byId[$pid])) {
                $byId[$pid]->addReply($c);
            } else {
                $roots[] = $c;
            }
        }
        return $roots;
    }

    /**
     * Admin Backoffice moderation query supporting search, article filter, and moderation/reported filter.
     * @return Comment[]
     */
    public function getAllComments(string $search = '', ?int $articleId = null, string $modFilter = ''): array
    {
        $sql = $this->buildSelect(0) . ' WHERE c.deleted_at IS NULL ';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (c.content LIKE :q_content OR u.full_name LIKE :q_author OR a.title LIKE :q_article)';
            $params['q_content'] = '%' . $search . '%';
            $params['q_author']  = '%' . $search . '%';
            $params['q_article'] = '%' . $search . '%';
        }
        if ($articleId !== null && $articleId > 0) {
            $sql .= ' AND c.article_id = :article_id';
            $params['article_id'] = $articleId;
        }
        if (in_array($modFilter, ['visible', 'pending', 'hidden'], true)) {
            $sql .= ' AND c.moderation_status = :mstatus';
            $params['mstatus'] = $modFilter;
        } elseif ($modFilter === 'reported') {
            $sql .= " AND EXISTS(SELECT 1 FROM comment_reports cr2 WHERE cr2.comment_id = c.id AND cr2.status = 'open')";
        }

        $sql .= ' ORDER BY c.is_pinned DESC, c.created_at DESC, c.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(static fn(array $r): Comment => Comment::fromArray($r), $stmt->fetchAll());
    }

    /** @return Comment[] */
    public function getCommentsByUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $sql = $this->buildSelect($userId) . ' WHERE c.user_id = :user_id AND c.deleted_at IS NULL ORDER BY c.created_at DESC, c.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return array_map(static fn(array $r): Comment => Comment::fromArray($r), $stmt->fetchAll());
    }

    public function getCommentById(int $id, int $currentUserId = 0): ?Comment
    {
        if ($id <= 0) {
            return null;
        }
        $sql  = $this->buildSelect($currentUserId) . ' WHERE c.id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Comment::fromArray($row) : null;
    }

    public function getModerationStats(): array
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total_comments,
                   SUM(CASE WHEN moderation_status = 'visible' THEN 1 ELSE 0 END) AS visible_comments,
                   SUM(CASE WHEN moderation_status = 'pending' THEN 1 ELSE 0 END) AS pending_comments,
                   SUM(CASE WHEN moderation_status = 'hidden' THEN 1 ELSE 0 END) AS hidden_comments
            FROM comments WHERE deleted_at IS NULL
        ")->fetch() ?: [];
        $openReports = (int)$this->db->query("SELECT COUNT(*) FROM comment_reports WHERE status = 'open'")->fetchColumn();
        return [
            'total_comments'   => (int)($row['total_comments'] ?? 0),
            'visible_comments' => (int)($row['visible_comments'] ?? 0),
            'pending_comments' => (int)($row['pending_comments'] ?? 0),
            'hidden_comments'  => (int)($row['hidden_comments'] ?? 0),
            'open_reports'     => $openReports,
        ];
    }

    /**
     * Fetches open and recent reports for Admin Moderation Queue (Feature 09).
     */
    public function getReportsQueue(string $statusFilter = 'open'): array
    {
        $where  = '1 = 1';
        $params = [];
        if (in_array($statusFilter, ['open', 'resolved', 'dismissed'], true)) {
            $where = 'cr.status = :st';
            $params['st'] = $statusFilter;
        }
        $sql = "
            SELECT cr.id, cr.comment_id, cr.reason, cr.details, cr.status, cr.created_at, cr.reviewed_at,
                   c.content AS comment_content, c.moderation_status, c.article_id,
                   a.title AS article_title,
                   author.full_name AS comment_author,
                   reporter.full_name AS reporter_name
            FROM comment_reports cr
            INNER JOIN comments c ON c.id = cr.comment_id
            INNER JOIN articles a ON a.id = c.article_id
            INNER JOIN users author ON author.id = c.user_id
            INNER JOIN users reporter ON reporter.id = cr.reporter_id
            WHERE {$where}
            ORDER BY cr.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Fetches all reports submitted for a specific comment (Admin Comment Inspection).
     */
    public function getReportsForComment(int $commentId): array
    {
        if ($commentId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT cr.id, cr.comment_id, cr.reason, cr.details, cr.status, cr.created_at, cr.reviewed_at,
                   reporter.full_name AS reporter_name,
                   reviewer.full_name AS reviewer_name
            FROM comment_reports cr
            INNER JOIN users reporter ON reporter.id = cr.reporter_id
            LEFT JOIN users reviewer ON reviewer.id = cr.reviewed_by
            WHERE cr.comment_id = :cid
            ORDER BY cr.created_at DESC
        ");
        $stmt->execute(['cid' => $commentId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetches moderation audit trail entries for a specific comment (Admin Comment Inspection).
     */
    public function getModerationHistoryForComment(int $commentId): array
    {
        if ($commentId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT ml.id, ml.comment_id, ml.action, ml.note, ml.created_at,
                   u.full_name AS admin_name
            FROM comment_moderation_logs ml
            INNER JOIN users u ON u.id = ml.admin_id
            WHERE ml.comment_id = :cid
            ORDER BY ml.created_at DESC
        ");
        $stmt->execute(['cid' => $commentId]);
        return $stmt->fetchAll();
    }

    // =========================================================================
    // OWNERSHIP & VALIDATION
    // =========================================================================
    public static function canManageComment(Comment $comment, ?array $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'admin') {
            return true;
        }
        return $comment->getUserId() === (int)$user['id'];
    }

    private function articleIsPublic(int $articleId): bool
    {
        if ($articleId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            SELECT id FROM articles
            WHERE id = :id AND status = 'published' AND deleted_at IS NULL
              AND (scheduled_at IS NULL OR scheduled_at <= NOW())
            LIMIT 1
        ");
        $stmt->execute(['id' => $articleId]);
        return (bool)$stmt->fetch();
    }

    private function validateContent(string $content): array
    {
        $content = trim($content);
        $errors  = [];
        if ($content === '' || mb_strlen($content) < 3 || mb_strlen($content) > 2000) {
            $errors[] = 'Comment content is required and must be between 3 and 2,000 characters.';
        } elseif (!preg_match('/[\p{L}0-9]{2,}/u', $content)) {
            $errors[] = 'Comment must contain meaningful text.';
        }
        return $errors;
    }

    // =========================================================================
    // CREATE (Top-level comment OR 1-level Reply with Anti-Spam Cooldown)
    // =========================================================================
    public function createComment(array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        // Anti-spam cooldown (5 seconds between comments per user, skipped for admins)
        if (($currentUser['role'] ?? '') !== 'admin') {
            $coolStmt = $this->db->prepare("
                SELECT id FROM comments
                WHERE user_id = :uid AND created_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND)
                LIMIT 1
            ");
            $coolStmt->execute(['uid' => (int)$currentUser['id']]);
            if ($coolStmt->fetch()) {
                return ['Please wait a few seconds before posting another comment.'];
            }
        }

        $articleId = (int)($post['article_id'] ?? 0);
        $parentIn  = isset($post['parent_id']) && $post['parent_id'] !== '' ? (int)$post['parent_id'] : null;
        $content   = trim((string)($post['content'] ?? ''));

        $errors = [];
        if (!$this->articleIsPublic($articleId)) {
            $errors[] = 'The target article does not exist or is not open for comments.';
        }

        // Validate reply parent: must belong to same article & enforce max 2-level nesting
        $resolvedParentId = null;
        if ($parentIn !== null && $parentIn > 0) {
            $parent = $this->getCommentById($parentIn);
            if (!$parent || $parent->isDeleted() || $parent->getModerationStatus() !== 'visible') {
                $errors[] = 'The parent comment you are replying to is no longer available.';
            } elseif ($parent->getArticleId() !== $articleId) {
                $errors[] = 'Replies must belong to the same article as the parent comment.';
            } else {
                // Keep thread flat at max depth 2: replying to a reply attaches to its root parent
                $resolvedParentId = $parent->getParentId() !== null ? $parent->getParentId() : $parent->getId();
            }
        }

        $errors = array_merge($errors, $this->validateContent($content));
        if (!empty($errors)) {
            return $errors;
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO comments (content, article_id, user_id, parent_id, moderation_status)
                VALUES (:content, :article_id, :user_id, :parent_id, 'visible')
            ");
            $ok = $stmt->execute([
                'content'    => $content,
                'article_id' => $articleId,
                'user_id'    => (int)$currentUser['id'],
                'parent_id'  => $resolvedParentId,
            ]);
            if ($ok) {
                $newCommentId = (int)$this->db->lastInsertId();
                $_SESSION['last_comment_ts'] = time();
                if ($resolvedParentId !== null && $resolvedParentId > 0) {
                    $pStmt = $this->db->prepare('SELECT user_id FROM comments WHERE id = :pid LIMIT 1');
                    $pStmt->execute(['pid' => $resolvedParentId]);
                    $parentAuthorId = (int)$pStmt->fetchColumn();
                    if ($parentAuthorId > 0 && $parentAuthorId !== (int)$currentUser['id']) {
                        require_once __DIR__ . '/../../Models/AdvancedFeaturesRepository.php';
                        (new AdvancedFeaturesRepository($this->db))->notify(
                            $parentAuthorId,
                            'blog_reply',
                            'New Reply to Your Comment',
                            ($currentUser['full_name'] ?? 'A member') . ' replied to your Blog comment.',
                            'index.php?action=article_details&id=' . $articleId . '#comments',
                            'blog_reply_' . $newCommentId
                        );
                    }
                }
                return [];
            }
            return ['Failed to save your comment.'];
        } catch (PDOException $e) {
            error_log('[CommentController::createComment] ' . $e->getMessage());
            return ['A database error occurred while posting your comment.'];
        }
    }

    // =========================================================================
    // UPDATE (Owner or Admin — sets updated_at for "Edited" badge)
    // =========================================================================
    public function updateComment(int $id, array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $comment = $this->getCommentById($id);
        if (!$comment || $comment->isDeleted()) {
            return ['Comment not found.'];
        }
        if (!self::canManageComment($comment, $currentUser)) {
            return ['Access denied: you can only edit your own comments.'];
        }

        $content = trim((string)($post['content'] ?? ''));
        $errors  = $this->validateContent($content);
        if (!empty($errors)) {
            return $errors;
        }

        try {
            $stmt = $this->db->prepare('UPDATE comments SET content = :content, updated_at = NOW() WHERE id = :id');
            $ok   = $stmt->execute(['content' => $content, 'id' => $id]);
            return $ok ? [] : ['Failed to update comment.'];
        } catch (PDOException $e) {
            error_log('[CommentController::updateComment] ' . $e->getMessage());
            return ['A database error occurred while updating the comment.'];
        }
    }

    // =========================================================================
    // DELETE (Soft-deletes if it has active replies to preserve thread structure;
    //         otherwise deletes cleanly)
    // =========================================================================
    public function deleteComment(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }

        $comment = $this->getCommentById($id);
        if (!$comment || $comment->isDeleted()) {
            return ['Comment not found.'];
        }
        if (!self::canManageComment($comment, $currentUser)) {
            return ['Access denied: you can only delete your own comments.'];
        }

        try {
            $repStmt = $this->db->prepare('SELECT COUNT(*) FROM comments WHERE parent_id = :id AND deleted_at IS NULL');
            $repStmt->execute(['id' => $id]);
            $hasReplies = (int)$repStmt->fetchColumn() > 0;

            if ($hasReplies) {
                $stmt = $this->db->prepare('UPDATE comments SET deleted_at = NOW(), is_pinned = 0 WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return [];
            }

            $stmt = $this->db->prepare('DELETE FROM comments WHERE id = :id');
            $ok   = $stmt->execute(['id' => $id]);
            return ($ok && $stmt->rowCount() > 0) ? [] : ['Failed to delete comment.'];
        } catch (PDOException $e) {
            error_log('[CommentController::deleteComment] ' . $e->getMessage());
            return ['A database error occurred while deleting the comment.'];
        }
    }

    // =========================================================================
    // COMMENT LIKES (AJAX-ready, Composite PK uniqueness)
    // =========================================================================
    public function toggleCommentLike(int $commentId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        $comment = $this->getCommentById($commentId);
        if (!$comment || $comment->isDeleted() || $comment->getModerationStatus() !== 'visible') {
            return ['ok' => false, 'error' => 'Comment is not available.'];
        }

        $uid   = (int)$currentUser['id'];
        $check = $this->db->prepare('SELECT 1 FROM comment_likes WHERE comment_id = :cid AND user_id = :uid LIMIT 1');
        $check->execute(['cid' => $commentId, 'uid' => $uid]);
        if ($check->fetchColumn()) {
            $this->db->prepare('DELETE FROM comment_likes WHERE comment_id = :cid AND user_id = :uid')->execute(['cid' => $commentId, 'uid' => $uid]);
            $liked = false;
        } else {
            $this->db->prepare('INSERT IGNORE INTO comment_likes (comment_id, user_id) VALUES (:cid, :uid)')->execute(['cid' => $commentId, 'uid' => $uid]);
            $liked = true;
        }
        $cnt = $this->db->prepare('SELECT COUNT(*) FROM comment_likes WHERE comment_id = :cid');
        $cnt->execute(['cid' => $commentId]);
        return ['ok' => true, 'liked' => $liked, 'count' => (int)$cnt->fetchColumn()];
    }

    // =========================================================================
    // COMMENT REPORTING (Unique per reporter + comment; never auto-deletes)
    // =========================================================================
    public function reportComment(int $commentId, array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token.'];
        }
        $comment = $this->getCommentById($commentId);
        if (!$comment || $comment->isDeleted() || $comment->getModerationStatus() !== 'visible') {
            return ['Comment not found.'];
        }
        if ($comment->getUserId() === (int)$currentUser['id']) {
            return ['You cannot report your own comment.'];
        }

        $reason  = trim((string)($post['reason'] ?? ''));
        $details = trim((string)($post['details'] ?? ''));
        if (!isset(self::VALID_REPORT_REASONS[$reason])) {
            return ['Please select a valid report reason.'];
        }
        if (mb_strlen($details) > 500) {
            return ['Report details cannot exceed 500 characters.'];
        }

        $dup = $this->db->prepare('SELECT id FROM comment_reports WHERE comment_id = :cid AND reporter_id = :rid LIMIT 1');
        $dup->execute(['cid' => $commentId, 'rid' => (int)$currentUser['id']]);
        if ($dup->fetch()) {
            return ['You have already reported this comment. An administrator will review it.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO comment_reports (comment_id, reporter_id, reason, details, status)
            VALUES (:cid, :rid, :reason, :details, 'open')
        ");
        $stmt->execute([
            'cid'     => $commentId,
            'rid'     => (int)$currentUser['id'],
            'reason'  => $reason,
            'details' => $details !== '' ? mb_substr($details, 0, 500) : null,
        ]);
        return [];
    }

    // =========================================================================
    // ADMIN MODERATION: PIN, APPROVE, HIDE, RESTORE, RESOLVE/DISMISS, BULK
    // =========================================================================
    public function togglePin(int $commentId, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: only administrators can pin comments.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $comment = $this->getCommentById($commentId);
        if (!$comment || $comment->isDeleted()) {
            return ['Comment not found.'];
        }
        $next = $comment->isPinned() ? 0 : 1;
        $this->db->prepare('UPDATE comments SET is_pinned = :p WHERE id = :id')->execute(['p' => $next, 'id' => $commentId]);
        $this->logModeration($commentId, (int)$currentUser['id'], $next ? 'pin' : 'unpin');
        return [];
    }

    public function moderateComment(int $commentId, string $action, array $currentUser, ?string $csrfToken, string $note = ''): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: administrator role required.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $statusMap = [
            'approve' => 'visible',
            'restore' => 'visible',
            'hide'    => 'hidden',
            'pending' => 'pending',
        ];
        if (!isset($statusMap[$action])) {
            return ['Invalid moderation action.'];
        }
        $comment = $this->getCommentById($commentId);
        if (!$comment) {
            return ['Comment not found.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE comments SET moderation_status = :st WHERE id = :id')
                ->execute(['st' => $statusMap[$action], 'id' => $commentId]);

            if ($action === 'hide' || $action === 'approve' || $action === 'restore') {
                $repStatus = $action === 'hide' ? 'resolved' : 'dismissed';
                $this->db->prepare("
                    UPDATE comment_reports
                    SET status = :rst, reviewed_by = :aid, reviewed_at = NOW()
                    WHERE comment_id = :cid AND status = 'open'
                ")->execute(['rst' => $repStatus, 'aid' => (int)$currentUser['id'], 'cid' => $commentId]);
            }

            $this->logModeration($commentId, (int)$currentUser['id'], $action, $note);
            $this->db->commit();
            return [];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[CommentController::moderateComment] ' . $e->getMessage());
            return ['Database error during comment moderation.'];
        }
    }

    public function resolveReport(int $reportId, string $decision, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: administrator role required.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        if (!in_array($decision, ['resolved', 'dismissed'], true)) {
            return ['Invalid report resolution decision.'];
        }

        $st = $this->db->prepare('SELECT comment_id FROM comment_reports WHERE id = :id LIMIT 1');
        $st->execute(['id' => $reportId]);
        $cid = $st->fetchColumn();
        if (!$cid) {
            return ['Report not found.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE comment_reports SET status = :st, reviewed_by = :aid, reviewed_at = NOW() WHERE id = :id')
                ->execute(['st' => $decision, 'aid' => (int)$currentUser['id'], 'id' => $reportId]);
            $this->logModeration((int)$cid, (int)$currentUser['id'], 'report_' . $decision);
            $this->db->commit();
            return [];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['Database error while updating report.'];
        }
    }

    public function bulkModerate(array $commentIds, string $action, array $currentUser, ?string $csrfToken): array
    {
        if (($currentUser['role'] ?? '') !== 'admin') {
            return ['Access denied: administrator role required.'];
        }
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $commentIds), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) {
            return ['Please select at least one comment.'];
        }
        if (!in_array($action, ['approve', 'hide'], true)) {
            return ['Invalid bulk action.'];
        }

        $targetStatus = $action === 'approve' ? 'visible' : 'hidden';
        $repStatus    = $action === 'hide' ? 'resolved' : 'dismissed';

        $this->db->beginTransaction();
        try {
            $upd = $this->db->prepare('UPDATE comments SET moderation_status = :st WHERE id = :id');
            $rep = $this->db->prepare("UPDATE comment_reports SET status = :rst, reviewed_by = :aid, reviewed_at = NOW() WHERE comment_id = :cid AND status = 'open'");
            foreach ($ids as $cid) {
                $upd->execute(['st' => $targetStatus, 'id' => $cid]);
                $rep->execute(['rst' => $repStatus, 'aid' => (int)$currentUser['id'], 'cid' => $cid]);
                $this->logModeration($cid, (int)$currentUser['id'], 'bulk_' . $action);
            }
            $this->db->commit();
            return [];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['Database error during bulk moderation.'];
        }
    }

    private function logModeration(int $commentId, int $adminId, string $action, string $note = ''): void
    {
        $stmt = $this->db->prepare('
            INSERT INTO comment_moderation_logs (comment_id, admin_id, action, note)
            VALUES (:cid, :aid, :act, :note)
        ');
        $stmt->execute([
            'cid'  => $commentId,
            'aid'  => $adminId,
            'act'  => mb_substr($action, 0, 40),
            'note' => $note !== '' ? mb_substr($note, 0, 255) : null,
        ]);
    }
}
