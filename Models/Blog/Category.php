<?php
declare(strict_types=1);

/**
 * Models/Blog/Category.php
 * Pure OOP Entity Model for Blog Categories
 */
class Category
{
    private int $id;
    private string $name;
    private string $slug;
    private ?string $description;
    private string $color;
    private string $createdAt;
    private int $articlesCount;

    public function __construct(
        int $id = 0,
        string $name = '',
        string $slug = '',
        ?string $description = null,
        string $color = '#E8405E',
        string $createdAt = '',
        int $articlesCount = 0
    ) {
        $this->id            = $id;
        $this->name          = $name;
        $this->slug          = $slug;
        $this->description   = $description;
        $this->color         = $color;
        $this->createdAt     = $createdAt;
        $this->articlesCount = $articlesCount;
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug; }
    public function getDescription(): ?string { return $this->description; }
    public function getColor(): string { return $this->color; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getArticlesCount(): int { return $this->articlesCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (string)($row['name'] ?? ''),
            (string)($row['slug'] ?? ''),
            isset($row['description']) && $row['description'] !== '' ? (string)$row['description'] : null,
            (string)($row['color'] ?? '#E8405E'),
            (string)($row['created_at'] ?? ''),
            (int)($row['articles_count'] ?? 0)
        );
    }
}
