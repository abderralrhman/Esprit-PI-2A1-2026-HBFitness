<?php
declare(strict_types=1);

/**
 * Models/Blog/Article.php
 * Pure OOP Entity Model (no SQL queries, no session/auth logic, no HTML)
 * Preserves all original HB Fitness baseline properties and extends them for
 * lifecycle, taxonomy, cover images, engagement, soft delete, and interactive blocks.
 */
class Article
{
    private int $id;
    private string $title;
    private string $slug;
    private string $content;
    private string $contentFormat;
    private string $status;
    private ?int $categoryId;
    private ?string $coverImage;
    private ?string $coverAlt;
    private bool $isFeatured;
    private ?string $scheduledAt;
    private string $publishedAt;
    private ?string $updatedAt;
    private int $readingTimeMin;
    private int $viewsCount;
    private int $authorId;
    private ?int $recipeId;
    private ?string $deletedAt;
    private ?int $deletedBy;

    // Joined / computed read-only display fields
    private string $authorName;
    private string $authorRole;
    private ?string $categoryName;
    private ?string $categoryColor;
    private int $commentsCount;
    private int $likesCount;
    private int $bookmarksCount;
    private bool $isLiked;
    private bool $isBookmarked;
    /** @var array<int, array{id:int,name:string,slug:string}> */
    private array $tags;
    /** @var array<int, array<string,mixed>> */
    private array $interactiveBlocks;
    private ?string $recommendationReason;

    public function __construct(
        int $id = 0,
        string $title = '',
        string $content = '',
        string $publishedAt = '',
        int $authorId = 0,
        ?int $recipeId = null,
        string $authorName = '',
        string $authorRole = 'user',
        int $commentsCount = 0
    ) {
        $this->id                   = $id;
        $this->title                = $title;
        $this->slug                 = '';
        $this->content              = $content;
        $this->contentFormat        = 'plain';
        $this->status               = 'published';
        $this->categoryId           = null;
        $this->coverImage           = null;
        $this->coverAlt             = null;
        $this->isFeatured           = false;
        $this->scheduledAt          = null;
        $this->publishedAt          = $publishedAt;
        $this->updatedAt            = null;
        $this->readingTimeMin       = 1;
        $this->viewsCount           = 0;
        $this->authorId             = $authorId;
        $this->recipeId             = $recipeId;
        $this->deletedAt            = null;
        $this->deletedBy            = null;
        $this->authorName           = $authorName;
        $this->authorRole           = $authorRole;
        $this->categoryName         = null;
        $this->categoryColor        = null;
        $this->commentsCount        = $commentsCount;
        $this->likesCount           = 0;
        $this->bookmarksCount       = 0;
        $this->isLiked              = false;
        $this->isBookmarked         = false;
        $this->tags                 = [];
        $this->interactiveBlocks    = [];
        $this->recommendationReason = null;
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): void { $this->slug = $slug; }

    public function getContent(): string { return $this->content; }
    public function setContent(string $content): void { $this->content = $content; }

    public function getContentFormat(): string { return $this->contentFormat; }
    public function setContentFormat(string $format): void { $this->contentFormat = $format; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCategoryId(): ?int { return $this->categoryId; }
    public function setCategoryId(?int $categoryId): void { $this->categoryId = $categoryId; }

    public function getCategoryName(): ?string { return $this->categoryName; }
    public function setCategoryName(?string $name): void { $this->categoryName = $name; }

    public function getCategoryColor(): string { return $this->categoryColor ?: '#E8405E'; }
    public function setCategoryColor(?string $color): void { $this->categoryColor = $color; }

    public function getCoverImage(): ?string { return $this->coverImage; }
    public function setCoverImage(?string $coverImage): void { $this->coverImage = $coverImage; }

    public function getCoverImageUrl(): string
    {
        if ($this->coverImage !== null && $this->coverImage !== '') {
            return 'Views/assets/uploads/blog/' . rawurlencode(basename($this->coverImage));
        }
        return 'Views/assets/images/blog-default-cover.svg';
    }

    public function getCoverAlt(): string
    {
        return ($this->coverAlt !== null && $this->coverAlt !== '') ? $this->coverAlt : $this->title;
    }
    public function setCoverAlt(?string $alt): void { $this->coverAlt = $alt; }

    public function isFeatured(): bool { return $this->isFeatured; }
    public function setIsFeatured(bool $featured): void { $this->isFeatured = $featured; }

    public function getScheduledAt(): ?string { return $this->scheduledAt; }
    public function setScheduledAt(?string $scheduledAt): void { $this->scheduledAt = $scheduledAt; }

    public function getPublishedAt(): string { return $this->publishedAt; }
    public function setPublishedAt(string $publishedAt): void { $this->publishedAt = $publishedAt; }

    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function setUpdatedAt(?string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getReadingTimeMin(): int { return max(1, $this->readingTimeMin); }
    public function setReadingTimeMin(int $min): void { $this->readingTimeMin = max(1, $min); }

    public function getViewsCount(): int { return $this->viewsCount; }
    public function setViewsCount(int $views): void { $this->viewsCount = $views; }

    public function getAuthorId(): int { return $this->authorId; }
    public function setAuthorId(int $authorId): void { $this->authorId = $authorId; }

    public function getRecipeId(): ?int { return $this->recipeId; }
    public function setRecipeId(?int $recipeId): void { $this->recipeId = $recipeId; }

    public function getDeletedAt(): ?string { return $this->deletedAt; }
    public function setDeletedAt(?string $deletedAt): void { $this->deletedAt = $deletedAt; }
    public function isDeleted(): bool { return $this->deletedAt !== null && $this->deletedAt !== ''; }

    public function getDeletedBy(): ?int { return $this->deletedBy; }
    public function setDeletedBy(?int $deletedBy): void { $this->deletedBy = $deletedBy; }

    public function getAuthorName(): string { return $this->authorName; }
    public function setAuthorName(string $authorName): void { $this->authorName = $authorName; }

    public function getAuthorRole(): string { return $this->authorRole; }
    public function setAuthorRole(string $authorRole): void { $this->authorRole = $authorRole; }

    public function getCommentsCount(): int { return $this->commentsCount; }
    public function setCommentsCount(int $commentsCount): void { $this->commentsCount = $commentsCount; }

    public function getLikesCount(): int { return $this->likesCount; }
    public function setLikesCount(int $likesCount): void { $this->likesCount = $likesCount; }

    public function getBookmarksCount(): int { return $this->bookmarksCount; }
    public function setBookmarksCount(int $bookmarksCount): void { $this->bookmarksCount = $bookmarksCount; }

    public function isLiked(): bool { return $this->isLiked; }
    public function setIsLiked(bool $liked): void { $this->isLiked = $liked; }

    public function isBookmarked(): bool { return $this->isBookmarked; }
    public function setIsBookmarked(bool $bookmarked): void { $this->isBookmarked = $bookmarked; }

    /** @return array<int, array{id:int,name:string,slug:string}> */
    public function getTags(): array { return $this->tags; }
    /** @param array<int, array{id:int,name:string,slug:string}> $tags */
    public function setTags(array $tags): void { $this->tags = $tags; }

    /** @return array<int, array<string,mixed>> */
    public function getInteractiveBlocks(): array { return $this->interactiveBlocks; }
    /** @param array<int, array<string,mixed>> $blocks */
    public function setInteractiveBlocks(array $blocks): void { $this->interactiveBlocks = $blocks; }

    public function getRecommendationReason(): ?string { return $this->recommendationReason; }
    public function setRecommendationReason(?string $reason): void { $this->recommendationReason = $reason; }

    public function isPubliclyVisible(): bool
    {
        if ($this->isDeleted() || $this->status !== 'published') {
            return false;
        }
        if ($this->scheduledAt !== null && $this->scheduledAt !== '' && strtotime($this->scheduledAt) > time()) {
            return false;
        }
        return true;
    }

    public function getExcerpt(int $maxLength = 155): string
    {
        $plain = preg_replace('/[#*_`>\[\]\(\)]+/', '', $this->content) ?? $this->content;
        $plain = trim((string)preg_replace('/\s+/', ' ', $plain));
        return mb_strimwidth($plain, 0, $maxLength, '...');
    }

    public static function fromArray(array $row): self
    {
        $art = new self(
            (int)($row['id'] ?? 0),
            (string)($row['title'] ?? ''),
            (string)($row['content'] ?? ''),
            (string)($row['published_at'] ?? ''),
            (int)($row['author_id'] ?? 0),
            isset($row['recipe_id']) && $row['recipe_id'] !== null && $row['recipe_id'] !== '' ? (int)$row['recipe_id'] : null,
            (string)($row['author_name'] ?? 'HB Member'),
            (string)($row['author_role'] ?? 'user'),
            (int)($row['comments_count'] ?? 0)
        );
        $art->setSlug((string)($row['slug'] ?? ''));
        $art->setContentFormat((string)($row['content_format'] ?? 'plain'));
        $art->setStatus((string)($row['status'] ?? 'published'));
        $art->setCategoryId(isset($row['category_id']) && $row['category_id'] !== null && $row['category_id'] !== '' ? (int)$row['category_id'] : null);
        $art->setCategoryName(isset($row['category_name']) && $row['category_name'] !== '' ? (string)$row['category_name'] : null);
        $art->setCategoryColor(isset($row['category_color']) && $row['category_color'] !== '' ? (string)$row['category_color'] : null);
        $art->setCoverImage(isset($row['cover_image']) && $row['cover_image'] !== '' ? (string)$row['cover_image'] : null);
        $art->setCoverAlt(isset($row['cover_alt']) && $row['cover_alt'] !== '' ? (string)$row['cover_alt'] : null);
        $art->setIsFeatured(!empty($row['is_featured']));
        $art->setScheduledAt(isset($row['scheduled_at']) && $row['scheduled_at'] !== '' ? (string)$row['scheduled_at'] : null);
        $art->setUpdatedAt(isset($row['updated_at']) && $row['updated_at'] !== '' ? (string)$row['updated_at'] : null);
        $art->setReadingTimeMin((int)($row['reading_time_min'] ?? 1));
        $art->setViewsCount((int)($row['views_count'] ?? 0));
        $art->setDeletedAt(isset($row['deleted_at']) && $row['deleted_at'] !== '' ? (string)$row['deleted_at'] : null);
        $art->setDeletedBy(isset($row['deleted_by']) && $row['deleted_by'] !== null && $row['deleted_by'] !== '' ? (int)$row['deleted_by'] : null);
        $art->setLikesCount((int)($row['likes_count'] ?? 0));
        $art->setBookmarksCount((int)($row['bookmarks_count'] ?? 0));
        $art->setIsLiked(!empty($row['is_liked']));
        $art->setIsBookmarked(!empty($row['is_bookmarked']));
        return $art;
    }
}
