<?php
declare(strict_types=1);

final class MarketplaceRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listings(bool $availableOnly = false, ?string $category = null, ?string $search = null): array
    {
        $conditions = [];
        $parameters = [];

        if ($availableOnly) {
            $conditions[] = 'l.status = ?';
            $parameters[] = 'available';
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

        $sql = 'SELECT l.id, l.title, l.price, l.item_condition, l.status, l.created_at,
                       l.seller_id, c.name AS category, u.full_name AS seller
                FROM listing l
                LEFT JOIN equipment_category c ON c.id = l.category_id
                JOIN users u ON u.id = l.seller_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY l.created_at DESC, l.id DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return array_map([$this, 'formatListing'], $statement->fetchAll());
    }

    public function listing(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT l.id, l.title, l.price, l.item_condition, l.status, l.created_at,
                    l.description, l.seller_id, c.name AS category, u.full_name AS seller
             FROM listing l
             LEFT JOIN equipment_category c ON c.id = l.category_id
             JOIN users u ON u.id = l.seller_id
             WHERE l.id = ?'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->formatListing($row);
    }

    /**
     * Returns active shared user accounts eligible to be assigned as sellers on new listings.
     *
     * @return list<array{id:int, fullName:string, role:string}>
     */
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
            'SELECT r.user_id, r.rating, r.comment, r.created_at, u.full_name AS reviewer
             FROM listing_review r
             JOIN users u ON u.id = r.user_id
             WHERE r.listing_id = ?
             ORDER BY r.created_at DESC, r.user_id DESC'
        );
        $statement->execute([$listingId]);

        return array_map(static fn (array $row): array => [
            'userId' => (int) $row['user_id'],
            'rating' => (int) $row['rating'],
            'comment' => (string) $row['comment'],
            'createdAt' => (string) $row['created_at'],
            'reviewer' => (string) $row['reviewer'],
        ], $statement->fetchAll());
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

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'listingId' => (int) $row['listing_id'],
            'listingTitle' => self::listingTitle($row['listing_title']),
            'userId' => (int) $row['user_id'],
            'reviewer' => (string) $row['reviewer_name'],
            'reviewerEmail' => (string) $row['reviewer_email'],
            'rating' => (int) $row['rating'],
            'comment' => (string) $row['comment'],
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ], $rows);
    }

    public function ordersForBuyer(int $userId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.id, o.created_at, o.status, o.listing_id,
                    l.title AS item, l.price AS amount
             FROM market_order o
             INNER JOIN listing l ON l.id = o.listing_id
             WHERE o.buyer_id = :uid
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT :lim"
        );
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
                'amount' => (float) $row['amount'],
                'status' => self::orderStatusFromDatabase($row['status']),
                'date' => date('M j, Y', $ts),
            ];
        }, $stmt->fetchAll());
    }

    public function orders(): array
    {
        $rows = $this->pdo->query(
            "SELECT o.id, o.created_at, o.status, o.buyer_id,
                    o.buyer_name_snapshot, o.buyer_email_snapshot,
                    l.id AS listing_id, l.title AS item, l.price AS amount, c.name AS category,
                    COALESCE(NULLIF(o.buyer_name_snapshot, ''), b.full_name, 'Guest') AS buyer
             FROM market_order o
             JOIN listing l ON l.id = o.listing_id
             LEFT JOIN equipment_category c ON c.id = l.category_id
             LEFT JOIN users b ON b.id = o.buyer_id
             ORDER BY o.created_at DESC, o.id DESC"
        )->fetchAll();

        return array_map(static function (array $row): array {
            $timestamp = strtotime($row['created_at']);
            $presentation = self::categoryPresentation($row['category'] ?? '');

            return [
                'id' => (int) $row['id'],
                'reference' => sprintf('AM-%s-%03d', date('Y', $timestamp), (int) $row['id']),
                'listingId' => (int) $row['listing_id'],
                'buyerId' => $row['buyer_id'] !== null ? (int) $row['buyer_id'] : null,
                'isGuest' => $row['buyer_id'] === null,
                'item' => self::listingTitle($row['item']),
                'buyer' => (string) $row['buyer'],
                'date' => date('m/d/Y', $timestamp),
                'dateIso' => date('Y-m-d', $timestamp),
                'amount' => (float) $row['amount'],
                'status' => self::orderStatusFromDatabase($row['status']),
                'icon' => $presentation['icon'],
            ];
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

            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'label' => $presentation['label'],
                'icon' => $presentation['icon'],
                'description' => $presentation['description'],
                'count' => (int) $row['listing_count'],
            ];
        }, $rows);
    }

    public function createListing(array $data): int
    {
        $category = $this->pdo->prepare('SELECT id FROM equipment_category WHERE name = ? LIMIT 1');
        $category->execute([$data['category']]);
        $categoryId = $category->fetchColumn();
        if ($categoryId === false) {
            throw new DomainException('The selected category no longer exists.');
        }

        $sellerId = $this->resolveActiveSellerId($data);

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
        $statuses = [
            'Available' => 'available',
            'Pending' => 'pending',
            'Sold' => 'sold',
        ];
        if (!isset($statuses[$status])) {
            throw new DomainException('Invalid listing status.');
        }

        $update = $this->pdo->prepare('UPDATE listing SET status = ? WHERE id = ?');
        $update->execute([$statuses[$status], $id]);
        if ($update->rowCount() > 0) {
            return true;
        }

        $exists = $this->pdo->prepare('SELECT 1 FROM listing WHERE id = ?');
        $exists->execute([$id]);

        return (bool) $exists->fetchColumn();
    }

    public function updateListing(int $id, array $data): bool
    {
        $category = $this->pdo->prepare('SELECT id FROM equipment_category WHERE name = ? LIMIT 1');
        $category->execute([$data['category']]);
        $categoryId = $category->fetchColumn();
        if ($categoryId === false) {
            throw new DomainException('The selected category no longer exists.');
        }

        $currentStmt = $this->pdo->prepare(
            'SELECT l.seller_id, u.full_name AS seller_name
             FROM listing l
             JOIN users u ON u.id = l.seller_id
             WHERE l.id = ? LIMIT 1'
        );
        $currentStmt->execute([$id]);
        $currentListing = $currentStmt->fetch();
        if ($currentListing === false) {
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
            // Preserve historical seller (including migrated suspended seller accounts) when unchanged.
            $sellerId = $existingSellerId;
        } else {
            $sellerId = $this->resolveActiveSellerId($data);
        }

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

        if ($update->rowCount() > 0) {
            return true;
        }

        $exists = $this->pdo->prepare('SELECT 1 FROM listing WHERE id = ?');
        $exists->execute([$id]);
        return (bool) $exists->fetchColumn();
    }

    public function deleteListing(int $id): bool
    {
        try {
            $delete = $this->pdo->prepare('DELETE FROM listing WHERE id = ?');
            $delete->execute([$id]);
            return $delete->rowCount() === 1;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' || (int)($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException('This listing cannot be deleted because it has associated order history.');
            }
            throw $e;
        }
    }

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

    public function deleteOrder(int $id): bool
    {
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

    public function updateOrder(int $id, int $listingId, string $buyerName, string $status): bool
    {
        $statuses = [
            'To process' => 'pending',
            'Shipped' => 'shipped',
            'Completed' => 'completed',
            'Cancelled' => 'cancelled',
        ];
        if (!isset($statuses[$status])) {
            throw new DomainException('Invalid order status.');
        }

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

            if (mb_strlen($buyerName) > 120) {
                throw new DomainException('Buyer name must be 120 characters or fewer.');
            }

            // Update the order snapshot only; never mutate shared users.full_name.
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

            // Non-blocking idempotent HB Points & Notification hooks (no-op on 31-table DB)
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

    public function createOrder(int $listingId, string $buyerName, string $buyerEmail, ?int $buyerId = null): int
    {
        $buyerName = trim($buyerName);
        $buyerEmail = trim($buyerEmail);
        if ($buyerName === '' || mb_strlen($buyerName) > 120) {
            throw new DomainException('Buyer name must be between 1 and 120 characters.');
        }
        if ($buyerEmail === '' || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid buyer email address (up to 150 characters).');
        }

        $this->pdo->beginTransaction();
        try {
            $listing = $this->pdo->prepare('SELECT status FROM listing WHERE id = ? FOR UPDATE');
            $listing->execute([$listingId]);
            $listingStatus = $listing->fetchColumn();
            if ($listingStatus === false) {
                throw new DomainException('This listing no longer exists.');
            }
            if ($listingStatus !== 'available') {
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
            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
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

    private function formatListing(array $row): array
    {
        $category = $row['category'] ?? 'Uncategorized';
        $presentation = self::categoryPresentation($category);

        return [
            'id' => (int) $row['id'],
            'title' => self::listingTitle($row['title']),
            'description' => $row['description'] ?? '',
            'category' => $category,
            'categoryLabel' => $presentation['label'],
            'price' => (float) $row['price'],
            'sellerId' => isset($row['seller_id']) ? (int) $row['seller_id'] : null,
            'seller' => $row['seller'],
            'condition' => self::conditionLabel($row['item_condition'] ?? 'Good'),
            'status' => self::listingStatusFromDatabase($row['status']),
            'icon' => $presentation['icon'],
            'date' => date('Y-m-d', strtotime($row['created_at'])),
        ];
    }

    private static function listingStatusFromDatabase(string $status): string
    {
        return [
            'available' => 'Available',
            'pending' => 'Pending',
            'sold' => 'Sold',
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
