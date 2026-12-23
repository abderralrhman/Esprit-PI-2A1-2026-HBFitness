<?php
declare(strict_types=1);

/**
 * Models/Nutrition/RecipeStep.php
 * Encapsulated Nutrition RecipeStep entity mapped to `recipe_steps`.
 */
final class RecipeStep
{
    public function __construct(
        private int $id,
        private int $recipeId,
        private string $file
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getRecipeId(): int { return $this->recipeId; }
    public function getFile(): string { return $this->file; }

    public function getExtension(): string
    {
        return strtolower(pathinfo($this->file, PATHINFO_EXTENSION));
    }

    public function getFileKind(): string
    {
        $ext = $this->getExtension();
        if (in_array($ext, ['mp4', 'webm'], true)) {
            return 'video';
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'image';
        }
        if ($ext === 'pdf') {
            return 'pdf';
        }
        return 'other';
    }

    public function isVideo(): bool { return $this->getFileKind() === 'video'; }
    public function isImage(): bool { return $this->getFileKind() === 'image'; }
    public function isPdf(): bool { return $this->getFileKind() === 'pdf'; }

    public static function fromArray(array $row, int $defaultRecipeId = 0): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (int)($row['recipe_id'] ?? $defaultRecipeId),
            (string)($row['file'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'file' => $this->file,
            'kind' => $this->getFileKind(),
        ];
    }
}
