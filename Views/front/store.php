<?php
declare(strict_types=1);

global $currentUser;

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$storeFlashMessage = is_array($flashMessage ?? null) ? $flashMessage : null;
$flashMessage = null;
ob_start();
?>
<div class="store-page">
    <?php if ($storeFlashMessage !== null): ?>
      <div class="store-flash store-flash-<?= $escape($storeFlashMessage['type']) ?>" role="status"><?= $escape($storeFlashMessage['text']) ?></div>
    <?php endif; ?>

    <?php if ($basketIsOpen): ?>
      <section class="basket-page">
        <a class="back-link" href="index.php?page=store">← Continue shopping</a>
        <div class="basket-heading">
          <div><span class="section-kicker">YOUR SELECTION</span><h1>Shopping basket</h1></div>
          <span class="basket-count-label"><?= count($basketListings) ?> item<?= count($basketListings) === 1 ? '' : 's' ?></span>
        </div>

        <?php if ($basketListings === []): ?>
          <div class="basket-empty">
            <span class="basket-empty-icon">🧺</span>
            <h2>Your basket is empty</h2>
            <p>Add some quality gear and come back when you're ready.</p>
            <a class="store-button" href="index.php?page=store">Browse marketplace <span>→</span></a>
          </div>
        <?php else: ?>
          <div class="basket-layout">
            <div class="basket-items">
              <?php foreach ($basketListings as $basketListing): ?>
                <article class="basket-item">
                  <img src="<?= $escape($basketListing['image']) ?>" alt="<?= $escape($basketListing['title']) ?>">
                  <div class="basket-item-copy">
                    <span class="product-category"><?= $escape($basketListing['categoryLabel']) ?></span>
                    <h2><a href="index.php?page=store&amp;listing=<?= (int) $basketListing['id'] ?>"><?= $escape($basketListing['title']) ?></a></h2>
                    <p><?= $escape($basketListing['condition']) ?> · <?= $escape($basketListing['seller']) ?></p>
                  </div>
                  <strong class="basket-item-price">€<?= number_format($basketListing['price'], 2, '.', ',') ?></strong>
                  <form method="post" action="index.php?page=store&amp;basket=1">
                    <input type="hidden" name="action" value="remove_basket">
                    <input type="hidden" name="listing_id" value="<?= (int) $basketListing['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="basket-remove" type="submit" aria-label="Remove <?= $escape($basketListing['title']) ?>">×</button>
                  </form>
                </article>
              <?php endforeach; ?>
              <form method="post" action="index.php?page=store&amp;basket=1">
                <input type="hidden" name="action" value="clear_basket">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <button class="basket-clear" type="submit">Clear basket</button>
              </form>
            </div>
            <aside class="basket-summary">
              <h2>Order summary</h2>
              <div><span>Subtotal</span><strong>€<?= number_format($basketTotal, 2, '.', ',') ?></strong></div>
              <div><span>Reservations</span><strong><?= count($basketListings) ?></strong></div>
              <?php if ($currentUser instanceof User): ?>
                <form method="post" action="index.php?page=store&amp;basket=1">
                  <input type="hidden" name="action" value="checkout_basket">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <button class="store-button basket-checkout" type="submit">Checkout basket <span>→</span></button>
                </form>
              <?php else: ?>
                <a class="store-button basket-checkout" href="index.php?action=login&amp;return=<?= rawurlencode('index.php?page=store&basket=1') ?>">Log in to checkout <span>→</span></a>
              <?php endif; ?>
              <small>Checking out creates a “To process” reservation for each item.</small>
            </aside>
          </div>
        <?php endif; ?>
      </section>
    <?php elseif (isset($selectedListing) && $selectedListing !== null): ?>
      <section class="product-detail">
        <a class="back-link" href="index.php?page=store">← Back to store</a>
        <div class="detail-grid">
          <div class="detail-visual">
            <img src="<?= $escape($selectedListing['image']) ?>" alt="<?= $escape($selectedListing['title']) ?>">
            <?php if ($selectedListing['imageSource'] !== ''): ?>
              <a class="product-photo-credit" href="<?= $escape($selectedListing['imageSource']) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($selectedListing['imageCredit']) ?></a>
            <?php endif; ?>
          </div>
          <div class="detail-copy">
            <span class="product-category"><?= $escape($selectedListing['categoryLabel']) ?></span>
            <h1><?= $escape($selectedListing['title']) ?></h1>
            <p class="detail-condition"><?= $escape($selectedListing['condition']) ?> · listed by <?= $escape($selectedListing['seller']) ?></p>
            <?php if ($selectedListing['description'] !== ''): ?>
              <p class="detail-description"><?= nl2br($escape($selectedListing['description'])) ?></p>
            <?php else: ?>
              <p class="detail-description">A sports item selected by our community. Contact the seller by reserving this item.</p>
            <?php endif; ?>
            <div class="detail-price">€<?= number_format($selectedListing['price'], 2, '.', ',') ?></div>
            <?php if ($selectedListing['status'] === 'Available'): ?>
              <form class="basket-add-form" method="post" action="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="action" value="add_basket">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="return_url" value="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <button class="basket-add-button" type="submit"><i class="fa-solid fa-basket-shopping"></i> Add to basket</button>
              </form>
              <?php if ($currentUser instanceof User): ?>
                <form class="reservation-form" method="post" action="index.php?page=store">
                  <input type="hidden" name="action" value="buy">
                  <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <button class="store-button" type="submit">Reserve item <span>→</span></button>
                  <small>Your reservation creates an order with “To process” status.</small>
                </form>
              <?php else: ?>
                <div class="reservation-sign-in">
                  <a class="store-button" href="index.php?action=login&amp;return=<?= rawurlencode('index.php?page=store&listing=' . (int) $selectedListing['id']) ?>">Log in to reserve item <span>→</span></a>
                  <small>Sign in before placing a reservation.</small>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="unavailable-note">This item is no longer available.</div>
            <?php endif; ?>
          </div>
        </div>

        <section class="review-panel" id="reviews" aria-labelledby="review-heading">
          <div class="review-panel-heading">
            <div>
              <span class="section-kicker">COMMUNITY FEEDBACK</span>
              <h2 id="review-heading">Customer reviews</h2>
            </div>
            <div class="review-summary">
              <?php if ($reviewCount > 0): ?>
                <strong><?= number_format($averageRating, 1) ?></strong>
                <span class="review-stars" aria-label="<?= (int) round($averageRating) ?> out of 5 stars"><?= str_repeat('★', (int) round($averageRating)) . str_repeat('☆', 5 - (int) round($averageRating)) ?></span>
              <?php endif; ?>
              <span><?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?></span>
            </div>
          </div>

          <?php if ($currentUser instanceof User): ?>
            <form class="review-form" method="post" action="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>#reviews">
              <input type="hidden" name="action" value="review">
              <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
              <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
              <p><?= $currentUserReview !== null ? 'Update your review for this item.' : 'Tried this item? Share your experience.' ?></p>
              <label for="review-rating">Your rating</label>
              <select id="review-rating" name="rating" required>
                <option value="">Choose a rating</option>
                <?php for ($ratingOption = 1; $ratingOption <= 5; $ratingOption++): ?>
                  <option value="<?= $ratingOption ?>" <?= $currentUserReview !== null && $currentUserReview['rating'] === $ratingOption ? 'selected' : '' ?>><?= $ratingOption ?> star<?= $ratingOption === 1 ? '' : 's' ?></option>
                <?php endfor; ?>
              </select>
              <label for="review-comment">Your review</label>
              <textarea id="review-comment" name="comment" rows="4" minlength="3" maxlength="1000" required><?= $escape($currentUserReview['comment'] ?? '') ?></textarea>
              <button class="store-button" type="submit"><?= $currentUserReview !== null ? 'Update review' : 'Submit review' ?> <span>→</span></button>
            </form>
          <?php else: ?>
            <p class="review-sign-in">Sign in to share your review. <a href="index.php?action=login">Log in</a></p>
          <?php endif; ?>

          <?php if ($reviews === []): ?>
            <p class="review-empty">No reviews yet. Be the first to share your experience.</p>
          <?php else: ?>
            <ol class="review-list">
              <?php foreach ($reviews as $review): ?>
                <li class="review-item">
                  <div class="review-item-heading">
                    <div>
                      <strong><?= $escape($review['reviewer']) ?></strong>
                      <time datetime="<?= $escape($review['createdAt']) ?>"><?= $escape(date('M j, Y', strtotime($review['createdAt']))) ?></time>
                    </div>
                    <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?></span>
                  </div>
                  <p><?= nl2br($escape($review['comment'])) ?></p>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </section>
      </section>
    <?php else: ?>
      <section class="store-hero">
        <div class="hero-copy">
          <span class="hero-kicker">HB FITNESS · TRAIN SMART. REUSE MORE.</span>
          <h1>Keep the sport going.<br><span>Give gear a new life.</span></h1>
          <p>Discover pre-loved sports equipment, selected by a community of enthusiasts.</p>
          <a class="store-button" href="#catalogue">Explore the store <span>↓</span></a>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="hero-orbit"></div><span class="hero-equipment">🏋️</span><span class="hero-ball">⚽</span><span class="hero-spark">✳</span><span class="hero-caption">GEAR UP BETTER,<br>WASTE LESS.</span></div>
      </section>

      <section class="store-content" id="catalogue">
        <div class="section-heading">
          <div><span class="section-kicker">OUR SELECTION</span><h2>Ready for your next challenge?</h2><p>Quality equipment, ready for a new life.</p></div>
          <div class="section-heading-meta">
            <span class="product-count"><?= count($listings) ?> item<?= count($listings) === 1 ? '' : 's' ?></span>
            <a class="store-management-link" href="index.php?page=admin">Manage marketplace <span>↗</span></a>
          </div>
        </div>

        <div class="catalogue-tools" id="categories">
          <nav class="category-pills" aria-label="Filter by category">
            <a class="<?= $activeCategory === '' ? 'selected' : '' ?>" href="index.php?page=store">All items</a>
            <?php foreach ($categories as $category): ?>
              <a class="<?= $activeCategory === $category['name'] ? 'selected' : '' ?>" href="index.php?page=store&amp;category=<?= rawurlencode($category['name']) ?>"><?= $escape($category['icon']) ?> <?= $escape($category['label']) ?></a>
            <?php endforeach; ?>
          </nav>
          <form class="store-search" action="index.php" method="get">
            <input type="hidden" name="page" value="store">
            <?php if ($activeCategory !== ''): ?><input type="hidden" name="category" value="<?= $escape($activeCategory) ?>"><?php endif; ?>
            <label for="store-search">⌕</label>
            <input id="store-search" type="search" name="q" value="<?= $escape($search) ?>" placeholder="Search equipment">
            <button type="submit">Search</button>
          </form>
        </div>

        <?php if ($listings === []): ?>
          <div class="store-empty"><span>⌕</span><h3>No items found</h3><p>Try another search or browse all categories.</p><a href="index.php?page=store">Reset filters</a></div>
        <?php else: ?>
          <div class="product-grid">
            <?php foreach ($listings as $index => $listing): ?>
              <article class="product-card">
                <div class="product-art product-art-<?= $index % 5 ?>">
                  <a class="product-art-link" href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" aria-label="View <?= $escape($listing['title']) ?>">
                    <img src="<?= $escape($listing['image']) ?>" alt="">
                  </a>
                  <span class="product-art-tag"><?= $escape($listing['condition']) ?></span>
                  <?php if ($listing['imageSource'] !== ''): ?>
                    <a class="product-photo-credit" href="<?= $escape($listing['imageSource']) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($listing['imageCredit']) ?></a>
                  <?php endif; ?>
                </div>
                <div class="product-card-body">
                  <span class="product-category"><?= $escape($listing['categoryLabel']) ?></span>
                  <h3><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= $escape($listing['title']) ?></a></h3>
                  <div class="product-card-bottom"><strong>€<?= number_format($listing['price'], 2, '.', ',') ?></strong><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>">View item <span>↗</span></a></div>
                  <?php if ($listing['status'] === 'Available'): ?>
                    <form class="card-basket-form" method="post" action="index.php?page=store">
                      <input type="hidden" name="action" value="add_basket">
                      <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                      <input type="hidden" name="return_url" value="index.php?page=store<?= $activeCategory !== '' ? '&amp;category=' . rawurlencode($activeCategory) : '' ?><?= $search !== '' ? '&amp;q=' . rawurlencode($search) : '' ?>">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <button type="submit"><i class="fa-solid fa-basket-shopping"></i> Add to basket</button>
                    </form>
                  <?php endif; ?>
                  <div class="product-seller">Listed by <?= $escape($listing['seller']) ?></div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
$title = isset($selectedListing) && $selectedListing
    ? $selectedListing['title'] . ' — Marketplace'
    : 'Marketplace — HB FITNESS';
$currentPage = 'store';
require __DIR__ . '/../layout.php';
