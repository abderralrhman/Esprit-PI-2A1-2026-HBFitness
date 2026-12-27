<?php
declare(strict_types=1);

/**
 * Controllers/Commands/seed_academic_demo.php
 * CLI-only Academic Demo Kit seeder for disposable demonstration databases.
 * Refuses to run against any protected/persistent database.
 *
 * Usage:
 *   $env:HBFITESS_DB_NAME="hbfitess_demo_eval"
 *   $env:HBFITESS_DEMO_PASSWORD="DemoPass2026!"
 *   C:\xampp\php\php.exe Controllers/Commands/seed_academic_demo.php --confirm-db=hbfitess_demo_eval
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

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';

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

// Idempotency guard: if demo dataset is already seeded, refuse safely without duplicating rows or files
$alreadySeeded = (bool)$pdo->query("SELECT 1 FROM users WHERE email = 'demo.admin@example.local' LIMIT 1")->fetchColumn();
if ($alreadySeeded) {
    fwrite(STDOUT, "SKIPPED: Academic demo dataset is already seeded in '{$targetDb}'. No duplicate records or files were created.\n");
    exit(0);
}

$pdo->beginTransaction();
try {
    $insU = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role_id,status_id,auth_version) VALUES (?,?,?,?,?,1)');
    $insU->execute(['Demo Admin', 'demo.admin@example.local', $pw, $rAdmin, $sAct]); $adminId = (int)$pdo->lastInsertId();
    $insU->execute(['Demo Coach', 'demo.coach@example.local', $pw, $rCoach, $sAct]); $coachId = (int)$pdo->lastInsertId();
    $insU->execute(['Demo Athlete', 'demo.athlete@example.local', $pw, $rUser, $sAct]); $userId = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO recipes (title,description,category,author_id,prep_minutes,servings,calories,protein_g,carbs_g,fat_g) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute(['Turkey & Avocado Whole-Grain Wrap', 'Balanced high-protein wrap with sliced turkey breast, avocado, and baby spinach.', 'Lunch', $coachId, 15, 2, 465, 38, 42, 16]);
    $recId = (int)$pdo->lastInsertId();
    $demoWrapSrc = __DIR__ . '/../../Views/assets/images/demo/recipe_08_step_33_wrap.jpg';
    $demoWrapRel = 'Views/assets/uploads/recipes/recipe_08_step_33_wrap.jpg';
    $demoWrapDst = __DIR__ . '/../../' . $demoWrapRel;
    if (is_file($demoWrapSrc)) {
        @mkdir(dirname($demoWrapDst), 0775, true);
        if (@copy($demoWrapSrc, $demoWrapDst)) {
            $pdo->prepare('INSERT INTO recipe_steps (recipe_id, file) VALUES (?, ?)')
                ->execute([$recId, $demoWrapRel]);
        }
    }

    $catId = (int)$pdo->query('SELECT id FROM blog_categories ORDER BY id ASC LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO articles (title,content,status,published_at,author_id,category_id,recipe_id,is_featured) VALUES (?,?,?,?,?,?,?,1)')
        ->execute(['Smart Strength Progression', 'A complete fictional demo article demonstrating Blog and Nutrition integration.', 'published', date('Y-m-d H:i:s'), $coachId, $catId, $recId]);

    $pdo->prepare('INSERT INTO workout_plans (title,goal,level,duration_weeks,created_by) VALUES (?,?,?,?,?)')
        ->execute(['Demo 4-Week Strength', 'Muscle Gain', 'Intermediate', 4, $adminId]);
    $planId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO exercises (plan_id,name,muscle_group,sets,reps,rest_seconds) VALUES (?,?,?,?,?,?)')
        ->execute([$planId, 'Goblet Squat', 'Legs', 4, '8-12', 60]);

    // Seed all 24 product-specific Marketplace demonstration listings + portable images (when migration 0004 is active)
    $catRows = $pdo->query('SELECT id, name FROM equipment_category ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    $catByName = [];
    $fallbackCatId = (int)($catRows[0]['id'] ?? 1);
    foreach ($catRows as $cr) {
        $catByName[strtolower((string)$cr['name'])] = (int)$cr['id'];
    }
    $resolveCat = static function (string $name) use ($catByName, $fallbackCatId): int {
        return $catByName[strtolower($name)] ?? $fallbackCatId;
    };

    $hasListingImg = (bool)$pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listing_image' LIMIT 1")->fetchColumn();
    $hasStockCol = (bool)$pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listing' AND COLUMN_NAME = 'stock_quantity' LIMIT 1")->fetchColumn();

    $demoCatalog = [
        ['Adjustable dumbbells 2 × 20 kg', 'Strength Training', 'Very good', 'available', 180.00, '', 'listing_01_dumbbells.jpg'],
        ['Cork yoga mat', 'Yoga & Wellness', 'Like new', 'available', 38.00, '', 'listing_02_cork_yoga_mat.jpg'],
        ['FitPro exercise bike', 'Cardio', 'Good', 'available', 240.00, '', 'listing_03_exercise_bike.jpg'],
        ['Set of resistance bands', 'Accessories', 'Like new', 'available', 24.00, '', 'listing_04_resistance_bands.jpg'],
        ['Adjustable weight bench', 'Strength Training', 'Very good', 'available', 145.00, '', 'listing_05_weight_bench.jpg'],
        ['Weighted jump rope', 'Accessories', 'Good', 'available', 19.00, '', 'listing_06_weighted_jump_rope.jpg'],
        ['Premium massage roller', 'Yoga & Wellness', 'Like new', 'available', 28.00, '', 'listing_07_massage_roller.jpg'],
        ['Cast-Iron Kettlebell 16 kg', 'Strength Training', 'Like new', 'sold', 42.00, 'Competition-grade matte black 16 kg kettlebell, lightly used indoors. Smooth handle with zero chips.', 'listing_08_kettlebell.jpg'],
        ['Olympic Barbell 20 kg (Refurbished)', 'Strength Training', 'Very good', 'available', 165.00, 'Standard 220 cm chrome Olympic barbell with fresh sleeve bearings and medium knurling. Cleaned and oiled.', 'listing_09_olympic_barbell.jpg'],
        ['Bumper Plates Pair 2 × 15 kg', 'Strength Training', 'Very good', 'available', 110.00, 'Low-bounce recycled rubber bumper plates (50 mm). Ideal for deadlifts and home-gym drops.', 'listing_10_bumper_plates.jpg'],
        ['Doorway Pull-Up Bar Pro', 'Strength Training', 'Good', 'available', 32.00, 'Multi-grip steel pull-up bar with padded foam handles. Fits standard 70–92 cm doorframes without drilling.', 'listing_11_pull_up_bar.jpg'],
        ['Wooden Gymnastic Rings + Straps', 'Strength Training', 'Like new', 'available', 44.00, '28 mm birch wood rings with numbered heavy-duty nylon straps and cam buckles.', 'listing_12_gymnastic_rings.jpg'],
        ['Concept-Style Magnetic Rower', 'Cardio', 'Very good', 'available', 320.00, 'Foldable indoor rowing machine with 8 magnetic resistance levels and LCD pace monitor.', 'listing_13_magnetic_rower.jpg'],
        ['Agility Ladder & 10 Cones Kit', 'Cardio', 'Like new', 'available', 26.00, '6-meter nylon footwork ladder with carry bag and 10 high-visibility training cones.', 'listing_14_agility_ladder_cones.jpg'],
        ['Speed Jump Rope (Aluminum)', 'Cardio', 'Very good', 'available', 22.00, 'Double-under ready steel cable rope with ball-bearing aluminum handles and spare cable.', 'listing_15_speed_jump_rope.jpg'],
        ['Eco-Friendly TPE Yoga Mat 6 mm', 'Yoga & Wellness', 'Like new', 'available', 34.00, 'Non-slip dual-layer recyclable TPE mat with alignment lines and cotton carry strap.', 'listing_16_tpe_yoga_mat.jpg'],
        ['Cork Yoga Blocks (Set of 2)', 'Yoga & Wellness', 'Like new', 'available', 25.00, 'High-density natural cork blocks for mobility drills, stretches, and restorative flows.', 'listing_17_cork_yoga_blocks.jpg'],
        ['Acupressure Recovery Mat & Pillow', 'Recovery & Mobility', 'Good', 'available', 39.00, 'Cotton-covered recovery mat for post-training back relaxation and evening wind-down.', 'listing_18_acupressure_mat_pillow.jpg'],
        ['Percussion Massage Gun (4 Heads)', 'Recovery & Mobility', 'Very good', 'available', 78.00, 'Quiet brushless handheld massager with 4 silicone attachments, 5 speeds, and travel case.', 'listing_19_massage_gun.jpg'],
        ['Lacrosse Mobility Ball Trio', 'Recovery & Mobility', 'Like new', 'available', 16.00, 'Firm trigger-point release balls for plantar fascia, glutes, and upper-back knots.', 'listing_20_mobility_balls.jpg'],
        ['Leather Lifting Belt (Medium)', 'Accessories', 'Good', 'available', 48.00, '10 mm double-prong training belt broken in nicely for squats and heavy deadlifts.', 'listing_21_leather_belt.jpg'],
        ['Liquid Chalk & Gym Towel Pack', 'Accessories', 'Like new', 'available', 18.00, 'Unopened 200 ml quick-dry liquid chalk paired with an unused microfiber bench towel.', 'listing_22_liquid_chalk_towel.jpg'],
        ['GPS Running Watch (Entry)', 'Wearables & Tech', 'Very good', 'available', 95.00, 'Accurate pace, distance, and optical heart-rate watch. Includes USB charging cradle; 7-day battery.', 'listing_23_gps_running_watch.jpg'],
        ['Trail Hydration Vest 5L', 'Outdoor Sports', 'Very good', 'available', 62.00, 'Lightweight breathable vest with two 500 ml soft flasks (sanitized). Perfect for long coastal runs.', 'listing_24_hydration_vest.jpg'],
    ];

    $insListing = $hasStockCol
        ? $pdo->prepare('INSERT INTO listing (title,description,price,item_condition,status,stock_quantity,category_id,seller_id) VALUES (?,?,?,?,?,?,?,?)')
        : $pdo->prepare('INSERT INTO listing (title,description,price,item_condition,status,category_id,seller_id) VALUES (?,?,?,?,?,?,?)');

    $soldListId = 0;
    $portableSrcDir = __DIR__ . '/../../Views/assets/images/demo/marketplace';
    $runtimeUploadDir = __DIR__ . '/../../Views/assets/uploads/marketplace';
    if ($hasListingImg && !is_dir($runtimeUploadDir)) {
        @mkdir($runtimeUploadDir, 0775, true);
    }

    foreach ($demoCatalog as $item) {
        [$lTitle, $lCat, $lCond, $lStatus, $lPrice, $lDesc, $lFile] = $item;
        $cid = $resolveCat($lCat);
        if ($hasStockCol) {
            $insListing->execute([$lTitle, $lDesc, $lPrice, $lCond, $lStatus, $lStatus === 'available' ? 1 : 0, $cid, $coachId]);
        } else {
            $insListing->execute([$lTitle, $lDesc, $lPrice, $lCond, $lStatus, $cid, $coachId]);
        }
        $lid = (int)$pdo->lastInsertId();
        if ($lStatus === 'sold' && $soldListId === 0) {
            $soldListId = $lid;
        }

        if ($hasListingImg) {
            $srcPath = $portableSrcDir . '/' . $lFile;
            $runtimeName = 'demo_' . $lFile;
            $runtimeRel = 'Views/assets/uploads/marketplace/' . $runtimeName;
            $runtimeDst = $runtimeUploadDir . '/' . $runtimeName;
            if (is_file($srcPath)) {
                if (!is_file($runtimeDst) || hash_file('sha256', $srcPath) !== hash_file('sha256', $runtimeDst)) {
                    @copy($srcPath, $runtimeDst);
                }
                if (is_file($runtimeDst)) {
                    $pdo->prepare('INSERT INTO listing_image (listing_id, image_path, sort_order, is_primary) VALUES (?, ?, 0, 1)')
                        ->execute([$lid, $runtimeRel]);
                }
            }
        }
    }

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
