<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

// Run with php Controllers/Commands/tests/nutrition_browse.php (requires pdo_sqlite).
require_once __DIR__ . '/../../../Models/Nutrition/RecipeRepository.php';

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, full_name TEXT NOT NULL)');
$pdo->exec('CREATE TABLE recipes (id INTEGER PRIMARY KEY, title TEXT, description TEXT,
    category TEXT, author_id INTEGER, prep_minutes INTEGER, servings INTEGER, calories INTEGER,
    protein_g REAL, carbs_g REAL, fat_g REAL, created_at TEXT)');
$pdo->exec('CREATE TABLE recipe_steps (id INTEGER PRIMARY KEY, recipe_id INTEGER, file TEXT)');
$pdo->exec("INSERT INTO users VALUES (1, 'Coach')");
$pdo->exec("INSERT INTO recipes VALUES
    (1, 'Oat bowl', 'Fruit breakfast', 'Breakfast', 1, 15, 2, 300, 10, 44, 8, '2026-01-01'),
    (2, 'Chicken bowl', 'Rice lunch', 'Lunch', 1, 25, 1, 500, 40, 49, 12, '2026-01-02'),
    (3, 'Egg bowl', 'Quick breakfast', 'Breakfast', 1, 10, 1, 200, 20, 12, 8, '2026-01-03')");
$pdo->exec("INSERT INTO recipe_steps VALUES (1, 1, 'uploads/recipes/example.jpg')");

$repo = new RecipeRepository($pdo);
$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$ids = static fn (array $rows): array => array_column($rows, 'id');
$check($repo->countRecipes(null, '') === 3, 'Total count');
$check($repo->countRecipes('Breakfast', 'bowl') === 2, 'Filtered count');
$check($repo->countRecipes('Lunch', 'fruit') === 0, 'Empty count');
$check($ids($repo->recipes(null, '', null, 'recent', 2, 0)) === [3, 2], 'Recent first');
$check($ids($repo->recipes(null, '', null, 'recent', 2, 2)) === [1], 'Second page');
$check($ids($repo->recipes(null, '', null, 'calories_asc')) === [3, 1, 2], 'Calories ascending');
$check($ids($repo->recipes(null, '', null, 'calories_desc')) === [2, 1, 3], 'Calories descending');
$check($ids($repo->recipes(null, '', null, 'protein')) === [2, 3, 1], 'Protein descending');
$check($ids($repo->recipes('Breakfast', 'bowl', null, 'prep')) === [3, 1], 'Filtered preparation time');
$check($ids($repo->recipes(null, '', 999)) === [], 'Author filter remains available');
$check(Recipe::estimateMacroCalories(10, 44, 8) === 288.0, 'Macro estimate');
$check(Recipe::isCalorieConsistentWithMacros(300, 10, 44, 8), 'Within tolerance');
$check(!Recipe::isCalorieConsistentWithMacros(500, 10, 44, 8), 'Outside tolerance');
echo "Nutrition browse tests passed.\n";
