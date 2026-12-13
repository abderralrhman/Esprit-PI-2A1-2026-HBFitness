<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/../User/AuthController.php';

final class PageController
{
    private AuthController $auth;

    public function __construct(private MarketplaceRepository $marketplace, ?AuthController $auth = null)
    {
        $this->auth = $auth ?? new AuthController();
    }

    public function handle(): void
    {
        $page = (string) ($_GET['page'] ?? 'admin');
        if ($page === 'admin') {
            $currentUser = $this->auth->requireRole('admin');
            $csrfToken   = $this->auth->getCsrfToken();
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

        $flashMessage = $_SESSION['marketplace_flash'] ?? null;
        unset($_SESSION['marketplace_flash']);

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
            $buyerName = trim((string) ($_POST['buyer_name'] ?? ''));
            $buyerEmail = trim((string) ($_POST['buyer_email'] ?? ''));
            $tokenValue = $_POST['csrf_token'] ?? null;
            $token = is_string($tokenValue) ? $tokenValue : '';
            $storedToken = (string) ($_SESSION['csrf_token'] ?? '');

            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($sessionRejected) {
                $flashMessage = ['type' => 'error', 'text' => 'Your account is suspended or your session has expired. Please sign in again.'];
            } elseif ($listingId === false || $listingId < 1 || $buyerName === '' || mb_strlen($buyerName) > 120 || mb_strlen($buyerEmail) > 150 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
                $flashMessage = ['type' => 'error', 'text' => 'Check your name and email address.'];
            } else {
                try {
                    $this->marketplace->createOrder($listingId, $buyerName, $buyerEmail, $currentUserId);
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
        $reviews = [];
        $currentUserReview = null;
        $reviewCount = 0;
        $averageRating = 0.0;
        if ($selectedListing !== null) {
            try {
                $reviews = $this->marketplace->reviewsForListing($selectedListing['id']);
            } catch (Throwable $error) {
                error_log(sprintf('[Atelier Market reviews load] %s: %s', get_class($error), $error->getMessage()));
                $reviews = [];
            }
            $reviewCount = count($reviews);
            if ($reviewCount > 0) {
                $averageRating = array_sum(array_column($reviews, 'rating')) / $reviewCount;
            }
            foreach ($reviews as $review) {
                if ($currentUserId !== null && $review['userId'] === $currentUserId) {
                    $currentUserReview = $review;
                    break;
                }
            }
        }
        $listings = $this->marketplace->listings(true, $activeCategory, $search);
        $csrfToken = $_SESSION['csrf_token'];
        require __DIR__ . '/../../Views/Frontoffice/marketplace/store.php';
    }
}
