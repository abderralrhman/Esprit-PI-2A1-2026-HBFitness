<?php
declare(strict_types=1);

/**
 * Models/Marketplace/MarketOrder.php
 * Encapsulated Marketplace MarketOrder entity mapped to `market_order` with
 * order quantity, immutable price snapshots, provenance, and stock deduction/restoration flags.
 */
final class MarketOrder
{
    public function __construct(
        private int $id,
        private string $reference,
        private int $listingId,
        private ?int $buyerId,
        private string $item,
        private string $buyer,
        private string $date,
        private string $dateIso,
        private float $amount,
        private string $status,
        private string $icon,
        private int $quantity = 1,
        private ?float $unitPrice = null,
        private string $priceSource = 'legacy_migration',
        private bool $stockDeducted = false,
        private bool $stockRestored = false
    ) {
        if ($this->unitPrice === null) {
            $this->unitPrice = $this->quantity > 0 ? round($this->amount / $this->quantity, 2) : $this->amount;
        }
    }

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getListingId(): int { return $this->listingId; }
    public function getBuyerId(): ?int { return $this->buyerId; }
    public function getItem(): string { return $this->item; }
    public function getBuyer(): string { return $this->buyer; }
    public function getDate(): string { return $this->date; }
    public function getDateIso(): string { return $this->dateIso; }
    public function getAmount(): float { return $this->amount; }
    public function getStatus(): string { return $this->status; }
    public function getIcon(): string { return $this->icon; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPrice(): float { return (float)$this->unitPrice; }
    public function getPriceSource(): string { return $this->priceSource; }
    public function isStockDeducted(): bool { return $this->stockDeducted; }
    public function isStockRestored(): bool { return $this->stockRestored; }

    public function isGuestOrder(): bool
    {
        return $this->buyerId === null;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'listingId' => $this->listingId,
            'buyerId' => $this->buyerId,
            'isGuest' => $this->isGuestOrder(),
            'item' => $this->item,
            'buyer' => $this->buyer,
            'date' => $this->date,
            'dateIso' => $this->dateIso,
            'amount' => $this->amount,
            'quantity' => $this->quantity,
            'unitPrice' => (float)$this->unitPrice,
            'priceSource' => $this->priceSource,
            'stockDeducted' => $this->stockDeducted,
            'stockRestored' => $this->stockRestored,
            'status' => $this->status,
            'icon' => $this->icon,
        ];
    }
}
