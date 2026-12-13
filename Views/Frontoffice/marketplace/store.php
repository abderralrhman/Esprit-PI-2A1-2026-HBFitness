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
      <div class="store-flash store-flash-<?= $escape($storeFlashMessage['type']) ?>" role="status"><?= $escape(tr($storeFlashMessage['text'])) ?></div>
    <?php endif; ?>

    <?php if (isset($selectedListing) && $selectedListing !== null): ?>
      <section class="product-detail">
        <a class="back-link" href="index.php?page=store">â† <?= tr('Back to store') ?></a>
        <div class="detail-grid">
          <div class="detail-visual"><span><?= $escape($selectedListing['icon']) ?></span></div>
          <div class="detail-copy">
            <span class="product-category"><?= $escape(tr($selectedListing['categoryLabel'])) ?></span>
            <h1><?= $escape($selectedListing['title']) ?></h1>
            <p class="detail-condition"><?= $escape(tr($selectedListing['condition'])) ?> Â· <?= tr('listed by') ?> <?= $escape($selectedListing['seller']) ?></p>
            <?php if ($selectedListing['description'] !== ''): ?>
              <p class="detail-description"><?= nl2br($escape($selectedListing['description'])) ?></p>
            <?php else: ?>
              <p class="detail-description"><?= tr('A sports item selected by our community. Contact the seller by reserving this item.') ?></p>
            <?php endif; ?>
            <div class="detail-price">â‚¬<?= number_format($selectedListing['price'], 2, '.', ',') ?></div>
            <?php if ($selectedListing['status'] === 'Available'): ?>
              <form class="reservation-form checkout-form" method="post" action="index.php?page=store" data-validate-form="market_checkout" novalidate>
                <input type="hidden" name="action" value="buy">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <label><?= tr('Your name') ?><input name="buyer_name" autocomplete="name" placeholder="<?= $escape(tr('Full name')) ?>"></label>
                <label><?= tr('Your email') ?><input name="buyer_email" type="text" inputmode="email" autocomplete="email" placeholder="<?= $escape(tr('you@example.com')) ?>"></label>
                <button class="store-button" type="submit"><?= tr('Reserve item') ?> <span>â†’</span></button>
                <small><?= tr('Your reservation creates an order with â€œTo processâ€ status.') ?></small>
              </form>
            <?php else: ?>
              <div class="unavailable-note"><?= tr('This item is no longer available.') ?></div>
            <?php endif; ?>
          </div>
        </div>

        <section class="review-panel" id="reviews" aria-labelledby="review-heading">
          <div class="review-panel-heading">
            <div>
              <span class="section-kicker"><?= tr('COMMUNITY FEEDBACK') ?></span>
              <h2 id="review-heading"><?= tr('Customer reviews') ?></h2>
            </div>
            <div class="review-summary">
              <?php if ($reviewCount > 0): ?>
                <strong><?= number_format($averageRating, 1) ?></strong>
                <span class="review-stars" aria-label="<?= (int) round($averageRating) ?> <?= $escape(tr('out of 5 stars')) ?>"><?= str_repeat('â˜…', (int) round($averageRating)) . str_repeat('â˜†', 5 - (int) round($averageRating)) ?></span>
              <?php endif; ?>
              <span><?= $reviewCount ?> <?= tr($reviewCount === 1 ? 'review' : 'reviews') ?></span>
            </div>
          </div>

          <?php if ($currentUser instanceof User): ?>
            <form class="review-form" method="post" action="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>#reviews" data-validate-form="market_review" novalidate>
              <input type="hidden" name="action" value="review">
              <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
              <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
              <p><?= $currentUserReview !== null ? tr('Update your review for this item.') : tr('Tried this item? Share your experience.') ?></p>
              <label for="review-rating"><?= tr('Your rating') ?></label>
              <select id="review-rating" name="rating" required>
                <option value=""><?= tr('Choose a rating') ?></option>
                <?php for ($ratingOption = 1; $ratingOption <= 5; $ratingOption++): ?>
                  <option value="<?= $ratingOption ?>" <?= $currentUserReview !== null && $currentUserReview['rating'] === $ratingOption ? 'selected' : '' ?>><?= $ratingOption ?> <?= tr($ratingOption === 1 ? 'star' : 'stars') ?></option>
                <?php endfor; ?>
              </select>
              <label for="review-comment"><?= tr('Your review') ?></label>
              <textarea id="review-comment" name="comment" rows="4" minlength="3" maxlength="1000" required><?= $escape($currentUserReview['comment'] ?? '') ?></textarea>
              <button class="store-button" type="submit"><?= $currentUserReview !== null ? tr('Update review') : tr('Submit review') ?> <span>â†’</span></button>
            </form>
          <?php else: ?>
            <p class="review-sign-in"><?= tr('Sign in to share your review.') ?> <a href="index.php?action=login"><?= tr('Log in') ?></a></p>
          <?php endif; ?>

          <?php if ($reviews === []): ?>
            <p class="review-empty"><?= tr('No reviews yet. Be the first to share your experience.') ?></p>
          <?php else: ?>
            <ol class="review-list">
              <?php foreach ($reviews as $review): ?>
                <li class="review-item">
                  <div class="review-item-heading">
                    <div>
                      <strong><?= $escape($review['reviewer']) ?></strong>
                      <time datetime="<?= $escape($review['createdAt']) ?>"><?= $escape(date('M j, Y', strtotime($review['createdAt']))) ?></time>
                    </div>
                    <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> <?= $escape(tr('out of 5 stars')) ?>"><?= str_repeat('â˜…', $review['rating']) . str_repeat('â˜†', 5 - $review['rating']) ?></span>
                  </div>
                  <p><?= nl2br($escape($review['comment'])) ?></p>
                  <?php if ($currentUser instanceof User && (int) $review['userId'] === $currentUser->getId()): ?>
                    <form method="post" action="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>#reviews" class="mt-2" data-confirm="Delete your review?">
                      <input type="hidden" name="action" value="delete_review">
                      <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                      <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><?= tr('Delete review') ?></button>
                    </form>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </section>
      </section>
    <?php else: ?>
      <section class="store-hero">
        <div class="hero-copy">
          <span class="hero-kicker"><?= tr('HB FITNESS') ?> · <?= tr('Train smart. Reuse more.') ?></span>
          <h1><?= tr('Keep the sport going.') ?><br><span><?= tr('Give gear a new life.') ?></span></h1>
          <p><?= tr('Discover pre-loved sports equipment, selected by a community of enthusiasts.') ?></p>
          <a class="store-button" href="#catalogue"><?= tr('Explore the store') ?> <span>↓</span></a>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="hero-orbit"></div><span class="hero-equipment">ðŸ‹ï¸</span><span class="hero-ball">âš½</span><span class="hero-spark">âœ³</span><span class="hero-caption"><?= tr('GEAR UP BETTER,') ?><br><?= tr('WASTE LESS.') ?></span></div>
      </section>

      <section class="store-content" id="catalogue">
        <div class="section-heading">
          <div><span class="section-kicker"><?= tr('OUR SELECTION') ?></span><h2><?= tr('Ready for your next challenge?') ?></h2><p><?= tr('Quality equipment, ready for a new life.') ?></p></div>
          <div class="section-heading-meta">
            <span class="product-count"><?= count($listings) ?> <?= count($listings) === 1 ? tr('item') : tr('items') ?></span>
            <a class="store-management-link" href="index.php?page=admin"><?= tr('Marketplace management') ?> <span>â†—</span></a>
          </div>
        </div>

        <div class="catalogue-tools" id="categories">
          <nav class="category-pills" aria-label="<?= htmlspecialchars(tr('Filter by category'), ENT_QUOTES, 'UTF-8') ?>">
            <a class="<?= $activeCategory === '' ? 'selected' : '' ?>" href="index.php?page=store"><?= tr('All items') ?></a>
            <?php foreach ($categories as $category): ?>
              <a class="<?= $activeCategory === $category['name'] ? 'selected' : '' ?>" href="index.php?page=store&amp;category=<?= rawurlencode($category['name']) ?>"><?= $escape($category['icon']) ?> <?= $escape(tr($category['label'])) ?></a>
            <?php endforeach; ?>
          </nav>
          <form class="store-search" action="index.php" method="get">
            <input type="hidden" name="page" value="store">
            <?php if ($activeCategory !== ''): ?><input type="hidden" name="category" value="<?= $escape($activeCategory) ?>"><?php endif; ?>
            <label for="store-search">âŒ•</label>
            <input id="store-search" type="search" name="q" value="<?= $escape($search) ?>" placeholder="<?= $escape(tr('Search equipment')) ?>">
            <button type="submit"><?= tr('Search') ?></button>
          </form>
        </div>

        <?php if ($listings === []): ?>
          <div class="store-empty"><span>âŒ•</span><h3><?= tr('No items found') ?></h3><p><?= tr('Try another search or browse all categories.') ?></p><a href="index.php?page=store"><?= tr('Reset filters') ?></a></div>
        <?php else: ?>
          <div class="product-grid">
            <?php foreach ($listings as $index => $listing): ?>
              <article class="product-card">
                <a class="product-art product-art-<?= $index % 5 ?>" href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" aria-label="<?= htmlspecialchars(tr('View'), ENT_QUOTES, 'UTF-8') ?> <?= $escape($listing['title']) ?>">
                  <span class="product-art-icon"><?= $escape($listing['icon']) ?></span><span class="product-art-tag"><?= $escape(tr($listing['condition'])) ?></span>
                </a>
                <div class="product-card-body">
                  <span class="product-category"><?= $escape(tr($listing['categoryLabel'])) ?></span>
                  <h3><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= $escape($listing['title']) ?></a></h3>
                  <div class="product-card-bottom"><strong>â‚¬<?= number_format($listing['price'], 2, '.', ',') ?></strong><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= tr('View item') ?> <span>â†—</span></a></div>
                  <div class="product-seller"><?= tr('Listed by') ?> <?= $escape($listing['seller']) ?></div>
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
    ? $selectedListing['title'] . ' — ' . tr('Marketplace')
    : tr('Marketplace') . ' — ' . tr('HB FITNESS');
$currentPage = 'store';
require __DIR__ . '/../../layout.php';
