<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/../../Services/MarketplaceImageService.php';
require_once __DIR__ . '/../User/AuthController.php';

final class ApiController
{
    private AuthController $auth;
    private MarketplaceImageService $imageService;

    public function __construct(private MarketplaceRepository $marketplace, ?AuthController $auth = null, ?MarketplaceImageService $imageService = null)
    {
        $this->auth = $auth ?? new AuthController();
        $this->imageService = $imageService ?? new MarketplaceImageService();
    }

    public function handle(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $resource = (string) ($_GET['resource'] ?? '');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Enforce live, active Admin authentication on all Backoffice Marketplace API endpoints (fail-closed)
        try {
            $user = $this->auth->getCurrentUser();
        } catch (Throwable $error) {
            error_log(sprintf('[Atelier Market API auth] %s: %s', get_class($error), $error->getMessage()));
            $this->respond(['error' => 'Authentication service unavailable.'], 503);
        }

        if ($user === null) {
            $this->respond(['error' => 'Authentication required.'], 401);
        }
        if ($user->getRoleName() !== 'admin') {
            $this->respond(['error' => 'Administrator access required.'], 403);
        }

        if (!in_array($method, ['GET', 'POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            $this->respond(['error' => 'HTTP method not allowed.'], 405);
        }

        // Enforce strict CSRF protection on all state-changing API methods
        if (in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
            $csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
            if ($csrfHeader === '' || !$this->auth->verifyCsrfToken($csrfHeader)) {
                $this->respond(['error' => 'Invalid or missing CSRF token.'], 403);
            }
        }

        try {
            $this->dispatch($resource, $method);
        } catch (DomainException $error) {
            $msg = $error->getMessage();
            $status = ($resource === 'orders' || str_contains($msg, 'already exists') || str_contains($msg, 'cannot be deleted') || str_contains($msg, 'stock')) ? 409 : 422;
            $this->respond(['error' => $msg], $status);
        } catch (Throwable $error) {
            error_log(sprintf('[Atelier Market API] %s: %s', get_class($error), $error->getMessage()));
            $this->respond(['error' => 'A server error occurred. Check the PHP error log.'], 500);
        }

        $this->respond(['error' => 'Resource not found.'], 404);
    }

    private function dispatch(string $resource, string $method): void
    {
        if ($method === 'GET' && $resource === 'dashboard') {
            $this->respond([
                'schemaState' => $this->marketplace->getEnhancedSchemaState(),
                'enhancedReady' => $this->marketplace->isEnhancedSchemaReady(),
                'listings' => $this->marketplace->listings(),
                'orders' => $this->marketplace->orders(),
                'categories' => $this->marketplace->categories(),
                'sellers' => $this->marketplace->eligibleSellers(),
                'reviews' => $this->marketplace->allReviews(),
            ]);
        }
        if ($method === 'GET' && $resource === 'reviews') {
            $this->respond(['data' => $this->marketplace->allReviews()]);
        }
        if ($resource === 'reviews' && isset($_GET['id']) && $method === 'DELETE') {
            if (!$this->marketplace->deleteReviewByAdmin($this->resourceId())) {
                $this->respond(['error' => 'Review not found.'], 404);
            }
            $this->respond(['message' => 'Review deleted.']);
        }
        if ($method === 'GET' && $resource === 'listings') {
            $this->respond(['data' => $this->marketplace->listings()]);
        }
        if ($method === 'GET' && $resource === 'orders') {
            $this->respond(['data' => $this->marketplace->orders()]);
        }
        if ($method === 'GET' && $resource === 'categories') {
            $this->respond(['data' => $this->marketplace->categories()]);
        }

        // E06 Multi-Image Gallery API
        if ($resource === 'listing_images' && isset($_GET['id'])) {
            $listingId = $this->resourceId();
            if ($method === 'GET') {
                $this->respond(['data' => $this->marketplace->imagesForListing($listingId)]);
            }
            if ($method === 'POST') {
                $existingCount = count($this->marketplace->imagesForListing($listingId));
                $files = $this->imageService->normalizeFilesArray($_FILES['images'] ?? ($_FILES['image'] ?? null));
                if ($files === []) {
                    $this->respond(['error' => 'Select at least one JPEG, PNG, or WebP image.'], 422);
                }
                $savedPaths = $this->imageService->processBatch($files, $existingCount);
                try {
                    $images = $this->marketplace->addListingImages($listingId, $savedPaths);
                } catch (Throwable $e) {
                    $this->imageService->deleteFiles($savedPaths);
                    throw $e;
                }
                $this->respond(['message' => 'Equipment images uploaded.', 'images' => $images], 201);
            }
            if ($method === 'PATCH') {
                $data = $this->requestData();
                $op = (string)($data['op'] ?? '');
                if ($op === 'set_primary') {
                    $imageId = filter_var($data['imageId'] ?? null, FILTER_VALIDATE_INT);
                    if ($imageId === false || $imageId < 1) {
                        $this->respond(['error' => 'Invalid image ID.'], 422);
                    }
                    if (!$this->marketplace->setPrimaryImage($listingId, $imageId)) {
                        $this->respond(['error' => 'Image not found.'], 404);
                    }
                    $this->respond(['message' => 'Primary image updated.', 'images' => $this->marketplace->imagesForListing($listingId)]);
                }
                if ($op === 'reorder') {
                    $ordered = is_array($data['orderedIds'] ?? null) ? $data['orderedIds'] : [];
                    if (!$this->marketplace->reorderListingImages($listingId, $ordered)) {
                        $this->respond(['error' => 'Unable to reorder images.'], 422);
                    }
                    $this->respond(['message' => 'Gallery order updated.', 'images' => $this->marketplace->imagesForListing($listingId)]);
                }
                $this->respond(['error' => 'Invalid image operation.'], 422);
            }
            if ($method === 'DELETE') {
                $imageId = filter_var($_GET['image_id'] ?? null, FILTER_VALIDATE_INT);
                if ($imageId === false || $imageId < 1) {
                    $this->respond(['error' => 'Invalid image ID.'], 400);
                }
                $oldPath = $this->marketplace->deleteListingImage($listingId, $imageId);
                if ($oldPath === null) {
                    $this->respond(['error' => 'Image not found.'], 404);
                }
                if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                    $this->imageService->deleteManagedFile($oldPath);
                }
                $this->respond(['message' => 'Image deleted.', 'images' => $this->marketplace->imagesForListing($listingId)]);
            }
        }

        if ($resource === 'listing_image_replace' && isset($_GET['id'], $_GET['image_id']) && $method === 'POST') {
            $listingId = $this->resourceId();
            $imageId = filter_var($_GET['image_id'] ?? null, FILTER_VALIDATE_INT);
            if ($imageId === false || $imageId < 1) {
                $this->respond(['error' => 'Invalid image ID.'], 400);
            }
            $files = $this->imageService->normalizeFilesArray($_FILES['image'] ?? null);
            if (count($files) !== 1) {
                $this->respond(['error' => 'Select a single replacement image.'], 422);
            }
            $newPath = $this->imageService->processSingle($files[0]);
            try {
                $oldPath = $this->marketplace->replaceListingImage($listingId, $imageId, $newPath);
                if ($oldPath === null) {
                    $this->imageService->deleteManagedFile($newPath);
                    $this->respond(['error' => 'Image not found.'], 404);
                }
                if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                    $this->imageService->deleteManagedFile($oldPath);
                }
            } catch (Throwable $e) {
                if (!isset($oldPath)) {
                    $this->imageService->deleteManagedFile($newPath);
                }
                throw $e;
            }
            $this->respond(['message' => 'Image replaced.', 'images' => $this->marketplace->imagesForListing($listingId)]);
        }

        if ($method === 'POST' && $resource === 'listings') {
            $data = $this->requestData();
            $listing = $this->validateListingData($data);
            $id = $this->marketplace->createListing($listing);
            $this->respond(['id' => $id, 'message' => 'Listing created.'], 201);
        }
        if ($resource === 'listings' && isset($_GET['id']) && $method === 'PATCH') {
            $id = $this->resourceId();
            $data = $this->requestData();
            if (isset($data['title']) || isset($data['category']) || isset($data['seller']) || isset($data['sellerId']) || isset($data['price']) || isset($data['condition'])) {
                $listing = $this->validateListingData($data);
                if (!$this->marketplace->updateListing($id, $listing)) {
                    $this->respond(['error' => 'Listing not found.'], 404);
                }
                $this->respond(['message' => 'Listing updated.']);
            }
            if (array_key_exists('stockQuantity', $data)) {
                $rawStock = $data['stockQuantity'];
                if (!is_int($rawStock) && !(is_string($rawStock) && preg_match('/^\d+$/', $rawStock) === 1)) {
                    $this->respond(['error' => 'Stock quantity must be a non-negative whole number.'], 422);
                }
                $statusOpt = isset($data['status']) ? trim((string)$data['status']) : null;
                if (!$this->marketplace->updateListingStock($id, (int)$rawStock, $statusOpt)) {
                    $this->respond(['error' => 'Listing not found.'], 404);
                }
                $this->respond(['message' => 'Stock updated.']);
            }
            if (!$this->marketplace->updateListingStatus($id, (string) ($data['status'] ?? ''))) {
                $this->respond(['error' => 'Listing not found.'], 404);
            }
            $this->respond(['message' => 'Listing status updated.']);
        }
        if ($resource === 'listings' && isset($_GET['id']) && $method === 'DELETE') {
            $deletedImages = [];
            if (!$this->marketplace->deleteListing($this->resourceId(), $deletedImages)) {
                $this->respond(['error' => 'Listing not found.'], 404);
            }
            foreach ($deletedImages as $oldPath) {
                if ($this->marketplace->countImagePathReferences($oldPath) === 0) {
                    $this->imageService->deleteManagedFile($oldPath);
                }
            }
            $this->respond(['message' => 'Listing deleted.']);
        }
        if ($method === 'POST' && $resource === 'categories') {
            $data = $this->requestData();
            $name = $this->categoryName($data);
            $id = $this->marketplace->createCategory($name);
            $this->respond(['id' => $id, 'message' => 'Category created.'], 201);
        }
        if ($resource === 'categories' && isset($_GET['id']) && $method === 'PATCH') {
            $data = $this->requestData();
            $name = $this->categoryName($data);
            if (!$this->marketplace->updateCategory($this->resourceId(), $name)) {
                $this->respond(['error' => 'Category not found.'], 404);
            }
            $this->respond(['message' => 'Category updated.']);
        }
        if ($resource === 'categories' && isset($_GET['id']) && $method === 'DELETE') {
            if (!$this->marketplace->deleteCategory($this->resourceId())) {
                $this->respond(['error' => 'Category not found.'], 404);
            }
            $this->respond(['message' => 'Category deleted.']);
        }
        if ($method === 'POST' && $resource === 'orders') {
            $data = $this->requestData();
            $listingId = filter_var($data['listingId'] ?? null, FILTER_VALIDATE_INT);
            $buyerName = trim((string) ($data['buyerName'] ?? ''));
            $buyerEmail = trim((string) ($data['buyerEmail'] ?? ''));
            $rawQty = $data['quantity'] ?? 1;
            $qtyValid = (is_int($rawQty) || (is_string($rawQty) && preg_match('/^\d+$/', $rawQty) === 1));
            $quantity = $qtyValid ? (int)$rawQty : 0;
            $idempotencyKey = isset($data['idempotencyKey']) ? trim((string)$data['idempotencyKey']) : null;
            if ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 120 || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
                $this->respond(['error' => 'Select a listing and enter a valid buyer name and email.'], 422);
            }
            if (!$qtyValid || $quantity < 1 || $quantity > MarketplaceRepository::MAX_ORDER_QUANTITY) {
                $this->respond(['error' => 'Order quantity must be a whole number between 1 and 10.'], 422);
            }
            $id = $this->marketplace->createOrder($listingId, $buyerName, $buyerEmail, null, $quantity, $idempotencyKey);
            $this->respond(['id' => $id, 'message' => 'Order created.'], 201);
        }
        if ($resource === 'orders' && isset($_GET['id']) && $method === 'PATCH') {
            $data = $this->requestData();
            $status = trim((string) ($data['status'] ?? ''));
            if (isset($data['buyerName']) || isset($data['listingId'])) {
                $listingId = filter_var($data['listingId'] ?? null, FILTER_VALIDATE_INT);
                $buyerName = trim((string) ($data['buyerName'] ?? ''));
                if ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 120) {
                    $this->respond(['error' => 'Enter a valid listing and buyer name.'], 422);
                }
                if (!$this->marketplace->updateOrder($this->resourceId(), $listingId, $buyerName, $status)) {
                    $this->respond(['error' => 'Order not found.'], 404);
                }
                $this->respond(['message' => 'Order updated.']);
            }
            if (!in_array($status, ['Shipped', 'Completed', 'Cancelled'], true)) {
                $this->respond(['error' => 'Invalid order status.'], 422);
            }
            if (!$this->marketplace->advanceOrder($this->resourceId(), $status)) {
                $this->respond(['error' => 'Order not found.'], 404);
            }
            $this->respond(['message' => 'Order status updated.']);
        }
        if ($resource === 'orders' && isset($_GET['id']) && $method === 'DELETE') {
            if (!$this->marketplace->deleteOrder($this->resourceId())) {
                $this->respond(['error' => 'Order not found.'], 404);
            }
            $this->respond(['message' => 'Order deleted.']);
        }

        if (!in_array($method, ['GET', 'POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            $this->respond(['error' => 'HTTP method not allowed.'], 405);
        }
        if (in_array($resource, ['listings', 'orders', 'reviews', 'listing_images'], true) && in_array($method, ['PATCH', 'DELETE'], true) && !isset($_GET['id'])) {
            $this->respond(['error' => 'Invalid resource ID.'], 400);
        }
    }

    private function validateListingData(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $sellerId = filter_var($data['sellerId'] ?? null, FILTER_VALIDATE_INT);
        $sellerId = ($sellerId !== false && $sellerId > 0) ? (int) $sellerId : 0;
        $seller = trim((string) ($data['seller'] ?? ''));
        $condition = trim((string) ($data['condition'] ?? 'Good'));
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $status = isset($data['status']) ? trim((string)$data['status']) : '';
        $stockQuantity = null;

        if (array_key_exists('stockQuantity', $data) && $data['stockQuantity'] !== '' && $data['stockQuantity'] !== null) {
            $rawS = $data['stockQuantity'];
            if (!is_int($rawS) && !(is_string($rawS) && preg_match('/^\d+$/', $rawS) === 1)) {
                $this->respond(['error' => 'Stock quantity must be a non-negative whole number.'], 422);
            }
            $stockQuantity = (int)$rawS;
            if ($stockQuantity < 0 || $stockQuantity > MarketplaceRepository::MAX_STOCK_QUANTITY) {
                $this->respond(['error' => 'Stock quantity must be between 0 and 10,000.'], 422);
            }
        }

        if ($title === '' || mb_strlen($title) > 120 || $category === '' || ($sellerId < 1 && ($seller === '' || mb_strlen($seller) > 120))) {
            $this->respond(['error' => 'Enter a title (up to 120 characters), a category, and a valid seller.'], 422);
        }
        if ($price === false || $price <= 0 || $price > 999999.99) {
            $this->respond(['error' => 'Price must be greater than 0 and less than €1,000,000.'], 422);
        }
        if (!in_array($condition, ['Like new', 'Very good', 'Good', 'Needs repair'], true)) {
            $this->respond(['error' => 'Invalid item condition.'], 422);
        }

        return compact('title', 'category', 'sellerId', 'seller', 'condition', 'price', 'stockQuantity', 'status');
    }

    private function categoryName(array $data): string
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 60) {
            $this->respond(['error' => 'Category name is required (up to 60 characters).'], 422);
        }
        return $name;
    }

    private function resourceId(): int
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $this->respond(['error' => 'Invalid ID.'], 400);
        }

        return $id;
    }

    private function requestData(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->respond(['error' => 'The submitted JSON is invalid.'], 400);
        }

        if (!is_array($data)) {
            $this->respond(['error' => 'The request body must be a JSON object.'], 400);
        }

        return $data;
    }

    private function respond(array $payload, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
