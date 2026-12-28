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

    <?php if (($enhancedSchemaState ?? 'legacy') === 'partial' && $currentUser instanceof User && $currentUser->getRoleName() === 'admin'): ?>
      <div class="store-flash store-flash-error" role="alert"><?= tr('Marketplace schema migration 0004 is partially applied. Complete migration or restore from backup before modifying stock or images.') ?></div>
    <?php endif; ?>

    <?php if ($currentUser instanceof User && $currentUser->getRoleName() === 'admin'): ?>
      <div class="mb-3 d-flex justify-content-end gap-2">
        <button class="btn btn-hb-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foMarketCreateListing" aria-expanded="false">
          <i class="fa-solid fa-plus me-1"></i><?= tr('New Listing') ?>
        </button>
        <button class="btn btn-hb-outline btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foMarketManageCats" aria-expanded="false">
          <i class="fa-solid fa-tags me-1"></i><?= tr('Manage Categories') ?>
        </button>
      </div>
      <div class="collapse mb-4" id="foMarketManageCats">
        <div class="hb-card">
          <h2 class="h6 text-uppercase mb-3"><?= tr('Equipment Categories') ?></h2>
          <form method="post" action="index.php?page=store" class="row g-2 mb-3" data-validate-form="market_category" novalidate>
            <input type="hidden" name="action" value="fo_create_category">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="col-md-9"><input class="form-control form-control-sm" name="name" placeholder="<?= $escape(tr('Category name')) ?>" maxlength="80" required></div>
            <div class="col-md-3"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Add Category') ?></button></div>
          </form>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($categories as $cat): ?>
              <div class="d-flex flex-wrap gap-2 align-items-center border-top border-secondary pt-2">
                <form method="post" action="index.php?page=store" class="d-flex gap-2 align-items-center flex-fill" data-validate-form="market_category" novalidate>
                  <input type="hidden" name="action" value="fo_update_category">
                  <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <input class="form-control form-control-sm hb-mw-240" name="name" value="<?= $escape($cat['name']) ?>" maxlength="80" required>
                  <button class="btn btn-hb-outline btn-sm" type="submit"><?= tr('Update') ?></button>
                </form>
                <form method="post" action="index.php?page=store" data-confirm="Delete this category?">
                  <input type="hidden" name="action" value="fo_delete_category">
                  <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <button class="btn btn-hb-danger btn-sm" type="submit"><i class="fa-solid fa-trash"></i></button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="collapse mb-4" id="foMarketCreateListing">
        <div class="hb-card">
          <h2 class="h6 text-uppercase mb-3"><?= tr('Create Marketplace Listing') ?></h2>
          <form method="post" action="index.php?page=store" enctype="multipart/form-data" class="row g-2" data-validate-form="market_listing" data-market-upload-form novalidate>
            <input type="hidden" name="action" value="fo_create_listing">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="col-md-4"><input class="form-control form-control-sm" name="title" placeholder="<?= $escape(tr('Title')) ?>" maxlength="120" required></div>
            <div class="col-md-3">
              <select class="form-select form-select-sm" name="category" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $escape($cat['name']) ?>"><?= $escape(tr($cat['name'])) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <select class="form-select form-select-sm" name="condition" required>
                <?php foreach (['Like new', 'Very good', 'Good', 'Needs repair'] as $cond): ?>
                  <option value="<?= $escape($cond) ?>"><?= $escape(tr($cond)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" min="1" max="50000" name="price" placeholder="<?= $escape(tr('Price')) ?>" required></div>
            <?php if (!empty($enhancedSchemaReady)): ?>
              <div class="col-md-2"><input class="form-control form-control-sm" type="number" min="0" max="10000" step="1" name="stock_quantity" value="1" placeholder="<?= $escape(tr('Stock')) ?>" required></div>
              <div class="col-md-6"><input class="form-control form-control-sm" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-max-files="5"></div>
            <?php endif; ?>
            <div class="col-md-2"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Add') ?></button></div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($showBasket)): ?>
      <section class="basket-page">
        <a class="back-link" href="index.php?page=store">← <?= tr('Back to store') ?></a>
        <div class="basket-heading">
          <div>
            <span class="section-kicker"><?= tr('MARKETPLACE BASKET') ?></span>
            <h1><?= tr('Your basket') ?></h1>
          </div>
          <span class="basket-count-label"><?= (int)($basketCount ?? 0) ?> <?= ((int)($basketCount ?? 0)) === 1 ? tr('item') : tr('items') ?></span>
        </div>

        <?php if (empty($basketItems)): ?>
          <div class="basket-empty">
            <div class="basket-empty-icon"><i class="fa-solid fa-basket-shopping text-coral"></i></div>
            <h2><?= tr('Your basket is empty') ?></h2>
            <p><?= tr('Browse the marketplace catalogue and add equipment you want to reserve.') ?></p>
            <a class="store-button" href="index.php?page=store"><?= tr('Browse marketplace') ?> <span>→</span></a>
          </div>
        <?php else: ?>
          <div class="basket-layout">
            <div class="basket-items">
              <?php foreach ($basketItems as $bItem): ?>
                <?php $bPhoto = $bItem['displayImage'] ?? ($bItem['primaryImage'] ?? ($bItem['image'] ?? null)); ?>
                <article class="basket-item">
                  <?php if (!empty($bPhoto)): ?>
                    <img src="<?= $escape($bPhoto) ?>" alt="<?= $escape(tr_content($bItem['title'])) ?>">
                  <?php else: ?>
                    <span class="product-art-icon"><?= $escape($bItem['icon'] ?? '🏋️') ?></span>
                  <?php endif; ?>
                  <div class="basket-item-copy">
                    <span class="product-category"><?= $escape(tr($bItem['categoryLabel'])) ?></span>
                    <h2><a href="index.php?page=store&amp;listing=<?= (int)$bItem['id'] ?>"><?= $escape(tr_content($bItem['title'])) ?></a></h2>
                    <p><?= $escape(tr($bItem['condition'])) ?> · <?= tr('Listed by') ?> <?= $escape(tr_name($bItem['seller'])) ?></p>
                    <form class="basket-qty-form" method="post" action="index.php?page=store&amp;basket=1">
                      <input type="hidden" name="action" value="update_basket_qty">
                      <input type="hidden" name="listing_id" value="<?= (int)$bItem['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <label class="basket-qty-label">
                        <span><?= tr('Qty') ?></span>
                        <input type="number" name="quantity" value="<?= (int)($bItem['basketQty'] ?? 1) ?>" min="1" max="<?= (int)($bItem['basketMaxQty'] ?? 1) ?>" step="1" required>
                      </label>
                      <button class="basket-qty-btn" type="submit"><?= tr('Update') ?></button>
                    </form>
                  </div>
                  <strong class="basket-item-price">€<?= number_format((float)($bItem['basketLineTotal'] ?? $bItem['price']), 2, '.', ',') ?></strong>
                  <form method="post" action="index.php?page=store&amp;basket=1">
                    <input type="hidden" name="action" value="remove_basket">
                    <input type="hidden" name="listing_id" value="<?= (int)$bItem['id'] ?>">
                    <input type="hidden" name="return_url" value="index.php?page=store&amp;basket=1">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="basket-remove" type="submit" aria-label="<?= $escape(tr('Remove from basket')) ?>">×</button>
                  </form>
                </article>
              <?php endforeach; ?>
              <div class="py-3 text-end">
                <form method="post" action="index.php?page=store&amp;basket=1">
                  <input type="hidden" name="action" value="clear_basket">
                  <input type="hidden" name="return_url" value="index.php?page=store&amp;basket=1">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <button class="basket-clear" type="submit"><?= tr('Clear basket') ?></button>
                </form>
              </div>
            </div>

            <aside class="basket-summary">
              <h2><?= tr('Order summary') ?></h2>
              <div><span><?= tr('Items') ?></span><strong><?= (int)$basketCount ?></strong></div>
              <div><span><?= tr('Estimated total') ?></span><strong>€<?= number_format((float)$basketTotal, 2, '.', ',') ?></strong></div>
              <?php if ($currentUser instanceof User): ?>
                <form method="post" action="index.php?page=store&amp;basket=1">
                  <input type="hidden" name="action" value="checkout_basket">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <input type="hidden" name="checkout_token" value="<?= $escape($checkoutToken ?? '') ?>">
                  <button class="store-button basket-checkout" type="submit"><?= tr('Checkout basket') ?> <span>→</span></button>
                </form>
              <?php else: ?>
                <a class="store-button basket-checkout" href="index.php?action=login&amp;return=<?= rawurlencode('index.php?page=store&basket=1') ?>"><?= tr('Log in to checkout') ?> <span>→</span></a>
              <?php endif; ?>
              <small><?= tr('Checking out creates a “To process” reservation for each item.') ?></small>
            </aside>
          </div>
        <?php endif; ?>
      </section>
    <?php elseif (isset($selectedListing) && $selectedListing !== null): ?>
      <?php
        $detailImages = is_array($selectedListing['images'] ?? null) ? $selectedListing['images'] : [];
        $primaryPhoto = $selectedListing['displayImage'] ?? ($selectedListing['primaryImage'] ?? ($selectedListing['image'] ?? null));
        $detailCredit = (string)($selectedListing['displayImageCredit'] ?? '');
        $detailSource = (string)($selectedListing['displayImageSource'] ?? '');
        $isAliCurated = !empty($selectedListing['displayIsAliCurated']);
        $detailStock  = (int)($selectedListing['stockQuantity'] ?? 0);
        $maxOrderQty  = max(1, min($detailStock, MarketplaceRepository::MAX_ORDER_QUANTITY));
        $isPurchasable = !empty($selectedListing['isPurchasable']);
      ?>
      <section class="product-detail">
        <a class="back-link" href="index.php?page=store">← <?= tr('Back to store') ?></a>
        <div class="detail-grid">
          <div class="detail-visual-col">
            <div class="detail-visual<?= $primaryPhoto ? ' has-photo' : '' ?>">
              <?php if ($primaryPhoto): ?>
                <img class="detail-gallery-main" data-gallery-main src="<?= $escape($primaryPhoto) ?>" alt="<?= $escape(tr_content($selectedListing['title'])) ?>">
                <?php if ($detailSource !== ''): ?>
                  <a class="product-photo-credit" href="<?= $escape($detailSource) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($detailCredit) ?></a>
                <?php endif; ?>
              <?php else: ?>
                <span><?= $escape($selectedListing['icon']) ?></span>
              <?php endif; ?>
            </div>
            <?php if (!$isAliCurated && $primaryPhoto && (str_starts_with((string)$primaryPhoto, 'Views/assets/images/demo/marketplace/') || str_contains((string)$primaryPhoto, 'demo_listing_') || str_contains((string)$primaryPhoto, 'mkt_demo_'))): ?>
              <p class="small text-silver mb-0"><i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i><?= tr('Illustrative demonstration image (generated for catalog preview).') ?></p>
            <?php endif; ?>
            <?php if (count($detailImages) > 1): ?>
              <div class="detail-gallery-thumbs" role="group" aria-label="<?= $escape(tr('Equipment gallery thumbnails')) ?>">
                <?php foreach ($detailImages as $idx => $img): ?>
                  <button type="button"
                          class="detail-gallery-thumb<?= ($img['imagePath'] === $primaryPhoto) ? ' is-active' : '' ?>"
                          data-gallery-thumb
                          data-gallery-src="<?= $escape($img['imagePath']) ?>"
                          aria-pressed="<?= ($img['imagePath'] === $primaryPhoto) ? 'true' : 'false' ?>"
                          aria-label="<?= $escape(tr('View image') . ' ' . ($idx + 1)) ?>">
                    <img src="<?= $escape($img['imagePath']) ?>" alt="<?= $escape($selectedListing['title'] . ' #' . ($idx + 1)) ?>" loading="lazy">
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="detail-copy">
            <span class="product-category"><?= $escape(tr($selectedListing['categoryLabel'])) ?></span>
            <h1><?= $escape(tr_content($selectedListing['title'])) ?></h1>
            <p class="detail-condition"><?= $escape(tr($selectedListing['condition'])) ?> · <?= tr('listed by') ?> <?= $escape(tr_name($selectedListing['seller'])) ?></p>
            <?php if ($selectedListing['description'] !== ''): ?>
              <p class="detail-description"><?= nl2br($escape(tr_content($selectedListing['description']))) ?></p>
            <?php else: ?>
              <p class="detail-description"><?= tr('A sports item selected by our community. Contact the seller by reserving this item.') ?></p>
            <?php endif; ?>
            <div class="detail-price-row">
              <div class="detail-price">€<?= number_format($selectedListing['price'], 2, '.', ',') ?></div>
              <?php if (!empty($enhancedSchemaReady)): ?>
                <?php if ($selectedListing['status'] === 'Unavailable'): ?>
                  <span class="hb-stock-pill is-unavailable"><?= tr('Unavailable') ?></span>
                <?php elseif ($detailStock > 0 && $selectedListing['status'] === 'Available'): ?>
                  <span class="hb-stock-pill is-in-stock"><?= tr('In stock:') ?> <?= $detailStock ?></span>
                <?php else: ?>
                  <span class="hb-stock-pill is-out"><?= tr('Out of stock') ?></span>
                <?php endif; ?>
              <?php endif; ?>
            </div>
            <?php if ($isPurchasable): ?>
              <form class="basket-add-form" method="post" action="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="action" value="add_basket">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="return_url" value="index.php?page=store&amp;listing=<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <button class="basket-add-button" type="submit"><i class="fa-solid fa-basket-shopping me-1"></i> <?= tr('Add to basket') ?></button>
              </form>
              <?php if ($currentUser instanceof User): ?>
                <form class="reservation-form checkout-form" method="post" action="index.php?page=store" novalidate>
                  <input type="hidden" name="action" value="buy">
                  <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <input type="hidden" name="checkout_token" value="<?= $escape($checkoutToken ?? '') ?>">
                  <?php if (!empty($enhancedSchemaReady)): ?>
                    <label><?= tr('Quantity') ?> (1–<?= $maxOrderQty ?>)
                      <input type="number" name="quantity" value="1" min="1" max="<?= $maxOrderQty ?>" step="1"
                             data-qty-input data-unit-price="<?= $escape(number_format((float)$selectedListing['price'], 2, '.', '')) ?>" required>
                    </label>
                    <div class="checkout-total-bar">
                      <span><?= tr('Estimated total') ?>:</span>
                      <strong data-checkout-total>€<?= number_format($selectedListing['price'], 2, '.', ',') ?></strong>
                    </div>
                  <?php endif; ?>
                  <button class="store-button" type="submit"><?= tr('Reserve item') ?> <span>→</span></button>
                  <small><?= tr('Your reservation creates an order with “To process” status.') ?></small>
                </form>
              <?php else: ?>
                <div class="reservation-sign-in">
                  <a class="store-button" href="index.php?action=login&amp;return=<?= rawurlencode('index.php?page=store&listing=' . (int) $selectedListing['id']) ?>"><?= tr('Log in to reserve item') ?> <span>→</span></a>
                  <small><?= tr('Sign in before placing a reservation.') ?></small>
                </div>
              <?php endif; ?>
            <?php elseif ($selectedListing['status'] === 'Unavailable'): ?>
              <div class="unavailable-note"><?= tr('This item is currently unavailable.') ?></div>
            <?php else: ?>
              <div class="unavailable-note"><?= tr('This item is out of stock.') ?></div>
            <?php endif; ?>

            <?php if ($currentUser instanceof User && $currentUser->getRoleName() === 'admin'): ?>
              <hr class="border-secondary my-3">
              <form method="post" action="index.php?page=store" class="row g-2 mb-2" data-validate-form="market_listing" novalidate>
                <input type="hidden" name="action" value="fo_update_listing">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="col-md-5"><input class="form-control form-control-sm" name="title" value="<?= $escape($selectedListing['title']) ?>" maxlength="120" required></div>
                <div class="col-md-3">
                  <select class="form-select form-select-sm" name="category" required>
                    <?php foreach ($categories as $cat): ?>
                      <option value="<?= $escape($cat['name']) ?>" <?= ($selectedListing['category'] ?? '') === $cat['name'] ? 'selected' : '' ?>><?= $escape(tr($cat['name'])) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" min="1" max="50000" name="price" value="<?= $escape($selectedListing['price']) ?>" required></div>
                <div class="col-md-2"><button class="btn btn-hb-outline btn-sm w-100" type="submit"><?= tr('Update') ?></button></div>
                <input type="hidden" name="condition" value="<?= $escape($selectedListing['condition']) ?>">
                <input type="hidden" name="status" value="<?= $escape($selectedListing['status']) ?>">
              </form>

              <?php if (!empty($enhancedSchemaReady)): ?>
                <form method="post" action="index.php?page=store" class="row g-2 mb-3 align-items-end">
                  <input type="hidden" name="action" value="fo_update_stock">
                  <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <div class="col-md-4">
                    <label class="small text-silver d-block mb-1"><?= tr('Stock Quantity') ?></label>
                    <input class="form-control form-control-sm" type="number" name="stock_quantity" min="0" max="10000" step="1" value="<?= $detailStock ?>" required>
                  </div>
                  <div class="col-md-5">
                    <label class="small text-silver d-block mb-1"><?= tr('Availability Status') ?></label>
                    <select class="form-select form-select-sm" name="status">
                      <?php foreach (['Available', 'Sold', 'Unavailable', 'Pending'] as $stOpt): ?>
                        <option value="<?= $escape($stOpt) ?>" <?= $selectedListing['status'] === $stOpt ? 'selected' : '' ?>><?= $escape(tr($stOpt)) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Update Stock') ?></button>
                  </div>
                </form>

                <div class="hb-fo-gallery-admin p-3 rounded-3 mb-3">
                  <h3 class="h6 text-uppercase mb-2"><?= tr('Equipment Gallery') ?> (<?= count($detailImages) ?>/5)</h3>
                  <?php if (count($detailImages) < 5): ?>
                    <form method="post" action="index.php?page=store" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 mb-3" data-market-upload-form>
                      <input type="hidden" name="action" value="fo_upload_images">
                      <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <input class="form-control form-control-sm flex-fill" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-max-files="<?= 5 - count($detailImages) ?>" required>
                      <button class="btn btn-hb-primary btn-sm" type="submit"><?= tr('Upload Images') ?></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($detailImages !== []): ?>
                    <div class="d-flex flex-column gap-2">
                      <?php foreach ($detailImages as $i => $img): ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 hb-fo-gallery-row">
                          <div class="d-flex align-items-center gap-2">
                            <img class="hb-fo-gallery-mini" src="<?= $escape($img['imagePath']) ?>" alt="<?= $escape($selectedListing['title']) ?>">
                            <span class="small text-silver">#<?= $i + 1 ?><?= !empty($img['isPrimary']) ? ' · ' . tr('Primary') : '' ?></span>
                          </div>
                          <div class="d-flex flex-wrap gap-1 align-items-center">
                            <?php if (empty($img['isPrimary'])): ?>
                              <form method="post" action="index.php?page=store" class="d-inline">
                                <input type="hidden" name="action" value="fo_set_primary_image">
                                <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                                <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <button class="btn btn-hb-outline btn-sm py-0 px-2" type="submit"><?= tr('Set Primary') ?></button>
                              </form>
                            <?php endif; ?>
                            <?php if ($i > 0): ?>
                              <?php
                                $reorderedUp = array_column($detailImages, 'id');
                                [$reorderedUp[$i - 1], $reorderedUp[$i]] = [$reorderedUp[$i], $reorderedUp[$i - 1]];
                              ?>
                              <form method="post" action="index.php?page=store" class="d-inline">
                                <input type="hidden" name="action" value="fo_reorder_images">
                                <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                                <input type="hidden" name="ordered_ids" value="<?= $escape(implode(',', $reorderedUp)) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <button class="btn btn-hb-outline btn-sm py-0 px-2" type="submit" aria-label="<?= $escape(tr('Move up')) ?>">↑</button>
                              </form>
                            <?php endif; ?>
                            <form method="post" action="index.php?page=store" enctype="multipart/form-data" class="d-inline-flex gap-1 align-items-center" data-market-upload-form>
                              <input type="hidden" name="action" value="fo_replace_image">
                              <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                              <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                              <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                              <input class="form-control form-control-sm hb-fo-replace-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-max-files="1" required>
                              <button class="btn btn-hb-outline btn-sm py-0 px-2" type="submit"><?= tr('Replace') ?></button>
                            </form>
                            <form method="post" action="index.php?page=store" class="d-inline" data-confirm="Delete this equipment image?">
                              <input type="hidden" name="action" value="fo_delete_image">
                              <input type="hidden" name="listing_id" value="<?= (int)$selectedListing['id'] ?>">
                              <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                              <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                              <button class="btn btn-hb-danger btn-sm py-0 px-2" type="submit"><?= tr('Delete') ?></button>
                            </form>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <form method="post" action="index.php?page=store" data-confirm="Delete this listing?">
                <input type="hidden" name="action" value="fo_delete_listing">
                <input type="hidden" name="listing_id" value="<?= (int) $selectedListing['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <button class="btn btn-hb-danger btn-sm" type="submit"><i class="fa-solid fa-trash me-1"></i><?= tr('Delete listing') ?></button>
              </form>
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
                <span class="review-stars" aria-label="<?= (int) round($averageRating) ?> <?= $escape(tr('out of 5 stars')) ?>"><?= str_repeat('★', (int) round($averageRating)) . str_repeat('☆', 5 - (int) round($averageRating)) ?></span>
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
              <button class="store-button" type="submit"><?= $currentUserReview !== null ? tr('Update review') : tr('Submit review') ?> <span>→</span></button>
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
                      <strong><?= $escape(tr_name($review['reviewer'])) ?></strong>
                      <time datetime="<?= $escape($review['createdAt']) ?>"><?= $escape(date('M j, Y', strtotime($review['createdAt']))) ?></time>
                    </div>
                    <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> <?= $escape(tr('out of 5 stars')) ?>"><?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?></span>
                  </div>
                  <p><?= nl2br($escape(tr_content($review['comment']))) ?></p>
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

        <div class="hb-card mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="eyebrow mb-1"><?= tr('HB Green Impact & Rewards') ?></div>
            <p class="small text-silver mb-0"><?= tr('Completing a second-hand equipment order contributes to community equipment reuse and awards +25 HB Points to the buyer and +30 HB Points to the seller.') ?></p>
          </div>
          <div class="d-flex gap-2">
            <a href="index.php?action=green_impact" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-leaf text-success me-1"></i><?= tr('HB Green Impact') ?></a>
            <a href="index.php?action=hb_points" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-award text-warning me-1"></i><?= tr('HB Points') ?></a>
          </div>
        </div>
        <?php
          $relatedHeading = tr('Put This Equipment To Work');
          $relatedSubtitle = tr('Workout plans, training guides, and coaching sessions aligned with this equipment category.');
          require __DIR__ . '/../../includes/cross_module_panel.php';
        ?>
      </section>
    <?php else: ?>
      <section class="store-hero">
        <div class="hero-copy">
          <span class="hero-kicker"><?= tr('HB FITNESS') ?> · <?= tr('Train smart. Reuse more.') ?></span>
          <h1><?= tr('Keep the sport going.') ?><br><span><?= tr('Give gear a new life.') ?></span></h1>
          <p><?= tr('Discover pre-loved sports equipment, selected by a community of enthusiasts.') ?></p>
          <a class="store-button" href="#catalogue"><?= tr('Explore the store') ?> <span>↓</span></a>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="hero-orbit"></div><span class="hero-equipment">🏋️</span><span class="hero-ball">⚽</span><span class="hero-spark">✳</span><span class="hero-caption"><?= tr('GEAR UP BETTER,') ?><br><?= tr('WASTE LESS.') ?></span></div>
      </section>

      <section class="store-content" id="catalogue">
        <div class="section-heading">
          <div><span class="section-kicker"><?= tr('OUR SELECTION') ?></span><h2><?= tr('Ready for your next challenge?') ?></h2><p><?= tr('Quality equipment, ready for a new life.') ?></p></div>
          <div class="section-heading-meta">
            <a class="basket-nav-link" href="index.php?page=store&amp;basket=1" aria-label="<?= $escape(tr('Your basket')) ?>" title="<?= $escape(tr('Your basket')) ?>">
              <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
              <?php if (!empty($basketCount)): ?>
                <span class="basket-nav-count"><?= (int)$basketCount ?></span>
              <?php endif; ?>
            </a>
            <span class="product-count"><?= count($listings) ?> <?= count($listings) === 1 ? tr('item') : tr('items') ?></span>
            <a class="store-management-link" href="index.php?page=admin"><?= tr('Marketplace management') ?> <span>↗</span></a>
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
              <?php
                $cardPhoto  = $listing['displayImage'] ?? ($listing['primaryImage'] ?? ($listing['image'] ?? null));
                $cardCredit = (string)($listing['displayImageCredit'] ?? '');
                $cardSource = (string)($listing['displayImageSource'] ?? '');
              ?>
              <article class="product-card">
                <div class="product-art product-art-<?= $index % 5 ?><?= !empty($cardPhoto) ? ' has-photo' : '' ?>">
                  <a class="product-art-link" href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>" aria-label="<?= htmlspecialchars(tr('View'), ENT_QUOTES, 'UTF-8') ?> <?= $escape(tr_content($listing['title'])) ?>">
                    <?php if (!empty($cardPhoto)): ?>
                      <img src="<?= $escape($cardPhoto) ?>" alt="<?= $escape(tr_content($listing['title'])) ?>" loading="lazy">
                    <?php else: ?>
                      <span class="product-art-icon"><?= $escape($listing['icon']) ?></span>
                    <?php endif; ?>
                  </a>
                  <span class="product-art-tag"><?= $escape(tr($listing['condition'])) ?></span>
                  <?php if ($cardSource !== ''): ?>
                    <a class="product-photo-credit" href="<?= $escape($cardSource) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($cardCredit) ?></a>
                  <?php endif; ?>
                </div>
                <div class="product-card-body">
                  <span class="product-category"><?= $escape(tr($listing['categoryLabel'])) ?><?php if (!empty($enhancedSchemaReady)): ?> · <?= (int)($listing['stockQuantity'] ?? 0) ?> <?= tr('in stock') ?><?php endif; ?></span>
                  <h3><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= $escape(tr_content($listing['title'])) ?></a></h3>
                  <div class="product-card-bottom"><strong>€<?= number_format($listing['price'], 2, '.', ',') ?></strong><a href="index.php?page=store&amp;listing=<?= (int) $listing['id'] ?>"><?= tr('View item') ?> <span>↗</span></a></div>
                  <?php if ($listing['status'] === 'Available' && (!$enhancedSchemaReady || (int)($listing['stockQuantity'] ?? 0) > 0)): ?>
                    <form class="card-basket-form" method="post" action="index.php?page=store">
                      <input type="hidden" name="action" value="add_basket">
                      <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                      <input type="hidden" name="return_url" value="index.php?page=store<?= $activeCategory !== '' ? '&amp;category=' . rawurlencode($activeCategory) : '' ?><?= $search !== '' ? '&amp;q=' . rawurlencode($search) : '' ?>">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <button type="submit"><i class="fa-solid fa-basket-shopping me-1"></i> <?= tr('Add to basket') ?></button>
                    </form>
                  <?php endif; ?>
                  <div class="product-seller"><?= tr('Listed by') ?> <?= $escape(tr_name($listing['seller'])) ?></div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
</div>
<script src="Views/assets/js/marketplace-store.js?v=1"></script>
<?php
$content = (string) ob_get_clean();
$title = isset($selectedListing) && $selectedListing
    ? tr_content($selectedListing['title']) . ' — ' . tr('Marketplace')
    : tr('Marketplace') . ' — ' . tr('HB FITNESS');
$currentPage = 'store';
require __DIR__ . '/../../layout.php';
