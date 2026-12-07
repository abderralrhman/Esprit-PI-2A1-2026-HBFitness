<?php
declare(strict_types=1);

/**
 * Models/Blog/Tag.php
 * Pure OOP Entity Model for Blog Tags (M:N with Article via article_tags)
 */
class Tag
{
    private int $id;
    private string $name;
    private string $slug;
    private string $createdAt;
    private int $articlesCount;

    public function __construct(
        int $id = 0,
        string $name = '',
        string $slug = '',
        string $createdAt = '',
        int $articlesCount = 0
    ) {
        $this->id            = $id;
        $this->name          = $name;
        $this->slug          = $slug;
        $this->createdAt     = $createdAt;
        $this->articlesCount = $articlesCount;
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getArticlesCount(): int { return $this->articlesCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (string)($row['name'] ?? ''),
            (string)($row['slug'] ?? ''),
            (string)($row['created_at'] ?? ''),
            (int)($row['articles_count'] ?? 0)
        );
    }
}
