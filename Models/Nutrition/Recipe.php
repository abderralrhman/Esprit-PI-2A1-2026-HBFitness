<?php
declare(strict_types=1);

/**
 * Models/Nutrition/Recipe.php
 * Encapsulated Nutrition Recipe entity mapped to `recipes`.
 */
final class Recipe
{
    public function __construct(
        private int $id,
        private string $title,
        private string $description,
        private string $category,
        private int $authorId,
        private string $author,
        private int $prepMinutes,
        private int $servings,
        private int $calories,
        private float $proteinG,
        private float $carbsG,
        private float $fatG,
        private string $createdAt,
        private int $stepsCount = 0
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getAuthorId(): int { return $this->authorId; }
    public function getAuthor(): string { return $this->author; }
    public function getPrepMinutes(): int { return $this->prepMinutes; }
    public function getServings(): int { return $this->servings; }
    public function getCalories(): int { return $this->calories; }
    public function getProteinG(): float { return $this->proteinG; }
    public function getCarbsG(): float { return $this->carbsG; }
    public function getFatG(): float { return $this->fatG; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getStepsCount(): int { return $this->stepsCount; }

    public function setTitle(string $title): void { $this->title = trim($title); }
    public function setDescription(string $description): void { $this->description = trim($description); }

    public function getFormattedDate(): string
    {
        return date('Y-m-d', strtotime($this->createdAt ?: 'now'));
    }

    public function getTotalBatchCalories(): int
    {
        return max(0, $this->calories * max(1, $this->servings));
    }

    /**
     * Estimates calories per serving from macronutrients (4 kcal/g protein & carbs, 9 kcal/g fat).
     */
    public static function estimateMacroCalories(float $proteinG, float $carbsG, float $fatG): float
    {
        return (4.0 * $proteinG) + (4.0 * $carbsG) + (9.0 * $fatG);
    }

    /**
     * Returns the allowed macro-calorie tolerance (minimum 20 kcal or 15% of estimated calories).
     */
    public static function macroCalorieTolerance(float $estimatedCalories): float
    {
        return max(20.0, $estimatedCalories * 0.15);
    }

    /**
     * Checks whether entered calories are consistent with macronutrients within inclusive tolerance.
     */
    public static function isCalorieConsistentWithMacros(float $enteredCalories, float $proteinG, float $carbsG, float $fatG): bool
    {
        if (!is_finite($enteredCalories) || !is_finite($proteinG) || !is_finite($carbsG) || !is_finite($fatG)) {
            return false;
        }
        $estimated = self::estimateMacroCalories($proteinG, $carbsG, $fatG);
        $tolerance = self::macroCalorieTolerance($estimated);

        return abs($enteredCalories - $estimated) <= ($tolerance + 1e-9);
    }

    /**
     * Computes macronutrient energy percentage split (4 kcal/g protein & carbs, 9 kcal/g fat).
     * @return array{protein_pct: int, carbs_pct: int, fat_pct: int}
     */
    public function getMacroCalorieSplit(): array
    {
        $pKcal = max(0.0, $this->proteinG) * 4.0;
        $cKcal = max(0.0, $this->carbsG) * 4.0;
        $fKcal = max(0.0, $this->fatG) * 9.0;
        $total = $pKcal + $cKcal + $fKcal;
        if ($total <= 0.0) {
            return ['protein_pct' => 0, 'carbs_pct' => 0, 'fat_pct' => 0];
        }
        $pPct = (int) round(($pKcal / $total) * 100);
        $cPct = min((int) round(($cKcal / $total) * 100), max(0, 100 - $pPct));
        $fPct = max(0, 100 - $pPct - $cPct);
        return ['protein_pct' => $pPct, 'carbs_pct' => $cPct, 'fat_pct' => $fPct];
    }

    public function getNutritionProfileLabel(): string
    {
        $split = $this->getMacroCalorieSplit();
        if ($split['protein_pct'] >= 30) {
            return 'High Protein';
        }
        if ($split['carbs_pct'] <= 25 && ($split['protein_pct'] + $split['fat_pct']) > 0) {
            return 'Low Carb';
        }
        if ($this->calories >= 600) {
            return 'Energy Rich';
        }
        return 'Balanced';
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (string)($row['title'] ?? ''),
            (string)($row['description'] ?? ''),
            (string)($row['category'] ?? ''),
            (int)($row['author_id'] ?? 0),
            (string)($row['author'] ?? ''),
            (int)($row['prep_minutes'] ?? 0),
            (int)($row['servings'] ?? 1),
            (int)($row['calories'] ?? 0),
            (float)($row['protein_g'] ?? 0.0),
            (float)($row['carbs_g'] ?? 0.0),
            (float)($row['fat_g'] ?? 0.0),
            (string)($row['created_at'] ?? ''),
            (int)($row['steps_count'] ?? 0)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'author_id' => $this->authorId,
            'author' => $this->author,
            'prep_minutes' => $this->prepMinutes,
            'servings' => $this->servings,
            'calories' => $this->calories,
            'protein_g' => $this->proteinG,
            'carbs_g' => $this->carbsG,
            'fat_g' => $this->fatG,
            'steps_count' => $this->stepsCount,
            'total_batch_calories' => $this->getTotalBatchCalories(),
            'macro_split' => $this->getMacroCalorieSplit(),
            'nutrition_profile' => $this->getNutritionProfileLabel(),
            'date' => $this->getFormattedDate(),
        ];
    }
}
