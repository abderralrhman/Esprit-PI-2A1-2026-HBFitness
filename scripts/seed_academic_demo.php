<?php
declare(strict_types=1);

/**
 * scripts/seed_academic_demo.php
 * CLI-only Academic Demo Kit seeder for disposable demonstration databases.
 * Refuses to run against any protected/persistent database.
 *
 * Usage:
 *   $env:HBFITESS_DB_NAME="hbfitess_demo_eval"
 *   $env:HBFITESS_DEMO_PASSWORD="DemoPass2026!"
 *   C:\xampp\php\php.exe scripts/seed_academic_demo.php --confirm-db=hbfitess_demo_eval
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$opts = getopt('', ['confirm-db:']);
$targetDb = trim((string)(getenv('HBFITESS_DB_NAME') ?: ''));
$confirmDb = trim((string)($opts['confirm-db'] ?? ''));
$demoPass = trim((string)(getenv('HBFITESS_DEMO_PASSWORD') ?: ''));

$protected = ['hbfitess_db', 'hbfitess_team_preview', 'hb_fitness_team_preview', 'hbfitess_unified_dev', 'mysql', 'information_schema', 'performance_schema', 'phpmyadmin'];
if ($targetDb === '' || $confirmDb !== $targetDb || in_array(strtolower($targetDb), $protected, true)) {
    fwrite(STDERR, "ERROR: Specify an explicit non-protected disposable DB via HBFITESS_DB_NAME and --confirm-db.\n");
    exit(1);
}
if (mb_strlen($demoPass) < 8 || !preg_match('/[A-Za-z]/', $demoPass) || !preg_match('/[0-9]/', $demoPass)) {
    fwrite(STDERR, "ERROR: Set HBFITESS_DEMO_PASSWORD (min 8 chars, letters + digits).\n");
    exit(1);
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/Models/AdvancedFeaturesRepository.php';

$pdo = Database::getConnexion();
if (Database::getDatabaseName() !== $targetDb) {
    fwrite(STDERR, "ERROR: Active DB mismatch.\n");
    exit(1);
}

$pw = password_hash($demoPass, PASSWORD_DEFAULT);
$rAdmin = (int)$pdo->query("SELECT id FROM roles WHERE name='admin'")->fetchColumn();
$rCoach = (int)$pdo->query("SELECT id FROM roles WHERE name='coach'")->fetchColumn();
$rUser  = (int)$pdo->query("SELECT id FROM roles WHERE name='user'")->fetchColumn();
$sAct   = (int)$pdo->query("SELECT id FROM user_statuses WHERE name='active'")->fetchColumn();

$pdo->beginTransaction();
try {
    $insU = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role_id,status_id,auth_version) VALUES (?,?,?,?,?,1)');
    $insU->execute(['Demo Admin', 'demo.admin@example.local', $pw, $rAdmin, $sAct]); $adminId = (int)$pdo->lastInsertId();
    $insU->execute(['Demo Coach', 'demo.coach@example.local', $pw, $rCoach, $sAct]); $coachId = (int)$pdo->lastInsertId();
    $insU->execute(['Demo Athlete', 'demo.athlete@example.local', $pw, $rUser, $sAct]); $userId = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO recipes (title,description,category,author_id,prep_minutes,servings,calories,protein_g,carbs_g,fat_g) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute(['Demo Recovery Bowl', 'Balanced post-training protein bowl.', 'High Protein', $coachId, 15, 2, 480, 38, 46, 12]);
    $recId = (int)$pdo->lastInsertId();

    $catId = (int)$pdo->query('SELECT id FROM blog_categories ORDER BY id ASC LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO articles (title,content,status,published_at,author_id,category_id,recipe_id,is_featured) VALUES (?,?,?,?,?,?,?,1)')
        ->execute(['Smart Strength Progression', 'A complete fictional demo article demonstrating Blog and Nutrition integration.', 'published', date('Y-m-d H:i:s'), $coachId, $catId, $recId]);

    $pdo->prepare('INSERT INTO workout_plans (title,goal,level,duration_weeks,created_by) VALUES (?,?,?,?,?)')
        ->execute(['Demo 4-Week Strength', 'Muscle Gain', 'Intermediate', 4, $adminId]);
    $planId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO exercises (plan_id,name,muscle_group,sets,reps,rest_seconds) VALUES (?,?,?,?,?,?)')
        ->execute([$planId, 'Goblet Squat', 'Legs', 4, '8-12', 60]);

    $mktCat = (int)$pdo->query('SELECT id FROM equipment_category ORDER BY id ASC LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO listing (title,price,item_condition,status,category_id,seller_id) VALUES (?,?,?,?,?,?)')
        ->execute(['Demo Reused Kettlebell 16kg', 42.00, 'Like new', 'sold', $mktCat, $coachId]);
    $soldListId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO market_order (listing_id,buyer_id,buyer_name_snapshot,buyer_email_snapshot,status) VALUES (?,?,?,?,?)')
        ->execute([$soldListId, $userId, 'Demo Athlete', 'demo.athlete@example.local', 'completed']);
    $ordId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO listing_review (listing_id,user_id,rating,comment) VALUES (?,?,5,?)')
        ->execute([$soldListId, $userId, 'Clean second-hand gear in great shape!']);

    $pdo->prepare('INSERT INTO training_session (title,coach_id,mode,start_at,duration_min,max_participants,location) VALUES (?,?,?,?,?,?,?)')
        ->execute(['Demo Mobility Workshop', $coachId, 'in-person', date('Y-m-d 10:00:00', strtotime('+5 days')), 60, 12, 'Main Studio']);
    $sessId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO booking (session_id,user_id,status) VALUES (?,?,"confirmed")')->execute([$sessId, $userId]);

    $pdo->prepare('INSERT INTO sponsors (name,contact_email,website) VALUES (?,?,?)')
        ->execute(['Demo EcoFit Partner', 'partner@example.local', 'https://example.org']);
    $spId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO events (title,description,location,event_date,capacity,sponsor_id) VALUES (?,?,?,?,?,?)')
        ->execute(['Demo Community 5K', 'Fictional community run event.', 'City Park', date('Y-m-d 08:30:00', strtotime('+10 days')), 40, $spId]);
    $evId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO event_registrations (event_id,user_id) VALUES (?,?)')->execute([$evId, $userId]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "ERROR: Seed failed: " . $e->getMessage() . "\n");
    exit(1);
}

$adv = new AdvancedFeaturesRepository($pdo);
if ($adv->isPhase8Migrated()) {
    $adv->verifyCoach($coachId, $adminId, 'Verified for academic demo');
    $adv->awardPoints($userId, 'marketplace_reuse_buyer', 'market_order', $ordId, $adminId);
    $adv->awardPoints($coachId, 'marketplace_reuse_seller', 'market_order', $ordId, $adminId);
    $adv->awardPoints($userId, 'session_booking', 'training_session', $sessId, $userId);
    $adv->awardPoints($userId, 'event_registration', 'event', $evId, $userId);
    $goalId = $adv->createGoal($userId, ['title' => 'Complete 4 Mobility Sessions', 'category' => 'mobility', 'target_value' => 4, 'unit' => 'sessions', 'target_date' => date('Y-m-d', strtotime('+30 days'))]);
    $adv->addEntry($goalId, $userId, ['entry_date' => date('Y-m-d'), 'progress_value' => 1, 'note' => 'Completed first mobility session smoothly.']);
    $adv->notify($userId, 'points', 'Points Awarded', 'You earned HB Points for your completed reuse order and bookings.', 'index.php?action=hb_points', 'demo_welcome_' . $userId);
}

fwrite(STDOUT, "SUCCESS: Academic demo dataset seeded in '{$targetDb}' (migrated=" . ($adv->isPhase8Migrated() ? 'YES' : 'NO') . ").\n");
