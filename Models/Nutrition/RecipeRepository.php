<?php
declare(strict_types=1);

require_once __DIR__ . '/Recipe.php';
require_once __DIR__ . '/RecipeStep.php';

/**
 * Models/RecipeRepository.php
 * Nutrition module data access. Two entities:
 *   - recipes       (the category is a simple attribute of the recipe)
 *   - recipe_steps  (each step is one uploaded file: video, image or document)
 * Same pattern as SessionRepository: constructor-injected PDO,
 * prepared statements only. Schema is managed canonically by hbfitess.sql.
 */
final class RecipeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    // =========================================================================
    // RECIPES
    // =========================================================================

    /** Lists recipes with their author (SQL JOIN). Optional filters. */
    public function recipes(?string $category = null, ?string $search = null, ?int $authorId = null, string $sort = 'recent', ?int $limit = null, int $offset = 0): array
    {
        $conditions = [];
        $parameters = [];

        if ($category !== null && $category !== '') {
            $conditions[] = 'r.category = ?';
            $parameters[] = $category;
        }
        if ($search !== null && $search !== '') {
            $conditions[] = '(r.title LIKE ? OR r.description LIKE ? OR r.category LIKE ?)';
            $term = '%' . $search . '%';
            array_push($parameters, $term, $term, $term);
        }
        if ($authorId !== null) {
            $conditions[] = 'r.author_id = ?';
            $parameters[] = $authorId;
        }

        $sql = 'SELECT r.id, r.title, r.description, r.category, r.prep_minutes, r.servings,
                       r.calories, r.protein_g, r.carbs_g, r.fat_g, r.created_at, r.author_id,
                       u.full_name AS author,
                       COUNT(rs.id) AS steps_count
                FROM recipes r
                JOIN users u ON u.id = r.author_id
                LEFT JOIN recipe_steps rs ON rs.recipe_id = r.id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' GROUP BY r.id, r.title, r.description, r.category, r.prep_minutes, r.servings,
                           r.calories, r.protein_g, r.carbs_g, r.fat_g, r.created_at, r.author_id, u.full_name';
        $order = match ($sort) {
            'calories_asc' => 'r.calories ASC, r.id DESC',
            'calories_desc' => 'r.calories DESC, r.id DESC',
            'protein' => 'r.protein_g DESC, r.id DESC',
            'prep' => 'r.prep_minutes ASC, r.id DESC',
            default => 'r.created_at DESC, r.id DESC',
        };
        $sql .= ' ORDER BY ' . $order;
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return array_map([$this, 'formatRecipe'], $statement->fetchAll());
    }

    /** Count recipes matching the public browser filters. */
    public function countRecipes(?string $category, string $search): int
    {
        $conditions = [];
        $parameters = [];
        if ($category !== null && $category !== '') {
            $conditions[] = 'category = ?';
            $parameters[] = $category;
        }
        if ($search !== '') {
            $conditions[] = '(title LIKE ? OR description LIKE ? OR category LIKE ?)';
            $term = '%' . $search . '%';
            array_push($parameters, $term, $term, $term);
        }
        $sql = 'SELECT COUNT(*) FROM recipes';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (int)$statement->fetchColumn();
    }

    /** One recipe with its steps (files), or null. */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.id, r.title, r.description, r.category, r.prep_minutes, r.servings,
                    r.calories, r.protein_g, r.carbs_g, r.fat_g, r.created_at, r.author_id,
                    u.full_name AS author
             FROM recipes r
             JOIN users u ON u.id = r.author_id
             WHERE r.id = ?'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        $recipe = $this->formatRecipe($row);
        $recipe['steps'] = $this->steps($id);

        return $recipe;
    }

    /** @return array<int, array{id:int, file:string}> steps in the order they were added */
    public function steps(int $recipeId): array
    {
        $statement = $this->pdo->prepare('SELECT id, recipe_id, `file` FROM recipe_steps WHERE recipe_id = ? ORDER BY id');
        $statement->execute([$recipeId]);

        return array_map(
            static fn (array $row): array => RecipeStep::fromArray($row, $recipeId)->toArray(),
            $statement->fetchAll()
        );
    }

    /**
     * Finds one step belonging to a specific recipe, including its 1-based display position.
     *
     * @return array{id:int, recipe_id:int, file:string, position:int}|null
     */
    public function findStep(int $stepId, int $recipeId): ?array
    {
        if ($stepId < 1 || $recipeId < 1) {
            return null;
        }
        foreach ($this->steps($recipeId) as $index => $step) {
            if ($step['id'] === $stepId) {
                return [
                    'id' => $step['id'],
                    'recipe_id' => $recipeId,
                    'file' => $step['file'],
                    'position' => $index + 1,
                ];
            }
        }
        return null;
    }

    /**
     * Transactionally replaces a single step's media path in place (preserving step ID and order).
     * Locks parent recipe and target step FOR UPDATE to prevent concurrent inconsistencies.
     *
     * @return string|null previous file path to clean up post-commit, or null if recipe/step not found
     */
    public function replaceStepFile(int $stepId, int $recipeId, string $newFile): ?string
    {
        if ($stepId < 1 || $recipeId < 1 || trim($newFile) === '') {
            return null;
        }
        $this->pdo->beginTransaction();
        try {
            $recipeLock = $this->pdo->prepare('SELECT id FROM recipes WHERE id = ? FOR UPDATE');
            $recipeLock->execute([$recipeId]);
            if (!$recipeLock->fetchColumn()) {
                $this->pdo->rollBack();
                return null;
            }

            $stepLock = $this->pdo->prepare(
                'SELECT id, `file` FROM recipe_steps WHERE id = ? AND recipe_id = ? FOR UPDATE'
            );
            $stepLock->execute([$stepId, $recipeId]);
            $row = $stepLock->fetch();
            if ($row === false) {
                $this->pdo->rollBack();
                return null;
            }

            $oldFile = (string)$row['file'];
            $update = $this->pdo->prepare(
                'UPDATE recipe_steps SET `file` = ? WHERE id = ? AND recipe_id = ?'
            );
            $update->execute([$newFile, $stepId, $recipeId]);
            $this->pdo->commit();

            return $oldFile;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /** @param string[] $files stored file paths (one step each) */
    public function create(array $data, int $authorId, array $files = []): int
    {
        $this->pdo->beginTransaction();
        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO recipes (title, description, category, author_id, prep_minutes,
                                      servings, calories, protein_g, carbs_g, fat_g)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $data['title'], $data['description'], $data['category'], $authorId,
                $data['prep_minutes'], $data['servings'], $data['calories'],
                $data['protein_g'], $data['carbs_g'], $data['fat_g'],
            ]);
            $recipeId = (int)$this->pdo->lastInsertId();
            $this->addSteps($recipeId, $files);
            $this->pdo->commit();

            return $recipeId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Updates a recipe, adds new step files and removes the chosen steps.
     *
     * @param string[] $newFiles      stored paths to add as new steps
     * @param int[]    $removeStepIds ids of steps to delete
     * @return string[]|false file paths of the removed steps (delete them from disk), or false if not found
     */
    public function update(int $id, array $data, array $newFiles = [], array $removeStepIds = []): array|false
    {
        $this->pdo->beginTransaction();
        try {
            $exists = $this->pdo->prepare('SELECT 1 FROM recipes WHERE id = ? FOR UPDATE');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            $update = $this->pdo->prepare(
                'UPDATE recipes
                 SET title = ?, description = ?, category = ?, prep_minutes = ?, servings = ?,
                     calories = ?, protein_g = ?, carbs_g = ?, fat_g = ?
                 WHERE id = ?'
            );
            $update->execute([
                $data['title'], $data['description'], $data['category'], $data['prep_minutes'],
                $data['servings'], $data['calories'], $data['protein_g'], $data['carbs_g'],
                $data['fat_g'], $id,
            ]);

            $removedFiles = [];
            if ($removeStepIds !== []) {
                $delete = $this->pdo->prepare('DELETE FROM recipe_steps WHERE id = ? AND recipe_id = ?');
                foreach ($this->steps($id) as $step) {
                    if (in_array($step['id'], $removeStepIds, true)) {
                        $delete->execute([$step['id'], $id]);
                        $removedFiles[] = $step['file'];
                    }
                }
            }
            $this->addSteps($id, $newFiles);
            $this->pdo->commit();

            return $removedFiles;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /** Adds a single validated media step to an existing recipe. */
    public function addSingleStep(int $recipeId, string $file): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO recipe_steps (recipe_id, file) VALUES (?, ?)');
        $stmt->execute([$recipeId, $file]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Deletes a single step from a recipe and returns its file path for safe reference-counted cleanup. */
    public function deleteSingleStep(int $stepId, int $recipeId): ?string
    {
        $step = $this->findStep($stepId, $recipeId);
        if (!$step) {
            return null;
        }
        $stmt = $this->pdo->prepare('DELETE FROM recipe_steps WHERE id = ? AND recipe_id = ?');
        $stmt->execute([$stepId, $recipeId]);
        return $stmt->rowCount() === 1 ? (string)$step['file'] : null;
    }

    /**
     * Deletes a recipe (its steps are removed by the foreign key cascade).
     *
     * @return string[]|null the file paths that were attached (delete them from disk), or null if not found
     */
    public function delete(int $id): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $exists = $this->pdo->prepare('SELECT 1 FROM recipes WHERE id = ? FOR UPDATE');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) {
                $this->pdo->rollBack();
                return null;
            }

            $files = array_column($this->steps($id), 'file');

            $delete = $this->pdo->prepare('DELETE FROM recipes WHERE id = ?');
            $delete->execute([$id]);
            $deleted = $delete->rowCount() === 1;
            $this->pdo->commit();

            return $deleted ? $files : null;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /** @param string[] $files */
    private function addSteps(int $recipeId, array $files): void
    {
        $insert = $this->pdo->prepare('INSERT INTO recipe_steps (recipe_id, `file`) VALUES (?, ?)');
        foreach ($files as $file) {
            $insert->execute([$recipeId, $file]);
        }
    }

    // =========================================================================
    // STATS & FORMATTING
    // =========================================================================

    public function stats(?int $authorId = null): array
    {
        $where = $authorId === null ? '' : ' WHERE author_id = ?';
        $parameters = $authorId === null ? [] : [$authorId];

        $recipes = $this->pdo->prepare(
            'SELECT COUNT(*) AS recipe_count, COALESCE(AVG(calories), 0) AS avg_calories FROM recipes' . $where
        );
        $recipes->execute($parameters);
        $row = $recipes->fetch() ?: ['recipe_count' => 0, 'avg_calories' => 0];

        $steps = $this->pdo->prepare(
            'SELECT COUNT(*) FROM recipe_steps s JOIN recipes r ON r.id = s.recipe_id'
            . ($authorId === null ? '' : ' WHERE r.author_id = ?')
        );
        $steps->execute($parameters);

        return [
            'recipes' => (int)$row['recipe_count'],
            'avg_calories' => (int)round((float)$row['avg_calories']),
            'steps' => (int)$steps->fetchColumn(),
        ];
    }

    public function countStepFileReferences(string $filePath): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM recipe_steps WHERE `file` = ?');
        $stmt->execute([$filePath]);
        return (int)$stmt->fetchColumn();
    }

    private function formatRecipe(array $row): array
    {
        return Recipe::fromArray($row)->toArray();
    }
}
