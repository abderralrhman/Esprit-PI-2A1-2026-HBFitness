<?php
declare(strict_types=1);

/**
 * Models/AdvancedFeaturesRepository.php
 * Data access for Phase 8 Advanced Business Features:
 * - Existing-schema operational: HB Smart Dashboard, HB Green Impact, HB LIFE, Personalized Recommendations
 * - Migration-backed (graceful fallback on 31-table DB): HB Points, HB Transformation Journey,
 *   Verified Coach Workflow, Notification Center.
 * Never executes runtime DDL.
 */
final class AdvancedFeaturesRepository
{
    private array $tableCache = [];
    private array $columnCache = [];

    public const POINTS_POLICY = [
        'marketplace_reuse_buyer'  => ['points' => 25, 'label' => 'Completed second-hand equipment purchase'],
        'marketplace_reuse_seller' => ['points' => 30, 'label' => 'Completed second-hand equipment sale'],
        'session_booking'          => ['points' => 15, 'label' => 'Confirmed coaching session booking'],
        'event_registration'       => ['points' => 20, 'label' => 'Confirmed fitness event registration'],
        'goal_completed'           => ['points' => 40, 'label' => 'Completed personal fitness goal'],
    ];

    public function __construct(private PDO $pdo) {}

    public function hasTable(string $table): bool
    {
        if (array_key_exists($table, $this->tableCache)) {
            return $this->tableCache[$table];
        }
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t LIMIT 1'
        );
        $stmt->execute(['t' => $table]);
        return $this->tableCache[$table] = ($stmt->fetchColumn() !== false);
    }

    public function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, $this->columnCache)) {
            return $this->columnCache[$key];
        }
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1'
        );
        $stmt->execute(['t' => $table, 'c' => $column]);
        return $this->columnCache[$key] = ($stmt->fetchColumn() !== false);
    }

    public function isPhase8Migrated(): bool
    {
        return $this->hasTable('hb_points_ledger')
            && $this->hasTable('transformation_goals')
            && $this->hasTable('transformation_entries')
            && $this->hasTable('notifications')
            && $this->hasTable('coach_verification_logs')
            && $this->hasColumn('users', 'coach_verified_at');
    }

    // =========================================================================
    // 1. HB GREEN IMPACT (Operational on existing 31-table schema)
    // Counts ONLY completed reuse orders (excludes pending, shipped, cancelled).
    // =========================================================================
    public function getGreenImpactData(?int $userId = null): array
    {
        $hasOrderSnapshots = $this->hasColumn('market_order', 'total_price_snapshot') && $this->hasColumn('market_order', 'quantity');
        $valueExpr = $hasOrderSnapshots ? 'COALESCE(SUM(o.total_price_snapshot), 0)' : 'COALESCE(SUM(l.price), 0)';
        $itemsExpr = $hasOrderSnapshots ? 'COALESCE(SUM(o.quantity), 0)' : 'COUNT(DISTINCT o.listing_id)';

        $comm = $this->pdo->query("
            SELECT
                {$itemsExpr} AS completed_reused_items,
                COUNT(o.id) AS completed_orders,
                {$valueExpr} AS total_reused_value
            FROM market_order o
            INNER JOIN listing l ON l.id = o.listing_id
            WHERE o.status = 'completed'
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $byCategory = $this->pdo->query("
            SELECT c.name AS category, {$itemsExpr} AS reused_count
            FROM market_order o
            INNER JOIN listing l ON l.id = o.listing_id
            INNER JOIN equipment_category c ON c.id = l.category_id
            WHERE o.status = 'completed'
            GROUP BY c.id, c.name
            ORDER BY reused_count DESC, c.name ASC
            LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC);

        $personal = ['purchases' => 0, 'sales' => 0, 'total_reused' => 0];
        if ($userId !== null && $userId > 0) {
            $pStmt = $this->pdo->prepare("
                SELECT
                    COUNT(DISTINCT CASE WHEN o.buyer_id = :u1 THEN o.listing_id END) AS purchases,
                    COUNT(DISTINCT CASE WHEN l.seller_id = :u2 THEN o.listing_id END) AS sales
                FROM market_order o
                INNER JOIN listing l ON l.id = o.listing_id
                WHERE o.status = 'completed' AND (o.buyer_id = :u3 OR l.seller_id = :u4)
            ");
            $pStmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $personal['purchases'] = (int)($pRow['purchases'] ?? 0);
            $personal['sales'] = (int)($pRow['sales'] ?? 0);
            $personal['total_reused'] = $personal['purchases'] + $personal['sales'];
        }

        return [
            'community_reused_items' => (int)($comm['completed_reused_items'] ?? 0),
            'community_completed_orders' => (int)($comm['completed_orders'] ?? 0),
            'community_reused_value' => (float)($comm['total_reused_value'] ?? 0),
            'by_category' => $byCategory,
            'personal' => $personal,
        ];
    }

    // =========================================================================
    // 2. HB SMART DASHBOARD (Operational on existing 31-table schema)
    // Strictly scoped to the authenticated user's own real records.
    // =========================================================================
    public function getSmartDashboardData(int $userId): array
    {
        $upcomingSessions = $this->pdo->prepare("
            SELECT ts.id, ts.title, ts.mode, ts.start_at, ts.duration_min, ts.location, u.full_name AS coach_name
            FROM booking b
            INNER JOIN training_session ts ON ts.id = b.session_id
            INNER JOIN users u ON u.id = ts.coach_id
            WHERE b.user_id = :uid AND b.status = 'confirmed' AND ts.start_at >= NOW()
            ORDER BY ts.start_at ASC
            LIMIT 5
        ");
        $upcomingSessions->execute(['uid' => $userId]);

        $upcomingEvents = $this->pdo->prepare("
            SELECT e.id, e.title, e.event_date, e.location, er.registered_at
            FROM event_registrations er
            INNER JOIN events e ON e.id = er.event_id
            WHERE er.user_id = :uid AND e.event_date >= NOW()
            ORDER BY e.event_date ASC
            LIMIT 5
        ");
        $upcomingEvents->execute(['uid' => $userId]);

        $savedArticles = $this->pdo->prepare("
            SELECT a.id, a.title, a.reading_time_min, ab.created_at AS saved_at
            FROM article_bookmarks ab
            INNER JOIN articles a ON a.id = ab.article_id
            WHERE ab.user_id = :uid AND a.status = 'published' AND a.deleted_at IS NULL
            ORDER BY ab.created_at DESC
            LIMIT 5
        ");
        $savedArticles->execute(['uid' => $userId]);

        $hasOrderSnapshots = $this->hasColumn('market_order', 'total_price_snapshot') && $this->hasColumn('market_order', 'quantity');
        $orderSelect = $hasOrderSnapshots
            ? 'o.id, o.status, o.created_at, o.quantity, o.total_price_snapshot AS price, o.price_source, l.id AS listing_id, l.title'
            : 'o.id, o.status, o.created_at, 1 AS quantity, l.price, \'legacy_migration\' AS price_source, l.id AS listing_id, l.title';

        $orders = $this->pdo->prepare("
            SELECT {$orderSelect}
            FROM market_order o
            INNER JOIN listing l ON l.id = o.listing_id
            WHERE o.buyer_id = :uid
            ORDER BY o.created_at DESC
            LIMIT 5
        ");
        $orders->execute(['uid' => $userId]);

        $weeklyStats = $this->pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM booking WHERE user_id = :u1 AND status = 'confirmed' AND booked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS bookings_7d,
                (SELECT COUNT(*) FROM event_registrations WHERE user_id = :u2 AND registered_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS events_7d,
                (SELECT COUNT(*) FROM article_likes WHERE user_id = :u3 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS likes_7d,
                (SELECT COUNT(*) FROM article_bookmarks WHERE user_id = :u4 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS bookmarks_7d
        ");
        $weeklyStats->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId]);

        return [
            'upcoming_sessions' => $upcomingSessions->fetchAll(PDO::FETCH_ASSOC),
            'upcoming_events'   => $upcomingEvents->fetchAll(PDO::FETCH_ASSOC),
            'saved_articles'    => $savedArticles->fetchAll(PDO::FETCH_ASSOC),
            'orders'            => $orders->fetchAll(PDO::FETCH_ASSOC),
            'weekly'            => array_map('intval', $weeklyStats->fetch(PDO::FETCH_ASSOC) ?: []),
            'green_impact'      => $this->getGreenImpactData($userId),
            'recommendations'   => $this->getContextualRecommendations($userId),
            'points_balance'    => $this->hasTable('hb_points_ledger') ? $this->getUserPointsBalance($userId) : null,
            'active_goals'      => $this->hasTable('transformation_goals') ? $this->getUserGoals($userId, 'active') : null,
            'unread_notifs'     => $this->hasTable('notifications') ? $this->unreadCount($userId) : null,
        ];
    }

    // =========================================================================
    // 3. HB LIFE & TRANSPARENT RULE-BASED RECOMMENDATIONS (31-table compatible)
    // =========================================================================
    public function getHbLifeData(?int $userId = null): array
    {
        $sessions = $this->pdo->query("
            SELECT ts.id, ts.title, ts.mode, ts.start_at, ts.location, u.full_name AS coach_name
            FROM training_session ts
            INNER JOIN users u ON u.id = ts.coach_id
            WHERE ts.start_at > NOW()
            ORDER BY ts.start_at ASC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC);

        $events = $this->pdo->query("
            SELECT id, title, event_date, location, capacity
            FROM events
            WHERE event_date > NOW()
            ORDER BY event_date ASC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC);

        $articles = $this->pdo->query("
            SELECT a.id, a.title, a.reading_time_min, a.published_at, u.full_name AS author_name
            FROM articles a
            INNER JOIN users u ON u.id = a.author_id
            WHERE a.status = 'published' AND a.deleted_at IS NULL
            ORDER BY a.is_featured DESC, a.published_at DESC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC);

        return [
            'recommendations' => $this->getContextualRecommendations($userId),
            'upcoming_sessions' => $sessions,
            'upcoming_events' => $events,
            'articles' => $articles,
            'green_impact' => $this->getGreenImpactData($userId),
        ];
    }

    public function getContextualRecommendations(?int $userId = null): array
    {
        $workouts = $this->pdo->query("
            SELECT id, title, goal, level, duration_weeks
            FROM workout_plans
            ORDER BY created_at DESC, id DESC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC);

        $recipes = $this->pdo->query("
            SELECT id, title, category, calories, protein_g, prep_minutes
            FROM recipes
            ORDER BY created_at DESC, id DESC
            LIMIT 4
        ")->fetchAll(PDO::FETCH_ASSOC);

        $reason = 'Latest published workout plans and nutrition recipes from the HB FITNESS catalog.';
        if ($userId !== null && $userId > 0 && $this->hasTable('transformation_goals')) {
            $gStmt = $this->pdo->prepare("SELECT category FROM transformation_goals WHERE user_id = :u AND status = 'active' ORDER BY updated_at DESC LIMIT 1");
            $gStmt->execute(['u' => $userId]);
            $gCat = $gStmt->fetchColumn();
            if ($gCat !== false) {
                $reason = 'Matched alongside your active personal fitness goal category (' . (string)$gCat . ').';
            }
        }

        return [
            'workouts' => $workouts,
            'recipes'  => $recipes,
            'rule_explanation' => $reason,
        ];
    }

    // =========================================================================
    // 4. HB POINTS LEDGER (Requires 2026_12_13_0002 migration)
    // =========================================================================
    public function awardPoints(int $userId, string $reasonCode, string $sourceType, int $sourceId, ?int $createdBy = null): bool
    {
        if (!$this->hasTable('hb_points_ledger') || !isset(self::POINTS_POLICY[$reasonCode])) {
            return false;
        }
        $policy = self::POINTS_POLICY[$reasonCode];
        $pts = (int)$policy['points'];
        $this->pdo->beginTransaction();
        try {
            $stateStmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(points_delta), 0) AS net_pts, COUNT(*) AS entry_cnt
                FROM hb_points_ledger
                WHERE user_id = :uid AND source_type = :stype AND source_id = :sid
                  AND (reason_code = :c1 OR reason_code LIKE :c2)
                FOR UPDATE
            ");
            $stateStmt->execute([
                'uid' => $userId, 'stype' => $sourceType, 'sid' => $sourceId,
                'c1' => $reasonCode, 'c2' => $reasonCode . '_%',
            ]);
            $state = $stateStmt->fetch(PDO::FETCH_ASSOC) ?: ['net_pts' => 0, 'entry_cnt' => 0];
            $net = (int)$state['net_pts'];
            $cnt = (int)$state['entry_cnt'];

            // Goal completion & marketplace reuse are strictly one-time; booking/event can restore after cancellation
            $isRestorable = in_array($reasonCode, ['session_booking', 'event_registration'], true);
            if ($net >= $pts || (!$isRestorable && $cnt > 0)) {
                $this->pdo->commit();
                return false;
            }
            $cycleCode = ($cnt === 0) ? $reasonCode : ($reasonCode . '_c' . ($cnt + 1));
            $stmt = $this->pdo->prepare("
                INSERT IGNORE INTO hb_points_ledger
                    (user_id, points_delta, reason_code, description, source_type, source_id, created_by)
                VALUES (:uid, :delta, :code, :desc, :stype, :sid, :cby)
            ");
            $stmt->execute([
                'uid'   => $userId,
                'delta' => $pts,
                'code'  => $cycleCode,
                'desc'  => $policy['label'],
                'stype' => $sourceType,
                'sid'   => $sourceId,
                'cby'   => $createdBy,
            ]);
            $inserted = $stmt->rowCount() === 1;
            $this->pdo->commit();
            if ($inserted) {
                $this->notify($userId, 'points', 'HB Points Earned', '+' . $pts . ' pts: ' . $policy['label'], 'index.php?action=hb_points', 'pts_' . $userId . '_' . $cycleCode . '_' . $sourceId);
            }
            return $inserted;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Auditable cycle-aware points reversal on cancellation (allows legitimate rebooking to restore at most 1 reward).
     */
    public function reversePoints(int $userId, string $reasonCode, string $sourceType, int $sourceId, ?int $createdBy = null): bool
    {
        if (!$this->hasTable('hb_points_ledger') || !isset(self::POINTS_POLICY[$reasonCode])) {
            return false;
        }
        $policy = self::POINTS_POLICY[$reasonCode];
        $pts = (int)$policy['points'];
        $this->pdo->beginTransaction();
        try {
            $stateStmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(points_delta), 0) AS net_pts, COUNT(*) AS entry_cnt
                FROM hb_points_ledger
                WHERE user_id = :uid AND source_type = :stype AND source_id = :sid
                  AND (reason_code = :c1 OR reason_code LIKE :c2)
                FOR UPDATE
            ");
            $stateStmt->execute([
                'uid' => $userId, 'stype' => $sourceType, 'sid' => $sourceId,
                'c1' => $reasonCode, 'c2' => $reasonCode . '_%',
            ]);
            $state = $stateStmt->fetch(PDO::FETCH_ASSOC) ?: ['net_pts' => 0, 'entry_cnt' => 0];
            $net = (int)$state['net_pts'];
            $cnt = (int)$state['entry_cnt'];
            if ($net < $pts) {
                $this->pdo->commit();
                return false;
            }
            $revCode = $reasonCode . '_rev_c' . ($cnt + 1);
            $stmt = $this->pdo->prepare("
                INSERT IGNORE INTO hb_points_ledger
                    (user_id, points_delta, reason_code, description, source_type, source_id, created_by)
                VALUES (:uid, :delta, :code, :desc, :stype, :sid, :cby)
            ");
            $stmt->execute([
                'uid'   => $userId,
                'delta' => -$pts,
                'code'  => $revCode,
                'desc'  => $policy['label'] . ' (reversed on cancellation)',
                'stype' => $sourceType,
                'sid'   => $sourceId,
                'cby'   => $createdBy,
            ]);
            $inserted = $stmt->rowCount() === 1;
            $this->pdo->commit();
            if ($inserted) {
                $this->notify($userId, 'points', 'HB Points Adjusted', '-' . $pts . ' pts: ' . $policy['label'] . ' (cancelled)', 'index.php?action=hb_points', 'pts_' . $userId . '_' . $revCode . '_' . $sourceId);
            }
            return $inserted;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Returns map of verified active coach IDs for efficient O(1) badge checks without N+1 queries.
     */
    public function getVerifiedActiveCoachIdSet(): array
    {
        if (!$this->hasColumn('users', 'coach_verified_at')) return [];
        $ids = $this->pdo->query("
            SELECT u.id FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            INNER JOIN user_statuses s ON s.id = u.status_id
            WHERE r.name = 'coach' AND s.name = 'active' AND u.coach_verified_at IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);
        $set = [];
        foreach ($ids as $id) $set[(int)$id] = true;
        return $set;
    }

    public function getUserPointsBalance(int $userId): int
    {
        if (!$this->hasTable('hb_points_ledger')) return 0;
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(points_delta), 0) FROM hb_points_ledger WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return max(0, (int)$stmt->fetchColumn());
    }

    public function getUserPointsHistory(int $userId, int $limit = 20): array
    {
        if (!$this->hasTable('hb_points_ledger')) return [];
        $stmt = $this->pdo->prepare('SELECT * FROM hb_points_ledger WHERE user_id = :uid ORDER BY created_at DESC, id DESC LIMIT :lim');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllPointsAudit(int $limit = 30): array
    {
        if (!$this->hasTable('hb_points_ledger')) return [];
        $stmt = $this->pdo->prepare('
            SELECT l.*, u.full_name AS user_name, u.email AS user_email
            FROM hb_points_ledger l
            INNER JOIN users u ON u.id = l.user_id
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // 5. HB TRANSFORMATION JOURNEY (Private to owner; requires migration)
    // =========================================================================
    public function getUserGoals(int $userId, ?string $status = null): array
    {
        if (!$this->hasTable('transformation_goals')) return [];
        $sql = 'SELECT g.*, (SELECT COUNT(*) FROM transformation_entries e WHERE e.goal_id = g.id) AS entry_count,
                       (SELECT e2.progress_value FROM transformation_entries e2 WHERE e2.goal_id = g.id ORDER BY e2.entry_date DESC, e2.id DESC LIMIT 1) AS latest_value
                FROM transformation_goals g WHERE g.user_id = :uid';
        $params = ['uid' => $userId];
        if ($status !== null) {
            $sql .= ' AND g.status = :st';
            $params['st'] = $status;
        }
        $sql .= ' ORDER BY FIELD(g.status, "active", "paused", "completed"), g.updated_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createGoal(int $userId, array $data): int
    {
        $title = trim((string)($data['title'] ?? ''));
        $cat   = (string)($data['category'] ?? 'habit');
        $unit  = trim((string)($data['unit'] ?? ''));
        $tVal  = $data['target_value'] !== '' && $data['target_value'] !== null ? (float)$data['target_value'] : null;
        $tDate = trim((string)($data['target_date'] ?? '')) ?: null;

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            throw new DomainException('Goal title must be between 3 and 150 characters.');
        }
        if (!in_array($cat, ['strength', 'endurance', 'mobility', 'nutrition', 'habit', 'other'], true)) {
            throw new DomainException('Invalid goal category.');
        }
        if ($tVal !== null && ($tVal < 0 || $tVal > 100000)) {
            throw new DomainException('Target value must be between 0 and 100000.');
        }
        if ($tDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tDate)) {
            throw new DomainException('Enter a valid target date.');
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO transformation_goals (user_id, title, category, target_value, unit, target_date, status)
            VALUES (:uid, :title, :cat, :tval, :unit, :tdate, "active")
        ');
        $stmt->execute([
            'uid' => $userId, 'title' => $title, 'cat' => $cat,
            'tval' => $tVal, 'unit' => $unit !== '' ? mb_substr($unit, 0, 30) : null, 'tdate' => $tDate,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateGoalStatus(int $goalId, int $userId, string $status): bool
    {
        if (!in_array($status, ['active', 'completed', 'paused'], true)) {
            throw new DomainException('Invalid goal status.');
        }
        $stmt = $this->pdo->prepare('UPDATE transformation_goals SET status = :st WHERE id = :id AND user_id = :uid');
        $stmt->execute(['st' => $status, 'id' => $goalId, 'uid' => $userId]);
        $ok = $stmt->rowCount() === 1;
        if ($ok && $status === 'completed') {
            $this->awardPoints($userId, 'goal_completed', 'transformation_goal', $goalId, $userId);
        }
        return $ok;
    }

    public function updateGoal(int $goalId, int $userId, array $data): bool
    {
        $title = trim((string)($data['title'] ?? ''));
        $cat   = (string)($data['category'] ?? 'habit');
        $unit  = trim((string)($data['unit'] ?? ''));
        $tVal  = isset($data['target_value']) && $data['target_value'] !== '' ? (float)$data['target_value'] : null;
        $tDate = trim((string)($data['target_date'] ?? '')) ?: null;

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            throw new DomainException('Goal title must be between 3 and 150 characters.');
        }
        if (!in_array($cat, ['strength', 'endurance', 'mobility', 'nutrition', 'habit', 'other'], true)) {
            throw new DomainException('Invalid goal category.');
        }
        if ($tVal !== null && ($tVal < 0 || $tVal > 100000)) {
            throw new DomainException('Target value must be between 0 and 100000.');
        }
        if ($tDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tDate)) {
            throw new DomainException('Enter a valid target date.');
        }
        $stmt = $this->pdo->prepare('
            UPDATE transformation_goals
            SET title = :title, category = :cat, target_value = :tval, unit = :unit, target_date = :tdate
            WHERE id = :id AND user_id = :uid
        ');
        $stmt->execute([
            'title' => $title, 'cat' => $cat, 'tval' => $tVal,
            'unit' => $unit !== '' ? mb_substr($unit, 0, 30) : null, 'tdate' => $tDate,
            'id' => $goalId, 'uid' => $userId,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function updateEntry(int $entryId, int $userId, array $data): bool
    {
        $date = trim((string)($data['entry_date'] ?? ''));
        $note = trim((string)($data['note'] ?? ''));
        $pVal = isset($data['progress_value']) && $data['progress_value'] !== '' ? (float)$data['progress_value'] : null;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new DomainException('Enter a valid entry date.');
        }
        if (mb_strlen($note) < 2 || mb_strlen($note) > 500) {
            throw new DomainException('Progress note must be between 2 and 500 characters.');
        }
        if ($pVal !== null && ($pVal < 0 || $pVal > 100000)) {
            throw new DomainException('Progress value must be between 0 and 100000.');
        }
        $stmt = $this->pdo->prepare('
            UPDATE transformation_entries
            SET entry_date = :dt, progress_value = :pval, note = :note
            WHERE id = :id AND user_id = :uid
        ');
        $stmt->execute(['dt' => $date, 'pval' => $pVal, 'note' => $note, 'id' => $entryId, 'uid' => $userId]);
        return $stmt->rowCount() === 1;
    }

    public function deleteGoal(int $goalId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM transformation_goals WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $goalId, 'uid' => $userId]);
        return $stmt->rowCount() === 1;
    }

    public function addEntry(int $goalId, int $userId, array $data): int
    {
        $own = $this->pdo->prepare('SELECT id FROM transformation_goals WHERE id = :id AND user_id = :uid LIMIT 1');
        $own->execute(['id' => $goalId, 'uid' => $userId]);
        if ($own->fetchColumn() === false) {
            throw new DomainException('Goal not found or access denied.');
        }
        $date = trim((string)($data['entry_date'] ?? date('Y-m-d')));
        $note = trim((string)($data['note'] ?? ''));
        $pVal = $data['progress_value'] !== '' && $data['progress_value'] !== null ? (float)$data['progress_value'] : null;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new DomainException('Enter a valid entry date.');
        }
        if (mb_strlen($note) < 2 || mb_strlen($note) > 500) {
            throw new DomainException('Progress note must be between 2 and 500 characters.');
        }
        if ($pVal !== null && ($pVal < 0 || $pVal > 100000)) {
            throw new DomainException('Progress value must be between 0 and 100000.');
        }
        $stmt = $this->pdo->prepare('
            INSERT INTO transformation_entries (goal_id, user_id, entry_date, progress_value, note)
            VALUES (:gid, :uid, :dt, :pval, :note)
        ');
        $stmt->execute(['gid' => $goalId, 'uid' => $userId, 'dt' => $date, 'pval' => $pVal, 'note' => $note]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getUserEntries(int $userId, int $limit = 20): array
    {
        if (!$this->hasTable('transformation_entries')) return [];
        $stmt = $this->pdo->prepare('
            SELECT e.*, g.title AS goal_title, g.unit AS goal_unit
            FROM transformation_entries e
            INNER JOIN transformation_goals g ON g.id = e.goal_id
            WHERE e.user_id = :uid
            ORDER BY e.entry_date DESC, e.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteEntry(int $entryId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM transformation_entries WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $entryId, 'uid' => $userId]);
        return $stmt->rowCount() === 1;
    }

    // =========================================================================
    // 6. VERIFIED COACH WORKFLOW (Admin-only; requires migration)
    // =========================================================================
    public function verifyCoach(int $coachId, int $adminId, string $note = ''): void
    {
        if (!$this->hasColumn('users', 'coach_verified_at')) {
            throw new DomainException('Coach verification requires Phase 8 database migration.');
        }
        $this->pdo->beginTransaction();
        try {
            $chk = $this->pdo->prepare("
                SELECT u.id FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                INNER JOIN user_statuses s ON s.id = u.status_id
                WHERE u.id = :cid AND r.name = 'coach' AND s.name = 'active'
                LIMIT 1 FOR UPDATE
            ");
            $chk->execute(['cid' => $coachId]);
            if ($chk->fetchColumn() === false) {
                throw new DomainException('Only active Coach accounts can be verified.');
            }
            $this->pdo->prepare('UPDATE users SET coach_verified_at = NOW(), coach_verified_by = :aid WHERE id = :cid')
                ->execute(['aid' => $adminId, 'cid' => $coachId]);
            $this->pdo->prepare("INSERT INTO coach_verification_logs (coach_id, admin_id, action, note) VALUES (:cid, :aid, 'verified', :note)")
                ->execute(['cid' => $coachId, 'aid' => $adminId, 'note' => mb_substr(trim($note), 0, 255) ?: null]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function revokeCoach(int $coachId, int $adminId, string $note = ''): void
    {
        if (!$this->hasColumn('users', 'coach_verified_at')) {
            throw new DomainException('Coach verification requires Phase 8 database migration.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE users SET coach_verified_at = NULL, coach_verified_by = NULL WHERE id = :cid')
                ->execute(['cid' => $coachId]);
            $this->pdo->prepare("INSERT INTO coach_verification_logs (coach_id, admin_id, action, note) VALUES (:cid, :aid, 'revoked', :note)")
                ->execute(['cid' => $coachId, 'aid' => $adminId, 'note' => mb_substr(trim($note), 0, 255) ?: null]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function isVerifiedActiveCoach(int $userId): bool
    {
        if (!$this->hasColumn('users', 'coach_verified_at')) return false;
        $stmt = $this->pdo->prepare("
            SELECT 1 FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            INNER JOIN user_statuses s ON s.id = u.status_id
            WHERE u.id = :uid AND r.name = 'coach' AND s.name = 'active' AND u.coach_verified_at IS NOT NULL
            LIMIT 1
        ");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    public function listCoachesWithVerification(): array
    {
        if (!$this->hasColumn('users', 'coach_verified_at')) return [];
        return $this->pdo->query("
            SELECT u.id, u.full_name, u.email, s.name AS status_name, u.coach_verified_at,
                   v.full_name AS verified_by_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            INNER JOIN user_statuses s ON s.id = u.status_id
            LEFT JOIN users v ON v.id = u.coach_verified_by
            WHERE r.name = 'coach'
            ORDER BY u.coach_verified_at DESC, u.full_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // 7. NOTIFICATION CENTER (Recipient-private; requires migration)
    // =========================================================================
    public function notify(int $userId, string $category, string $title, string $message, ?string $actionUrl = null, ?string $dedupKey = null): bool
    {
        if (!$this->hasTable('notifications')) return false;
        // Validate actionUrl is safe internal relative index.php route
        if ($actionUrl !== null && !str_starts_with($actionUrl, 'index.php?')) {
            $actionUrl = null;
        }
        $stmt = $this->pdo->prepare('
            INSERT IGNORE INTO notifications (user_id, category, title, message, action_url, dedup_key)
            VALUES (:uid, :cat, :title, :msg, :url, :dkey)
        ');
        $stmt->execute([
            'uid' => $userId, 'cat' => mb_substr($category, 0, 40),
            'title' => mb_substr($title, 0, 160), 'msg' => mb_substr($message, 0, 400),
            'url' => $actionUrl, 'dkey' => $dedupKey,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function getUserNotifications(int $userId, int $limit = 25): array
    {
        if (!$this->hasTable('notifications')) return [];
        $stmt = $this->pdo->prepare('SELECT * FROM notifications WHERE user_id = :uid ORDER BY is_read ASC, created_at DESC, id DESC LIMIT :lim');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(int $userId): int
    {
        if (!$this->hasTable('notifications')) return 0;
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markAsRead(int $notifId, int $userId): bool
    {
        if (!$this->hasTable('notifications')) return false;
        $stmt = $this->pdo->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $notifId, 'uid' => $userId]);
        return $stmt->rowCount() === 1;
    }

    public function markAllAsRead(int $userId): int
    {
        if (!$this->hasTable('notifications')) return 0;
        $stmt = $this->pdo->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = :uid AND is_read = 0');
        $stmt->execute(['uid' => $userId]);
        return $stmt->rowCount();
    }

    /**
     * Returns up to 3 verified catalog links matching a user's fitness assistant query.
     */
    public function findVerifiedCatalogSuggestions(string $message): array
    {
        $suggestions = [];
        $lower = mb_strtolower($message);
        if (preg_match('/workout|train|strength|plan|muscle|exercise|تمرين|خطة|قوة/u', $lower)) {
            $rows = $this->pdo->query('SELECT id, title FROM workout_plans ORDER BY id DESC LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $suggestions[] = ['type' => 'workout', 'title' => (string)$r['title'], 'url' => 'index.php?action=workouts&plan_id=' . (int)$r['id']];
            }
        }
        if (preg_match('/recipe|meal|protein|eat|nutrition|diet|wrap|وصفة|تغذية|وجبة/u', $lower)) {
            $rows = $this->pdo->query('SELECT id, title FROM recipes ORDER BY id DESC LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $suggestions[] = ['type' => 'recipe', 'title' => (string)$r['title'], 'url' => 'index.php?action=recipe_details&id=' . (int)$r['id']];
            }
        }
        if (preg_match('/coach|session|book|workshop|class|تدريب|حصة|مدرب|حجز/u', $lower)) {
            $rows = $this->pdo->query('SELECT id, title FROM training_session WHERE start_at > NOW() ORDER BY start_at ASC LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $suggestions[] = ['type' => 'coaching', 'title' => (string)$r['title'], 'url' => 'index.php?action=sessions'];
            }
        }
        if (preg_match('/event|race|marathon|run|community|sponsor|فعالية|حدث|سباق/u', $lower)) {
            $rows = $this->pdo->query('SELECT id, title FROM events WHERE event_date > NOW() ORDER BY event_date ASC LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $suggestions[] = ['type' => 'event', 'title' => (string)$r['title'], 'url' => 'index.php?action=event&id=' . (int)$r['id']];
            }
        }
        if (preg_match('/equipment|gear|buy|store|market|kettlebell|dumbbell|mat|band|shop|معدات|سوق|شراء/u', $lower)) {
            $stockClause = $this->hasColumn('listing', 'stock_quantity') ? ' AND stock_quantity > 0' : '';
            $rows = $this->pdo->query("SELECT id, title, price FROM listing WHERE status = 'available'{$stockClause} ORDER BY id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $priceLabel = number_format((float)$r['price'], 2, '.', '');
                $suggestions[] = ['type' => 'listing', 'title' => (string)$r['title'] . " (€{$priceLabel})", 'url' => 'index.php?page=store&listing=' . (int)$r['id']];
            }
        }
        if (count($suggestions) < 3) {
            $rows = $this->pdo->query("SELECT id, title FROM articles WHERE status = 'published' AND deleted_at IS NULL ORDER BY published_at DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $suggestions[] = ['type' => 'article', 'title' => (string)$r['title'], 'url' => 'index.php?action=article_details&id=' . (int)$r['id']];
            }
        }
        return array_slice($suggestions, 0, 5);
    }
}
