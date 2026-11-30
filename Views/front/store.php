<?php
declare(strict_types=1);

/**
 * Views/front/store.php
 * Unified HB FITNESS Marketplace Front Office (reuses Views/layout.php, shared navbar & footer)
 * Expects: $currentUser (?User), $categories (array), $listings (array),
 *          $activeCategory (string), $search (string), $selectedListing (?array),
 *          $flashMessage (mixed), $csrfToken (string)
 */

$escape          = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$currentUser     = $currentUser ?? null;
$isAuthenticated = is_object($currentUser) && method_exists($currentUser, 'getRoleName');
$isAdmin         = $isAuthenticated && $currentUser->getRoleName() === 'admin';
$currentPage     = 'store';

// Normalize PageController's array flash format for Views/layout.php
if (is_array($flashMessage ?? null)) {
    $flashType    = (string) ($flashMessage['type'] ?? 'success');
    $flashMessage = (string) ($flashMessage['text'] ?? '');
}

$title = (isset($selectedListing) && $selectedListing ? $selectedListing['title'] . ' — ' : '')
    . 'Marketplace — HB FITNESS';

ob_start();
?>
<style>
    .hb-mkt-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 0.95rem;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        background: #0D0D10;
        color: var(--hb-silver);
        border: 1px solid var(--hb-border);
        transition: all 0.2s ease;
    }
    .hb-mkt-pill:hover {
        color: #FFFFFF;
        border-color: var(--hb-coral);
    }
    .hb-mkt-pill.active {
        background: linear-gradient(135deg, var(--hb-crimson), var(--hb-coral));
        color: #FFFFFF;
        border-color: transparent;
    }
    .hb-mkt-art {
        position: relative;
        height: 170px;
        border-radius: 12px;
        background: radial-gradient(circle at 75% 25%, rgba(232, 64, 94, 0.22), transparent 60%),
                    linear-gradient(145deg, #121216 0%, #1D1418 100%);
        border: 1px solid rgba(232, 64, 94, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        text-decoration: none;
    }
    .hb-mkt-art-icon {
        font-size: 3.2rem;
        line-height: 1;
        filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.55));
        transition: transform 0.25s ease;
    }
    .hb-card-hover:hover .hb-mkt-art-icon {
        transform: scale(1.12);
    }
    .hb-mkt-detail-visual {
        min-height: 280px;
        border-radius: 14px;
        background: radial-gradient(circle at 70% 25%, rgba(232, 64, 94, 0.28), transparent 60%),
                    linear-gradient(145deg, #101014 0%, #201218 100%);
        border: 1px solid rgba(232, 64, 94, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 5rem;
    }
    .hb-mkt-price {
        font-family: 'Oswald', sans-serif;
        font-size: 1.55rem;
        font-weight: 700;
        color: #FFFFFF;
        letter-spacing: 0.02em;
    }
</style>

<?php if (isset($selectedListing) && $selectedListing !== null): ?>
    <!-- PRODUCT DETAIL VIEW -->
    <section class="py-5">
        <div class="container">
            <div class="mb-4">
                <a href="index.php?page=store" class="btn btn-hb-dark btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Marketplace
                </a>
            </div>

            <div class="hb-card p-4 p-lg-5">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-5">
                        <div class="hb-mkt-detail-visual position-relative">
                            <span><?= $escape($selectedListing['icon']) ?></span>
                            <span class="hb-badge hb-badge-coach position-absolute top-0 start-0 m-3">
                                <?= $escape($selectedListing['condition']) ?>
                            </span>
                            <span class="hb-badge <?= $selectedListing['status'] === 'Available' ? 'hb-badge-active' : 'hb-badge-suspended' ?> position-absolute top-0 end-0 m-3">
                                <?= $escape($selectedListing['status']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="eyebrow mb-2"><?= $escape($selectedListing['categoryLabel']) ?></div>
                        <h1 class="display-6 text-uppercase mb-2"><?= $escape($selectedListing['title']) ?></h1>
                        <p class="text-silver small mb-3">
                            <i class="fa-solid fa-user me-1 text-coral"></i>
                            Listed by <strong class="text-white"><?= $escape($selectedListing['seller']) ?></strong>
                            &middot; Condition: <strong class="text-white"><?= $escape($selectedListing['condition']) ?></strong>
                        </p>

                        <p class="text-silver mb-4">
                            <?php if ($selectedListing['description'] !== ''): ?>
                                <?= nl2br($escape($selectedListing['description'])) ?>
                            <?php else: ?>
                                Pre-loved sports equipment selected by the HB FITNESS community. Reserve this item to connect with the seller and give quality gear a second life.
                            <?php endif; ?>
                        </p>

                        <div class="d-flex align-items-center gap-3 mb-4 pb-3" style="border-bottom:1px solid var(--hb-border);">
                            <div class="hb-mkt-price" style="font-size:2.1rem;color:var(--hb-coral);">
                                €<?= number_format($selectedListing['price'], 2, '.', ',') ?>
                            </div>
                            <span class="hb-badge <?= $selectedListing['status'] === 'Available' ? 'hb-badge-active' : 'hb-badge-suspended' ?>">
                                <?= $escape($selectedListing['status']) ?>
                            </span>
                        </div>

                        <?php if ($selectedListing['status'] === 'Available'): ?>
                            <?php if ($isAuthenticated): ?>
                                <form method="POST" action="index.php?page=store" class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                                    <input type="hidden" name="action" value="buy">
                                    <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                                    <div class="eyebrow mb-2">Reserve as Authenticated Member</div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="hb-label">Your Name</label>
                                            <input type="text" class="form-control hb-input" value="<?= $escape($currentUser->getFullName()) ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="hb-label">Your Email</label>
                                            <input type="email" class="form-control hb-input" value="<?= $escape($currentUser->getEmail()) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <small class="text-silver">
                                            <i class="fa-solid fa-circle-info me-1 text-coral"></i>
                                            Creates an order with <strong>To process</strong> status.
                                        </small>
                                        <button type="submit" class="btn btn-hb-primary">
                                            <i class="fa-solid fa-bag-shopping me-1"></i> Reserve Item
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="p-4 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                                    <h3 class="h5 text-uppercase mb-2">Sign in to reserve this item</h3>
                                    <p class="text-silver small mb-3">
                                        Log in to your HB FITNESS account so your reservation is securely linked to your profile.
                                    </p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="index.php?action=login" class="btn btn-hb-primary">
                                            <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                                        </a>
                                        <a href="index.php?action=register" class="btn btn-hb-outline">
                                            <i class="fa-solid fa-user-plus me-1"></i> Register
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="hb-alert hb-alert-error mb-0">
                                <i class="fa-solid fa-circle-xmark mt-1"></i>
                                <div>This item is no longer available for reservation.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php else: ?>
    <!-- MARKETPLACE HERO -->
    <section class="fo-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 reveal">
                    <span class="hb-badge hb-badge-admin mb-3">
                        <i class="fa-solid fa-recycle"></i> HB FITNESS MARKETPLACE &middot; TRAIN SMART. REUSE MORE.
                    </span>
                    <h1 class="fo-hero-title mb-3">
                        KEEP THE SPORT GOING.<br>
                        <span class="gradient-text">GIVE GEAR A NEW LIFE.</span>
                    </h1>
                    <p class="lead text-silver mb-4" style="max-width:560px;">
                        Discover quality pre-loved fitness equipment curated by the HB FITNESS community. Save money, reduce waste, and gear up sustainably.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#catalogue" class="btn btn-hb-primary btn-lg">
                            <i class="fa-solid fa-shop me-2"></i>Explore the Store
                        </a>
                        <a href="index.php?action=blog" class="btn btn-hb-outline btn-lg">
                            <i class="fa-solid fa-newspaper me-2"></i>Community Blog
                        </a>
                        <?php if ($isAdmin): ?>
                            <a href="index.php?action=market_admin" class="btn btn-hb-dark btn-lg">
                                <i class="fa-solid fa-sliders me-2 text-coral"></i>Market Admin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-5 reveal">
                    <div class="fo-hero-visual">
                        <div class="pulse-ring r1"></div>
                        <div class="pulse-ring r2"></div>
                        <div class="pulse-ring r3"></div>

                        <div class="hero-center-logo">
                            <img src="Views/assets/images/hb-fitness-logo.svg" alt="HB FITNESS Marketplace">
                        </div>

                        <div class="floating-chip" style="top:28px;left:20px;">
                            <i class="fa-solid fa-dumbbell"></i> <?= count($listings) ?> available item<?= count($listings) === 1 ? '' : 's' ?>
                        </div>
                        <div class="floating-chip" style="bottom:48px;right:20px;animation-delay:1s;">
                            <i class="fa-solid fa-tags"></i> <?= count($categories) ?> gear categories
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CATALOGUE, CATEGORIES & SEARCH -->
    <section class="py-5" id="catalogue">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <div class="eyebrow mb-1">HB FITNESS Used-Gear Catalogue</div>
                    <h2 class="display-6 text-uppercase mb-1">Ready for Your Next Challenge?</h2>
                    <p class="text-silver mb-0">Quality second-hand equipment, inspected and ready for a new life.</p>
                </div>
                <span class="hb-badge hb-badge-coach">
                    <i class="fa-solid fa-box-open"></i> <?= count($listings) ?> item<?= count($listings) === 1 ? '' : 's' ?>
                </span>
            </div>

            <!-- Category Pills + Search Bar -->
            <div class="hb-card mb-4" id="categories">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-8">
                        <nav class="d-flex flex-wrap gap-2" aria-label="Filter by category">
                            <a class="hb-mkt-pill <?= $activeCategory === '' ? 'active' : '' ?>" href="index.php?page=store">
                                <i class="fa-solid fa-border-all"></i> All Items
                            </a>
                            <?php foreach ($categories as $category): ?>
                                <a class="hb-mkt-pill <?= $activeCategory === $category['name'] ? 'active' : '' ?>"
                                   href="index.php?page=store&amp;category=<?= rawurlencode($category['name']) ?>">
                                    <span><?= $escape($category['icon']) ?></span>
                                    <span><?= $escape($category['label']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                    <div class="col-lg-4">
                        <form action="index.php" method="GET" class="d-flex gap-2">
                            <input type="hidden" name="page" value="store">
                            <?php if ($activeCategory !== ''): ?>
                                <input type="hidden" name="category" value="<?= $escape($activeCategory) ?>">
                            <?php endif; ?>
                            <input type="search" name="q" class="form-control hb-input"
                                   value="<?= $escape($search) ?>" placeholder="Search equipment...">
                            <button type="submit" class="btn btn-hb-primary px-3">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Product Grid -->
            <?php if ($listings === []): ?>
                <div class="hb-card text-center py-5">
                    <div class="mb-3" style="font-size:2.5rem;color:var(--hb-coral);">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <h3 class="h4 text-uppercase mb-2">No Equipment Found</h3>
                    <p class="text-silver mb-4">Try another keyword or reset your category filter.</p>
                    <a href="index.php?page=store" class="btn btn-hb-primary">
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset Filters
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($listings as $listing): ?>
                        <div class="col-md-6 col-lg-4">
                            <article class="hb-card hb-card-hover h-100 d-flex flex-column">
                                <a class="hb-mkt-art mb-3" href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"
                                   aria-label="View <?= $escape($listing['title']) ?>">
                                    <span class="hb-mkt-art-icon"><?= $escape($listing['icon']) ?></span>
                                    <span class="hb-badge hb-badge-coach position-absolute top-0 start-0 m-2">
                                        <?= $escape($listing['condition']) ?>
                                    </span>
                                    <span class="hb-badge hb-badge-active position-absolute top-0 end-0 m-2">
                                        <?= $escape($listing['status']) ?>
                                    </span>
                                </a>

                                <div class="eyebrow mb-1"><?= $escape($listing['categoryLabel']) ?></div>
                                <h3 class="h5 mb-2">
                                    <a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" class="text-white text-decoration-none">
                                        <?= $escape($listing['title']) ?>
                                    </a>
                                </h3>
                                <p class="small text-silver mb-3">
                                    <i class="fa-solid fa-user me-1 text-coral"></i>
                                    Listed by <?= $escape($listing['seller']) ?>
                                </p>

                                <div class="mt-auto pt-3 d-flex align-items-center justify-content-between" style="border-top:1px solid var(--hb-border);">
                                    <span class="hb-mkt-price">€<?= number_format($listing['price'], 2, '.', ',') ?></span>
                                    <a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" class="btn btn-hb-primary btn-sm">
                                        View Item <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
