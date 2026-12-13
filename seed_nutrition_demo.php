<?php
declare(strict_types=1);

/**
 * seed_nutrition_demo.php
 * Adds demo recipes for the Nutrition module.
 *
 * - Local use only (localhost or command line).
 * - Safe to run several times: a recipe whose title already exists is skipped.
 * - Nutrition values are approximate and meant for demonstration only.
 * - Steps are uploaded files, so the demo recipes start without steps:
 *   add a video or image to a recipe from the Back Office (Edit recipe).
 *
 * Run from the browser:  http://localhost/<project-folder>/seed_nutrition_demo.php
 * or from a terminal:    C:\xampp\php\php.exe seed_nutrition_demo.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This seeder can only be run from the command line.');
}

$targetDb = getenv('HBFITESS_DB_NAME') ?: '';
$protectedDbs = ['hbfitess_db', 'hbfitess_team_preview', 'hb_fitness_team_preview', 'hbfitess_unified_dev'];
if ($targetDb === '' || in_array(strtolower($targetDb), $protectedDbs, true)) {
    fwrite(STDERR, "Refusing to seed: set HBFITESS_DB_NAME to a disposable non-protected database.\n");
    exit(1);
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Models/RecipeRepository.php';

$pdo        = Database::getConnexion();
$repository = new RecipeRepository($pdo);

// The recipes need an author: prefer an active admin, otherwise an active coach.
$authorId = $pdo->query(
    "SELECT u.id
     FROM users u
     JOIN roles r ON r.id = u.role_id
     WHERE r.name IN ('admin', 'coach') AND u.status_id = 1
     ORDER BY (r.name = 'admin') DESC, u.id
     LIMIT 1"
)->fetchColumn();

if ($authorId === false) {
    exit("No active admin or coach account found.\nCreate one first at index.php?action=setup, then run this script again.\n");
}

$recipes = [
    [
        'title' => 'Greek yogurt oat bowl', 'category' => 'Breakfast',
        'description' => 'A quick, high-protein breakfast that keeps you full until lunch.',
        'prep_minutes' => 5, 'servings' => 1, 'calories' => 320,
        'protein_g' => 24, 'carbs_g' => 38, 'fat_g' => 7,
    ],
    [
        'title' => 'Veggie omelette', 'category' => 'Breakfast',
        'description' => 'Fluffy eggs packed with vegetables, ready in ten minutes.',
        'prep_minutes' => 10, 'servings' => 1, 'calories' => 290,
        'protein_g' => 21, 'carbs_g' => 6, 'fat_g' => 20,
    ],
    [
        'title' => 'Grilled chicken quinoa bowl', 'category' => 'Lunch',
        'description' => 'Lean chicken, quinoa and fresh vegetables in one balanced bowl.',
        'prep_minutes' => 25, 'servings' => 2, 'calories' => 520,
        'protein_g' => 42, 'carbs_g' => 48, 'fat_g' => 16,
    ],
    [
        'title' => 'Baked salmon with sweet potato', 'category' => 'Dinner',
        'description' => 'Omega-3 rich salmon served with oven-roasted sweet potato.',
        'prep_minutes' => 35, 'servings' => 2, 'calories' => 560,
        'protein_g' => 38, 'carbs_g' => 42, 'fat_g' => 24,
    ],
    [
        'title' => 'Lentil vegetable soup', 'category' => 'Dinner',
        'description' => 'A warming, fibre-rich soup that is cheap and easy to batch cook.',
        'prep_minutes' => 40, 'servings' => 4, 'calories' => 310,
        'protein_g' => 18, 'carbs_g' => 48, 'fat_g' => 5,
    ],
    [
        'title' => 'Banana peanut butter smoothie', 'category' => 'Smoothies',
        'description' => 'A creamy post-workout smoothie with protein and slow carbs.',
        'prep_minutes' => 5, 'servings' => 1, 'calories' => 350,
        'protein_g' => 20, 'carbs_g' => 46, 'fat_g' => 10,
    ],
    [
        'title' => 'Energy oat bites', 'category' => 'Snacks',
        'description' => 'No-bake bites to keep in the fridge for a quick snack before training.',
        'prep_minutes' => 15, 'servings' => 8, 'calories' => 140,
        'protein_g' => 5, 'carbs_g' => 18, 'fat_g' => 6,
    ],
    [
        'title' => 'Turkey meatballs with tomato sauce', 'category' => 'High Protein',
        'description' => 'Tender baked meatballs with a simple tomato sauce and plenty of protein.',
        'prep_minutes' => 30, 'servings' => 4, 'calories' => 410,
        'protein_g' => 44, 'carbs_g' => 14, 'fat_g' => 20,
    ],
];

$exists  = $pdo->prepare('SELECT 1 FROM recipes WHERE title = ? LIMIT 1');
$added   = 0;
$skipped = 0;

foreach ($recipes as $recipe) {
    $exists->execute([$recipe['title']]);
    if ($exists->fetchColumn()) {
        echo "Skipped (already exists): {$recipe['title']}\n";
        $skipped++;
        continue;
    }

    $repository->create(
        [
            'title' => $recipe['title'],
            'description' => $recipe['description'],
            'category' => $recipe['category'],
            'prep_minutes' => $recipe['prep_minutes'],
            'servings' => $recipe['servings'],
            'calories' => $recipe['calories'],
            'protein_g' => (float)$recipe['protein_g'],
            'carbs_g' => (float)$recipe['carbs_g'],
            'fat_g' => (float)$recipe['fat_g'],
        ],
        (int)$authorId
    );
    echo "Added: {$recipe['title']}\n";
    $added++;
}

echo "\nDone. {$added} added, {$skipped} skipped.\n";
