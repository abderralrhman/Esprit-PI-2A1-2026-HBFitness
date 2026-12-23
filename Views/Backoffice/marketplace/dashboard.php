<?php
/**
 * Views/Backoffice/marketplace/dashboard.php
 * Marketplace Management Backoffice View (Unified HB FITNESS Layout)
 * Expects: $currentUser (User), $csrfToken (string), $schemaState (string)
 */
declare(strict_types=1);

$csrfToken   = $csrfToken ?? (function_exists('hb_csrf_token') ? hb_csrf_token() : '');
$currentPage = 'market_admin';
$pageHeading = 'Marketplace Management';
$title       = 'Marketplace Admin — HB FITNESS';

ob_start();
?>
<link rel="stylesheet" href="Views/assets/css/market_admin.css?v=3">

<div class="market-admin-container" data-csrf="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>" data-schema-state="<?= htmlspecialchars((string)($schemaState ?? 'legacy'), ENT_QUOTES, 'UTF-8') ?>">
    <?php if (($schemaState ?? 'legacy') === 'partial'): ?>
        <div class="alert alert-danger py-2 px-3 mb-3 small" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <?= tr('Marketplace schema migration 0004 is partially applied. Complete migration or restore from backup before modifying stock or images.') ?>
        </div>
    <?php elseif (($schemaState ?? 'legacy') === 'legacy'): ?>
        <div class="alert alert-warning py-2 px-3 mb-3 small" role="status">
            <i class="fa-solid fa-circle-info me-1"></i>
            <?= tr('Running in legacy Marketplace schema mode. Multi-image gallery and quantity stock management activate after migration 2026_12_23_0004.') ?>
        </div>
    <?php endif; ?>
    <!-- Sub-navigation & Actions Toolbar -->
    <div class="market-nav-bar">
        <div class="market-tabs main-nav" role="tablist">
            <button type="button" class="nav-link active" data-view="dashboard">
                <i class="fa-solid fa-chart-pie me-1"></i> <?= tr('Overview') ?>
            </button>
            <button type="button" class="nav-link" data-view="listings">
                <i class="fa-solid fa-boxes-stacked me-1"></i> <?= tr('Listings') ?>
                <span class="nav-count" id="listing-nav-count">0</span>
            </button>
            <button type="button" class="nav-link" data-view="orders">
                <i class="fa-solid fa-cart-shopping me-1"></i> <?= tr('Orders') ?>
                <span class="nav-count" id="order-nav-count">0</span>
            </button>
            <button type="button" class="nav-link" data-view="categories">
                <i class="fa-solid fa-tags me-1"></i> <?= tr('Categories') ?>
            </button>
            <button type="button" class="nav-link" data-view="reviews">
                <i class="fa-solid fa-star me-1"></i> <?= tr('Reviews') ?>
                <span class="nav-count" id="review-nav-count">0</span>
            </button>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="index.php?action=store" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-store me-1"></i> <?= tr('View Storefront') ?>
            </a>
            <button type="button" class="btn btn-hb-primary btn-sm" id="add-listing-button">
                <i class="fa-solid fa-plus me-1"></i> <?= tr('New Listing') ?>
            </button>
        </div>
    </div>

    <!-- Hidden compatibility elements for app.js -->
    <div id="sidebar" class="d-none"></div>
    <div id="current-date" class="d-none"></div>
    <div id="page-title" class="d-none"></div>
    <div id="page-subtitle" class="d-none"></div>
    <div id="breadcrumb-current" class="d-none"></div>

    <!-- ================================================================= -->
    <!-- 1. OVERVIEW DASHBOARD VIEW -->
    <!-- ================================================================= -->
    <section id="dashboard-view" class="view-panel">
        <!-- KPI Stat Cards -->
        <div class="market-stats-grid">
            <!-- stat-card classes required by app.js renderStats() -->
            <article class="market-stat-card stat-card">
                <div class="market-stat-top">
                    <span><?= tr('Revenue') ?></span>
                    <div class="market-stat-icon"><i class="fa-solid fa-euro-sign"></i></div>
                </div>
                <div class="market-stat-value stat-value" id="revenue-stat">€0.00</div>
                <div class="market-stat-foot stat-foot">
                    <span class="trend"><?= tr('0 completed') ?></span> <span><?= tr('completed orders') ?></span>
                </div>
            </article>

            <article class="market-stat-card stat-card">
                <div class="market-stat-top">
                    <span><?= tr('Orders Received') ?></span>
                    <div class="market-stat-icon"><i class="fa-solid fa-cart-arrow-down"></i></div>
                </div>
                <div class="market-stat-value stat-value" id="orders-stat">0</div>
                <div class="market-stat-foot stat-foot">
                    <span class="trend"><?= tr('0 orders') ?></span> <span><?= tr('in total') ?></span>
                </div>
            </article>

            <article class="market-stat-card stat-card">
                <div class="market-stat-top">
                    <span><?= tr('Active Listings') ?></span>
                    <div class="market-stat-icon"><i class="fa-solid fa-boxes-packing"></i></div>
                </div>
                <div class="market-stat-value stat-value" id="active-stat">0</div>
                <div class="market-stat-foot stat-foot">
                    <span class="trend"><?= tr('0 live') ?></span> <span><?= tr('available to buy') ?></span>
                </div>
            </article>

            <article class="market-stat-card stat-card">
                <div class="market-stat-top">
                    <span><?= tr('To Process') ?></span>
                    <div class="market-stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                </div>
                <div class="market-stat-value stat-value" id="pending-stat">0</div>
                <div class="market-stat-foot stat-foot">
                    <span class="trend hb-accent-amber-bold"><?= tr('Needs attention') ?></span> <span><?= tr('orders to process') ?></span>
                </div>
            </article>
        </div>

        <!-- Sales Chart & Categories Progress -->
        <div class="market-grid">
            <article class="market-panel">
                <div class="market-panel-heading">
                    <div>
                        <h2><i class="fa-solid fa-chart-line text-coral me-2"></i><?= tr('Sales Performance') ?></h2>
                        <p><?= tr('Track your marketplace revenue over time') ?></p>
                    </div>
                </div>
                <div class="chart-summary">
                    <strong>€0.00</strong>
                    <span class="trend"><?= tr('0 orders') ?></span>
                    <small><?= tr('over the last 7 days') ?></small>
                </div>
                <div class="chart" role="img" aria-label="<?= htmlspecialchars(tr('Sales chart for the last seven days'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="chart-y-labels">
                        <span>1 000 €</span><span>750 €</span><span>500 €</span><span>250 €</span><span>0 €</span>
                    </div>
                    <div class="chart-content">
                        <div class="chart-gridlines"><i></i><i></i><i></i><i></i><i></i></div>
                        <div class="bars">
                            <div class="bar-item"><div class="bar hb-mkt-bar-38"></div><span><?= tr('Mon') ?></span></div>
                            <div class="bar-item"><div class="bar hb-mkt-bar-57"></div><span><?= tr('Tue') ?></span></div>
                            <div class="bar-item"><div class="bar hb-mkt-bar-46"></div><span><?= tr('Wed') ?></span></div>
                            <div class="bar-item"><div class="bar hb-mkt-bar-77"></div><span><?= tr('Thu') ?></span></div>
                            <div class="bar-item"><div class="bar hb-mkt-bar-61"></div><span><?= tr('Fri') ?></span></div>
                            <div class="bar-item"><div class="bar hb-mkt-bar-90"></div><span><?= tr('Sat') ?></span></div>
                            <div class="bar-item"><div class="bar bar-today hb-mkt-bar-68"></div><span><?= tr('Sun') ?></span></div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="market-panel">
                <div class="market-panel-heading">
                    <div>
                        <h2><i class="fa-solid fa-tags text-coral me-2"></i><?= tr('Categories') ?></h2>
                        <p><?= tr('Listing distribution by category') ?></p>
                    </div>
                    <button type="button" class="text-link" data-view="categories">
                        <?= tr('View all') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                    </button>
                </div>
                <div class="category-list" id="dashboard-categories"></div>
            </article>
        </div>

        <!-- Recent Listings Table -->
        <div class="market-table-panel">
            <div class="market-panel-heading">
                <div>
                    <h2><i class="fa-solid fa-clock me-2 text-coral"></i><?= tr('Recent Listings') ?></h2>
                    <p><?= tr('The latest fitness equipment published on your marketplace') ?></p>
                </div>
                <button type="button" class="btn btn-hb-outline btn-sm" data-view="listings">
                    <?= tr('All Listings') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </div>
            <div class="table-wrap">
                <table class="market-table">
                    <thead>
                        <tr>
                            <th><?= tr('Listing') ?></th>
                            <th><?= tr('Seller') ?></th>
                            <th><?= tr('Category') ?></th>
                            <th><?= tr('Price') ?></th>
                            <th><?= tr('Status') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="recent-listings"></tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 2. ALL LISTINGS VIEW -->
    <!-- ================================================================= -->
    <section id="listings-view" class="view-panel hidden">
        <div class="market-table-panel">
            <div class="toolbar">
                <div class="filter-tabs" id="listing-filters">
                    <button class="filter-tab active" data-filter="All"><?= tr('All') ?> <span id="all-count">0</span></button>
                    <button class="filter-tab" data-filter="Available"><?= tr('Available') ?></button>
                    <button class="filter-tab" data-filter="Pending"><?= tr('Pending') ?></button>
                    <button class="filter-tab" data-filter="Sold"><?= tr('Sold') ?></button>
                    <button class="filter-tab" data-filter="Unavailable"><?= tr('Unavailable') ?></button>
                </div>
                <div class="listing-search-actions">
                    <label class="listing-search">
                        <i class="fa-solid fa-magnifying-glass text-secondary"></i>
                        <input id="listing-search" type="search" placeholder="<?= htmlspecialchars(tr('Search listings...'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(tr('Search listings'), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" id="listing-search-clear" aria-label="<?= htmlspecialchars(tr('Clear search'), ENT_QUOTES, 'UTF-8') ?>">×</button>
                    </label>
                    <span class="text-silver small" id="listing-search-count"><?= tr('0 results') ?></span>
                    <label class="listing-sort">
                        <span><?= tr('Sort:') ?></span>
                        <select id="listing-sort" aria-label="<?= htmlspecialchars(tr('Sort listings'), ENT_QUOTES, 'UTF-8') ?>">
                            <option value="newest"><?= tr('Newest') ?></option>
                            <option value="oldest"><?= tr('Oldest') ?></option>
                            <option value="price-desc"><?= tr('Price: high to low') ?></option>
                            <option value="price-asc"><?= tr('Price: low to high') ?></option>
                            <option value="title-asc"><?= tr('Title: A to Z') ?></option>
                            <option value="title-desc"><?= tr('Title: Z to A') ?></option>
                            <option value="seller-asc"><?= tr('Seller: A to Z') ?></option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="table-wrap">
                <table class="market-table">
                    <thead>
                        <tr>
                            <th><?= tr('Listing') ?></th>
                            <th><?= tr('Seller') ?></th>
                            <th><?= tr('Category') ?></th>
                            <th><?= tr('Price') ?></th>
                            <th><?= tr('Status') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="all-listings"></tbody>
                </table>
                <div class="empty-state hidden" id="listing-empty">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 text-secondary"></i>
                    <strong><?= tr('No listings found') ?></strong>
                    <p><?= tr('Update your search filters or publish a new listing.') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 3. ORDERS VIEW -->
    <!-- ================================================================= -->
    <section id="orders-view" class="view-panel hidden">
        <div class="market-table-panel">
            <div class="toolbar">
                <div class="filter-tabs" id="order-filters">
                    <button class="filter-tab active" data-filter="All"><?= tr('All') ?> <span id="all-orders-count">0</span></button>
                    <button class="filter-tab" data-filter="To process"><?= tr('To process') ?></button>
                    <button class="filter-tab" data-filter="Shipped"><?= tr('Shipped') ?></button>
                    <button class="filter-tab" data-filter="Completed"><?= tr('Completed') ?></button>
                    <button class="filter-tab" data-filter="Cancelled"><?= tr('Cancelled') ?></button>
                </div>
                <div class="order-search-actions">
                    <label class="order-search">
                        <i class="fa-solid fa-magnifying-glass text-secondary"></i>
                        <input id="order-search" type="search" placeholder="<?= htmlspecialchars(tr('Search orders...'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(tr('Search orders'), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" id="order-search-clear" aria-label="<?= htmlspecialchars(tr('Clear search'), ENT_QUOTES, 'UTF-8') ?>">×</button>
                    </label>
                    <span class="text-silver small" id="order-search-count"><?= tr('0 results') ?></span>
                    <label class="order-sort">
                        <span><?= tr('Sort:') ?></span>
                        <select id="order-sort" aria-label="<?= htmlspecialchars(tr('Sort orders'), ENT_QUOTES, 'UTF-8') ?>">
                            <option value="newest"><?= tr('Newest') ?></option>
                            <option value="oldest"><?= tr('Oldest') ?></option>
                            <option value="amount-desc"><?= tr('Amount: high to low') ?></option>
                            <option value="amount-asc"><?= tr('Amount: low to high') ?></option>
                            <option value="buyer-asc"><?= tr('Buyer: A to Z') ?></option>
                            <option value="buyer-desc"><?= tr('Buyer: Z to A') ?></option>
                        </select>
                    </label>
                    <button type="button" class="btn btn-hb-outline btn-sm" id="export-orders">
                        <i class="fa-solid fa-download me-1"></i> <?= tr('Export CSV') ?>
                    </button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="market-table">
                    <thead>
                        <tr>
                            <th><?= tr('Order') ?></th>
                            <th><?= tr('Item') ?></th>
                            <th><?= tr('Buyer') ?></th>
                            <th><?= tr('Date') ?></th>
                            <th><?= tr('Amount') ?></th>
                            <th><?= tr('Status') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="all-orders"></tbody>
                </table>
                <div class="empty-state hidden" id="order-empty">
                    <i class="fa-solid fa-box-open fa-2x mb-2 text-secondary"></i>
                    <strong><?= tr('No orders found') ?></strong>
                    <p><?= tr('Matching customer reservations will appear here.') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 4. CATEGORIES VIEW -->
    <!-- ================================================================= -->
    <section id="categories-view" class="view-panel hidden">
        <div class="market-table-panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h2 class="h5 text-uppercase mb-1"><i class="fa-solid fa-tags text-coral me-2"></i><?= tr('Catalog Categories') ?></h2>
                    <p class="text-secondary small mb-0"><?= tr('Organize listings and help customers find the right equipment.') ?></p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="category-search">
                        <i class="fa-solid fa-magnifying-glass text-secondary"></i>
                        <input id="category-search" type="search" placeholder="<?= htmlspecialchars(tr('Search categories...'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(tr('Search categories'), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" id="category-search-clear" aria-label="<?= htmlspecialchars(tr('Clear search'), ENT_QUOTES, 'UTF-8') ?>">×</button>
                    </label>
                    <span class="text-silver small" id="category-total"><?= tr('0 categories') ?></span>
                    <label class="category-sort">
                        <span><?= tr('Sort:') ?></span>
                        <select id="category-sort" aria-label="<?= htmlspecialchars(tr('Sort categories'), ENT_QUOTES, 'UTF-8') ?>">
                            <option value="name-asc"><?= tr('Name: A to Z') ?></option>
                            <option value="name-desc"><?= tr('Name: Z to A') ?></option>
                            <option value="count-desc"><?= tr('Listings: high to low') ?></option>
                            <option value="count-asc"><?= tr('Listings: low to high') ?></option>
                        </select>
                    </label>
                    <button type="button" class="btn btn-hb-primary btn-sm" id="add-category-button">
                        <i class="fa-solid fa-plus me-1"></i> <?= tr('Add Category') ?>
                    </button>
                </div>
            </div>
            <div class="category-cards" id="category-cards"></div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 5. REVIEWS MODERATION VIEW -->
    <!-- ================================================================= -->
    <section id="reviews-view" class="view-panel hidden">
        <div class="market-table-panel">
            <div class="market-panel-heading">
                <div>
                    <h2><i class="fa-solid fa-star text-coral me-2"></i><?= tr('Customer Reviews') ?></h2>
                    <p><?= tr('Moderate product reviews submitted by marketplace members') ?></p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="market-table">
                    <thead>
                        <tr>
                            <th><?= tr('Listing') ?></th>
                            <th><?= tr('Reviewer') ?></th>
                            <th><?= tr('Rating') ?></th>
                            <th><?= tr('Comment') ?></th>
                            <th><?= tr('Date') ?></th>
                            <th><?= tr('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody id="reviews-table-body"></tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<!-- ================================================================= -->
<!-- MODALS -->
<!-- ================================================================= -->
<!-- Order Modal -->
<div class="modal-backdrop hidden" id="order-modal" role="presentation">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="order-modal-title">
        <div class="modal-heading">
            <div>
                <span class="eyebrow text-coral"><?= tr('ORDERS') ?></span>
                <h2 id="order-modal-title"><?= tr('Create Order') ?></h2>
                <p><?= tr('Reserve an available listing for a buyer.') ?></p>
            </div>
            <button type="button" class="close-button" data-close-order-modal aria-label="<?= htmlspecialchars(tr('Close'), ENT_QUOTES, 'UTF-8') ?>">×</button>
        </div>
        <form id="order-form">
            <input type="hidden" name="orderId" value="">
            <label class="form-field">
                <?= tr('Listing') ?>
                <select name="listingId"></select>
            </label>
            <div class="form-row">
                <label class="form-field">
                    <?= tr('Buyer Name') ?>
                    <input name="buyerName" placeholder="<?= htmlspecialchars(tr('Full name'), ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label class="form-field">
                    <?= tr('Status') ?>
                    <select name="orderStatus">
                        <option><?= tr('To process') ?></option>
                        <option><?= tr('Shipped') ?></option>
                        <option><?= tr('Completed') ?></option>
                        <option><?= tr('Cancelled') ?></option>
                    </select>
                </label>
            </div>
            <div class="form-row create-order-only">
                <label class="form-field">
                    <?= tr('Buyer Email') ?>
                    <input name="buyerEmail" type="text" inputmode="email" placeholder="<?= htmlspecialchars(tr('buyer@example.com'), ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label class="form-field">
                    <?= tr('Quantity') ?> (1–10)
                    <input name="quantity" type="number" min="1" max="10" step="1" value="1">
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="button-secondary" data-close-order-modal><?= tr('Cancel') ?></button>
                <button type="submit" class="button-primary" id="order-submit-button"><?= tr('Create Order') ?></button>
            </div>
        </form>
    </section>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal-backdrop hidden" id="confirm-modal" role="presentation">
    <section class="modal confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
        <div class="confirm-icon text-coral fs-1 mb-2" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h2 id="confirm-title"><?= tr('Confirm Deletion') ?></h2>
        <p id="confirm-message" class="text-silver"><?= tr('This action cannot be undone.') ?></p>
        <div class="modal-actions">
            <button type="button" class="button-secondary" id="confirm-cancel"><?= tr('Cancel') ?></button>
            <button type="button" class="button-danger" id="confirm-delete"><?= tr('Delete') ?></button>
        </div>
    </section>
</div>

<!-- Listing Modal -->
<div class="modal-backdrop hidden" id="listing-modal" role="presentation">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-heading">
            <div>
                <span class="eyebrow text-coral"><?= tr('CATALOG') ?></span>
                <h2 id="modal-title"><?= tr('Create a Listing') ?></h2>
                <p><?= tr('Add a new sports equipment item to the marketplace.') ?></p>
            </div>
            <button type="button" class="close-button" data-close-modal aria-label="<?= htmlspecialchars(tr('Close'), ENT_QUOTES, 'UTF-8') ?>">×</button>
        </div>
        <form id="listing-form">
            <input type="hidden" name="listing_id" value="">
            <label class="form-field">
                <?= tr('Item Title') ?>
                <input name="title" placeholder="<?= htmlspecialchars(tr('e.g. Adjustable dumbbells'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <div class="form-row">
                <label class="form-field">
                    <?= tr('Category') ?>
                    <select name="category"></select>
                </label>
                <label class="form-field">
                    <?= tr('Price (€)') ?>
                    <input name="price" type="text" inputmode="decimal" placeholder="0.00">
                </label>
            </div>
            <div class="form-row">
                <label class="form-field">
                    <?= tr('Condition') ?>
                    <select name="condition">
                        <option><?= tr('Like new') ?></option>
                        <option><?= tr('Very good') ?></option>
                        <option><?= tr('Good') ?></option>
                        <option><?= tr('Needs repair') ?></option>
                    </select>
                </label>
                <label class="form-field">
                    <?= tr('Seller') ?>
                    <select name="sellerId" id="listing-seller" required></select>
                </label>
            </div>
            <div class="form-row enhanced-only" id="listing-stock-row">
                <label class="form-field">
                    <?= tr('Stock Quantity') ?>
                    <input name="stockQuantity" type="number" min="0" max="10000" step="1" value="1">
                </label>
                <label class="form-field">
                    <?= tr('Availability Status') ?>
                    <select name="status">
                        <option value="Available"><?= tr('Available') ?></option>
                        <option value="Sold"><?= tr('Sold') ?></option>
                        <option value="Unavailable"><?= tr('Unavailable') ?></option>
                        <option value="Pending"><?= tr('Pending') ?></option>
                    </select>
                </label>
            </div>
            <div class="modal-gallery-panel hidden" id="listing-gallery-section">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase"><?= tr('Equipment Gallery') ?> (<span id="modal-gallery-count">0</span>/5)</strong>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="file" id="modal-gallery-upload-input" accept="image/jpeg,image/png,image/webp" multiple class="form-control form-control-sm">
                        <button type="button" class="btn btn-hb-outline btn-sm" id="modal-gallery-upload-btn"><?= tr('Upload') ?></button>
                    </div>
                </div>
                <div class="modal-gallery-grid" id="modal-gallery-list"></div>
            </div>
            <div class="modal-actions">
                <button type="button" class="button-secondary" data-close-modal><?= tr('Cancel') ?></button>
                <button type="submit" class="button-primary"><?= tr('Publish Listing') ?></button>
            </div>
        </form>
    </section>
</div>

<!-- Category Modal -->
<div class="modal-backdrop hidden" id="category-modal" role="presentation">
    <section class="modal category-modal" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
        <div class="modal-heading">
            <div>
                <span class="eyebrow text-coral"><?= tr('CATALOG') ?></span>
                <h2 id="category-modal-title"><?= tr('Create Category') ?></h2>
                <p><?= tr('Define a name for the new category.') ?></p>
            </div>
            <button type="button" class="close-button" data-close-category-modal aria-label="<?= htmlspecialchars(tr('Close'), ENT_QUOTES, 'UTF-8') ?>">×</button>
        </div>
        <form id="category-form">
            <input type="hidden" name="category_id" value="">
            <label class="form-field">
                <?= tr('Category Name') ?>
                <input name="name" placeholder="<?= htmlspecialchars(tr('e.g. Boxing & Combat'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <div class="modal-actions">
                <button type="button" class="button-secondary" data-close-category-modal><?= tr('Cancel') ?></button>
                <button type="submit" class="button-primary"><?= tr('Add Category') ?></button>
            </div>
        </form>
    </section>
</div>

<!-- Toast notification -->
<div class="toast hidden" id="toast" role="status" aria-live="polite"></div>

<script src="Views/assets/js/marketplace.js?v=6"></script>

<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
