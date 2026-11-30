<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../Models/MarketplaceRepository.php';
require_once __DIR__ . '/AuthController.php';

final class PageController
{
    private ?AuthController $auth;

    public function __construct(
        private MarketplaceRepository $marketplace,
        ?AuthController $auth = null
    ) {
        $this->auth = $auth;
    }

    private function getAuth(): AuthController
    {
        if ($this->auth === null) {
            $this->auth = new AuthController();
        }
        return $this->auth;
    }

    public function handle(): void
    {
        $page = (string) ($_GET['page'] ?? 'admin');
        if ($page === 'admin') {
            $currentUser = $this->getAuth()->requireRole('admin');
            require __DIR__ . '/../Views/admin/dashboard.php';
            return;
        }
        if ($page !== 'store') {
            http_response_code(404);
            echo 'Page not found.';
            return;
        }

        $this->renderStore();
    }

    private function renderStore(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $flashMessage = $_SESSION['marketplace_flash'] ?? null;
        unset($_SESSION['marketplace_flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy') {
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $token = (string) ($_POST['csrf_token'] ?? '');

            $authenticatedUser = $this->getAuth()->getCurrentUser();

            if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($authenticatedUser === null) {
                $flashMessage = ['type' => 'error', 'text' => 'Please sign in to your HB Fitness account to reserve an item.'];
            } elseif ($listingId === false || $listingId < 1) {
                $flashMessage = ['type' => 'error', 'text' => 'Invalid listing selected.'];
            } else {
                try {
                    // Use verified authenticated user identity rather than trusting submitted user data
                    $authBuyerId = $this->marketplace->usesSharedUsersSchema() ? $authenticatedUser->getId() : null;
                    $this->marketplace->createOrder(
                        $listingId,
                        $authenticatedUser->getFullName(),
                        $authenticatedUser->getEmail(),
                        $authBuyerId
                    );
                    $flashMessage = ['type' => 'success', 'text' => 'Your reservation request has been submitted.'];
                } catch (DomainException $error) {
                    $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market storefront] %s: %s', get_class($error), $error->getMessage()));
                    $flashMessage = ['type' => 'error', 'text' => 'Reservations are temporarily unavailable.'];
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
        $currentUser = $this->getAuth()->getCurrentUser();
        $listings = $this->marketplace->listings(true, $activeCategory, $search);
        $csrfToken = $_SESSION['csrf_token'];
        require __DIR__ . '/../Views/front/store.php';
    }
}
