<?php
declare(strict_types=1);

/**
 * Models/Marketplace/Listing.php
 * Encapsulated Marketplace Listing entity mapped to `listing` with 1:N `ListingImage` gallery
 * and quantity-based stock management (`stock_quantity`).
 */
final class Listing
{
    /**
     * @param list<array<string,mixed>> $images
     */
    public function __construct(
        private int $id,
        private string $title,
        private string $description,
        private string $category,
        private string $categoryLabel,
        private float $price,
        private ?int $sellerId,
        private string $seller,
        private string $condition,
        private string $status,
        private string $icon,
        private string $date,
        private int $stockQuantity = 1,
        private array $images = [],
        private ?string $primaryImage = null
    ) {
        if ($this->primaryImage === null && $this->images !== []) {
            foreach ($this->images as $img) {
                if (!empty($img['isPrimary']) && !empty($img['imagePath'])) {
                    $this->primaryImage = (string)$img['imagePath'];
                    break;
                }
            }
            if ($this->primaryImage === null && !empty($this->images[0]['imagePath'])) {
                $this->primaryImage = (string)$this->images[0]['imagePath'];
            }
        }
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getCategoryLabel(): string { return $this->categoryLabel; }
    public function getPrice(): float { return $this->price; }
    public function getSellerId(): ?int { return $this->sellerId; }
    public function getSeller(): string { return $this->seller; }
    public function getCondition(): string { return $this->condition; }
    public function getStatus(): string { return $this->status; }
    public function getIcon(): string { return $this->icon; }
    public function getDate(): string { return $this->date; }
    public function getStockQuantity(): int { return $this->stockQuantity; }
    public function getImages(): array { return $this->images; }
    public function getPrimaryImage(): ?string { return $this->primaryImage; }

    public function isAvailable(): bool
    {
        return $this->status === 'Available' && $this->stockQuantity > 0;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'categoryLabel' => $this->categoryLabel,
            'price' => $this->price,
            'sellerId' => $this->sellerId,
            'seller' => $this->seller,
            'condition' => $this->condition,
            'status' => $this->status,
            'icon' => $this->icon,
            'date' => $this->date,
            'stockQuantity' => $this->stockQuantity,
            'images' => $this->images,
            'primaryImage' => $this->primaryImage,
            'isPurchasable' => $this->isAvailable(),
        ];
    }
}
