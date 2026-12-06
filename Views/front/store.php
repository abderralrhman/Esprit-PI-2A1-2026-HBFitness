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

    <?php if (isset($selectedListing) && $selectedListing !== null): ?>
      <section class="product-detail">
        <a class="back-link" href="index.php?page=store">← Back to store</a>
        <div class="detail-grid">
          <div class="detail-visual"><span><?= $escape($selectedListing['icon']) ?></span></div>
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
              <form class="reservation-form" method="post" action="index.php?page=store">
                <input type="hidden" name="action" value="buy">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <label>Your name<input name="buyer_name" autocomplete="name" placeholder="Full name"></label>
                <label>Your email<input name="buyer_email" type="text" inputmode="email" autocomplete="email" placeholder="you@example.com"></label>
                <button class="store-button" type="submit">Reserve item <span>→</span></button>
                <small>Your reservation creates an order with “To process” status.</small>
              </form>
            <?php else: ?>
              <div class="unavailable-note">This item is no longer available.</div>
            <?php endif; ?>
          </div>
        </div>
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
                <a class="product-art product-art-<?= $index % 5 ?>" href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" aria-label="View <?= $escape($listing['title']) ?>">
                  <span class="product-art-icon"><?= $escape($listing['icon']) ?></span><span class="product-art-tag"><?= $escape($listing['condition']) ?></span>
                </a>
                <div class="product-card-body">
                  <span class="product-category"><?= $escape($listing['categoryLabel']) ?></span>
                  <h3><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= $escape($listing['title']) ?></a></h3>
                  <div class="product-card-bottom"><strong>€<?= number_format($listing['price'], 2, '.', ',') ?></strong><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>">View item <span>↗</span></a></div>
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
