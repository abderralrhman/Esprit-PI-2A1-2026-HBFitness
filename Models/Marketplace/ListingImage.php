<?php
declare(strict_types=1);

/**
 * Models/Marketplace/ListingImage.php
 * Encapsulated OOP entity for the 1:N `listing_image` gallery relationship (Listing 1:N ListingImage).
 */
final class ListingImage
{
    private int $id;
    private int $listingId;
    private string $imagePath;
    private int $sortOrder;
    private bool $isPrimary;
    private string $createdAt;

    public function __construct(
        int $id,
        int $listingId,
        string $imagePath,
        int $sortOrder = 0,
        bool $isPrimary = false,
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->listingId = $listingId;
        $this->setImagePath($imagePath);
        $this->setSortOrder($sortOrder);
        $this->isPrimary = $isPrimary;
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (int)($row['listing_id'] ?? 0),
            (string)($row['image_path'] ?? ''),
            max(0, (int)($row['sort_order'] ?? 0)),
            !empty($row['is_primary']),
            (string)($row['created_at'] ?? '')
        );
    }

    public function getId(): int { return $this->id; }
    public function getListingId(): int { return $this->listingId; }
    public function getImagePath(): string { return $this->imagePath; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function isPrimary(): bool { return $this->isPrimary; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setImagePath(string $imagePath): void
    {
        $clean = ltrim(str_replace('\\', '/', trim($imagePath)), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            throw new InvalidArgumentException('Invalid image path.');
        }
        $this->imagePath = $clean;
    }

    public function setSortOrder(int $sortOrder): void
    {
        if ($sortOrder < 0) {
            throw new InvalidArgumentException('Sort order must be non-negative.');
        }
        $this->sortOrder = $sortOrder;
    }

    public function setPrimary(bool $isPrimary): void
    {
        $this->isPrimary = $isPrimary;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'listingId' => $this->listingId,
            'imagePath' => $this->imagePath,
            'sortOrder' => $this->sortOrder,
            'isPrimary' => $this->isPrimary,
            'createdAt' => $this->createdAt,
        ];
    }
}
