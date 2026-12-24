<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Blog/CommentRepository.php';
require_once __DIR__ . '/BlogAuthAdapter.php';

/**
 * Controllers/Blog/CommentController.php
 * MVC Controller for Blog Comments, Replies, Likes, Reports, and Moderation.
 * Delegates all SQL queries and persistence operations to CommentRepository.
 */
class CommentController
{
    public const MAX_COMMENT_LENGTH = 2000;
    public const MAX_REPORT_DETAILS_LENGTH = 500;

    private CommentRepository $repo;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null, ?CommentRepository $repo = null)
    {
        $this->auth = $auth ?? new BlogAuthAdapter();
        $this->repo = $repo ?? new CommentRepository();
    }

    /** @return array<string, string> */
    public function getValidReportReasons(): array
    {
        return CommentRepository::VALID_REPORT_REASONS;
    }

    /** @return Comment[] */
    public function getCommentsByArticle(int $articleId, int $currentUserId = 0, string $sort = 'oldest'): array
    {
        return $this->repo->getCommentsByArticle($articleId, $currentUserId, $sort);
    }

    /** @return Comment[] */
    public function getAllComments(string $search = '', ?int $articleId = null, string $modFilter = ''): array
    {
        return $this->repo->getAllComments($search, $articleId, $modFilter);
    }

    /** @return Comment[] */
    public function getCommentsByUser(int $userId): array
    {
        return $this->repo->getCommentsByUser($userId);
    }

    public function getCommentById(int $id, int $currentUserId = 0): ?Comment
    {
        return $this->repo->getCommentById($id, $currentUserId);
    }

    public function getModerationStats(): array
    {
        return $this->repo->getModerationStats();
    }

    public function getReportsQueue(string $statusFilter = 'open'): array
    {
        return $this->repo->getReportsQueue($statusFilter);
    }

    public function getReportsForComment(int $commentId): array
    {
        return $this->repo->getReportsForComment($commentId);
    }

    public function getModerationHistoryForComment(int $commentId): array
    {
        return $this->repo->getModerationHistoryForComment($commentId);
    }

    public function createComment(array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please refresh and try again.'];
        }
        $errors = $this->repo->createComment($post, $currentUser);
        if (empty($errors)) {
            $_SESSION['last_comment_ts'] = time();
        }
        return $errors;
    }

    public function updateComment(int $id, array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please refresh and try again.'];
        }
        return $this->repo->updateComment($id, $post, $currentUser);
    }

    public function deleteComment(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        return $this->repo->deleteComment($id, $currentUser);
    }

    public function toggleCommentLike(int $commentId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['ok' => false, 'error' => 'Invalid security token.'];
        }
        return $this->repo->toggleCommentLike($commentId, $currentUser);
    }

    public function reportComment(int $commentId, array $post, array $currentUser): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token.'];
        }
        return $this->repo->reportComment($commentId, $post, $currentUser);
    }

    public function togglePin(int $commentId, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->togglePin($commentId, $currentUser);
    }

    public function moderateComment(int $commentId, string $action, array $currentUser, ?string $csrfToken, string $note = ''): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->moderateComment($commentId, $action, $currentUser, $note);
    }

    public function resolveReport(int $reportId, string $decision, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->resolveReport($reportId, $decision, $currentUser);
    }

    public function bulkModerate(array $commentIds, string $action, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->bulkModerate($commentIds, $action, $currentUser);
    }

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
}
