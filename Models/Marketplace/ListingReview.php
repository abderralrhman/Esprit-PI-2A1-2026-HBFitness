<?php
declare(strict_types=1);

/**
 * Models/Marketplace/ListingReview.php
 * Encapsulated Marketplace ListingReview entity mapped to `listing_review`.
 */
final class ListingReview
{
    public function __construct(
        private int $id,
        private int $listingId,
        private int $userId,
        private int $rating,
        private string $comment,
        private string $authorName,
        private string $createdAt,
        private string $updatedAt,
        private ?string $listingTitle = null
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getListingId(): int { return $this->listingId; }
    public function getUserId(): int { return $this->userId; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getListingTitle(): ?string { return $this->listingTitle; }

    public function isPositive(): bool
    {
        return $this->rating >= 4;
    }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            listingId: (int) ($row['listing_id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            rating: (int) ($row['rating'] ?? 0),
            comment: (string) ($row['comment'] ?? ''),
            authorName: (string) ($row['author_name'] ?? 'Member'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
            listingTitle: isset($row['listing_title']) ? (string) $row['listing_title'] : null
        );
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'listing_id' => $this->listingId,
            'user_id' => $this->userId,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'author_name' => $this->authorName,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'is_positive' => $this->isPositive(),
        ];
        if ($this->listingTitle !== null) {
            $data['listing_title'] = $this->listingTitle;
        }
        return $data;
    }
}
