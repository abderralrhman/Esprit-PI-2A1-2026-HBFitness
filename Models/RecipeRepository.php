<?php
declare(strict_types=1);

/**
 * Models/RecipeRepository.php
 * Nutrition module data access. Two entities:
 *   - recipes       (the category is a simple attribute of the recipe)
 *   - recipe_steps  (each step is one uploaded file: video, image or document)
 * Same pattern as SessionRepository: constructor-injected PDO,
 * prepared statements only, tables created if missing.
 */
final class RecipeRepository
{
    public function __construct(private PDO $pdo)
    {
        // Schema is managed canonically by hbfitess.sql; no per-request DDL.
    }

    private function ensureTables(): void
    {
        $this->assertNoLegacySchema();

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS recipes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(150) NOT NULL,
                description TEXT NOT NULL,
                category VARCHAR(40) NOT NULL,
                author_id INT UNSIGNED NOT NULL,
                prep_minutes SMALLINT UNSIGNED NOT NULL,
                servings TINYINT UNSIGNED NOT NULL DEFAULT 1,
                calories SMALLINT UNSIGNED NOT NULL,
                protein_g DECIMAL(5,1) NOT NULL DEFAULT 0,
                carbs_g DECIMAL(5,1) NOT NULL DEFAULT 0,
                fat_g DECIMAL(5,1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_recipes_category (category),
                KEY idx_recipes_author (author_id),
                CONSTRAINT fk_recipes_author FOREIGN KEY (author_id) REFERENCES users(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS recipe_steps (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                recipe_id INT UNSIGNED NOT NULL,
                `file` VARCHAR(255) NOT NULL,
                PRIMARY KEY (id),
                KEY idx_recipe_steps_recipe (recipe_id),
                CONSTRAINT fk_recipe_steps_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * Tables from the previous version (separate categories table, text steps)
     * cannot be upgraded automatically. Stop with a clear message instead of failing later.
     */
    private function assertNoLegacySchema(): void
    {
        $legacy = $this->pdo->query("SHOW TABLES LIKE 'recipe_categories'")->fetchColumn() !== false;

        if (!$legacy && $this->pdo->query("SHOW TABLES LIKE 'recipes'")->fetchColumn() !== false) {
            $legacy = $this->pdo->query("SHOW COLUMNS FROM recipes LIKE 'category_id'")->fetchColumn() !== false;
        }
        if (!$legacy && $this->pdo->query("SHOW TABLES LIKE 'recipe_steps'")->fetchColumn() !== false) {
            $legacy = $this->pdo->query("SHOW COLUMNS FROM recipe_steps LIKE 'instruction'")->fetchColumn() !== false;
        }

        if ($legacy) {
            throw new RuntimeException(
                'Old nutrition tables detected. In phpMyAdmin, run nutrition_reset.sql '
                . '(or drop recipe_ingredients, recipe_steps, recipes and recipe_categories), then reload this page.'
            );
        }
    }

    // =========================================================================
    // RECIPES
    // =========================================================================

    /** Lists recipes with their author (SQL JOIN). Optional filters. */
    public function recipes(?string $category = null, ?string $search = null, ?int $authorId = null): array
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
                       u.full_name AS author
                FROM recipes r
                JOIN users u ON u.id = r.author_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return array_map([$this, 'formatRecipe'], $statement->fetchAll());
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
        $statement = $this->pdo->prepare('SELECT id, `file` FROM recipe_steps WHERE recipe_id = ? ORDER BY id');
        $statement->execute([$recipeId]);

        return array_map(static fn (array $row): array => [
            'id' => (int)$row['id'],
            'file' => $row['file'],
        ], $statement->fetchAll());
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

    private function formatRecipe(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'category' => $row['category'],
            'author_id' => (int)$row['author_id'],
            'author' => $row['author'],
            'prep_minutes' => (int)$row['prep_minutes'],
            'servings' => (int)$row['servings'],
            'calories' => (int)$row['calories'],
            'protein_g' => (float)$row['protein_g'],
            'carbs_g' => (float)$row['carbs_g'],
            'fat_g' => (float)$row['fat_g'],
            'date' => date('Y-m-d', strtotime((string)$row['created_at'])),
        ];
    }
}
