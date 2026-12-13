<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/../User/AuthController.php';

final class ApiController
{
    private AuthController $auth;

    public function __construct(private MarketplaceRepository $marketplace, ?AuthController $auth = null)
    {
        $this->auth = $auth ?? new AuthController();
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
            $csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            if ($csrfHeader === '' || !$this->auth->verifyCsrfToken($csrfHeader)) {
                $this->respond(['error' => 'Invalid or missing CSRF token.'], 403);
            }
        }

        try {
            $this->dispatch($resource, $method);
        } catch (DomainException $error) {
            $msg = $error->getMessage();
            $status = ($resource === 'orders' || str_contains($msg, 'already exists') || str_contains($msg, 'cannot be deleted')) ? 409 : 422;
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
        if ($method === 'POST' && $resource === 'listings') {
            $listing = $this->validateListingData($this->requestData());

            $id = $this->marketplace->createListing([
                'title' => $listing['title'],
                'category' => $listing['category'],
                'sellerId' => $listing['sellerId'],
                'seller' => $listing['seller'],
                'condition' => $listing['condition'],
                'price' => $listing['price'],
            ]);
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
            if (!$this->marketplace->updateListingStatus($id, (string) ($data['status'] ?? ''))) {
                $this->respond(['error' => 'Listing not found.'], 404);
            }
            $this->respond(['message' => 'Listing status updated.']);
        }
        if ($resource === 'listings' && isset($_GET['id']) && $method === 'DELETE') {
            if (!$this->marketplace->deleteListing($this->resourceId())) {
                $this->respond(['error' => 'Listing not found.'], 404);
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
            if ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 120 || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
                $this->respond(['error' => 'Select a listing and enter a valid buyer name and email.'], 422);
            }
            $id = $this->marketplace->createOrder($listingId, $buyerName, $buyerEmail, null);
            $this->respond(['id' => $id, 'message' => 'Order created.'], 201);
        }
        if ($resource === 'orders' && isset($_GET['id']) && $method === 'PATCH') {
            $data = $this->requestData();
            $status = trim((string) ($data['status'] ?? ''));
            if (isset($data['buyerName']) || isset($data['listingId'])) {
                $listingId = filter_var($data['listingId'] ?? null, FILTER_VALIDATE_INT);
                $buyerName = trim((string) ($data['buyerName'] ?? ''));
                if ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 100) {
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
        if (in_array($resource, ['listings', 'orders', 'reviews'], true) && in_array($method, ['PATCH', 'DELETE'], true) && !isset($_GET['id'])) {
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

        if ($title === '' || mb_strlen($title) > 120 || $category === '' || ($sellerId < 1 && ($seller === '' || mb_strlen($seller) > 120))) {
            $this->respond(['error' => 'Enter a title (up to 120 characters), a category, and a valid seller.'], 422);
        }
        if ($price === false || $price <= 0 || $price > 999999.99) {
            $this->respond(['error' => 'Price must be greater than 0 and less than €1,000,000.'], 422);
        }
        if (!in_array($condition, ['Like new', 'Very good', 'Good', 'Needs repair'], true)) {
            $this->respond(['error' => 'Invalid item condition.'], 422);
        }

        return compact('title', 'category', 'sellerId', 'seller', 'condition', 'price');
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

    private function respond(array $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
