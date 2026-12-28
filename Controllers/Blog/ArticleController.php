<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Blog/ArticleRepository.php';
require_once __DIR__ . '/BlogAuthAdapter.php';
require_once __DIR__ . '/../../Models/Blog/BlogContentService.php';

/**
 * Controllers/Blog/ArticleController.php
 * MVC Controller for Blog Articles and Blog route dispatch.
 * Delegates all SQL persistence, analytics, and interactive-block queries to ArticleRepository.
 */
class ArticleController
{
    private ArticleRepository $repo;
    private BlogAuthAdapter $auth;

    public function __construct(?BlogAuthAdapter $auth = null, ?ArticleRepository $repo = null)
    {
        $this->auth = $auth ?? new BlogAuthAdapter();
        $this->repo = $repo ?? new ArticleRepository();
    }

    public static function publicVisibilityWhere(string $alias = 'a'): string
    {
        return ArticleRepository::publicVisibilityWhere($alias);
    }

    public function publishDueScheduledArticles(bool $force = false): int
    {
        return $this->repo->publishDueScheduledArticles($force);
    }

    public function getAllArticles(string $search = '', ?int $authorId = null, bool $includeNonPublic = false): array
    {
        return $this->repo->getAllArticles($search, $authorId, $includeNonPublic);
    }

    public function queryArticles(array $opts = []): array
    {
        return $this->repo->queryArticles($opts);
    }

    public function countAuthorArticles(int $authorId): int
    {
        return $this->repo->countAuthorArticles($authorId);
    }

    public function getFeaturedArticles(int $limit = 3, int $currentUserId = 0): array
    {
        return $this->repo->getFeaturedArticles($limit, $currentUserId);
    }

    public function getArticleById(int $id, int $currentUserId = 0, bool $includeTrashed = false): ?Article
    {
        return $this->repo->getArticleById($id, $currentUserId, $includeTrashed);
    }

    public function getInteractiveBlocks(int $articleId): array
    {
        return $this->repo->getInteractiveBlocks($articleId);
    }

    public function getAuthorSummary(int $authorId): ?array
    {
        return $this->repo->getAuthorSummary($authorId);
    }

    public function getCoachOwnStats(int $coachId): array
    {
        return $this->repo->getCoachOwnStats($coachId);
    }

    public function getStats(): array
    {
        return $this->repo->getStats();
    }

    public function getAdvancedAnalytics(?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->repo->getAdvancedAnalytics($dateFrom, $dateTo);
    }

    public function getExportRows(?string $dateFrom = null, ?string $dateTo = null, ?int $authorId = null): array
    {
        return $this->repo->getExportRows($dateFrom, $dateTo, $authorId);
    }

    public static function canManageArticle(Article $article, ?array $user): bool
    {
        return ArticleRepository::canManageArticle($article, $user);
    }

    public static function canPreviewArticle(Article $article, ?array $user): bool
    {
        return ArticleRepository::canPreviewArticle($article, $user);
    }

    public function createArticle(array $post, array $currentUser, ?array $files = null, ?int &$createdId = null): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please refresh and try again.'];
        }
        return $this->repo->createArticle($post, $currentUser, $files, $createdId);
    }

    public function updateArticle(int $id, array $post, array $currentUser, ?array $files = null): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please refresh and try again.'];
        }
        return $this->repo->updateArticle($id, $post, $currentUser, $files);
    }

    public function toggleFeatured(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->toggleFeatured($id, $currentUser);
    }

    public function deleteArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        return $this->repo->deleteArticle($id, $currentUser);
    }

    public function restoreArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->restoreArticle($id, $currentUser);
    }

    public function permanentlyDeleteArticle(int $id, array $currentUser, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token.'];
        }
        return $this->repo->permanentlyDeleteArticle($id, $currentUser);
    }

    public function handleRoute(string $action, BlogAuthAdapter $blogAuth, CommentController $commentController, CategoryTagController $categoryTagController, EngagementController $engagementController, PDO $pdo, ?string $flashMessage = null, string $flashType = 'success'): void
    {
        switch ($action) {
    case 'blog':
    case 'blog_home':
        $currentUser      = $blogAuth->getCurrentUser();
        $uid              = $currentUser ? (int)$currentUser['id'] : 0;
        $stats            = $this->getStats();
        $featuredData     = $this->getFeaturedArticles(3, $uid);
        $featuredArticles = $featuredData['items'];
        $featuredFallback = $featuredData['is_fallback'];
        $trendingArticles = $engagementController->getTrendingArticles(4, $uid);
        $recommended      = $engagementController->getRecommendedArticles($currentUser, 3);
        $latestResult     = $this->queryArticles(['per_page' => 6, 'page' => 1, 'current_user_id' => $uid]);
        $latestArticles   = $latestResult['items'];
        $categories       = $categoryTagController->getAllCategories(true);
        $csrfToken        = $blogAuth->getCsrfToken();
        $currentPage      = 'blog';
        require __DIR__ . '/../../Views/Frontoffice/blog/home.php';
        break;

    case 'articles':
        $currentUser  = $blogAuth->getCurrentUser();
        $uid          = $currentUser ? (int)$currentUser['id'] : 0;
        $search       = trim((string)($_GET['search'] ?? ''));
        $catId        = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $tagId        = isset($_GET['tag_id']) && $_GET['tag_id'] !== '' ? (int)$_GET['tag_id'] : null;
        $authorFilter = isset($_GET['author_id']) && $_GET['author_id'] !== '' ? (int)$_GET['author_id'] : null;
        $sort         = (string)($_GET['sort'] ?? 'newest');
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $pageNum      = max(1, (int)($_GET['p'] ?? 1));
        $onlyMine     = !empty($_GET['mine']) && $currentUser && in_array($currentUser['role'], ['coach', 'admin'], true);

        $queryResult = $this->queryArticles([
            'search'             => $search,
            'category_id'        => $catId,
            'tag_id'             => $tagId,
            'author_id'          => $onlyMine ? $uid : $authorFilter,
            'status'             => $onlyMine ? $statusFilter : '',
            'include_non_public' => $onlyMine,
            'sort'               => $sort,
            'page'               => $pageNum,
            'per_page'           => 9,
            'current_user_id'    => $uid,
        ]);
        $articles    = $queryResult['items'];
        $pagination  = $queryResult;
        $categories  = $categoryTagController->getAllCategories(true);
        $tags        = $categoryTagController->getAllTags(true);
        $coachStats  = $onlyMine ? $this->getCoachOwnStats($uid) : null;
        $authorInfo  = (!$onlyMine && $authorFilter) ? $this->getAuthorSummary($authorFilter) : null;
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'articles';
        require __DIR__ . '/../../Views/Frontoffice/blog/listArticles.php';
        break;

    case 'article_details':
    case 'article_preview':
        $currentUser   = $blogAuth->getCurrentUser();
        $uid           = $currentUser ? (int)$currentUser['id'] : 0;
        $articleId     = (int)($_GET['id'] ?? 0);
        $isPreviewMode = ($action === 'article_preview');
        $article       = $this->getArticleById($articleId, $uid);

        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        if ($isPreviewMode) {
            if (!ArticleController::canPreviewArticle($article, $currentUser)) {
                $blogAuth->renderForbidden('Only the article author or an administrator can preview unpublished articles.', $currentUser);
            }
        } elseif (!$article->isPubliclyVisible()) {
            http_response_code(404);
            BlogAuthAdapter::flash('This article is not publicly available.', 'error');
            header('Location: index.php?action=articles');
            exit;
        } else {
            if ($engagementController->recordView($articleId, $currentUser)) {
                $article->setViewsCount($article->getViewsCount() + 1);
            }
        }

        $commentSort     = (string)($_GET['comment_sort'] ?? 'oldest');
        $comments        = $isPreviewMode ? [] : $commentController->getCommentsByArticle($articleId, $uid, $commentSort);
        $validReportReasons = $isPreviewMode ? [] : $commentController->getValidReportReasons();
        $authorSummary   = $this->getAuthorSummary($article->getAuthorId());
        $relatedArticles = $engagementController->getRelatedArticles($article, 3);
        $authorMore      = $this->queryArticles(['author_id' => $article->getAuthorId(), 'per_page' => 4, 'current_user_id' => $uid])['items'];
        $authorMore      = array_values(array_filter($authorMore, static fn(Article $a): bool => $a->getId() !== $article->getId()));
        $crossModuleInfo = BlogContentService::getCrossModuleIntegrationStatus($article->getRecipeId());
        $linkedRecipe    = $article->getRecipeId() !== null
            ? (new RecipeRepository($pdo))->find($article->getRecipeId())
            : null;
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $advRepo          = new AdvancedFeaturesRepository($pdo);
        $verifiedCoachIds = $advRepo->getVerifiedActiveCoachIdSet();
        $relatedResources = $advRepo->getModuleRelatedResources('blog', [
            'category_name' => (string)$article->getCategoryName(),
            'recipe_id'     => $article->getRecipeId(),
            'title'         => $article->getTitle(),
        ]);
        $csrfToken        = $blogAuth->getCsrfToken();
        $currentPage     = 'articles';
        require __DIR__ . '/../../Views/Frontoffice/blog/articleDetails.php';
        break;

    case 'saved_articles':
        $currentUser   = $blogAuth->requireAuth();
        $savedArticles = $engagementController->getSavedArticles((int)$currentUser['id']);
        $csrfToken     = $blogAuth->getCsrfToken();
        $currentPage   = 'saved_articles';
        require __DIR__ . '/../../Views/Frontoffice/blog/savedArticles.php';
        break;

    case 'ajax_toggle_like':
    case 'ajax_toggle_bookmark':
    case 'ajax_toggle_comment_like':
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
            exit;
        }
        $currentUser = $blogAuth->getCurrentUser();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Please sign in to perform this action.']);
            exit;
        }
        $token = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($action === 'ajax_toggle_like') {
            $res = $engagementController->toggleLike((int)($_POST['article_id'] ?? 0), $currentUser, $token);
        } elseif ($action === 'ajax_toggle_bookmark') {
            $res = $engagementController->toggleBookmark((int)($_POST['article_id'] ?? 0), $currentUser, $token);
        } else {
            $res = $commentController->toggleCommentLike((int)($_POST['comment_id'] ?? 0), $currentUser, $token);
        }
        if (empty($res['ok'])) {
            http_response_code(400);
        }
        echo json_encode($res);
        exit;

    case 'report_comment':
        $currentUser = $blogAuth->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cid  = (int)($_POST['comment_id'] ?? 0);
            $aid  = (int)($_POST['article_id'] ?? 0);
            $errs = $commentController->reportComment($cid, $_POST, $currentUser);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json; charset=utf-8');
                if (!empty($errs)) {
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'error' => $errs[0]]);
                } else {
                    echo json_encode(['ok' => true, 'message' => 'Comment reported for administrator review.']);
                }
                exit;
            }
            BlogAuthAdapter::flash(
                empty($errs) ? 'Thank you. The comment has been reported for moderator review.' : $errs[0],
                empty($errs) ? 'success' : 'error'
            );
            header('Location: index.php?action=article_details&id=' . $aid . '#comments-section');
            exit;
        }
        header('Location: index.php?action=articles');
        exit;

    case 'create_comment':
        $currentUser = $blogAuth->requireAuth();
        $articleId   = (int)($_GET['article_id'] ?? $_POST['article_id'] ?? 0);
        $article     = $this->getArticleById($articleId);
        if (!$article || !$article->isPubliclyVisible()) {
            BlogAuthAdapter::flash('Target article not found.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        $errors = [];
        $old    = ['content' => '', 'parent_id' => (string)($_GET['parent_id'] ?? $_POST['parent_id'] ?? '')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['content'] = trim((string)($_POST['content'] ?? ''));
            $errors         = $commentController->createComment($_POST, $currentUser);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Your comment has been published.');
                header('Location: index.php?action=article_details&id=' . $articleId . '#comments-section');
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'articles';
        require __DIR__ . '/../../Views/Frontoffice/blog/createComment.php';
        break;

    case 'update_comment':
        $currentUser    = $blogAuth->requireAuth();
        $commentId      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $fromAdmin      = ($currentUser['role'] === 'admin') && (!empty($_GET['from_admin']) || !empty($_POST['from_admin']));
        $isAdminContext = $fromAdmin;
        $returnTo       = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!$isAdminContext || !in_array($returnTo, ['admin_comments', 'admin_comment_details'], true)) {
            $returnTo = '';
        }
        $comment = $commentController->getCommentById($commentId);
        if (!$comment || $comment->isDeleted()) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=' . ($isAdminContext ? 'admin_comments' : 'my_comments'));
            exit;
        }
        if (!CommentController::canManageComment($comment, $currentUser)) {
            $blogAuth->renderForbidden('You can only edit your own comments.', $currentUser);
        }
        $errors = [];
        $old    = ['content' => $comment->getContent()];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['content'] = trim((string)($_POST['content'] ?? ''));
            $errors         = $commentController->updateComment($commentId, $_POST, $currentUser);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Comment updated successfully.');
                if ($isAdminContext) {
                    $redirect = $returnTo === 'admin_comment_details'
                        ? 'admin_comment_details&id=' . $comment->getId()
                        : 'admin_comments';
                } else {
                    $redirect = 'article_details&id=' . $comment->getArticleId() . '#comments-section';
                }
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $isAdminContext ? 'admin_comments' : 'my_comments';
        $pageHeading = $isAdminContext ? 'Edit Comment' : '';
        require __DIR__ . '/../../Views/Frontoffice/blog/updateComment.php';
        break;

    case 'delete_comment':
        $currentUser    = $blogAuth->requireAuth();
        $commentId      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $fromAdmin      = ($currentUser['role'] === 'admin') && (!empty($_GET['from_admin']) || !empty($_POST['from_admin']));
        $isAdminContext = $fromAdmin;
        $comment        = $commentController->getCommentById($commentId);
        if (!$comment || $comment->isDeleted()) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=' . ($isAdminContext ? 'admin_comments' : 'my_comments'));
            exit;
        }
        if (!CommentController::canManageComment($comment, $currentUser)) {
            $blogAuth->renderForbidden('You can only delete your own comments.', $currentUser);
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $articleId = $comment->getArticleId();
            $errors    = $commentController->deleteComment($commentId, $currentUser, $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Comment deleted successfully.');
                $redirect = $isAdminContext
                    ? 'admin_comments'
                    : 'article_details&id=' . $articleId . '#comments-section';
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $isAdminContext ? 'admin_comments' : 'my_comments';
        $pageHeading = $isAdminContext ? 'Confirm Comment Deletion' : '';
        require __DIR__ . '/../../Views/Frontoffice/blog/deleteComment.php';
        break;

    case 'my_comments':
        $currentUser = $blogAuth->requireAuth();
        $comments    = $commentController->getCommentsByUser((int)$currentUser['id']);
        $currentPage = 'my_comments';
        require __DIR__ . '/../../Views/Frontoffice/blog/myComments.php';
        break;

    // =========================================================================
    // BLOG ARTICLE AUTHORING ROUTES (Admin: Backoffice | Coach: Frontoffice)
    // =========================================================================
    case 'create_article':
        $currentUser      = $blogAuth->requireArticlePublisher();
        $categories       = $categoryTagController->getAllCategories(false);
        $tags             = $categoryTagController->getAllTags(false);
        $availableRecipes = (new RecipeRepository($pdo))->recipes();
        $errors      = [];
        $old         = [
            'title'          => '',
            'content'        => '',
            'content_format' => 'markdown',
            'category_id'    => '',
            'tag_ids'        => [],
            'cover_alt'      => '',
            'status'         => 'published',
            'scheduled_at'   => '',
            'is_featured'    => 0,
            'recipe_id'      => '',
        ];
        $returnTo = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!in_array($returnTo, ['profile_articles', 'admin_profile_articles', 'admin_article_details', 'admin_articles', 'admin_blog_dashboard'], true)) {
            $returnTo = '';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, [
                'title'          => trim((string)($_POST['title'] ?? '')),
                'content'        => trim((string)($_POST['content'] ?? '')),
                'content_format' => (string)($_POST['content_format'] ?? 'markdown'),
                'category_id'    => trim((string)($_POST['category_id'] ?? '')),
                'tag_ids'        => array_map('intval', is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : []),
                'cover_alt'      => trim((string)($_POST['cover_alt'] ?? '')),
                'status'         => (string)($_POST['publish_action'] ?? $_POST['status'] ?? 'published'),
                'scheduled_at'   => trim((string)($_POST['scheduled_at'] ?? '')),
                'is_featured'    => !empty($_POST['is_featured']) ? 1 : 0,
                'recipe_id'      => trim((string)($_POST['recipe_id'] ?? '')),
            ]);
            $newId  = null;
            $errors = $this->createArticle($_POST, $currentUser, $_FILES, $newId);
            if (empty($errors) && $newId) {
                $stLabel = match ($old['status']) {
                    'draft'     => 'Draft saved successfully.',
                    'scheduled' => 'Article scheduled for publication.',
                    default     => 'Article published successfully!',
                };
                BlogAuthAdapter::flash($stLabel);
                if (!empty($_POST['redirect_preview'])) {
                    $previewAction = $currentUser['role'] === 'admin' ? 'admin_article_preview' : 'article_preview';
                    header('Location: index.php?action=' . $previewAction . '&id=' . $newId . ($currentUser['role'] === 'admin' ? '&return_to=update_article' : ''));
                    exit;
                }
                if ($returnTo === 'profile_articles') {
                    header('Location: index.php?action=profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_profile_articles') {
                    header('Location: index.php?action=admin_profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_create_article' : 'create_article';
        require __DIR__ . '/../../Views/Backoffice/blog/createArticle.php';
        break;

    case 'update_article':
        $currentUser      = $blogAuth->requireArticlePublisher();
        $articleId        = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $article          = $this->getArticleById($articleId);
        $availableRecipes = (new RecipeRepository($pdo))->recipes();
        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_articles' : 'articles'));
            exit;
        }
        if (!ArticleController::canManageArticle($article, $currentUser)) {
            $blogAuth->renderForbidden('Coaches can only edit their own articles.', $currentUser);
        }
        $categories = $categoryTagController->getAllCategories(false);
        $tags       = $categoryTagController->getAllTags(false);
        $errors     = [];
        $old        = [
            'title'          => $article->getTitle(),
            'content'        => $article->getContent(),
            'content_format' => $article->getContentFormat(),
            'category_id'    => $article->getCategoryId() !== null ? (string)$article->getCategoryId() : '',
            'tag_ids'        => array_map(static fn(array $t): int => $t['id'], $article->getTags()),
            'cover_alt'      => $article->getCoverAlt(),
            'status'         => $article->getStatus(),
            'scheduled_at'   => $article->getScheduledAt() ? date('Y-m-d\TH:i', strtotime($article->getScheduledAt())) : '',
            'is_featured'    => $article->isFeatured() ? 1 : 0,
            'recipe_id'      => $article->getRecipeId() !== null ? (string)$article->getRecipeId() : '',
        ];
        $returnTo = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!in_array($returnTo, ['profile_articles', 'admin_profile_articles', 'admin_article_details', 'admin_articles', 'admin_blog_dashboard'], true)) {
            $returnTo = '';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, [
                'title'          => trim((string)($_POST['title'] ?? '')),
                'content'        => trim((string)($_POST['content'] ?? '')),
                'content_format' => (string)($_POST['content_format'] ?? $article->getContentFormat()),
                'category_id'    => trim((string)($_POST['category_id'] ?? '')),
                'tag_ids'        => array_map('intval', is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : []),
                'cover_alt'      => trim((string)($_POST['cover_alt'] ?? '')),
                'status'         => (string)($_POST['publish_action'] ?? $_POST['status'] ?? $article->getStatus()),
                'scheduled_at'   => trim((string)($_POST['scheduled_at'] ?? '')),
                'is_featured'    => !empty($_POST['is_featured']) ? 1 : 0,
                'recipe_id'      => trim((string)($_POST['recipe_id'] ?? '')),
            ]);
            $errors = $this->updateArticle($articleId, $_POST, $currentUser, $_FILES);
            if (empty($errors)) {
                BlogAuthAdapter::flash("Article #{$articleId} updated successfully.");
                if (!empty($_POST['redirect_preview'])) {
                    $previewAction = $currentUser['role'] === 'admin' ? 'admin_article_preview' : 'article_preview';
                    header('Location: index.php?action=' . $previewAction . '&id=' . $articleId . ($currentUser['role'] === 'admin' ? '&return_to=update_article' : ''));
                    exit;
                }
                if ($returnTo === 'profile_articles') {
                    header('Location: index.php?action=profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_profile_articles') {
                    header('Location: index.php?action=admin_profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_article_details' && $currentUser['role'] === 'admin') {
                    header('Location: index.php?action=admin_article_details&id=' . $articleId);
                    exit;
                }
                if ($returnTo === 'admin_blog_dashboard' && $currentUser['role'] === 'admin') {
                    header('Location: index.php?action=admin_blog_dashboard');
                    exit;
                }
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles';
        require __DIR__ . '/../../Views/Backoffice/blog/updateArticle.php';
        break;

    case 'delete_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        $articleId   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $article     = $this->getArticleById($articleId);
        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_articles' : 'articles'));
            exit;
        }
        if (!ArticleController::canManageArticle($article, $currentUser)) {
            $blogAuth->renderForbidden('Coaches can only delete their own articles.', $currentUser);
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->deleteArticle($articleId, $currentUser, $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                BlogAuthAdapter::flash("Article #{$articleId} moved to Trash. It can be restored from the Trash bin.");
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles';
        require __DIR__ . '/../../Views/Backoffice/blog/deleteArticle.php';
        break;

    case 'restore_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        $aid = (int)($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errs = $this->restoreArticle($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Article #{$aid} restored as Draft." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($currentUser['role'] === 'admin' && $returnTo === 'admin_article_details' && $aid > 0) {
            header('Location: index.php?action=admin_article_details&id=' . $aid);
            exit;
        }
        header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_blog_trash' : 'articles&mine=1'));
        exit;

    case 'permanent_delete_article':
        $currentUser = $blogAuth->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $aid  = (int)($_POST['id'] ?? 0);
            $errs = $this->permanentlyDeleteArticle($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Article #{$aid} permanently deleted." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        header('Location: index.php?action=admin_blog_trash');
        exit;

    case 'fo_create_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        HttpHelper::requirePost();
        $createdId = null;
        $errors = $this->createArticle($_POST, $currentUser, $_FILES, $createdId);
        if (empty($errors) && $createdId) {
            BlogAuthAdapter::flash("Article #{$createdId} created successfully.");
            header('Location: index.php?action=article_details&id=' . $createdId);
            exit;
        }
        BlogAuthAdapter::flash((string)($errors[0] ?? 'Unable to create article.'), 'error');
        header('Location: index.php?action=articles');
        exit;

    case 'fo_update_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        HttpHelper::requirePost();
        $articleId = (int)($_POST['id'] ?? 0);
        $article   = $this->getArticleById($articleId);
        if (!$article || !ArticleController::canManageArticle($article, $currentUser)) {
            BlogAuthAdapter::flash('Article not found or access denied.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        $errors = $this->updateArticle($articleId, $_POST, $currentUser, $_FILES);
        BlogAuthAdapter::flash(empty($errors) ? 'Article updated successfully.' : (string)$errors[0], empty($errors) ? 'success' : 'error');
        header('Location: index.php?action=article_details&id=' . $articleId);
        exit;

    case 'fo_delete_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        HttpHelper::requirePost();
        $articleId = (int)($_POST['id'] ?? 0);
        $article   = $this->getArticleById($articleId);
        if (!$article || !ArticleController::canManageArticle($article, $currentUser)) {
            BlogAuthAdapter::flash('Article not found or access denied.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        $errors = $this->deleteArticle($articleId, $currentUser, $_POST['csrf_token'] ?? null);
        BlogAuthAdapter::flash(empty($errors) ? "Article #{$articleId} moved to Trash." : (string)$errors[0], empty($errors) ? 'success' : 'error');
        header('Location: index.php?action=articles');
        exit;

    case 'admin_create_comment':
        $currentUser = $blogAuth->requireAdmin();
        HttpHelper::requirePost();
        $articleId = (int)($_POST['article_id'] ?? 0);
        // Strictly uses $currentUser (authenticated Admin's own identity — never impersonates another user)
        $errors = $commentController->createComment($_POST, $currentUser);
        BlogAuthAdapter::flash(
            empty($errors) ? 'Admin comment posted.' : (string)$errors[0],
            empty($errors) ? 'success' : 'error'
        );
        header('Location: index.php?action=admin_article_details&id=' . $articleId);
        exit;

    // =========================================================================
    // BLOG BACKOFFICE ROUTES (ADMIN ONLY) & AUTHORIZED REPORT EXPORTS
    // =========================================================================
    case 'admin_blog_dashboard':
        $currentUser    = $blogAuth->requireAdmin();
        $stats          = $this->getStats();
        $analytics      = $this->getAdvancedAnalytics();
        $recentArticles = $this->queryArticles(['include_non_public' => true, 'per_page' => 5])['items'];
        $recentComments = array_slice($commentController->getAllComments(), 0, 5);
        $csrfToken      = $blogAuth->getCsrfToken();
        $currentPage    = 'admin_blog_dashboard';
        $pageHeading    = 'Blog Overview & Analytics';
        require __DIR__ . '/../../Views/Backoffice/blog/dashboard.php';
        break;

    case 'admin_articles':
        $currentUser  = $blogAuth->requireAdmin();
        $search       = trim((string)($_GET['search'] ?? ''));
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $catFilter    = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $authorFilter = isset($_GET['author_id']) && $_GET['author_id'] !== '' ? (int)$_GET['author_id'] : null;
        $featuredOnly = !empty($_GET['featured']);
        $pageNum      = max(1, (int)($_GET['p'] ?? 1));
        $queryResult  = $this->queryArticles([
            'search'             => $search,
            'status'             => $statusFilter,
            'category_id'        => $catFilter,
            'author_id'          => $authorFilter,
            'featured_only'      => $featuredOnly,
            'include_non_public' => true,
            'page'               => $pageNum,
            'per_page'           => 12,
        ]);
        $articles    = $queryResult['items'];
        $pagination  = $queryResult;
        $categories  = $categoryTagController->getAllCategories(false);
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_articles';
        $pageHeading = 'Manage Blog Articles';
        require __DIR__ . '/../../Views/Backoffice/blog/listArticles.php';
        break;

    case 'admin_article_details':
    case 'admin_article_preview':
        $currentUser   = $blogAuth->requireAdmin();
        $articleId     = (int)($_GET['id'] ?? 0);
        $isPreviewMode = ($action === 'admin_article_preview');
        $article       = $this->getArticleById($articleId, 0);

        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=admin_articles');
            exit;
        }

        $returnTo = (string)($_GET['return_to'] ?? '');
        $allowedReturnMap = [
            'admin_articles'         => ['url' => 'index.php?action=admin_articles', 'label' => 'Back to Manage Articles'],
            'admin_blog_dashboard'   => ['url' => 'index.php?action=admin_blog_dashboard', 'label' => 'Back to Blog Dashboard'],
            'admin_comments'         => ['url' => 'index.php?action=admin_comments', 'label' => 'Back to Moderate Comments'],
            'admin_blog_analytics'   => ['url' => 'index.php?action=admin_blog_analytics', 'label' => 'Back to Blog Analytics'],
            'admin_blog_trash'       => ['url' => 'index.php?action=admin_blog_trash', 'label' => 'Back to Recycle Bin'],
            'admin_profile_articles' => ['url' => 'index.php?action=admin_profile&tab=articles#hbProfileBlogActivity', 'label' => 'Back to Admin Profile'],
            'update_article'         => ['url' => 'index.php?action=update_article&id=' . $article->getId(), 'label' => 'Back to Edit Article'],
        ];
        if (!isset($allowedReturnMap[$returnTo])) {
            $returnTo = $article->isDeleted() ? 'admin_blog_trash' : ($isPreviewMode ? 'update_article' : 'admin_articles');
        }
        $backUrl         = $allowedReturnMap[$returnTo]['url'];
        $backLabel       = $allowedReturnMap[$returnTo]['label'];
        $articleComments = $isPreviewMode ? [] : $commentController->getAllComments('', $articleId, '');
        $authorSummary   = $this->getAuthorSummary($article->getAuthorId());
        $crossModuleInfo = BlogContentService::getCrossModuleIntegrationStatus($article->getRecipeId());
        $linkedRecipe    = $article->getRecipeId() !== null
            ? (new RecipeRepository($pdo))->find($article->getRecipeId())
            : null;
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $advRepo          = new AdvancedFeaturesRepository($pdo);
        $verifiedCoachIds = $advRepo->getVerifiedActiveCoachIdSet();
        $relatedResources = $advRepo->getModuleRelatedResources('blog', [
            'category_name' => (string)$article->getCategoryName(),
            'recipe_id'     => $article->getRecipeId(),
            'title'         => $article->getTitle(),
        ]);
        $csrfToken        = $blogAuth->getCsrfToken();
        $currentPage     = $isPreviewMode ? 'admin_article_preview' : 'admin_article_details';
        $pageHeading     = $isPreviewMode ? 'Article Preview (Backoffice)' : 'Article Details (Backoffice)';
        require __DIR__ . '/../../Views/Backoffice/blog/articleDetails.php';
        break;

    case 'admin_comment_details':
        $currentUser = $blogAuth->requireAdmin();
        $commentId   = (int)($_GET['id'] ?? 0);
        $comment     = $commentController->getCommentById($commentId);
        if (!$comment) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=admin_comments');
            exit;
        }
        $parentComment  = $comment->getParentId() ? $commentController->getCommentById($comment->getParentId()) : null;
        $reports        = $commentController->getReportsForComment($commentId);
        $moderationLogs = $commentController->getModerationHistoryForComment($commentId);
        $returnTo       = (string)($_GET['return_to'] ?? 'admin_comments');
        $backUrl        = $returnTo === 'admin_article_details'
            ? 'index.php?action=admin_article_details&id=' . $comment->getArticleId() . '#admin-comments-section'
            : 'index.php?action=admin_comments';
        $backLabel      = $returnTo === 'admin_article_details'
            ? 'Back to Article Details'
            : 'Back to Moderate Comments';
        $csrfToken      = $blogAuth->getCsrfToken();
        $currentPage    = 'admin_comment_details';
        $pageHeading    = 'Comment Moderation Details';
        require __DIR__ . '/../../Views/Backoffice/blog/commentDetails.php';
        break;

    case 'admin_toggle_featured':
        $currentUser = $blogAuth->requireAdmin();
        $aid         = (int)($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errs = $this->toggleFeatured($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Updated Featured status for article #{$aid}." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($returnTo === 'admin_article_details' && $aid > 0) {
            header('Location: index.php?action=admin_article_details&id=' . $aid);
            exit;
        }
        header('Location: index.php?action=admin_articles');
        exit;

    case 'admin_blog_taxonomy':
        $currentUser = $blogAuth->requireAdmin();
        $errors      = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $op     = (string)($_POST['op'] ?? '');
            $errors = match ($op) {
                'create_category' => $categoryTagController->createCategory($_POST, $currentUser),
                'update_category' => $categoryTagController->updateCategory((int)($_POST['id'] ?? 0), $_POST, $currentUser),
                'delete_category' => $categoryTagController->deleteCategory((int)($_POST['id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                'create_tag'      => $categoryTagController->createTag($_POST, $currentUser),
                'update_tag'      => $categoryTagController->updateTag((int)($_POST['id'] ?? 0), $_POST, $currentUser),
                'delete_tag'      => $categoryTagController->deleteTag((int)($_POST['id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                default           => ['Unknown taxonomy operation.'],
            };
            if (empty($errors)) {
                BlogAuthAdapter::flash('Taxonomy updated successfully.');
                header('Location: index.php?action=admin_blog_taxonomy');
                exit;
            }
        }
        $categories  = $categoryTagController->getAllCategories(false);
        $tags        = $categoryTagController->getAllTags(false);
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_blog_taxonomy';
        $pageHeading = 'Categories & Tags';
        require __DIR__ . '/../../Views/Backoffice/blog/taxonomy.php';
        break;

    case 'admin_blog_trash':
        $currentUser = $blogAuth->requireAdmin();
        $trashed     = $this->queryArticles(['only_trashed' => true, 'sort' => 'deleted_recent', 'per_page' => 50])['items'];
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_blog_trash';
        $pageHeading = 'Blog Recycle Bin (Trash)';
        require __DIR__ . '/../../Views/Backoffice/blog/trash.php';
        break;

    case 'admin_comments':
        $currentUser = $blogAuth->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $op   = (string)($_POST['mod_op'] ?? '');
            $errs = match ($op) {
                'approve', 'hide', 'restore', 'pending' => $commentController->moderateComment((int)($_POST['comment_id'] ?? 0), $op, $currentUser, $_POST['csrf_token'] ?? null),
                'toggle_pin'                            => $commentController->togglePin((int)($_POST['comment_id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                'resolve_report'                        => $commentController->resolveReport((int)($_POST['report_id'] ?? 0), 'resolved', $currentUser, $_POST['csrf_token'] ?? null),
                'dismiss_report'                        => $commentController->resolveReport((int)($_POST['report_id'] ?? 0), 'dismissed', $currentUser, $_POST['csrf_token'] ?? null),
                'bulk'                                  => $commentController->bulkModerate((array)($_POST['comment_ids'] ?? []), (string)($_POST['bulk_action'] ?? ''), $currentUser, $_POST['csrf_token'] ?? null),
                default                                 => ['Invalid moderation operation.'],
            };
            BlogAuthAdapter::flash(empty($errs) ? 'Moderation action applied.' : $errs[0], empty($errs) ? 'success' : 'error');
            $returnTo  = (string)($_POST['return_to'] ?? '');
            $returnId  = (int)($_POST['return_id'] ?? 0);
            if ($returnTo === 'admin_comment_details' && $returnId > 0) {
                header('Location: index.php?action=admin_comment_details&id=' . $returnId);
                exit;
            }
            if ($returnTo === 'admin_article_details' && $returnId > 0) {
                header('Location: index.php?action=admin_article_details&id=' . $returnId . '#admin-comments-section');
                exit;
            }
            header('Location: index.php?action=admin_comments');
            exit;
        }
        $search        = trim((string)($_GET['search'] ?? ''));
        $filterArticle = isset($_GET['article_id']) && $_GET['article_id'] !== '' ? (int)$_GET['article_id'] : null;
        $modFilter     = trim((string)($_GET['mod_status'] ?? ''));
        $comments      = $commentController->getAllComments($search, $filterArticle, $modFilter);
        $reportsQueue  = $commentController->getReportsQueue('open');
        $modStats      = $commentController->getModerationStats();
        $allArticles   = $this->getAllArticles('', null, true);
        $csrfToken     = $blogAuth->getCsrfToken();
        $currentPage   = 'admin_comments';
        $pageHeading   = 'Comments Moderation';
        require __DIR__ . '/../../Views/Backoffice/blog/manageComments.php';
        break;

    case 'admin_blog_analytics':
        $currentUser = $blogAuth->requireAdmin();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $analytics   = $this->getAdvancedAnalytics($dateFrom ?: null, $dateTo ?: null);
        $currentPage = 'admin_blog_analytics';
        $pageHeading = 'Blog Analytics & Reports';
        require __DIR__ . '/../../Views/Backoffice/blog/analytics.php';
        break;

    case 'export_blog_csv':
        $currentUser = $blogAuth->requireArticlePublisher();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $authorScope = $currentUser['role'] === 'coach' ? (int)$currentUser['id'] : null;
        $rows        = $this->getExportRows($dateFrom ?: null, $dateTo ?: null, $authorScope);

        $fname = 'hb-fitness-blog-report-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Title', 'Category', 'Author', 'Role', 'Status', 'Featured', 'Published At', 'Read Time (min)', 'Views', 'Likes', 'Bookmarks', 'Comments']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                BlogContentService::csvSafeCell($r['title']),
                BlogContentService::csvSafeCell($r['category_name']),
                BlogContentService::csvSafeCell($r['author_name']),
                BlogContentService::csvSafeCell($r['author_role']),
                BlogContentService::csvSafeCell($r['status']),
                !empty($r['is_featured']) ? 'Yes' : 'No',
                $r['published_at'],
                $r['reading_time_min'],
                $r['views_count'],
                $r['likes_count'],
                $r['bookmarks_count'],
                $r['comments_count'],
            ]);
        }
        fclose($out);
        exit;

    case 'print_blog_report':
        $currentUser = $blogAuth->requireArticlePublisher();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $authorScope = $currentUser['role'] === 'coach' ? (int)$currentUser['id'] : null;
        $rows        = $this->getExportRows($dateFrom ?: null, $dateTo ?: null, $authorScope);
        $analytics   = $currentUser['role'] === 'admin' ? $this->getAdvancedAnalytics($dateFrom ?: null, $dateTo ?: null) : null;
        $coachStats  = $currentUser['role'] === 'coach' ? $this->getCoachOwnStats((int)$currentUser['id']) : null;
        require __DIR__ . '/../../Views/Backoffice/blog/printReport.php';
        exit;

        }
    }
}
