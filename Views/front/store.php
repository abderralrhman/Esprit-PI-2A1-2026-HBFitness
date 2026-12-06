<?php
declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= current_direction() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#111113">
  <title><?= isset($selectedListing) && $selectedListing ? $escape($selectedListing['title']) . ' — ' : '' ?><?= tr('Atelier Market') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="front-office.css">
</head>
<body class="storefront">
  <header class="store-header">
    <a class="store-brand" href="index.php?page=store" aria-label="<?= htmlspecialchars(tr('Atelier Market storefront'), ENT_QUOTES, 'UTF-8') ?>">
      <span class="store-brand-mark">a<span>.</span></span>
      <span>atelier<small><?= tr('sports marketplace') ?></small></span>
    </a>
    <nav class="store-nav" aria-label="<?= htmlspecialchars(tr('Store navigation'), ENT_QUOTES, 'UTF-8') ?>">
      <a class="store-nav-active" href="index.php?page=store"><?= tr('Store') ?></a>
      <a href="#categories"><?= tr('Categories') ?></a>
      <a href="index.php?action=home"><?= tr('Home') ?></a>
    </nav>
    <div style="display:flex;align-items:center;gap:8px;">
      <div class="language-switch" role="group" aria-label="<?= htmlspecialchars(tr('Language'), ENT_QUOTES, 'UTF-8') ?>">
        <a href="<?= $escape(language_switch_url('en')) ?>" lang="en" hreflang="en" class="<?= current_language() === 'en' ? 'active' : '' ?>">EN</a>
        <a href="<?= $escape(language_switch_url('ar')) ?>" lang="ar" hreflang="ar" class="<?= current_language() === 'ar' ? 'active' : '' ?>"><?= tr('Arabic') ?></a>
      </div>
      <a class="store-admin-link" href="index.php?action=register" style="background:#E8405E;border-color:#E8405E;"><?= tr('Sign Up') ?></a>
      <a class="store-admin-link" href="index.php?page=admin" aria-label="<?= htmlspecialchars(tr('Switch to Back Office'), ENT_QUOTES, 'UTF-8') ?>"><?= tr('Back Office') ?> <span>↗</span></a>
    </div>
  </header>

  <main>
    <?php if (!empty($flashMessage)): ?>
      <div class="store-flash store-flash-<?= $escape($flashMessage['type']) ?>" role="status"><?= $escape(tr($flashMessage['text'])) ?></div>
    <?php endif; ?>

    <?php if (isset($selectedListing) && $selectedListing !== null): ?>
      <section class="product-detail">
        <a class="back-link" href="index.php?page=store">← <?= tr('Back to store') ?></a>
        <div class="detail-grid">
          <div class="detail-visual"><span><?= $escape($selectedListing['icon']) ?></span></div>
          <div class="detail-copy">
            <span class="product-category"><?= $escape($selectedListing['categoryLabel']) ?></span>
            <h1><?= $escape($selectedListing['title']) ?></h1>
            <p class="detail-condition"><?= $escape(tr($selectedListing['condition'])) ?> · <?= tr('listed by') ?> <?= $escape($selectedListing['seller']) ?></p>
            <?php if ($selectedListing['description'] !== ''): ?>
              <p class="detail-description"><?= nl2br($escape($selectedListing['description'])) ?></p>
            <?php else: ?>
              <p class="detail-description"><?= tr('A sports item selected by our community. Contact the seller by reserving this item.') ?></p>
            <?php endif; ?>
            <div class="detail-price">€<?= number_format($selectedListing['price'], 2, '.', ',') ?></div>
            <?php if ($selectedListing['status'] === 'Available'): ?>
              <form class="reservation-form" method="post" action="index.php?page=store">
                <input type="hidden" name="action" value="buy">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <label><?= tr('Your name') ?><input name="buyer_name" autocomplete="name" placeholder="<?= $escape(tr('Full name')) ?>"></label>
                <label><?= tr('Your email') ?><input name="buyer_email" type="text" inputmode="email" autocomplete="email" placeholder="<?= $escape(tr('you@example.com')) ?>"></label>
                <button class="store-button" type="submit"><?= tr('Reserve item') ?> <span>→</span></button>
                <small><?= tr('Your reservation creates an order with “To process” status.') ?></small>
              </form>
            <?php else: ?>
              <div class="unavailable-note"><?= tr('This item is no longer available.') ?></div>
            <?php endif; ?>
          </div>
        </div>
      </section>
    <?php else: ?>
      <section class="store-hero">
        <div class="hero-copy">
          <span class="hero-kicker"><?= tr('MOVE · SHARE · REPEAT') ?></span>
          <h1><?= tr('Keep the sport going.') ?><br><span><?= tr('Give gear a new life.') ?></span></h1>
          <p><?= tr('Discover pre-loved sports equipment, selected by a community of enthusiasts.') ?></p>
          <a class="store-button" href="#catalogue"><?= tr('Explore the store') ?> <span>↓</span></a>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="hero-orbit"></div><span class="hero-equipment">🏋️</span><span class="hero-ball">⚽</span><span class="hero-spark">✳</span><span class="hero-caption"><?= tr('GEAR UP BETTER,') ?><br><?= tr('WASTE LESS.') ?></span></div>
      </section>

      <section class="store-content" id="catalogue">
        <div class="section-heading">
          <div><span class="section-kicker"><?= tr('OUR SELECTION') ?></span><h2><?= tr('Ready for your next challenge?') ?></h2><p><?= tr('Quality equipment, ready for a new life.') ?></p></div>
          <span class="product-count"><?= count($listings) ?> <?= count($listings) === 1 ? tr('item') : tr('items') ?></span>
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
            <label for="store-search">⌕</label>
            <input id="store-search" type="search" name="q" value="<?= $escape($search) ?>" placeholder="<?= $escape(tr('Search equipment')) ?>">
            <button type="submit"><?= tr('Search') ?></button>
          </form>
        </div>

        <?php if ($listings === []): ?>
          <div class="store-empty"><span>⌕</span><h3><?= tr('No items found') ?></h3><p><?= tr('Try another search or browse all categories.') ?></p><a href="index.php?page=store"><?= tr('Reset filters') ?></a></div>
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
                  <div class="product-card-bottom"><strong>€<?= number_format($listing['price'], 2, '.', ',') ?></strong><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= tr('View item') ?> <span>↗</span></a></div>
                  <div class="product-seller"><?= tr('Listed by') ?> <?= $escape($listing['seller']) ?></div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

  <footer class="store-footer"><a class="store-brand" href="index.php?page=store"><span class="store-brand-mark">a<span>.</span></span><span>atelier<small><?= tr('sports marketplace') ?></small></span></a><span><?= tr('Give your equipment a second life.') ?> <a href="index.php?page=admin"><?= tr('Marketplace management') ?> ↗</a></span></footer>
</body>
</html>
