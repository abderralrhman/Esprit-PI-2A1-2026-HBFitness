<?php
declare(strict_types=1);

/**
 * Models/Marketplace/EquipmentCategory.php
 * Encapsulated Marketplace EquipmentCategory entity mapped to `equipment_category`.
 */
final class EquipmentCategory
{
    public function __construct(
        private int $id,
        private string $name,
        private string $label,
        private string $icon,
        private string $description,
        private int $listingCount = 0
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getLabel(): string { return $this->label; }
    public function getIcon(): string { return $this->icon; }
    public function getDescription(): string { return $this->description; }
    public function getListingCount(): int { return $this->listingCount; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->label,
            'icon' => $this->icon,
            'description' => $this->description,
            'count' => $this->listingCount,
        ];
    }
}
