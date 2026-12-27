<?php
declare(strict_types=1);

require_once __DIR__ . '/EquipmentCategory.php';
require_once __DIR__ . '/Listing.php';
require_once __DIR__ . '/ListingImage.php';
require_once __DIR__ . '/MarketOrder.php';
require_once __DIR__ . '/ListingReview.php';

final class MarketplaceRepository
{
    public const MAX_ORDER_QUANTITY = 10;
    public const MAX_IMAGES_PER_LISTING = 5;
    public const MAX_STOCK_QUANTITY = 10000;

    private ?string $enhancedSchemaState = null;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Checks once per request whether Phase 3B migration `2026_12_23_0004_marketplace_images_stock`
     * is completely applied ('ready'), not yet applied ('legacy'), or partially applied ('partial').
     * Never executes runtime DDL.
     */
    public function getEnhancedSchemaState(): string
    {
        if ($this->enhancedSchemaState !== null) {
            return $this->enhancedSchemaState;
        }

        $hasImageTable = (bool)$this->pdo->query(
            "SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listing_image' LIMIT 1"
        )->fetchColumn();

        $colStmt = $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND (
                 (TABLE_NAME = 'listing' AND COLUMN_NAME = 'stock_quantity')
                 OR (TABLE_NAME = 'market_order' AND COLUMN_NAME IN (
                     'quantity', 'unit_price_snapshot', 'total_price_snapshot',
                     'price_source', 'stock_deducted', 'stock_restored', 'idempotency_key'
                 ))
               )"
        );
        $found = [];
        foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $found[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = true;
        }

        $required = [
            'listing.stock_quantity',
            'market_order.quantity',
            'market_order.unit_price_snapshot',
            'market_order.total_price_snapshot',
            'market_order.price_source',
            'market_order.stock_deducted',
            'market_order.stock_restored',
            'market_order.idempotency_key',
        ];
        $presentCount = ($hasImageTable ? 1 : 0);
        foreach ($required as $key) {
            if (!empty($found[$key])) {
                $presentCount++;
            }
        }

        $totalRequired = count($required) + 1;
        if ($presentCount === $totalRequired) {
            return $this->enhancedSchemaState = 'ready';
        }
        if ($presentCount === 0) {
            return $this->enhancedSchemaState = 'legacy';
        }
        return $this->enhancedSchemaState = 'partial';
    }

    public function isEnhancedSchemaReady(): bool
    {
        return $this->getEnhancedSchemaState() === 'ready';
    }

    private function assertEnhancedReady(): void
    {
        $state = $this->getEnhancedSchemaState();
        if ($state === 'partial') {
            throw new DomainException('Marketplace database migration is partially applied. Complete migration 2026_12_23_0004 before modifying stock or images.');
        }
        if ($state !== 'ready') {
            throw new DomainException('This Marketplace feature requires migration 2026_12_23_0004_marketplace_images_stock.');
        }
    }

    private function assertNotPartialSchema(): void
    {
        if ($this->getEnhancedSchemaState() === 'partial') {
            throw new DomainException('Marketplace database migration is partially applied. Contact an administrator to complete or restore the schema.');
        }
    }

    // =========================================================================
    // LISTINGS & E06 GALLERY QUERIES
    // =========================================================================

    public function listings(bool $availableOnly = false, ?string $category = null, ?string $search = null): array
    {
        $enhanced = $this->isEnhancedSchemaReady();
        $conditions = [];
        $parameters = [];

        if ($availableOnly) {
            $conditions[] = $enhanced ? "l.status = 'available' AND l.stock_quantity > 0" : "l.status = 'available'";
        }
        if ($category !== null && $category !== '') {
            $conditions[] = 'c.name = ?';
            $parameters[] = $category;
        }
        if ($search !== null && $search !== '') {
            $conditions[] = '(l.title LIKE ? OR l.description LIKE ? OR c.name LIKE ?)';
            $term = '%' . $search . '%';
            array_push($parameters, $term, $term, $term);
        }

        $stockSelect = $enhanced ? 'l.stock_quantity,' : 'CASE WHEN l.status = \'available\' THEN 1 ELSE 0 END AS stock_quantity,';
        $sql = "SELECT l.id, l.title, l.description, l.price, l.item_condition, l.status, {$stockSelect} l.created_at,
                       l.seller_id, c.name AS category, u.full_name AS seller
                FROM listing l
                LEFT JOIN equipment_category c ON c.id = l.category_id
                JOIN users u ON u.id = l.seller_id";
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY l.created_at DESC, l.id DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        $rows = $statement->fetchAll();

        $imagesMap = [];
        if ($enhanced && $rows !== []) {
            $ids = array_map(static fn (array $r): int => (int)$r['id'], $rows);
            $imagesMap = $this->imagesByListingIds($ids);
        }

        return array_map(function (array $row) use ($imagesMap): array {
            $lid = (int)$row['id'];
            return $this->formatListing($row, $imagesMap[$lid] ?? []);
        }, $rows);
    }

    public function listing(int $id): ?array
    {
        $enhanced = $this->isEnhancedSchemaReady();
        $stockSelect = $enhanced ? 'l.stock_quantity,' : 'CASE WHEN l.status = \'available\' THEN 1 ELSE 0 END AS stock_quantity,';
        $statement = $this->pdo->prepare(
            "SELECT l.id, l.title, l.price, l.item_condition, l.status, {$stockSelect} l.created_at,
                    l.description, l.seller_id, c.name AS category, u.full_name AS seller
             FROM listing l
             LEFT JOIN equipment_category c ON c.id = l.category_id
             JOIN users u ON u.id = l.seller_id
             WHERE l.id = ?"
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $images = $enhanced ? $this->imagesForListing((int)$row['id']) : [];
        return $this->formatListing($row, $images);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function imagesForListing(int $listingId): array
    {
        if (!$this->isEnhancedSchemaReady()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            'SELECT id, listing_id, image_path, sort_order, is_primary, created_at
             FROM listing_image
             WHERE listing_id = ?
             ORDER BY is_primary DESC, sort_order ASC, id ASC'
        );
        $stmt->execute([$listingId]);
        return array_map(static fn (array $r): array => ListingImage::fromArray($r)->toArray(), $stmt->fetchAll());
    }

    /**
     * Batch-loads gallery images for a set of listing IDs in one query (zero N+1 queries).
     *
     * @param list<int> $listingIds
     * @return array<int, list<array<string,mixed>>>
     */
    public function imagesByListingIds(array $listingIds): array
    {
        if (!$this->isEnhancedSchemaReady() || $listingIds === []) {
            return [];
        }
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $listingIds), static fn (int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, listing_id, image_path, sort_order, is_primary, created_at
             FROM listing_image
             WHERE listing_id IN ({$placeholders})
             ORDER BY listing_id ASC, is_primary DESC, sort_order ASC, id ASC"
        );
        $stmt->execute($cleanIds);
        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $img = ListingImage::fromArray($row);
            $grouped[$img->getListingId()][] = $img->toArray();
        }
        return $grouped;
    }

    public function countImagePathReferences(string $relativePath): int
    {
        if (!$this->isEnhancedSchemaReady()) {
            return 0;
        }
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM listing_image WHERE image_path = ?');
        $stmt->execute([$relativePath]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Atomically appends validated image paths to a listing (locks listing FOR UPDATE).
     * Enforces max 5 images per listing and ensures exactly one primary image exists.
     *
     * @param list<string> $relativePaths
     * @return list<array<string,mixed>>
     */
    public function addListingImages(int $listingId, array $relativePaths): array
    {
        $this->assertEnhancedReady();
        if ($relativePaths === []) {
            return $this->imagesForListing($listingId);
        }

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$listingId]);
            if ($lock->fetchColumn() === false) {
                throw new DomainException('Listing not found.');
            }

            $existingStmt = $this->pdo->prepare(
                'SELECT id, sort_order, is_primary FROM listing_image WHERE listing_id = ? ORDER BY sort_order ASC, id ASC FOR UPDATE'
            );
            $existingStmt->execute([$listingId]);
            $existing = $existingStmt->fetchAll();

            if (count($existing) + count($relativePaths) > self::MAX_IMAGES_PER_LISTING) {
                throw new DomainException('A listing can have at most 5 equipment images.');
            }

            $hasPrimary = false;
            $nextSort = 0;
            foreach ($existing as $row) {
                if (!empty($row['is_primary'])) {
                    $hasPrimary = true;
                }
                $nextSort = max($nextSort, (int)$row['sort_order'] + 1);
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO listing_image (listing_id, image_path, sort_order, is_primary) VALUES (?, ?, ?, ?)'
            );
            foreach ($relativePaths as $path) {
                $makePrimary = !$hasPrimary ? 1 : 0;
                if ($makePrimary === 1) {
                    $hasPrimary = true;
                }
                $ins->execute([$listingId, $path, $nextSort++, $makePrimary]);
            }

            $this->pdo->commit();
            return $this->imagesForListing($listingId);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setPrimaryImage(int $listingId, int $imageId): bool
    {
        $this->assertEnhancedReady();
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$listingId]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }
            $chk = $this->pdo->prepare('SELECT id FROM listing_image WHERE id = ? AND listing_id = ? FOR UPDATE');
            $chk->execute([$imageId, $listingId]);
            if ($chk->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare('UPDATE listing_image SET is_primary = 0 WHERE listing_id = ?')->execute([$listingId]);
            $this->pdo->prepare('UPDATE listing_image SET is_primary = 1 WHERE id = ? AND listing_id = ?')->execute([$imageId, $listingId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Reorders all images for a listing deterministically.
     *
     * @param list<int> $orderedIds
     */
    public function reorderListingImages(int $listingId, array $orderedIds): bool
    {
        $this->assertEnhancedReady();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $orderedIds), static fn (int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$listingId]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }

            $existingStmt = $this->pdo->prepare('SELECT id FROM listing_image WHERE listing_id = ? ORDER BY sort_order ASC, id ASC FOR UPDATE');
            $existingStmt->execute([$listingId]);
            $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));
            if ($existingIds === []) {
                $this->pdo->rollBack();
                return false;
            }

            $finalOrder = [];
            foreach ($cleanIds as $cid) {
                if (in_array($cid, $existingIds, true)) {
                    $finalOrder[] = $cid;
                }
            }
            foreach ($existingIds as $eid) {
                if (!in_array($eid, $finalOrder, true)) {
                    $finalOrder[] = $eid;
                }
            }

            $upd = $this->pdo->prepare('UPDATE listing_image SET sort_order = ? WHERE id = ? AND listing_id = ?');
            foreach ($finalOrder as $idx => $imgId) {
                $upd->execute([$idx, $imgId, $listingId]);
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Replaces an existing listing image path and returns the old path for post-commit cleanup.
     */
    public function replaceListingImage(int $listingId, int $imageId, string $newRelativePath): ?string
    {
        $this->assertEnhancedReady();
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$listingId]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return null;
            }

            $cur = $this->pdo->prepare('SELECT image_path FROM listing_image WHERE id = ? AND listing_id = ? FOR UPDATE');
            $cur->execute([$imageId, $listingId]);
            $oldPath = $cur->fetchColumn();
            if ($oldPath === false) {
                $this->pdo->rollBack();
                return null;
            }

            $this->pdo->prepare('UPDATE listing_image SET image_path = ? WHERE id = ? AND listing_id = ?')
                ->execute([$newRelativePath, $imageId, $listingId]);
            $this->pdo->commit();
            return (string)$oldPath;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Deletes a single listing image, automatically reassigning primary to the next ordered image
     * if the deleted image was primary, and returns the deleted path for safe post-commit cleanup.
     */
    public function deleteListingImage(int $listingId, int $imageId): ?string
    {
        $this->assertEnhancedReady();
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$listingId]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return null;
            }

            $cur = $this->pdo->prepare('SELECT image_path, is_primary FROM listing_image WHERE id = ? AND listing_id = ? FOR UPDATE');
            $cur->execute([$imageId, $listingId]);
            $row = $cur->fetch();
            if ($row === false) {
                $this->pdo->rollBack();
                return null;
            }

            $this->pdo->prepare('DELETE FROM listing_image WHERE id = ? AND listing_id = ?')->execute([$imageId, $listingId]);

            if (!empty($row['is_primary'])) {
                $nextStmt = $this->pdo->prepare(
                    'SELECT id FROM listing_image WHERE listing_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1 FOR UPDATE'
                );
                $nextStmt->execute([$listingId]);
                $nextId = $nextStmt->fetchColumn();
                if ($nextId !== false) {
                    $this->pdo->prepare('UPDATE listing_image SET is_primary = 1 WHERE id = ?')->execute([(int)$nextId]);
                }
            }

            $this->pdo->commit();
            return (string)$row['image_path'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // SELLERS & REVIEWS
    // =========================================================================

    public function eligibleSellers(): array
    {
        $rows = $this->pdo->query(
            "SELECT u.id, u.full_name, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN user_statuses s ON s.id = u.status_id
             WHERE s.name = 'active'
             ORDER BY u.full_name ASC, u.id ASC"
        )->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'fullName' => (string) $row['full_name'],
            'role' => (string) $row['role_name'],
        ], $rows);
    }

    public function reviewsForListing(int $listingId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.id, r.listing_id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at, u.full_name AS author_name
             FROM listing_review r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.listing_id = ?
             ORDER BY r.created_at DESC, r.user_id DESC'
        );
        $statement->execute([$listingId]);

        return array_map(static function (array $row): array {
            $rev = ListingReview::fromArray($row);
            return [
                'id' => $rev->getId(),
                'userId' => $rev->getUserId(),
                'rating' => $rev->getRating(),
                'comment' => $rev->getComment(),
                'createdAt' => $rev->getCreatedAt(),
                'reviewer' => $rev->getAuthorName(),
                'isPositive' => $rev->isPositive(),
            ];
        }, $statement->fetchAll());
    }

    public function saveReview(int $listingId, int $userId, int $rating, string $comment): void
    {
        if ($rating < 1 || $rating > 5) {
            throw new DomainException('Choose a rating from 1 to 5 stars.');
        }
        $comment = trim($comment);
        if (mb_strlen($comment) < 3 || mb_strlen($comment) > 1000) {
            throw new DomainException('Write a review between 3 and 1000 characters.');
        }

        $listing = $this->pdo->prepare('SELECT 1 FROM listing WHERE id = ?');
        $listing->execute([$listingId]);
        if ($listing->fetchColumn() === false) {
            throw new DomainException('This listing no longer exists.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO listing_review (listing_id, user_id, rating, comment)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                rating = VALUES(rating),
                comment = VALUES(comment),
                updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([$listingId, $userId, $rating, $comment]);
    }

    public function deleteReviewByOwner(int $reviewId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM listing_review WHERE id = ? AND user_id = ?');
        $stmt->execute([$reviewId, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function deleteReviewByAdmin(int $reviewId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM listing_review WHERE id = ?');
        $stmt->execute([$reviewId]);
        return $stmt->rowCount() === 1;
    }

    public function allReviews(): array
    {
        $rows = $this->pdo->query(
            'SELECT r.id, r.listing_id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at,
                    l.title AS listing_title, u.full_name AS reviewer_name, u.email AS reviewer_email
             FROM listing_review r
             INNER JOIN listing l ON l.id = r.listing_id
             INNER JOIN users u ON u.id = r.user_id
             ORDER BY r.created_at DESC, r.id DESC'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $rev = ListingReview::fromArray([
                'id' => $row['id'],
                'listing_id' => $row['listing_id'],
                'user_id' => $row['user_id'],
                'rating' => $row['rating'],
                'comment' => $row['comment'],
                'author_name' => $row['reviewer_name'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'listing_title' => self::listingTitle($row['listing_title']),
            ]);
            return [
                'id' => $rev->getId(),
                'listingId' => $rev->getListingId(),
                'listingTitle' => (string) $rev->getListingTitle(),
                'userId' => $rev->getUserId(),
                'reviewer' => $rev->getAuthorName(),
                'reviewerEmail' => (string) $row['reviewer_email'],
                'rating' => $rev->getRating(),
                'comment' => $rev->getComment(),
                'createdAt' => $rev->getCreatedAt(),
                'updatedAt' => $rev->getUpdatedAt(),
                'isPositive' => $rev->isPositive(),
            ];
        }, $rows);
    }

    // =========================================================================
    // ORDERS QUERIES (IMMUTABLE SNAPSHOTS WHEN ENHANCED, SAFE LEGACY FALLBACK)
    // =========================================================================

    public function ordersForBuyer(int $userId, int $limit = 10): array
    {
        $enhanced = $this->isEnhancedSchemaReady();
        $sql = $enhanced
            ? "SELECT o.id, o.created_at, o.status, o.listing_id, o.quantity,
                      o.unit_price_snapshot, o.total_price_snapshot AS amount,
                      o.price_source, o.stock_deducted, o.stock_restored,
                      l.title AS item
               FROM market_order o
               INNER JOIN listing l ON l.id = o.listing_id
               WHERE o.buyer_id = :uid
               ORDER BY o.created_at DESC, o.id DESC
               LIMIT :lim"
            : "SELECT o.id, o.created_at, o.status, o.listing_id,
                      1 AS quantity, l.price AS unit_price_snapshot, l.price AS amount,
                      'legacy_migration' AS price_source, 0 AS stock_deducted, 0 AS stock_restored,
                      l.title AS item
               FROM market_order o
               INNER JOIN listing l ON l.id = o.listing_id
               WHERE o.buyer_id = :uid
               ORDER BY o.created_at DESC, o.id DESC
               LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(static function (array $row): array {
            $ts = strtotime($row['created_at']);
            return [
                'id' => (int) $row['id'],
                'reference' => sprintf('AM-%s-%03d', date('Y', $ts), (int) $row['id']),
                'listingId' => (int) $row['listing_id'],
                'item' => self::listingTitle($row['item']),
                'quantity' => (int) ($row['quantity'] ?? 1),
                'unitPrice' => (float) ($row['unit_price_snapshot'] ?? $row['amount']),
                'amount' => (float) $row['amount'],
                'priceSource' => (string) ($row['price_source'] ?? 'legacy_migration'),
                'status' => self::orderStatusFromDatabase($row['status']),
                'date' => date('M j, Y', $ts),
            ];
        }, $stmt->fetchAll());
    }

    public function orders(): array
    {
        $enhanced = $this->isEnhancedSchemaReady();
        $sql = $enhanced
            ? "SELECT o.id, o.created_at, o.status, o.buyer_id,
                      o.buyer_name_snapshot, o.buyer_email_snapshot,
                      o.quantity, o.unit_price_snapshot, o.total_price_snapshot AS amount,
                      o.price_source, o.stock_deducted, o.stock_restored,
                      l.id AS listing_id, l.title AS item, c.name AS category,
                      COALESCE(NULLIF(o.buyer_name_snapshot, ''), b.full_name, 'Guest') AS buyer
               FROM market_order o
               JOIN listing l ON l.id = o.listing_id
               LEFT JOIN equipment_category c ON c.id = l.category_id
               LEFT JOIN users b ON b.id = o.buyer_id
               ORDER BY o.created_at DESC, o.id DESC"
            : "SELECT o.id, o.created_at, o.status, o.buyer_id,
                      o.buyer_name_snapshot, o.buyer_email_snapshot,
                      1 AS quantity, l.price AS unit_price_snapshot, l.price AS amount,
                      'legacy_migration' AS price_source, 0 AS stock_deducted, 0 AS stock_restored,
                      l.id AS listing_id, l.title AS item, c.name AS category,
                      COALESCE(NULLIF(o.buyer_name_snapshot, ''), b.full_name, 'Guest') AS buyer
               FROM market_order o
               JOIN listing l ON l.id = o.listing_id
               LEFT JOIN equipment_category c ON c.id = l.category_id
               LEFT JOIN users b ON b.id = o.buyer_id
               ORDER BY o.created_at DESC, o.id DESC";

        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(static function (array $row): array {
            $timestamp = strtotime($row['created_at']);
            $presentation = self::categoryPresentation($row['category'] ?? '');

            return (new MarketOrder(
                (int) $row['id'],
                sprintf('AM-%s-%03d', date('Y', $timestamp), (int) $row['id']),
                (int) $row['listing_id'],
                $row['buyer_id'] !== null ? (int) $row['buyer_id'] : null,
                self::listingTitle($row['item']),
                (string) $row['buyer'],
                date('m/d/Y', $timestamp),
                date('Y-m-d', $timestamp),
                (float) $row['amount'],
                self::orderStatusFromDatabase($row['status']),
                $presentation['icon'],
                (int) ($row['quantity'] ?? 1),
                (float) ($row['unit_price_snapshot'] ?? $row['amount']),
                (string) ($row['price_source'] ?? 'legacy_migration'),
                !empty($row['stock_deducted']),
                !empty($row['stock_restored'])
            ))->toArray();
        }, $rows);
    }

    public function categories(): array
    {
        $rows = $this->pdo->query(
            'SELECT c.id, c.name, COUNT(l.id) AS listing_count
             FROM equipment_category c
             LEFT JOIN listing l ON l.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY c.name'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $presentation = self::categoryPresentation($row['name']);

            return (new EquipmentCategory(
                (int) $row['id'],
                (string) $row['name'],
                $presentation['label'],
                $presentation['icon'],
                $presentation['description'],
                (int) $row['listing_count']
            ))->toArray();
        }, $rows);
    }

    // =========================================================================
    // LISTING CRUD & E07 INVENTORY MANAGEMENT
    // =========================================================================

    public function createListing(array $data): int
    {
        $this->assertNotPartialSchema();
        $category = $this->pdo->prepare('SELECT id FROM equipment_category WHERE name = ? LIMIT 1');
        $category->execute([$data['category']]);
        $categoryId = $category->fetchColumn();
        if ($categoryId === false) {
            throw new DomainException('The selected category no longer exists.');
        }

        $sellerId = $this->resolveActiveSellerId($data);
        $enhanced = $this->isEnhancedSchemaReady();

        if ($enhanced) {
            $stock = isset($data['stockQuantity']) ? (int)$data['stockQuantity'] : 1;
            if ($stock < 0 || $stock > self::MAX_STOCK_QUANTITY) {
                throw new DomainException('Stock quantity must be between 0 and 10,000.');
            }
            $requestedStatus = (string)($data['status'] ?? '');
            if ($requestedStatus === 'Unavailable' || $requestedStatus === 'unavailable') {
                $dbStatus = 'unavailable';
            } else {
                $dbStatus = $stock > 0 ? 'available' : 'sold';
            }
            $insert = $this->pdo->prepare(
                'INSERT INTO listing (title, description, price, item_condition, status, stock_quantity, category_id, seller_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $data['title'],
                isset($data['description']) ? (string)$data['description'] : null,
                $data['price'],
                $data['condition'],
                $dbStatus,
                $stock,
                $categoryId,
                $sellerId,
            ]);
            return (int)$this->pdo->lastInsertId();
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO listing (title, price, item_condition, status, category_id, seller_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $data['title'],
            $data['price'],
            $data['condition'],
            'available',
            $categoryId,
            $sellerId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateListingStatus(int $id, string $status): bool
    {
        $this->assertNotPartialSchema();
        $enhanced = $this->isEnhancedSchemaReady();
        $statuses = [
            'Available' => 'available',
            'Pending' => 'pending',
            'Sold' => 'sold',
        ];
        if ($enhanced) {
            $statuses['Unavailable'] = 'unavailable';
        }
        if (!isset($statuses[$status])) {
            throw new DomainException('Invalid listing status.');
        }
        $targetDbStatus = $statuses[$status];

        if (!$enhanced) {
            $update = $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?');
            $update->execute([$targetDbStatus, $id]);
            if ($update->rowCount() > 0) {
                return true;
            }
            $exists = $this->pdo->prepare('SELECT 1 FROM listing WHERE id = ?');
            $exists->execute([$id]);
            return (bool) $exists->fetchColumn();
        }

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch();
            if ($row === false) {
                $this->pdo->rollBack();
                return false;
            }
            $stock = (int)$row['stock_quantity'];
            if ($targetDbStatus === 'available' && $stock < 1) {
                throw new DomainException('Cannot mark a listing Available while stock quantity is 0. Restock it first.');
            }
            $newStock = $targetDbStatus === 'sold' ? 0 : $stock;
            $this->pdo->prepare('UPDATE listing SET status = ?, stock_quantity = ? WHERE id = ?')
                ->execute([$targetDbStatus, $newStock, $id]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Transactional administrative stock & manual availability adjustment.
     * Prevents contradictory stock/status states and preserves manual 'unavailable' unless explicitly re-enabled.
     */
    public function updateListingStock(int $id, int $stockQuantity, ?string $statusLabel = null): bool
    {
        $this->assertEnhancedReady();
        if ($stockQuantity < 0 || $stockQuantity > self::MAX_STOCK_QUANTITY) {
            throw new DomainException('Stock quantity must be between 0 and 10,000.');
        }

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT status FROM listing WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $currentStatus = $lock->fetchColumn();
            if ($currentStatus === false) {
                $this->pdo->rollBack();
                return false;
            }

            $currentStatus = (string)$currentStatus;
            $nextStatus = $currentStatus;

            if ($statusLabel !== null && $statusLabel !== '') {
                $map = [
                    'Available' => 'available',
                    'Sold' => 'sold',
                    'Unavailable' => 'unavailable',
                    'Pending' => 'pending',
                ];
                if (!isset($map[$statusLabel])) {
                    throw new DomainException('Invalid listing status.');
                }
                $requested = $map[$statusLabel];
                if ($requested === 'unavailable') {
                    $nextStatus = 'unavailable';
                } elseif ($requested === 'available') {
                    if ($stockQuantity < 1) {
                        throw new DomainException('Stock quantity must be at least 1 to mark a listing Available.');
                    }
                    $nextStatus = 'available';
                } elseif ($requested === 'sold') {
                    $stockQuantity = 0;
                    $nextStatus = 'sold';
                } else {
                    $nextStatus = 'pending';
                }
            } else {
                // Adjust status based on stock WITHOUT auto-reactivating a manually unavailable listing
                if ($currentStatus !== 'unavailable') {
                    $nextStatus = $stockQuantity > 0 ? 'available' : 'sold';
                }
            }

            $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                ->execute([$stockQuantity, $nextStatus, $id]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateListing(int $id, array $data): bool
    {
        $this->assertNotPartialSchema();
        $category = $this->pdo->prepare('SELECT id FROM equipment_category WHERE name = ? LIMIT 1');
        $category->execute([$data['category']]);
        $categoryId = $category->fetchColumn();
        if ($categoryId === false) {
            throw new DomainException('The selected category no longer exists.');
        }

        $enhanced = $this->isEnhancedSchemaReady();
        $this->pdo->beginTransaction();
        try {
            $currentStmt = $this->pdo->prepare(
                'SELECT l.seller_id, l.status' . ($enhanced ? ', l.stock_quantity' : '') . ', u.full_name AS seller_name
                 FROM listing l
                 JOIN users u ON u.id = l.seller_id
                 WHERE l.id = ? LIMIT 1 FOR UPDATE'
            );
            $currentStmt->execute([$id]);
            $currentListing = $currentStmt->fetch();
            if ($currentListing === false) {
                $this->pdo->rollBack();
                return false;
            }

            $existingSellerId = (int) $currentListing['seller_id'];
            $existingSellerName = (string) $currentListing['seller_name'];
            $requestedSellerId = isset($data['sellerId']) ? (int) $data['sellerId'] : 0;
            $requestedSellerName = trim((string) ($data['seller'] ?? ''));

            if (
                ($requestedSellerId > 0 && $requestedSellerId === $existingSellerId)
                || ($requestedSellerId === 0 && $requestedSellerName !== '' && $requestedSellerName === $existingSellerName)
            ) {
                $sellerId = $existingSellerId;
            } else {
                $sellerId = $this->resolveActiveSellerId($data);
            }

            if ($enhanced) {
                $stock = array_key_exists('stockQuantity', $data) && $data['stockQuantity'] !== null
                    ? (int)$data['stockQuantity']
                    : (int)$currentListing['stock_quantity'];
                if ($stock < 0 || $stock > self::MAX_STOCK_QUANTITY) {
                    throw new DomainException('Stock quantity must be between 0 and 10,000.');
                }
                $curStatus = (string)$currentListing['status'];
                $nextStatus = $curStatus;
                if (!empty($data['status'])) {
                    $map = ['Available' => 'available', 'Pending' => 'pending', 'Sold' => 'sold', 'Unavailable' => 'unavailable'];
                    $reqStatus = $map[(string)$data['status']] ?? null;
                    if ($reqStatus === null) {
                        throw new DomainException('Invalid listing status.');
                    }
                    if ($reqStatus === 'available' && $stock < 1) {
                        throw new DomainException('Stock quantity must be at least 1 to mark a listing Available.');
                    }
                    $nextStatus = $reqStatus;
                    if ($nextStatus === 'sold') {
                        $stock = 0;
                    }
                } elseif ($curStatus !== 'unavailable') {
                    $nextStatus = $stock > 0 ? 'available' : 'sold';
                }

                $update = $this->pdo->prepare(
                    'UPDATE listing SET title = ?, price = ?, item_condition = ?, category_id = ?, seller_id = ?, stock_quantity = ?, status = ? WHERE id = ?'
                );
                $update->execute([
                    $data['title'],
                    $data['price'],
                    $data['condition'],
                    $categoryId,
                    $sellerId,
                    $stock,
                    $nextStatus,
                    $id,
                ]);
            } else {
                $update = $this->pdo->prepare(
                    'UPDATE listing SET title = ?, price = ?, item_condition = ?, category_id = ?, seller_id = ? WHERE id = ?'
                );
                $update->execute([
                    $data['title'],
                    $data['price'],
                    $data['condition'],
                    $categoryId,
                    $sellerId,
                    $id,
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Deletes a listing if it has no order history. Returns deleted image paths via $deletedImagePaths
     * so the caller can perform safe reference-counted file cleanup post-commit.
     *
     * @param list<string> $deletedImagePaths
     */
    public function deleteListing(int $id, array &$deletedImagePaths = []): bool
    {
        $deletedImagePaths = [];
        $enhanced = $this->isEnhancedSchemaReady();
        if ($enhanced) {
            $imgStmt = $this->pdo->prepare('SELECT image_path FROM listing_image WHERE listing_id = ?');
            $imgStmt->execute([$id]);
            $deletedImagePaths = array_map('strval', $imgStmt->fetchAll(PDO::FETCH_COLUMN));
        }

        try {
            $delete = $this->pdo->prepare('DELETE FROM listing WHERE id = ?');
            $delete->execute([$id]);
            if ($delete->rowCount() !== 1) {
                $deletedImagePaths = [];
                return false;
            }
            return true;
        } catch (PDOException $e) {
            $deletedImagePaths = [];
            if ($e->getCode() === '23000' || (int)($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException('This listing cannot be deleted because it has associated order history.');
            }
            throw $e;
        }
    }

    // =========================================================================
    // CATEGORIES
    // =========================================================================

    public function createCategory(string $name): int
    {
        $existing = $this->pdo->prepare('SELECT 1 FROM equipment_category WHERE LOWER(name) = LOWER(?) LIMIT 1');
        $existing->execute([$name]);
        if ($existing->fetchColumn()) {
            throw new DomainException('This category already exists.');
        }

        $insert = $this->pdo->prepare('INSERT INTO equipment_category (name) VALUES (?)');
        $insert->execute([$name]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateCategory(int $id, string $name): bool
    {
        $existing = $this->pdo->prepare('SELECT 1 FROM equipment_category WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1');
        $existing->execute([$name, $id]);
        if ($existing->fetchColumn()) {
            throw new DomainException('This category already exists.');
        }

        $update = $this->pdo->prepare('UPDATE equipment_category SET name = ? WHERE id = ?');
        $update->execute([$name, $id]);
        if ($update->rowCount() > 0) {
            return true;
        }

        $exists = $this->pdo->prepare('SELECT 1 FROM equipment_category WHERE id = ?');
        $exists->execute([$id]);
        return (bool) $exists->fetchColumn();
    }

    public function deleteCategory(int $id): bool
    {
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM listing WHERE category_id = ?');
        $count->execute([$id]);
        if ((int) $count->fetchColumn() > 0) {
            throw new DomainException('A category containing listings cannot be deleted.');
        }

        $delete = $this->pdo->prepare('DELETE FROM equipment_category WHERE id = ?');
        $delete->execute([$id]);
        return $delete->rowCount() === 1;
    }

    // =========================================================================
    // E07 TRANSACTIONAL ORDERS, IDEMPOTENT CHECKOUT & CONSISTENT LOCK ORDERING
    // Lock order across ALL multi-table mutations:
    //   1. Lock `listing` row (FOR UPDATE)
    //   2. Lock `market_order` row (FOR UPDATE)
    // =========================================================================

    public function deleteOrder(int $id): bool
    {
        $this->assertNotPartialSchema();
        $enhanced = $this->isEnhancedSchemaReady();

        if (!$enhanced) {
            $this->pdo->beginTransaction();
            try {
                $order = $this->pdo->prepare('SELECT listing_id FROM market_order WHERE id = ?');
                $order->execute([$id]);
                $listingId = $order->fetchColumn();
                if ($listingId === false) {
                    $this->pdo->rollBack();
                    return false;
                }
                $delete = $this->pdo->prepare('DELETE FROM market_order WHERE id = ?');
                $delete->execute([$id]);
                $this->pdo->prepare("UPDATE listing SET status = 'available' WHERE id = ? AND status IN ('pending', 'shipped')")
                    ->execute([$listingId]);
                $this->pdo->commit();
                return $delete->rowCount() === 1;
            } catch (Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $error;
            }
        }

        // Enhanced schema: completed & shipped orders are protected historical records
        $pre = $this->pdo->prepare('SELECT listing_id FROM market_order WHERE id = ?');
        $pre->execute([$id]);
        $listingId = $pre->fetchColumn();
        if ($listingId === false) {
            return false;
        }
        $listingId = (int)$listingId;

        $this->pdo->beginTransaction();
        try {
            // Lock listing FIRST, then market_order SECOND
            $lStmt = $this->pdo->prepare('SELECT id, status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
            $lStmt->execute([$listingId]);
            $listing = $lStmt->fetch();

            $oStmt = $this->pdo->prepare('SELECT id, listing_id, status, quantity, stock_deducted, stock_restored FROM market_order WHERE id = ? FOR UPDATE');
            $oStmt->execute([$id]);
            $order = $oStmt->fetch();
            if ($order === false) {
                $this->pdo->rollBack();
                return false;
            }
            if (in_array((string)$order['status'], ['completed', 'shipped'], true)) {
                throw new DomainException('Completed and shipped orders are preserved as historical records and cannot be deleted.');
            }
            if ((string)$order['status'] === 'pending' && !empty($order['stock_deducted']) && empty($order['stock_restored']) && $listing !== false) {
                $newStock = (int)$listing['stock_quantity'] + (int)$order['quantity'];
                $nextListingStatus = (string)$listing['status'] === 'unavailable' ? 'unavailable' : 'available';
                $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newStock, $nextListingStatus, $listingId]);
            }

            $del = $this->pdo->prepare('DELETE FROM market_order WHERE id = ?');
            $del->execute([$id]);
            $this->pdo->commit();
            return $del->rowCount() === 1;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateOrder(int $id, int $listingId, string $buyerName, string $status): bool
    {
        $this->assertNotPartialSchema();
        $statuses = [
            'To process' => 'pending',
            'Shipped' => 'shipped',
            'Completed' => 'completed',
            'Cancelled' => 'cancelled',
        ];
        if (!isset($statuses[$status])) {
            throw new DomainException('Invalid order status.');
        }
        if (mb_strlen($buyerName) > 120) {
            throw new DomainException('Buyer name must be 120 characters or fewer.');
        }

        if ($this->isEnhancedSchemaReady()) {
            // On enhanced schema, prevent arbitrary listing/price rewriting or completed-order mutation
            $pre = $this->pdo->prepare('SELECT listing_id FROM market_order WHERE id = ?');
            $pre->execute([$id]);
            $origListingId = $pre->fetchColumn();
            if ($origListingId === false) {
                return false;
            }
            $origListingId = (int)$origListingId;
            if ($listingId !== $origListingId) {
                throw new DomainException('Reassigning an existing order to a different listing is disabled to preserve stock and price integrity.');
            }

            $this->pdo->beginTransaction();
            try {
                $lStmt = $this->pdo->prepare('SELECT id, status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
                $lStmt->execute([$origListingId]);
                $listing = $lStmt->fetch();

                $oStmt = $this->pdo->prepare('SELECT id, status, quantity, stock_deducted, stock_restored FROM market_order WHERE id = ? FOR UPDATE');
                $oStmt->execute([$id]);
                $order = $oStmt->fetch();
                if ($order === false) {
                    $this->pdo->rollBack();
                    return false;
                }
                $curStatus = (string)$order['status'];
                $targetStatus = $statuses[$status];
                if ($curStatus === 'completed' && $targetStatus !== 'completed') {
                    throw new DomainException('Completed orders are immutable historical records.');
                }
                if ($curStatus === 'cancelled' && $targetStatus !== 'cancelled') {
                    throw new DomainException('Cancelled orders cannot be reopened.');
                }

                $restoreNow = ($curStatus === 'pending' && $targetStatus === 'cancelled' && !empty($order['stock_deducted']) && empty($order['stock_restored']));
                $newRestored = $restoreNow ? 1 : (int)$order['stock_restored'];

                $this->pdo->prepare('UPDATE market_order SET buyer_name_snapshot = ?, status = ?, stock_restored = ? WHERE id = ?')
                    ->execute([$buyerName, $targetStatus, $newRestored, $id]);

                if ($restoreNow && $listing !== false) {
                    $newStock = (int)$listing['stock_quantity'] + (int)$order['quantity'];
                    $nextListingStatus = (string)$listing['status'] === 'unavailable' ? 'unavailable' : 'available';
                    $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                        ->execute([$newStock, $nextListingStatus, $origListingId]);
                }

                $this->pdo->commit();
                return true;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        // Legacy schema fallback
        $this->pdo->beginTransaction();
        try {
            $current = $this->pdo->prepare('SELECT listing_id, buyer_id FROM market_order WHERE id = ? FOR UPDATE');
            $current->execute([$id]);
            $order = $current->fetch();
            if ($order === false) {
                $this->pdo->rollBack();
                return false;
            }

            $listing = $this->pdo->prepare('SELECT status FROM listing WHERE id = ?');
            $listing->execute([$listingId]);
            $listingStatus = $listing->fetchColumn();
            if ($listingStatus === false) {
                throw new DomainException('The selected listing no longer exists.');
            }

            $oldListingId = (int) $order['listing_id'];
            if ($listingId !== $oldListingId && $listingStatus !== 'available') {
                throw new DomainException('The selected listing is not available.');
            }

            $update = $this->pdo->prepare(
                'UPDATE market_order SET listing_id = ?, buyer_name_snapshot = ?, status = ? WHERE id = ?'
            );
            $update->execute([$listingId, $buyerName, $statuses[$status], $id]);

            if ($listingId !== $oldListingId) {
                $this->pdo->prepare("UPDATE listing SET status = 'available' WHERE id = ?")->execute([$oldListingId]);
            }

            $newListingStatus = [
                'pending' => 'pending',
                'shipped' => 'pending',
                'completed' => 'sold',
                'cancelled' => 'available',
            ][$statuses[$status]];
            $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?')->execute([$newListingStatus, $listingId]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function advanceOrder(int $id, string $nextStatus): bool
    {
        $this->assertNotPartialSchema();
        $enhanced = $this->isEnhancedSchemaReady();

        if (!$enhanced) {
            return $this->advanceOrderLegacy($id, $nextStatus);
        }

        $pre = $this->pdo->prepare('SELECT listing_id FROM market_order WHERE id = ?');
        $pre->execute([$id]);
        $listingId = $pre->fetchColumn();
        if ($listingId === false) {
            return false;
        }
        $listingId = (int)$listingId;

        $this->pdo->beginTransaction();
        try {
            // Consistent Lock Order: 1. listing, 2. market_order
            $lStmt = $this->pdo->prepare('SELECT id, status, stock_quantity, seller_id FROM listing WHERE id = ? FOR UPDATE');
            $lStmt->execute([$listingId]);
            $listing = $lStmt->fetch();
            if ($listing === false) {
                $this->pdo->rollBack();
                return false;
            }

            $oStmt = $this->pdo->prepare(
                'SELECT id, listing_id, buyer_id, status, quantity, stock_deducted, stock_restored
                 FROM market_order WHERE id = ? FOR UPDATE'
            );
            $oStmt->execute([$id]);
            $order = $oStmt->fetch();
            if ($order === false || (int)$order['listing_id'] !== $listingId) {
                $this->pdo->rollBack();
                return false;
            }

            $transitions = [
                'pending' => ['Shipped' => 'shipped', 'Cancelled' => 'cancelled'],
                'shipped' => ['Completed' => 'completed', 'Cancelled' => 'cancelled'],
            ];
            $curStatus = (string)$order['status'];
            $targetStatus = $transitions[$curStatus][$nextStatus] ?? null;
            if ($targetStatus === null) {
                $this->pdo->rollBack();
                throw new DomainException('This order status transition is not allowed.');
            }

            // ONLY pending orders with verified stock_deducted=1 and stock_restored=0 auto-restore stock.
            // Shipped-order cancellation does NOT auto-restore stock (physical return not confirmed).
            $shouldRestore = ($curStatus === 'pending' && $targetStatus === 'cancelled' && !empty($order['stock_deducted']) && empty($order['stock_restored']));
            $newRestored = $shouldRestore ? 1 : (int)$order['stock_restored'];

            $this->pdo->prepare('UPDATE market_order SET status = ?, stock_restored = ? WHERE id = ?')
                ->execute([$targetStatus, $newRestored, $id]);

            if ($shouldRestore) {
                $newStock = (int)$listing['stock_quantity'] + (int)$order['quantity'];
                $nextListingStatus = (string)$listing['status'] === 'unavailable' ? 'unavailable' : 'available';
                $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newStock, $nextListingStatus, $listingId]);
            }

            $this->pdo->commit();

            // Non-blocking idempotent HB Points & Notification hooks
            require_once __DIR__ . '/../Shared/AdvancedFeaturesRepository.php';
            $adv = new AdvancedFeaturesRepository($this->pdo);
            $buyerId = $order['buyer_id'] !== null ? (int)$order['buyer_id'] : null;
            $sellerId = (int)$listing['seller_id'];
            if ($targetStatus === 'completed') {
                if ($buyerId !== null) {
                    $adv->awardPoints($buyerId, 'marketplace_reuse_buyer', 'market_order', $id, null);
                }
                if ($sellerId > 0 && $sellerId !== $buyerId) {
                    $adv->awardPoints($sellerId, 'marketplace_reuse_seller', 'market_order', $id, null);
                }
            }
            if ($buyerId !== null) {
                $adv->notify($buyerId, 'marketplace', 'Order Status Updated', 'Your Marketplace order status is now: ' . $nextStatus . '.', 'index.php?action=smart_dashboard', 'mkt_ord_' . $id . '_' . $targetStatus);
            }

            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function advanceOrderLegacy(int $id, string $nextStatus): bool
    {
        $this->pdo->beginTransaction();
        try {
            $current = $this->pdo->prepare('SELECT o.status, o.listing_id, o.buyer_id, l.seller_id FROM market_order o INNER JOIN listing l ON l.id = o.listing_id WHERE o.id = ? FOR UPDATE');
            $current->execute([$id]);
            $currentOrder = $current->fetch();
            if ($currentOrder === false) {
                $this->pdo->rollBack();
                return false;
            }

            $transitions = [
                'pending' => ['Shipped' => 'shipped', 'Cancelled' => 'cancelled'],
                'shipped' => ['Completed' => 'completed', 'Cancelled' => 'cancelled'],
            ];
            $status = $transitions[$currentOrder['status']][$nextStatus] ?? null;
            if ($status === null) {
                $this->pdo->rollBack();
                throw new DomainException('This order status transition is not allowed.');
            }

            $update = $this->pdo->prepare('UPDATE market_order SET status = ? WHERE id = ?');
            $update->execute([$status, $id]);
            if ($status === 'completed') {
                $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?')
                    ->execute(['sold', $currentOrder['listing_id']]);
            }
            if ($status === 'cancelled') {
                $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?')
                    ->execute(['available', $currentOrder['listing_id']]);
            }
            $this->pdo->commit();

            require_once __DIR__ . '/../Shared/AdvancedFeaturesRepository.php';
            $adv = new AdvancedFeaturesRepository($this->pdo);
            $buyerId = $currentOrder['buyer_id'] !== null ? (int)$currentOrder['buyer_id'] : null;
            $sellerId = (int)$currentOrder['seller_id'];
            if ($status === 'completed') {
                if ($buyerId !== null) {
                    $adv->awardPoints($buyerId, 'marketplace_reuse_buyer', 'market_order', $id, null);
                }
                if ($sellerId > 0 && $sellerId !== $buyerId) {
                    $adv->awardPoints($sellerId, 'marketplace_reuse_seller', 'market_order', $id, null);
                }
            }
            if ($buyerId !== null) {
                $adv->notify($buyerId, 'marketplace', 'Order Status Updated', 'Your Marketplace order status is now: ' . $nextStatus . '.', 'index.php?action=smart_dashboard', 'mkt_ord_' . $id . '_' . $status);
            }

            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Allows an authenticated buyer to cancel their own eligible pending ('To process') order.
     * Uses consistent lock order (listing -> market_order), restores stock ONLY once when
     * stock_deducted=1 AND stock_restored=0, never auto-reactivates manually 'unavailable' listings,
     * and never manufactures stock when cancelling ambiguous legacy orders (stock_deducted=0).
     */
    public function cancelOrderByBuyer(int $orderId, int $buyerId): bool
    {
        $this->assertNotPartialSchema();
        if ($orderId < 1 || $buyerId < 1) {
            throw new DomainException('Order not found or you do not have permission to cancel it.');
        }

        $enhanced = $this->isEnhancedSchemaReady();
        if (!$enhanced) {
            return $this->cancelOrderByBuyerLegacy($orderId, $buyerId);
        }

        $pre = $this->pdo->prepare('SELECT listing_id FROM market_order WHERE id = ?');
        $pre->execute([$orderId]);
        $listingId = $pre->fetchColumn();
        if ($listingId === false) {
            throw new DomainException('Order not found or you do not have permission to cancel it.');
        }
        $listingId = (int)$listingId;

        $this->pdo->beginTransaction();
        try {
            // Consistent Lock Order: 1. listing, 2. market_order
            $lStmt = $this->pdo->prepare('SELECT id, status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
            $lStmt->execute([$listingId]);
            $listing = $lStmt->fetch();

            $oStmt = $this->pdo->prepare(
                'SELECT id, listing_id, buyer_id, status, quantity, stock_deducted, stock_restored
                 FROM market_order WHERE id = ? FOR UPDATE'
            );
            $oStmt->execute([$orderId]);
            $order = $oStmt->fetch();
            if ($order === false || $order['buyer_id'] === null || (int)$order['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                throw new DomainException('Order not found or you do not have permission to cancel it.');
            }
            if ((string)$order['status'] !== 'pending') {
                $this->pdo->rollBack();
                throw new DomainException('Only pending orders can be cancelled.');
            }

            $shouldRestore = !empty($order['stock_deducted']) && empty($order['stock_restored']) && $listing !== false;
            $newRestored = $shouldRestore ? 1 : (int)$order['stock_restored'];

            $this->pdo->prepare("UPDATE market_order SET status = 'cancelled', stock_restored = ? WHERE id = ?")
                ->execute([$newRestored, $orderId]);

            if ($shouldRestore) {
                $newStock = (int)$listing['stock_quantity'] + (int)$order['quantity'];
                $nextListingStatus = (string)$listing['status'] === 'unavailable' ? 'unavailable' : 'available';
                $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newStock, $nextListingStatus, $listingId]);
            }
            $this->pdo->commit();

            require_once __DIR__ . '/../Shared/AdvancedFeaturesRepository.php';
            (new AdvancedFeaturesRepository($this->pdo))->notify(
                $buyerId,
                'marketplace',
                'Order Cancelled',
                'Your pending Marketplace order has been cancelled.',
                'index.php?action=profile',
                'mkt_ord_cancel_' . $orderId
            );

            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function cancelOrderByBuyerLegacy(int $orderId, int $buyerId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, listing_id, buyer_id, status FROM market_order WHERE id = ? FOR UPDATE'
            );
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if ($order === false || $order['buyer_id'] === null || (int)$order['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                throw new DomainException('Order not found or you do not have permission to cancel it.');
            }
            if ((string)$order['status'] !== 'pending') {
                $this->pdo->rollBack();
                throw new DomainException('Only pending orders can be cancelled.');
            }

            $this->pdo->prepare("UPDATE market_order SET status = 'cancelled' WHERE id = ?")
                ->execute([$orderId]);
            $this->pdo->prepare("UPDATE listing SET status = 'available' WHERE id = ?")
                ->execute([(int)$order['listing_id']]);
            $this->pdo->commit();

            require_once __DIR__ . '/../Shared/AdvancedFeaturesRepository.php';
            (new AdvancedFeaturesRepository($this->pdo))->notify(
                $buyerId,
                'marketplace',
                'Order Cancelled',
                'Your pending Marketplace order has been cancelled and the listing is available again.',
                'index.php?action=profile',
                'mkt_ord_cancel_' . $orderId
            );

            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Creates a Marketplace order with quantity (1..10), exact minor-unit price snapshot,
     * row-level stock deduction, and database-enforced duplicate checkout idempotency.
     * Supports bounded deadlock retry (max 2 retries on SQLSTATE 40001 / MySQL 1213).
     */
    public function createOrder(
        int $listingId,
        string $buyerName,
        string $buyerEmail,
        ?int $buyerId = null,
        int $quantity = 1,
        ?string $idempotencyKey = null
    ): int {
        $this->assertNotPartialSchema();
        $buyerName = trim($buyerName);
        $buyerEmail = trim($buyerEmail);
        if ($buyerName === '' || mb_strlen($buyerName) > 120) {
            throw new DomainException('Buyer name must be between 1 and 120 characters.');
        }
        if ($buyerEmail === '' || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid buyer email address (up to 150 characters).');
        }

        $enhanced = $this->isEnhancedSchemaReady();
        if (!$enhanced) {
            if ($quantity !== 1) {
                throw new DomainException('Multi-unit checkout requires the Marketplace inventory migration.');
            }
            return $this->createOrderLegacy($listingId, $buyerName, $buyerEmail, $buyerId);
        }

        if ($quantity < 1 || $quantity > self::MAX_ORDER_QUANTITY) {
            throw new DomainException('Order quantity must be a whole number between 1 and 10.');
        }

        $cleanKey = null;
        if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
            $candidate = trim($idempotencyKey);
            if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $candidate)) {
                throw new DomainException('Invalid checkout request identifier.');
            }
            $cleanKey = $candidate;
        }

        $attempts = 0;
        while (true) {
            $attempts++;
            $this->pdo->beginTransaction();
            try {
                // Consistent Lock Order: 1. listing FOR UPDATE
                $lStmt = $this->pdo->prepare('SELECT id, title, price, status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
                $lStmt->execute([$listingId]);
                $listing = $lStmt->fetch();
                if ($listing === false) {
                    throw new DomainException('This listing no longer exists.');
                }

                // Resolve & verify active buyer account if authenticated
                $resolvedBuyerId = null;
                if ($buyerId !== null) {
                    $chk = $this->pdo->prepare(
                        "SELECT u.id
                         FROM users u
                         INNER JOIN user_statuses s ON s.id = u.status_id
                         WHERE u.id = ? AND s.name = 'active'
                         LIMIT 1"
                    );
                    $chk->execute([$buyerId]);
                    $validId = $chk->fetchColumn();
                    if ($validId === false) {
                        throw new DomainException('Your account is not eligible to place an order.');
                    }
                    $resolvedBuyerId = (int)$validId;
                }

                // Idempotency check inside transaction
                if ($cleanKey !== null) {
                    $idemStmt = $this->pdo->prepare(
                        'SELECT id, listing_id, buyer_id, quantity, buyer_email_snapshot
                         FROM market_order WHERE idempotency_key = ? LIMIT 1 FOR UPDATE'
                    );
                    $idemStmt->execute([$cleanKey]);
                    $existing = $idemStmt->fetch();
                    if ($existing !== false) {
                        $sameParams = (int)$existing['listing_id'] === $listingId
                            && ($existing['buyer_id'] === null ? null : (int)$existing['buyer_id']) === $resolvedBuyerId
                            && (int)$existing['quantity'] === $quantity
                            && strcasecmp((string)$existing['buyer_email_snapshot'], $buyerEmail) === 0;
                        if (!$sameParams) {
                            throw new DomainException('This checkout request identifier was already used with different order parameters.');
                        }
                        $this->pdo->commit();
                        return (int)$existing['id'];
                    }
                }

                $listingStatus = (string)$listing['status'];
                $availStock = (int)$listing['stock_quantity'];
                if ($listingStatus === 'unavailable') {
                    throw new DomainException('This listing is currently unavailable.');
                }
                if ($listingStatus !== 'available' || $availStock < 1) {
                    throw new DomainException('This listing is out of stock.');
                }
                if ($quantity > $availStock) {
                    throw new DomainException("Only {$availStock} unit(s) currently available in stock.");
                }

                // Exact integer minor-unit (cents) monetary calculation — zero floating-point drift
                $unitCents = $this->decimalToCents((string)$listing['price']);
                $totalCents = $unitCents * $quantity;
                $unitSnapshot = $this->centsToDecimal($unitCents);
                $totalSnapshot = $this->centsToDecimal($totalCents);

                $ins = $this->pdo->prepare(
                    "INSERT INTO market_order (
                        listing_id, buyer_id, buyer_name_snapshot, buyer_email_snapshot,
                        quantity, unit_price_snapshot, total_price_snapshot, price_source,
                        status, stock_deducted, stock_restored, idempotency_key
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, 'checkout', 'pending', 1, 0, ?)"
                );
                $ins->execute([
                    $listingId,
                    $resolvedBuyerId,
                    $buyerName,
                    $buyerEmail,
                    $quantity,
                    $unitSnapshot,
                    $totalSnapshot,
                    $cleanKey,
                ]);
                $orderId = (int)$this->pdo->lastInsertId();

                $newStock = $availStock - $quantity;
                $nextListingStatus = $newStock === 0 ? 'sold' : 'available';
                $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newStock, $nextListingStatus, $listingId]);

                // Transactional outbox: enqueue confirmation email inside the same DB transaction
                $this->enqueueOrderConfirmationInTx(
                    $orderId,
                    $buyerEmail,
                    $buyerName,
                    self::listingTitle((string)($listing['title'] ?? 'Equipment')),
                    $quantity,
                    $totalSnapshot,
                    'checkout'
                );

                $this->pdo->commit();
                return $orderId;
            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $driverCode = (int)($e->errorInfo[1] ?? 0);
                // Duplicate idempotency_key race -> resolve cleanly
                if ($driverCode === 1062 && $cleanKey !== null) {
                    $idem = $this->pdo->prepare(
                        'SELECT id, listing_id, buyer_id, quantity, buyer_email_snapshot FROM market_order WHERE idempotency_key = ? LIMIT 1'
                    );
                    $idem->execute([$cleanKey]);
                    $existing = $idem->fetch();
                    if ($existing !== false) {
                        $sameParams = (int)$existing['listing_id'] === $listingId
                            && ($existing['buyer_id'] === null ? null : (int)$existing['buyer_id']) === $buyerId
                            && (int)$existing['quantity'] === $quantity
                            && strcasecmp((string)$existing['buyer_email_snapshot'], $buyerEmail) === 0;
                        if ($sameParams) {
                            return (int)$existing['id'];
                        }
                        throw new DomainException('This checkout request identifier was already used with different order parameters.');
                    }
                }
                // Bounded retry on deadlock (1213)
                if (($driverCode === 1213 || $e->getCode() === '40001') && $attempts < 3) {
                    usleep(50000 * $attempts);
                    continue;
                }
                throw $e;
            } catch (Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $error;
            }
        }
    }

    /**
     * Atomically reserves multiple basket items inside a single PDO transaction.
     * - Locks listings in ascending ID order (`FOR UPDATE`) to prevent deadlocks.
     * - Validates every item's availability and stock before committing.
     * - Rolls back all orders, stock deductions, and outbox email jobs if ANY item fails.
     * - Prevents duplicate checkout via deterministic per-item idempotency keys derived from $checkoutToken.
     *
     * @param array<int, int> $items Map of listingId => quantity (1..10)
     * @return list<int> Created (or idempotently matched) market_order IDs
     */
    public function createBasketOrders(
        array $items,
        string $buyerName,
        string $buyerEmail,
        ?int $buyerId = null,
        ?string $checkoutToken = null
    ): array {
        $this->assertNotPartialSchema();
        $buyerName = trim($buyerName);
        $buyerEmail = trim($buyerEmail);
        if ($buyerName === '' || mb_strlen($buyerName) > 120) {
            throw new DomainException('Buyer name must be between 1 and 120 characters.');
        }
        if ($buyerEmail === '' || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid buyer email address (up to 150 characters).');
        }
        if ($items === []) {
            throw new DomainException('Your basket is empty.');
        }

        $normalized = [];
        foreach ($items as $rawId => $rawQty) {
            $lid = (int) $rawId;
            $qty = (int) $rawQty;
            if ($lid < 1) {
                throw new DomainException('Invalid listing in basket.');
            }
            if ($qty < 1 || $qty > self::MAX_ORDER_QUANTITY) {
                throw new DomainException('Order quantity must be a whole number between 1 and 10.');
            }
            $normalized[$lid] = $qty;
        }
        ksort($normalized); // Deterministic lock order prevents deadlocks

        $cleanToken = null;
        if ($checkoutToken !== null && trim($checkoutToken) !== '') {
            $candidate = trim($checkoutToken);
            if (!preg_match('/^[A-Za-z0-9_-]{16,48}$/', $candidate)) {
                throw new DomainException('Invalid checkout request identifier.');
            }
            $cleanToken = $candidate;
        }

        $enhanced = $this->isEnhancedSchemaReady();
        $this->pdo->beginTransaction();
        try {
            $resolvedBuyerId = null;
            if ($buyerId !== null) {
                $chk = $this->pdo->prepare(
                    "SELECT u.id FROM users u INNER JOIN user_statuses s ON s.id = u.status_id WHERE u.id = ? AND s.name = 'active' LIMIT 1"
                );
                $chk->execute([$buyerId]);
                $validId = $chk->fetchColumn();
                if ($validId === false) {
                    throw new DomainException('Your account is not eligible to place an order.');
                }
                $resolvedBuyerId = (int) $validId;
            }

            $orderIds = [];
            $idx = 0;
            foreach ($normalized as $listingId => $quantity) {
                $idx++;
                $itemKey = $cleanToken !== null ? ($cleanToken . '_b' . $idx) : null;

                if ($enhanced && $itemKey !== null) {
                    $idemStmt = $this->pdo->prepare(
                        'SELECT id, listing_id, buyer_id, quantity, buyer_email_snapshot FROM market_order WHERE idempotency_key = ? LIMIT 1 FOR UPDATE'
                    );
                    $idemStmt->execute([$itemKey]);
                    $existing = $idemStmt->fetch();
                    if ($existing !== false) {
                        $same = (int) $existing['listing_id'] === $listingId
                            && ($existing['buyer_id'] === null ? null : (int) $existing['buyer_id']) === $resolvedBuyerId
                            && (int) $existing['quantity'] === $quantity
                            && strcasecmp((string) $existing['buyer_email_snapshot'], $buyerEmail) === 0;
                        if (!$same) {
                            throw new DomainException('This checkout request identifier was already used with different order parameters.');
                        }
                        $orderIds[] = (int) $existing['id'];
                        continue;
                    }
                }

                $lStmt = $this->pdo->prepare('SELECT id, title, price, status, stock_quantity FROM listing WHERE id = ? FOR UPDATE');
                $lStmt->execute([$listingId]);
                $listing = $lStmt->fetch();
                if ($listing === false) {
                    throw new DomainException('One of the items in your basket no longer exists.');
                }

                $listingStatus = (string) $listing['status'];
                $availStock = (int) $listing['stock_quantity'];
                $title = self::listingTitle((string) ($listing['title'] ?? 'Equipment'));
                if ($listingStatus === 'unavailable') {
                    throw new DomainException("“{$title}” is currently unavailable.");
                }
                if ($listingStatus !== 'available' || $availStock < 1) {
                    throw new DomainException("“{$title}” is out of stock.");
                }
                if ($quantity > $availStock) {
                    throw new DomainException("Only {$availStock} unit(s) currently available in stock for “{$title}”.");
                }

                $unitCents = $this->decimalToCents((string) $listing['price']);
                $totalCents = $unitCents * $quantity;
                $unitSnapshot = $this->centsToDecimal($unitCents);
                $totalSnapshot = $this->centsToDecimal($totalCents);

                $ins = $this->pdo->prepare(
                    "INSERT INTO market_order (
                        listing_id, buyer_id, buyer_name_snapshot, buyer_email_snapshot,
                        quantity, unit_price_snapshot, total_price_snapshot, price_source,
                        status, stock_deducted, stock_restored, idempotency_key
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, 'checkout', 'pending', 1, 0, ?)"
                );
                $ins->execute([
                    $listingId,
                    $resolvedBuyerId,
                    $buyerName,
                    $buyerEmail,
                    $quantity,
                    $unitSnapshot,
                    $totalSnapshot,
                    $itemKey,
                ]);
                $orderId = (int) $this->pdo->lastInsertId();

                $newStock = $availStock - $quantity;
                $nextStatus = $newStock === 0 ? 'sold' : 'available';
                $this->pdo->prepare('UPDATE listing SET stock_quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newStock, $nextStatus, $listingId]);

                $this->enqueueOrderConfirmationInTx(
                    $orderId,
                    $buyerEmail,
                    $buyerName,
                    $title,
                    $quantity,
                    $totalSnapshot,
                    'checkout'
                );
                $orderIds[] = $orderId;
            }

            $this->pdo->commit();
            return $orderIds;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function createOrderLegacy(int $listingId, string $buyerName, string $buyerEmail, ?int $buyerId = null): int
    {
        $this->pdo->beginTransaction();
        try {
            $listing = $this->pdo->prepare('SELECT title, price, status FROM listing WHERE id = ? FOR UPDATE');
            $listing->execute([$listingId]);
            $listingRow = $listing->fetch();
            if ($listingRow === false) {
                throw new DomainException('This listing no longer exists.');
            }
            if ($listingRow['status'] !== 'available') {
                throw new DomainException('This listing is no longer available.');
            }

            $resolvedBuyerId = null;
            if ($buyerId !== null) {
                $chk = $this->pdo->prepare(
                    "SELECT u.id
                     FROM users u
                     INNER JOIN user_statuses s ON s.id = u.status_id
                     WHERE u.id = ? AND s.name = 'active'
                     LIMIT 1"
                );
                $chk->execute([$buyerId]);
                $validId = $chk->fetchColumn();
                if ($validId === false) {
                    throw new DomainException('Your account is not eligible to place an order.');
                }
                $resolvedBuyerId = (int) $validId;
            }

            $order = $this->pdo->prepare(
                'INSERT INTO market_order (listing_id, buyer_id, buyer_name_snapshot, buyer_email_snapshot, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $order->execute([$listingId, $resolvedBuyerId, $buyerName, $buyerEmail, 'pending']);
            $orderId = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?')->execute(['pending', $listingId]);

            $this->enqueueOrderConfirmationInTx(
                $orderId,
                $buyerEmail,
                $buyerName,
                self::listingTitle((string)$listingRow['title']),
                1,
                number_format((float)$listingRow['price'], 2, '.', ''),
                'legacy_migration'
            );

            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function enqueueOrderConfirmationInTx(
        int $orderId,
        string $buyerEmail,
        string $buyerName,
        string $itemTitle,
        int $quantity,
        string $totalPrice,
        string $priceSource
    ): void {
        require_once __DIR__ . '/../Shared/EmailQueueRepository.php';
        $eqRepo = new EmailQueueRepository($this->pdo);
        if (!$eqRepo->isReady()) {
            return;
        }
        $locale = function_exists('current_language') ? current_language() : 'en';
        $eqRepo->enqueueMarketplaceOrderConfirmation(
            $orderId,
            $buyerEmail,
            $buyerName,
            $itemTitle,
            $quantity,
            $totalPrice,
            $priceSource,
            $locale
        );
    }

    private function decimalToCents(string $decimal): int
    {
        $clean = trim($decimal);
        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $clean, $m)) {
            return (int)round(((float)$clean) * 100);
        }
        $whole = (int)$m[1];
        $frac = isset($m[2]) ? str_pad($m[2], 2, '0', STR_PAD_RIGHT) : '00';
        return ($whole * 100) + (int)$frac;
    }

    private function centsToDecimal(int $cents): string
    {
        $whole = intdiv($cents, 100);
        $rem = abs($cents % 100);
        return sprintf('%d.%02d', $whole, $rem);
    }

    private function resolveActiveSellerId(array $data): int
    {
        $sellerId = isset($data['sellerId']) ? (int) $data['sellerId'] : 0;
        if ($sellerId > 0) {
            $stmt = $this->pdo->prepare(
                "SELECT u.id
                 FROM users u
                 INNER JOIN user_statuses s ON s.id = u.status_id
                 WHERE u.id = ? AND s.name = 'active'
                 LIMIT 1"
            );
            $stmt->execute([$sellerId]);
            $found = $stmt->fetchColumn();
            if ($found === false) {
                throw new DomainException('Please select a valid active seller account.');
            }
            return (int) $found;
        }

        $sellerName = trim((string) ($data['seller'] ?? ''));
        if ($sellerName !== '') {
            $stmt = $this->pdo->prepare(
                "SELECT u.id
                 FROM users u
                 INNER JOIN user_statuses s ON s.id = u.status_id
                 WHERE u.full_name = ? AND s.name = 'active'
                 ORDER BY u.id ASC
                 LIMIT 2"
            );
            $stmt->execute([$sellerName]);
            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (count($rows) === 1) {
                return (int) $rows[0];
            }
        }

        throw new DomainException('Please select a valid active seller account.');
    }

    /**
     * @param list<array<string,mixed>> $images
     */
    private function formatListing(array $row, array $images = []): array
    {
        $category = $row['category'] ?? 'Uncategorized';
        $presentation = self::categoryPresentation($category);
        $stockQty = isset($row['stock_quantity']) ? max(0, (int)$row['stock_quantity']) : ($row['status'] === 'available' ? 1 : 0);
        $exactAli = self::listingExactKeywordImage((string)$row['title']);
        $fallbackAli = $exactAli ?? self::listingCategoryFallbackImage((string)$category);

        $data = (new Listing(
            (int) $row['id'],
            self::listingTitle($row['title']),
            (string) ($row['description'] ?? ''),
            (string) $category,
            $presentation['label'],
            (float) $row['price'],
            isset($row['seller_id']) ? (int) $row['seller_id'] : null,
            (string) $row['seller'],
            self::conditionLabel($row['item_condition'] ?? 'Good'),
            self::listingStatusFromDatabase($row['status']),
            $presentation['icon'],
            date('Y-m-d', strtotime($row['created_at'])),
            $stockQty,
            $images
        ))->toArray();

        $data['image'] = 'Views/assets/images/marketplace/' . $fallbackAli['file'];
        $data['imageCredit'] = $fallbackAli['credit'];
        $data['imageSource'] = $fallbackAli['source'];

        // Display image priority (zero duplicate primary photos across distinct products):
        // 1. Genuine user/admin uploaded gallery photo (non-demo_listing_*)
        // 2. Ali's EXACT keyword-matched original product photo (from origin/market 59339ba)
        // 3. Individual product-specific photo (demo_listing_XX_*.jpg)
        // 4. Ali's category fallback / generic-equipment.svg
        $primary = is_string($data['primaryImage'] ?? null) ? $data['primaryImage'] : null;
        $isGeneratedDemo = $primary !== null && (
            str_contains($primary, 'demo_listing_')
            || str_starts_with($primary, 'Views/assets/images/demo/')
        );

        if ($primary !== null && !$isGeneratedDemo) {
            $data['displayImage'] = $primary;
            $data['displayImageCredit'] = '';
            $data['displayImageSource'] = '';
            $data['displayIsAliCurated'] = false;
        } elseif ($exactAli !== null) {
            $data['displayImage'] = 'Views/assets/images/marketplace/' . $exactAli['file'];
            $data['displayImageCredit'] = $exactAli['credit'];
            $data['displayImageSource'] = $exactAli['source'];
            $data['displayIsAliCurated'] = true;
        } elseif ($primary !== null) {
            $data['displayImage'] = $primary;
            $data['displayImageCredit'] = '';
            $data['displayImageSource'] = '';
            $data['displayIsAliCurated'] = false;
        } else {
            $data['displayImage'] = $data['image'];
            $data['displayImageCredit'] = $data['imageCredit'];
            $data['displayImageSource'] = $data['imageSource'];
            $data['displayIsAliCurated'] = true;
        }

        return $data;
    }

    /**
     * Ali's curated product photo catalog (ssynoo1, origin/market commit 59339ba).
     * @return array<string, array{file: string, credit: string, source: string}>
     */
    private static function aliCuratedPhotos(): array
    {
        return [
            'creatine' => [
                'file' => 'creatine-photo.avif',
                'credit' => 'User-provided image',
                'source' => '',
            ],
            'protein-powder' => [
                'file' => 'protein-powder-photo-user.jpg',
                'credit' => 'User-provided image',
                'source' => '',
            ],
            'lifting-chalk' => [
                'file' => 'lifting-chalk-photo.jpg',
                'credit' => 'Photo by Vanity Studios · CC BY 2.0',
                'source' => 'https://www.flickr.com/photos/149481436@N03/35263804916/',
            ],
            'massage-gun' => [
                'file' => 'massage-gun-photo.jpg',
                'credit' => 'Photo by Tracey98 · CC BY 4.0',
                'source' => 'https://commons.wikimedia.org/wiki/File:Physion_Massage_Gun.jpg',
            ],
            'heavy-bag' => [
                'file' => 'heavy-bag-photo.jpg',
                'credit' => 'Photo by Aditya Oberai · CC BY-SA 4.0',
                'source' => 'https://commons.wikimedia.org/wiki/File:Punching_Bag.jpg',
            ],
            'resistance-bands' => [
                'file' => 'resistance-bands-photo.png',
                'credit' => 'Photo by Tiia Monto · CC BY-SA 4.0',
                'source' => 'https://commons.wikimedia.org/wiki/File:Strength_band.png',
            ],
            'yoga-mat' => [
                'file' => 'yoga-mat-photo.png',
                'credit' => 'Photo by Sha89sha · CC0 1.0',
                'source' => 'https://commons.wikimedia.org/wiki/File:Cotton_Yoga_Mats.png',
            ],
            'dumbbells' => [
                'file' => 'dumbbells-photo.jpg',
                'credit' => 'Photo by Dajo767 · Public domain',
                'source' => 'https://commons.wikimedia.org/wiki/File:A_pair_of_dumbbells.jpeg',
            ],
        ];
    }

    /**
     * Exact product-title keyword matching for Ali's original photographs.
     * Prevents category-wide photo repetition across unrelated equipment.
     * @return ?array{file: string, credit: string, source: string}
     */
    private static function listingExactKeywordImage(string $title): ?array
    {
        $title = mb_strtolower($title);
        $photos = self::aliCuratedPhotos();
        $matches = [
            'creatine' => 'creatine',
            'protein powder' => 'protein-powder',
            'protein' => 'protein-powder',
            'lifting chalk' => 'lifting-chalk',
            'chalk' => 'lifting-chalk',
            'massage gun' => 'massage-gun',
            'percussion' => 'massage-gun',
            'heavy bag' => 'heavy-bag',
            'boxing' => 'heavy-bag',
            'resistance band' => 'resistance-bands',
            'cork yoga mat' => 'yoga-mat',
            'tapis de yoga en liège' => 'yoga-mat',
            'dumbbell' => 'dumbbells',
            'haltère' => 'dumbbells',
        ];
        foreach ($matches as $keyword => $photo) {
            if (str_contains($title, $keyword)) {
                return $photos[$photo];
            }
        }
        return null;
    }

    /**
     * Category fallback photo when a listing has neither an uploaded/individual photo nor an exact keyword match.
     * @return array{file: string, credit: string, source: string}
     */
    private static function listingCategoryFallbackImage(string $category): array
    {
        $photos = self::aliCuratedPhotos();
        $photo = match ($category) {
            'Strength Training', 'Musculation' => 'dumbbells',
            'Yoga & Wellness', 'Yoga & bien-être' => 'yoga-mat',
            'Accessories', 'Accessoires' => 'resistance-bands',
            'Boxing & Combat' => 'heavy-bag',
            'Recovery & Mobility' => 'massage-gun',
            default => null,
        };

        return $photo !== null
            ? $photos[$photo]
            : [
                'file' => 'generic-equipment.svg',
                'credit' => 'HB FITNESS original illustration',
                'source' => '',
            ];
    }

    private static function listingStatusFromDatabase(string $status): string
    {
        return [
            'available' => 'Available',
            'pending' => 'Pending',
            'sold' => 'Sold',
            'unavailable' => 'Unavailable',
        ][$status] ?? 'Pending';
    }

    private static function orderStatusFromDatabase(string $status): string
    {
        return [
            'pending' => 'To process',
            'shipped' => 'Shipped',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ][$status] ?? 'To process';
    }

    private static function categoryPresentation(string $name): array
    {
        $presentation = [
            'Strength Training' => ['Strength Training', '🏋️', 'Dumbbells, benches, weights, and machines'],
            'Musculation' => ['Strength Training', '🏋️', 'Dumbbells, benches, weights, and machines'],
            'Cardio' => ['Cardio', '🚴', 'Exercise bikes, treadmills, and rowers'],
            'Yoga & Wellness' => ['Yoga & Wellness', '🧘', 'Mats, blocks, and mindfulness accessories'],
            'Yoga & bien-être' => ['Yoga & Wellness', '🧘', 'Mats, blocks, and mindfulness accessories'],
            'Accessories' => ['Accessories', '🎽', 'Small equipment and sportswear'],
            'Accessoires' => ['Accessories', '🎽', 'Small equipment and sportswear'],
            'Outdoor Sports' => ['Outdoor Sports', '⛰️', 'Equipment for outdoor training'],
            'Sports outdoor' => ['Outdoor Sports', '⛰️', 'Equipment for outdoor training'],
            'Boxing & Combat' => ['Boxing & Combat', '🥊', 'Gloves, punching bags, and fight gear'],
            'Crossfit & Functional' => ['Crossfit & Functional', '⚡', 'Kettlebells, rings, and functional training'],
            'Recovery & Mobility' => ['Recovery & Mobility', '💆', 'Massage guns, foam rollers, and mobility tools'],
        ];
        $details = $presentation[$name] ?? [$name, '📦', 'Sports equipment'];
        [$label, $icon, $description] = $details;

        return ['label' => $label, 'icon' => $icon, 'description' => $description];
    }

    private static function conditionLabel(string $condition): string
    {
        return [
            'Comme neuf' => 'Like new',
            'Très bon état' => 'Very good',
            'Bon état' => 'Good',
            'À réviser' => 'Needs repair',
        ][$condition] ?? $condition;
    }

    private static function listingTitle(string $title): string
    {
        return [
            'Haltères réglables 2 × 20 kg' => 'Adjustable dumbbells 2 × 20 kg',
            'Tapis de yoga en liège' => 'Cork yoga mat',
            'Vélo d’appartement FitPro' => 'FitPro exercise bike',
            'Lot de bandes de résistance' => 'Set of resistance bands',
            'Banc de musculation inclinable' => 'Adjustable weight bench',
            'Corde à sauter lestée' => 'Weighted jump rope',
            'Rouleau de massage premium' => 'Premium massage roller',
        ][$title] ?? $title;
    }
}
