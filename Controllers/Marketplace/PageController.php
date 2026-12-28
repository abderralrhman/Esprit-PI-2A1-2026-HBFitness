<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/../Services/MarketplaceImageService.php';
require_once __DIR__ . '/../User/AuthController.php';

final class PageController
{
    private AuthController $auth;
    private MarketplaceImageService $imageService;

    public function __construct(private MarketplaceRepository $marketplace, ?AuthController $auth = null, ?MarketplaceImageService $imageService = null)
    {
        $this->auth = $auth ?? new AuthController();
        $this->imageService = $imageService ?? new MarketplaceImageService();
    }

    public function handle(): void
    {
        $page = (string) ($_GET['page'] ?? 'admin');
        if ($page === 'admin') {
            $currentUser = $this->auth->requireRole('admin');
            $csrfToken   = $this->auth->getCsrfToken();
            $schemaState = $this->marketplace->getEnhancedSchemaState();
            require __DIR__ . '/../../Views/Backoffice/marketplace/dashboard.php';
            return;
        }
        if ($page !== 'store') {
            http_response_code(404);
            echo 'Page not found.';
            return;
        }

        $this->renderStore();
    }

    public function cancelBuyerOrder(): void
    {
        $currentUser = $this->auth->requireAuth();
        HttpHelper::requirePost();
        if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            if ($orderId === false || $orderId < 1) {
                AuthController::flash('Order not found or you do not have permission to cancel it.', 'error');
            } else {
                try {
                    $this->marketplace->cancelOrderByBuyer($orderId, $currentUser->getId());
                    AuthController::flash('Your pending order has been cancelled.');
                } catch (DomainException $error) {
                    AuthController::flash($error->getMessage(), 'error');
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market buyer cancel] %s: %s', get_class($error), $error->getMessage()));
                    AuthController::flash('Unable to cancel the order right now. Please try again.', 'error');
                }
            }
        }
        $dest = $currentUser->getRoleName() === 'admin' ? 'admin_profile' : 'profile';
        header('Location: index.php?action=' . $dest, true, 303);
    }

    private function renderStore(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $hadSessionUser = !empty($_SESSION['user_id']);
        global $currentUser;
        if (!$currentUser instanceof User) {
            $currentUser = $this->auth->getCurrentUser();
        }
        $currentUserId = $currentUser instanceof User ? $currentUser->getId() : null;
        $sessionRejected = $hadSessionUser && $currentUserId === null;
        $enhancedSchemaState = $this->marketplace->getEnhancedSchemaState();
        $enhancedSchemaReady = ($enhancedSchemaState === 'ready');

        $flashMessage = $_SESSION['marketplace_flash'] ?? null;
        unset($_SESSION['marketplace_flash']);

        if (!isset($_SESSION['marketplace_basket']) || !is_array($_SESSION['marketplace_basket'])) {
            $_SESSION['marketplace_basket'] = [];
        }
        // Normalize any legacy flat-list basket into listingId => quantity map
        $normalizedSessionBasket = [];
        foreach ($_SESSION['marketplace_basket'] as $k => $v) {
            if (is_int($k) && $k < 1000 && array_is_list($_SESSION['marketplace_basket'])) {
                $id = (int) $v;
                if ($id > 0) {
                    $normalizedSessionBasket[$id] = max(1, min(MarketplaceRepository::MAX_ORDER_QUANTITY, ($normalizedSessionBasket[$id] ?? 0) + 1));
                }
            } else {
                $id = (int) $k;
                $q  = max(1, min(MarketplaceRepository::MAX_ORDER_QUANTITY, (int) $v));
                if ($id > 0) {
                    $normalizedSessionBasket[$id] = $q;
                }
            }
        }
        $_SESSION['marketplace_basket'] = $normalizedSessionBasket;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add_basket', 'update_basket_qty', 'remove_basket', 'clear_basket', 'checkout_basket'], true)) {
            $basketAction = (string) $_POST['action'];
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $token = is_string($_POST['csrf_token'] ?? null) ? (string) $_POST['csrf_token'] : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');
            $requestedReturn = (string) ($_POST['return_url'] ?? '');
            $returnUrl = preg_match(
                '/^index\.php\?page=store(?:&(?:listing=\d+|category=[^&]+|q=[^&]+|basket=1))*$/',
                $requestedReturn
            ) ? $requestedReturn : 'index.php?page=store';

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($basketAction === 'add_basket') {
                if ($listingId === false || $listingId < 1) {
                    $flashMessage = ['type' => 'error', 'text' => 'This item could not be added to your basket.'];
                } else {
                    $listing = $this->marketplace->listing($listingId);
                    $availStock = $enhancedSchemaReady ? (int) ($listing['stockQuantity'] ?? 0) : 1;
                    $maxAllowed = min(MarketplaceRepository::MAX_ORDER_QUANTITY, max(1, $availStock));
                    if ($listing === null || $listing['status'] !== 'Available' || $availStock < 1) {
                        $flashMessage = ['type' => 'error', 'text' => 'This item is no longer available.'];
                    } else {
                        $currentQty = (int) ($_SESSION['marketplace_basket'][$listingId] ?? 0);
                        if ($currentQty >= $maxAllowed) {
                            $flashMessage = ['type' => 'error', 'text' => 'Maximum available quantity for this item is already in your basket.'];
                        } else {
                            $_SESSION['marketplace_basket'][$listingId] = $currentQty + 1;
                            $flashMessage = ['type' => 'success', 'text' => 'Item added to your basket.'];
                        }
                    }
                }
            } elseif ($basketAction === 'update_basket_qty') {
                $qty = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
                if ($listingId === false || $listingId < 1 || $qty === false || $qty < 1 || $qty > MarketplaceRepository::MAX_ORDER_QUANTITY) {
                    $flashMessage = ['type' => 'error', 'text' => 'Order quantity must be a whole number between 1 and 10.'];
                } else {
                    $listing = $this->marketplace->listing($listingId);
                    $availStock = $enhancedSchemaReady ? (int) ($listing['stockQuantity'] ?? 0) : 1;
                    if ($listing === null || $listing['status'] !== 'Available' || $availStock < 1) {
                        unset($_SESSION['marketplace_basket'][$listingId]);
                        $flashMessage = ['type' => 'error', 'text' => 'This item is no longer available.'];
                    } elseif ($qty > $availStock) {
                        $flashMessage = ['type' => 'error', 'text' => "Only {$availStock} unit(s) currently available in stock."];
                    } else {
                        $_SESSION['marketplace_basket'][$listingId] = $qty;
                        $flashMessage = ['type' => 'success', 'text' => 'Basket quantity updated.'];
                    }
                }
                $returnUrl = 'index.php?page=store&basket=1';
            } elseif ($basketAction === 'remove_basket') {
                if ($listingId !== false && $listingId > 0) {
                    unset($_SESSION['marketplace_basket'][$listingId]);
                }
                $flashMessage = ['type' => 'success', 'text' => 'Item removed from your basket.'];
            } elseif ($basketAction === 'clear_basket') {
                $_SESSION['marketplace_basket'] = [];
                $flashMessage = ['type' => 'success', 'text' => 'Your basket has been cleared.'];
            } else {
                if (!($currentUser instanceof User)) {
                    $flashMessage = ['type' => 'error', 'text' => 'Please sign in before checking out.'];
                } elseif ($_SESSION['marketplace_basket'] === []) {
                    $flashMessage = ['type' => 'error', 'text' => 'Your basket is empty.'];
                } else {
                    $checkoutToken = is_string($_POST['checkout_token'] ?? null) ? trim((string) $_POST['checkout_token']) : '';
                    if ($checkoutToken === '' || !preg_match('/^[A-Za-z0-9_-]{16,48}$/', $checkoutToken)) {
                        $checkoutToken = bin2hex(random_bytes(16));
                    }
                    try {
                        $createdIds = $this->marketplace->createBasketOrders(
                            $_SESSION['marketplace_basket'],
                            $currentUser->getFullName(),
                            $currentUser->getEmail(),
                            $currentUserId,
                            $checkoutToken
                        );
                        $_SESSION['marketplace_basket'] = [];
                        if ($currentUserId !== null && $createdIds !== []) {
                            require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                            $adv = new AdvancedFeaturesRepository(Database::getConnexion());
                            foreach ($createdIds as $oid) {
                                $adv->notify(
                                    $currentUserId,
                                    'order',
                                    'Marketplace reservation confirmed',
                                    'Your basket reservation #' . (int) $oid . ' has been placed. Complete the order to earn +25 HB Points.',
                                    'index.php?action=profile',
                                    'mkt_ord_' . (int) $oid
                                );
                            }
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Your basket reservations have been placed.'];
                    } catch (DomainException $error) {
                        $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                    } catch (Throwable $error) {
                        error_log(sprintf('[Atelier Market basket] %s: %s', get_class($error), $error->getMessage()));
                        $flashMessage = ['type' => 'error', 'text' => 'Unable to complete basket checkout right now. Please try again.'];
                    }
                }
                $returnUrl = 'index.php?page=store&basket=1';
            }

            $_SESSION['marketplace_flash'] = $flashMessage;
            header('Location: ' . $returnUrl, true, 303);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $ratingValue = $_POST['rating'] ?? null;
            $rating = is_scalar($ratingValue) ? filter_var($ratingValue, FILTER_VALIDATE_INT) : false;
            $commentValue = $_POST['comment'] ?? null;
            $comment = is_string($commentValue) ? trim($commentValue) : '';
            $tokenValue = $_POST['csrf_token'] ?? null;
            $token = is_string($tokenValue) ? $tokenValue : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($currentUserId === null) {
                $flashMessage = ['type' => 'error', 'text' => 'Please sign in to leave a review.'];
            } elseif (
                $listingId === false || $listingId < 1 ||
                $rating === false || $rating < 1 || $rating > 5 ||
                mb_strlen($comment) < 3 || mb_strlen($comment) > 1000
            ) {
                $flashMessage = ['type' => 'error', 'text' => 'Choose a rating and write a review between 3 and 1000 characters.'];
            } else {
                try {
                    $this->marketplace->saveReview($listingId, $currentUserId, $rating, $comment);
                    $flashMessage = ['type' => 'success', 'text' => 'Your review has been saved.'];
                } catch (DomainException $error) {
                    $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market reviews] %s: %s', get_class($error), $error->getMessage()));
                    $flashMessage = ['type' => 'error', 'text' => 'Reviews are temporarily unavailable.'];
                }
            }

            $_SESSION['marketplace_flash'] = $flashMessage;
            $destination = 'index.php?page=store';
            if ($listingId !== false && $listingId > 0) {
                $destination .= '&listing=' . $listingId;
            }
            header('Location: ' . $destination . '#reviews', true, 303);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_review') {
            $reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $tokenValue = $_POST['csrf_token'] ?? null;
            $token = is_string($tokenValue) ? $tokenValue : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($currentUserId === null) {
                $flashMessage = ['type' => 'error', 'text' => 'Please sign in to manage your review.'];
            } elseif ($reviewId === false || $reviewId < 1) {
                $flashMessage = ['type' => 'error', 'text' => 'Review not found.'];
            } else {
                try {
                    $deleted = $this->marketplace->deleteReviewByOwner($reviewId, $currentUserId);
                    $flashMessage = $deleted
                        ? ['type' => 'success', 'text' => 'Your review has been deleted.']
                        : ['type' => 'error', 'text' => 'Review not found or you do not have permission to delete it.'];
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market review delete] %s: %s', get_class($error), $error->getMessage()));
                    $flashMessage = ['type' => 'error', 'text' => 'Unable to delete review right now.'];
                }
            }

            $_SESSION['marketplace_flash'] = $flashMessage;
            $destination = 'index.php?page=store';
            if ($listingId !== false && $listingId > 0) {
                $destination .= '&listing=' . $listingId;
            }
            header('Location: ' . $destination . '#reviews', true, 303);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy') {
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $rawQty = $_POST['quantity'] ?? '1';
            $qtyStr = is_scalar($rawQty) ? trim((string)$rawQty) : '';
            $qtyValid = preg_match('/^\d+$/', $qtyStr) === 1;
            $quantity = $qtyValid ? (int)$qtyStr : 0;
            $checkoutToken = is_string($_POST['checkout_token'] ?? null) ? trim($_POST['checkout_token']) : null;
            $tokenValue = $_POST['csrf_token'] ?? null;
            $token = is_string($tokenValue) ? $tokenValue : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');
            $buyerName = '';
            $buyerEmail = '';

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($sessionRejected) {
                $flashMessage = ['type' => 'error', 'text' => 'Your account is suspended or your session has expired. Please sign in again.'];
            } elseif (!($currentUser instanceof User)) {
                $flashMessage = ['type' => 'error', 'text' => 'Please sign in before reserving an item.'];
            } else {
                $buyerName = $currentUser->getFullName();
                $buyerEmail = $currentUser->getEmail();
                if ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 120 || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
                    $flashMessage = ['type' => 'error', 'text' => 'Check your name and email address.'];
                } elseif (!$qtyValid || $quantity < 1 || $quantity > MarketplaceRepository::MAX_ORDER_QUANTITY) {
                    $flashMessage = ['type' => 'error', 'text' => 'Order quantity must be a whole number between 1 and 10.'];
                } else {
                    try {
                        $orderId = $this->marketplace->createOrder($listingId, $buyerName, $buyerEmail, $currentUserId, $quantity, $checkoutToken);
                        if ($currentUserId !== null) {
                            require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                            $adv = new AdvancedFeaturesRepository(Database::getConnexion());
                            $adv->notify(
                                $currentUserId,
                                'order',
                                'Marketplace reservation confirmed',
                                'Your equipment reservation #' . (int) $orderId . ' has been placed. Complete the order to earn +25 HB Points.',
                                'index.php?action=profile',
                                'mkt_buy_' . (int) $orderId
                            );
                            $orderedListing = $this->marketplace->listing((int) $listingId);
                            $sellerId = (int) ($orderedListing['sellerId'] ?? $orderedListing['seller_id'] ?? 0);
                            if ($sellerId > 0 && $sellerId !== $currentUserId) {
                                $adv->notify(
                                    $sellerId,
                                    'order',
                                    'New equipment reservation',
                                    $buyerName . ' reserved your listing: ' . (string) ($orderedListing['title'] ?? ('#' . $listingId)),
                                    'index.php?page=store&listing=' . (int) $listingId,
                                    'mkt_sell_' . (int) $orderId
                                );
                            }
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Your reservation request has been submitted.'];
                    } catch (DomainException $error) {
                        $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                    } catch (Throwable $error) {
                        error_log(sprintf('[Atelier Market storefront] %s: %s', get_class($error), $error->getMessage()));
                        $flashMessage = ['type' => 'error', 'text' => 'Reservations are temporarily unavailable.'];
                    }
                }
            }

            $_SESSION['marketplace_flash'] = $flashMessage;
            $destination = 'index.php?page=store';
            if ($listingId !== false && $listingId > 0) {
                $destination .= '&listing=' . $listingId;
            }
            header('Location: ' . $destination, true, 303);
            return;
        }

        $adminFoActions = [
            'fo_create_listing', 'fo_update_listing', 'fo_delete_listing',
            'fo_create_category', 'fo_update_category', 'fo_delete_category',
            'fo_upload_images', 'fo_set_primary_image', 'fo_reorder_images',
            'fo_replace_image', 'fo_delete_image', 'fo_update_stock',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', $adminFoActions, true)) {
            $adminUser = $this->auth->requireRole('admin');
            $foAction = (string) $_POST['action'];
            $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');
            $dest = 'index.php?page=store';

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } else {
                try {
                    if ($foAction === 'fo_create_category') {
                        $name = trim((string) ($_POST['name'] ?? ''));
                        if ($name === '' || mb_strlen($name) > 80) {
                            throw new DomainException('Enter a valid category name (1–80 chars).');
                        }
                        $this->marketplace->createCategory($name);
                        $flashMessage = ['type' => 'success', 'text' => 'Category created.'];
                    } elseif ($foAction === 'fo_update_category') {
                        $cid = (int) ($_POST['category_id'] ?? 0);
                        $name = trim((string) ($_POST['name'] ?? ''));
                        if ($cid < 1 || $name === '' || mb_strlen($name) > 80) {
                            throw new DomainException('Enter a valid category name (1–80 chars).');
                        }
                        $this->marketplace->updateCategory($cid, $name);
                        $flashMessage = ['type' => 'success', 'text' => 'Category updated.'];
                    } elseif ($foAction === 'fo_delete_category') {
                        $cid = (int) ($_POST['category_id'] ?? 0);
                        $this->marketplace->deleteCategory($cid);
                        $flashMessage = ['type' => 'success', 'text' => 'Category deleted.'];
                    } elseif ($foAction === 'fo_create_listing') {
                        $title = trim((string) ($_POST['title'] ?? ''));
                        $category = trim((string) ($_POST['category'] ?? ''));
                        $condition = trim((string) ($_POST['condition'] ?? 'Good'));
                        $price = (float) ($_POST['price'] ?? -1);
                        $stockQty = $enhancedSchemaReady ? (int)($_POST['stock_quantity'] ?? 1) : 1;
                        if ($title === '' || mb_strlen($title) > 120 || $price <= 0 || $price > 50000) {
                            throw new DomainException('Enter a valid listing title (1–120 chars) and price.');
                        }
                        $newId = $this->marketplace->createListing([
                            'title' => $title,
                            'category' => $category,
                            'condition' => $condition,
                            'price' => $price,
                            'stockQuantity' => $stockQty,
                            'sellerId' => $adminUser->getId(),
                        ]);
                        if ($enhancedSchemaReady && !empty($_FILES['images'])) {
                            $files = $this->imageService->normalizeFilesArray($_FILES['images']);
                            if ($files !== []) {
                                $savedPaths = $this->imageService->processBatch($files, 0);
                                try {
                                    $this->marketplace->addListingImages($newId, $savedPaths);
                                } catch (Throwable $imgErr) {
                                    $this->imageService->deleteFiles($savedPaths);
                                    throw $imgErr;
                                }
                            }
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Listing created.'];
                        $dest .= '&listing=' . $newId;
                    } elseif ($foAction === 'fo_update_listing') {
                        $lid = (int) ($_POST['listing_id'] ?? 0);
                        $title = trim((string) ($_POST['title'] ?? ''));
                        $category = trim((string) ($_POST['category'] ?? ''));
                        $condition = trim((string) ($_POST['condition'] ?? 'Good'));
                        $status = trim((string) ($_POST['status'] ?? 'Available'));
                        $price = (float) ($_POST['price'] ?? -1);
                        $stockQty = isset($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : null;
                        if ($lid < 1 || $title === '' || mb_strlen($title) > 120 || $price <= 0 || $price > 50000) {
                            throw new DomainException('Enter a valid listing title and price.');
                        }
                        $this->marketplace->updateListing($lid, [
                            'title' => $title,
                            'category' => $category,
                            'condition' => $condition,
                            'status' => $status,
                            'price' => $price,
                            'stockQuantity' => $stockQty,
                            'sellerId' => $adminUser->getId(),
                        ]);
                        $flashMessage = ['type' => 'success', 'text' => 'Listing updated.'];
                        $dest .= '&listing=' . $lid;
                    } elseif ($foAction === 'fo_update_stock') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $rawStock = trim((string)($_POST['stock_quantity'] ?? ''));
                        $statusLabel = trim((string)($_POST['status'] ?? ''));
                        if ($lid < 1 || !preg_match('/^\d+$/', $rawStock)) {
                            throw new DomainException('Enter a valid non-negative integer stock quantity.');
                        }
                        $this->marketplace->updateListingStock($lid, (int)$rawStock, $statusLabel !== '' ? $statusLabel : null);
                        $flashMessage = ['type' => 'success', 'text' => 'Stock updated.'];
                        $dest .= '&listing=' . $lid;
                    } elseif ($foAction === 'fo_upload_images') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $dest .= '&listing=' . $lid;
                        if ($lid < 1) {
                            throw new DomainException('Listing not found.');
                        }
                        $existingCount = count($this->marketplace->imagesForListing($lid));
                        $files = $this->imageService->normalizeFilesArray($_FILES['images'] ?? null);
                        if ($files === []) {
                            throw new DomainException('Select at least one JPEG, PNG, or WebP image to upload.');
                        }
                        $savedPaths = $this->imageService->processBatch($files, $existingCount);
                        try {
                            $this->marketplace->addListingImages($lid, $savedPaths);
                        } catch (Throwable $dbErr) {
                            $this->imageService->deleteFiles($savedPaths);
                            throw $dbErr;
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Equipment images uploaded.'];
                    } elseif ($foAction === 'fo_set_primary_image') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $imgId = (int)($_POST['image_id'] ?? 0);
                        $dest .= '&listing=' . $lid;
                        if (!$this->marketplace->setPrimaryImage($lid, $imgId)) {
                            throw new DomainException('Image not found.');
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Primary image updated.'];
                    } elseif ($foAction === 'fo_reorder_images') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $dest .= '&listing=' . $lid;
                        $rawOrder = (string)($_POST['ordered_ids'] ?? '');
                        $ids = array_values(array_filter(array_map('intval', explode(',', $rawOrder))));
                        if (!$this->marketplace->reorderListingImages($lid, $ids)) {
                            throw new DomainException('Unable to reorder gallery images.');
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Gallery order updated.'];
                    } elseif ($foAction === 'fo_replace_image') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $imgId = (int)($_POST['image_id'] ?? 0);
                        $dest .= '&listing=' . $lid;
                        $files = $this->imageService->normalizeFilesArray($_FILES['image'] ?? null);
                        if (count($files) !== 1) {
                            throw new DomainException('Select a single replacement image.');
                        }
                        $newPath = $this->imageService->processSingle($files[0]);
                        try {
                            $oldPath = $this->marketplace->replaceListingImage($lid, $imgId, $newPath);
                            if ($oldPath === null) {
                                $this->imageService->deleteManagedFile($newPath);
                                throw new DomainException('Image not found.');
                            }
                            if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                                $this->imageService->deleteManagedFile($oldPath);
                            }
                        } catch (Throwable $e) {
                            if (isset($oldPath) && $oldPath === null) {
                                // already cleaned up
                            } elseif (!isset($oldPath)) {
                                $this->imageService->deleteManagedFile($newPath);
                            }
                            throw $e;
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Image replaced.'];
                    } elseif ($foAction === 'fo_delete_image') {
                        $lid = (int)($_POST['listing_id'] ?? 0);
                        $imgId = (int)($_POST['image_id'] ?? 0);
                        $dest .= '&listing=' . $lid;
                        $oldPath = $this->marketplace->deleteListingImage($lid, $imgId);
                        if ($oldPath === null) {
                            throw new DomainException('Image not found.');
                        }
                        if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                            $this->imageService->deleteManagedFile($oldPath);
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Image deleted.'];
                    } else {
                        $lid = (int) ($_POST['listing_id'] ?? 0);
                        $deletedImages = [];
                        $this->marketplace->deleteListing($lid, $deletedImages);
                        foreach ($deletedImages as $oldPath) {
                            if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                                $this->imageService->deleteManagedFile($oldPath);
                            }
                        }
                        $flashMessage = ['type' => 'success', 'text' => 'Listing deleted.'];
                    }
                } catch (DomainException $error) {
                    $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market FO admin] %s: %s', get_class($error), $error->getMessage()));
                    $flashMessage = ['type' => 'error', 'text' => 'Unable to save listing right now.'];
                }
            }
            $_SESSION['marketplace_flash'] = $flashMessage;
            header('Location: ' . $dest, true, 303);
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $categories = $this->marketplace->categories();
        $activeCategory = trim((string) ($_GET['category'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedListing = null;
        $selectedId = filter_var($_GET['listing'] ?? null, FILTER_VALIDATE_INT);
        if ($selectedId !== false && $selectedId > 0) {
            $selectedListing = $this->marketplace->listing($selectedId);
            if ($selectedListing === null) {
                http_response_code(404);
            }
        }
        $reviews = [];
        $reviewCount = 0;
        $averageRating = 0.0;
        $currentUserReview = null;
        if ($selectedListing !== null) {
            $reviews = $this->marketplace->reviewsForListing((int) $selectedListing['id']);
            $reviewCount = count($reviews);
            if ($reviewCount > 0) {
                $totalRating = array_sum(array_column($reviews, 'rating'));
                $averageRating = $totalRating / $reviewCount;
            }
            if ($currentUserId !== null) {
                foreach ($reviews as $review) {
                    if ($review['userId'] === $currentUserId) {
                        $currentUserReview = $review;
                        break;
                    }
                }
            }
        }
        $listings = $this->marketplace->listings(true, $activeCategory, $search);
        $showBasket = (($_GET['basket'] ?? '') === '1');
        $basketItems = [];
        $basketTotal = 0.0;
        $basketCount = 0;
        $cleanBasketMap = [];
        foreach ($_SESSION['marketplace_basket'] as $rawBasketId => $rawBasketQty) {
            $bId = (int) $rawBasketId;
            if ($bId < 1) {
                continue;
            }
            $bItem = $this->marketplace->listing($bId);
            $bStock = $enhancedSchemaReady ? (int) ($bItem['stockQuantity'] ?? 0) : 1;
            if ($bItem !== null && $bItem['status'] === 'Available' && $bStock > 0) {
                $bMax = min(MarketplaceRepository::MAX_ORDER_QUANTITY, $bStock);
                $bQty = max(1, min($bMax, (int) $rawBasketQty));
                $cleanBasketMap[$bId] = $bQty;
                $bItem['basketQty'] = $bQty;
                $bItem['basketMaxQty'] = $bMax;
                $bItem['basketLineTotal'] = (float) $bItem['price'] * $bQty;
                $basketItems[] = $bItem;
                $basketTotal += $bItem['basketLineTotal'];
                $basketCount += $bQty;
            }
        }
        $_SESSION['marketplace_basket'] = $cleanBasketMap;
        $relatedResources = [];
        if ($selectedListing !== null) {
            require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
            $relatedResources = (new AdvancedFeaturesRepository(Database::getConnexion()))->getModuleRelatedResources('marketplace', [
                'category_name' => (string) ($selectedListing['categoryName'] ?? $selectedListing['category'] ?? ''),
                'title'         => (string) ($selectedListing['title'] ?? ''),
            ]);
        }
        $csrfToken = $_SESSION['csrf_token'];
        $checkoutToken = bin2hex(random_bytes(16));

        require __DIR__ . '/../../Views/Frontoffice/marketplace/store.php';
    }
}
