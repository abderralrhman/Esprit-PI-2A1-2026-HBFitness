<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../Models/MarketplaceRepository.php';

final class PageController
{
    public function __construct(private MarketplaceRepository $marketplace)
    {
    }

    public function handle(): void
    {
        $page = (string) ($_GET['page'] ?? 'admin');
        if ($page === 'admin') {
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
        global $currentUser;
        $currentUserId = $currentUser instanceof User ? $currentUser->getId() : null;

        $flashMessage = $_SESSION['marketplace_flash'] ?? null;
        unset($_SESSION['marketplace_flash']);

        if (!isset($_SESSION['marketplace_basket']) || !is_array($_SESSION['marketplace_basket'])) {
            $_SESSION['marketplace_basket'] = [];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add_basket', 'remove_basket', 'clear_basket', 'checkout_basket'], true)) {
            $action = (string) $_POST['action'];
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $token = (string) ($_POST['csrf_token'] ?? '');
            $requestedReturn = (string) ($_POST['return_url'] ?? '');
            $returnUrl = preg_match(
                '/^index\.php\?page=store(?:[&](?:listing=\d+|category=[^&]+|q=[^&]+|basket=1))*$/',
                $requestedReturn
            ) ? $requestedReturn : 'index.php?page=store';

            if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
                $flashMessage = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif ($action === 'add_basket') {
                if ($listingId === false || $listingId < 1) {
                    $flashMessage = ['type' => 'error', 'text' => 'This item could not be added to your basket.'];
                } else {
                    $listing = $this->marketplace->listing($listingId);
                    if ($listing === null || $listing['status'] !== 'Available') {
                        $flashMessage = ['type' => 'error', 'text' => 'This item is no longer available.'];
                    } elseif (!in_array($listingId, $_SESSION['marketplace_basket'], true)) {
                        $_SESSION['marketplace_basket'][] = $listingId;
                        $flashMessage = ['type' => 'success', 'text' => 'Item added to your basket.'];
                    } else {
                        $flashMessage = ['type' => 'success', 'text' => 'This item is already in your basket.'];
                    }
                }
            } elseif ($action === 'remove_basket') {
                $_SESSION['marketplace_basket'] = array_values(array_filter(
                    $_SESSION['marketplace_basket'],
                    static fn (int $id): bool => $listingId === false || $id !== $listingId
                ));
                $flashMessage = ['type' => 'success', 'text' => 'Item removed from your basket.'];
            } elseif ($action === 'clear_basket') {
                $_SESSION['marketplace_basket'] = [];
                $flashMessage = ['type' => 'success', 'text' => 'Your basket has been cleared.'];
            } else {
                if (!($currentUser instanceof User)) {
                    $flashMessage = ['type' => 'error', 'text' => 'Please sign in before checking out.'];
                } elseif ($_SESSION['marketplace_basket'] === []) {
                    $flashMessage = ['type' => 'error', 'text' => 'Your basket is empty.'];
                } else {
                    $buyerName = $currentUser->getFullName();
                    $buyerEmail = $currentUser->getEmail();
                    $orderedCount = 0;
                    $remaining = [];
                    foreach ($_SESSION['marketplace_basket'] as $basketListingId) {
                        try {
                            $this->marketplace->createOrder((int) $basketListingId, $buyerName, $buyerEmail);
                            $orderedCount++;
                        } catch (Throwable $error) {
                            if ($error instanceof DomainException) {
                                $remaining[] = (int) $basketListingId;
                            } else {
                                error_log(sprintf('[Atelier Market basket] %s: %s', get_class($error), $error->getMessage()));
                                $remaining[] = (int) $basketListingId;
                            }
                        }
                    }
                    $_SESSION['marketplace_basket'] = $remaining;
                    if ($orderedCount > 0) {
                        $flashMessage = [
                            'type' => $remaining === [] ? 'success' : 'error',
                            'text' => $orderedCount . ' reservation' . ($orderedCount === 1 ? '' : 's') . ' submitted.'
                                . ($remaining === [] ? '' : ' Some items are no longer available.'),
                        ];
                    } else {
                        $flashMessage = ['type' => 'error', 'text' => 'No reservations could be submitted. Your basket items may no longer be available.'];
                    }
                }
            }

            $_SESSION['marketplace_flash'] = $flashMessage;
            if ($action === 'add_basket') {
                header('Location: ' . $returnUrl, true, 303);
            } else {
                header('Location: index.php?page=store&basket=1', true, 303);
            }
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy') {
            $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
            $token = (string) ($_POST['csrf_token'] ?? '');
            $submissionError = null;

            if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
                $submissionError = ['type' => 'error', 'text' => 'Your form has expired. Reload the page and try again.'];
            } elseif (!($currentUser instanceof User)) {
                $submissionError = ['type' => 'error', 'text' => 'Please sign in before reserving an item.'];
            } else {
                $buyerName = $currentUser->getFullName();
                $buyerEmail = $currentUser->getEmail();
            }

            if ($submissionError === null && (
                $listingId === false ||
                $listingId < 1 ||
                $buyerName === '' ||
                mb_strlen($buyerName) > 100 ||
                !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)
            )) {
                $submissionError = ['type' => 'error', 'text' => 'Check your name and email address.'];
            } elseif ($submissionError === null) {
                try {
                    $this->marketplace->createOrder($listingId, $buyerName, $buyerEmail);
                    $flashMessage = ['type' => 'success', 'text' => 'Your reservation request has been submitted.'];
                } catch (DomainException $error) {
                    $flashMessage = ['type' => 'error', 'text' => $error->getMessage()];
                } catch (Throwable $error) {
                    error_log(sprintf('[Atelier Market storefront] %s: %s', get_class($error), $error->getMessage()));
                    $flashMessage = ['type' => 'error', 'text' => 'Reservations are temporarily unavailable.'];
                }
            }

            if ($submissionError !== null) {
                $flashMessage = $submissionError;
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
            $reviews = $this->marketplace->reviewsForListing($selectedListing['id']);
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
        $basketListingIds = array_values(array_unique(array_map('intval', $_SESSION['marketplace_basket'])));
        $basketListings = [];
        $basketTotal = 0.0;
        foreach ($basketListingIds as $basketListingId) {
            $basketListing = $this->marketplace->listing($basketListingId);
            if ($basketListing !== null && $basketListing['status'] === 'Available') {
                $basketListings[] = $basketListing;
                $basketTotal += (float) $basketListing['price'];
            } else {
                $_SESSION['marketplace_basket'] = array_values(array_filter(
                    $_SESSION['marketplace_basket'],
                    static fn (int $id): bool => $id !== $basketListingId
                ));
            }
        }
        $basketCount = count($basketListings);
        $basketIsOpen = ($_GET['basket'] ?? '') === '1';
        require __DIR__ . '/../Views/front/store.php';
    }
}
