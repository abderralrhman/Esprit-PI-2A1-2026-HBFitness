<?php
declare(strict_types=1);

/**
 * Models/Blog/Comment.php
 * Pure OOP Entity Model (no SQL queries, no session/auth logic, no HTML)
 * Extended with replies (parent_id), moderation_status, pinning, likes, reports,
 * edit indicator (updated_at), and soft delete (deleted_at).
 */
class Comment
{
    private int $id;
    private string $content;
    private string $createdAt;
    private ?string $updatedAt;
    private int $articleId;
    private int $userId;
    private ?int $parentId;
    private string $moderationStatus;
    private bool $isPinned;
    private ?string $deletedAt;

    // Joined / computed display fields
    private string $authorName;
    private string $authorRole;
    private string $articleTitle;
    private int $likesCount;
    private bool $isLiked;
    private int $openReportsCount;
    /** @var Comment[] */
    private array $replies;

    public function __construct(
        int $id = 0,
        string $content = '',
        string $createdAt = '',
        int $articleId = 0,
        int $userId = 0,
        string $authorName = '',
        string $authorRole = 'user',
        string $articleTitle = ''
    ) {
        $this->id               = $id;
        $this->content          = $content;
        $this->createdAt        = $createdAt;
        $this->updatedAt        = null;
        $this->articleId        = $articleId;
        $this->userId           = $userId;
        $this->parentId         = null;
        $this->moderationStatus = 'visible';
        $this->isPinned         = false;
        $this->deletedAt        = null;
        $this->authorName       = $authorName;
        $this->authorRole       = $authorRole;
        $this->articleTitle     = $articleTitle;
        $this->likesCount       = 0;
        $this->isLiked          = false;
        $this->openReportsCount = 0;
        $this->replies          = [];
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getContent(): string { return $this->content; }
    public function setContent(string $content): void { $this->content = $content; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function setUpdatedAt(?string $updatedAt): void { $this->updatedAt = $updatedAt; }
    public function isEdited(): bool { return $this->updatedAt !== null && $this->updatedAt !== ''; }

    public function getArticleId(): int { return $this->articleId; }
    public function setArticleId(int $articleId): void { $this->articleId = $articleId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getParentId(): ?int { return $this->parentId; }
    public function setParentId(?int $parentId): void { $this->parentId = $parentId; }

    public function getModerationStatus(): string { return $this->moderationStatus; }
    public function setModerationStatus(string $status): void { $this->moderationStatus = $status; }

    public function isPinned(): bool { return $this->isPinned; }
    public function setIsPinned(bool $pinned): void { $this->isPinned = $pinned; }

    public function getDeletedAt(): ?string { return $this->deletedAt; }
    public function setDeletedAt(?string $deletedAt): void { $this->deletedAt = $deletedAt; }
    public function isDeleted(): bool { return $this->deletedAt !== null && $this->deletedAt !== ''; }

    public function getAuthorName(): string { return $this->authorName; }
    public function setAuthorName(string $authorName): void { $this->authorName = $authorName; }

    public function getAuthorRole(): string { return $this->authorRole; }
    public function setAuthorRole(string $authorRole): void { $this->authorRole = $authorRole; }

    public function getArticleTitle(): string { return $this->articleTitle; }
    public function setArticleTitle(string $articleTitle): void { $this->articleTitle = $articleTitle; }

    public function getLikesCount(): int { return $this->likesCount; }
    public function setLikesCount(int $count): void { $this->likesCount = $count; }

    public function isLiked(): bool { return $this->isLiked; }
    public function setIsLiked(bool $liked): void { $this->isLiked = $liked; }

    public function getOpenReportsCount(): int { return $this->openReportsCount; }
    public function setOpenReportsCount(int $count): void { $this->openReportsCount = $count; }

    /** @return Comment[] */
    public function getReplies(): array { return $this->replies; }
    /** @param Comment[] $replies */
    public function setReplies(array $replies): void { $this->replies = $replies; }
    public function addReply(Comment $reply): void { $this->replies[] = $reply; }

    public static function fromArray(array $row): self
    {
        $c = new self(
            (int)($row['id'] ?? 0),
            (string)($row['content'] ?? ''),
            (string)($row['created_at'] ?? ''),
            (int)($row['article_id'] ?? 0),
            (int)($row['user_id'] ?? 0),
            (string)($row['author_name'] ?? 'HB Member'),
            (string)($row['author_role'] ?? 'user'),
            (string)($row['article_title'] ?? '')
        );
        $c->setUpdatedAt(isset($row['updated_at']) && $row['updated_at'] !== '' ? (string)$row['updated_at'] : null);
        $c->setParentId(isset($row['parent_id']) && $row['parent_id'] !== null && $row['parent_id'] !== '' ? (int)$row['parent_id'] : null);
        $c->setModerationStatus((string)($row['moderation_status'] ?? 'visible'));
        $c->setIsPinned(!empty($row['is_pinned']));
        $c->setDeletedAt(isset($row['deleted_at']) && $row['deleted_at'] !== '' ? (string)$row['deleted_at'] : null);
        $c->setLikesCount((int)($row['likes_count'] ?? 0));
        $c->setIsLiked(!empty($row['is_liked']));
        $c->setOpenReportsCount((int)($row['open_reports_count'] ?? 0));
        return $c;
    }
}
