<?php
/**
 * Views/includes/head.php
 * Shared <head> assets (Bootstrap 5, Font Awesome 6, Google Fonts Oswald + DM Sans, HB Fitness CSS)
 * Expects: $title (string), $isAdminLayout (bool)
 */
$pageTitle     = tr($title ?? 'HB FITNESS — Train Smart. Reuse More.');
$isAdminLayout = $isAdminLayout ?? false;
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<?php
$clientTranslationKeys = [
    'characters',
    'Full name must contain only letters and spaces (3–120 characters).',
    'Please enter a valid email address.',
    'Phone must contain 8 to 20 digits.',
    'Password is required.',
    'Password must be at least 8 characters and include letters and digits.',
    'Passwords do not match.',
    'Password strength:',
    'Weak',
    'Fair',
    'Good',
    'Strong',
    'Overview',
    'Hello Sophie',
    'Here’s what’s happening on your marketplace today.',
    'Listings',
    'Listing management',
    'Browse and manage items published on your marketplace.',
    'Orders',
    'Order tracking',
    'Track purchases and update their shipping status.',
    'Categories',
    'Catalog categories',
    'Organize your marketplace catalog.',
    'completed orders',
    'orders',
    'in total',
    'available to buy',
    'live',
    'completed',
    'Available',
    'Pending',
    'Sold',
    'To process',
    'Shipped',
    'Completed',
    'Cancelled',
    'listing',
    'listings',
    'category',
    'categories',
    'result',
    'results',
    'Edit',
    'Delete',
    'Actions for',
    'Ship',
    'Complete',
    'Cancel',
    'Mark as sold',
    'Put on hold',
    'Relist',
    'Create a listing',
    'Edit listing',
    'Create order',
    'Edit order',
    'Save changes',
    'No available listing',
    'New order',
    'New listing',
    'Add category',
    'Create a new catalog section',
    'Create category',
    'Edit category',
    'Category name must contain 1 to 60 valid characters.',
    'This category already exists.',
    'Select an available listing and enter a valid buyer name and email.',
    'Check the listing details: title, seller and valid price are required.',
    'Invalid PHP response. Check the API configuration.',
    'STRONGER',
    'FASTER',
    'FITTER',
    'HEALTHIER',
    'UNSTOPPABLE',
    'Order',
    'Item',
    'Buyer',
    'Date',
    'Amount',
    'Status',
    'updated',
    'Listing created.',
    'Your listing has been published.',
    'Listing updated.',
    'Listing status updated.',
    'Listing deleted.',
    'Category created.',
    'Category updated.',
    'Category deleted.',
    'Order created.',
    'Order updated.',
    'Order status updated.',
    'Order cancelled.',
    'Order deleted.',
    'Unable to connect to the database.',
    'A server error occurred. Check the PHP error log.',
    'Resource not found.',
    'Listing not found.',
    'Category not found.',
    'Order not found.',
    'Select a listing and enter a valid buyer name and email.',
    'Enter a valid listing and buyer name.',
    'Invalid order status.',
    'HTTP method not allowed.',
    'Invalid resource ID.',
    'Enter a title (up to 120 characters), a category, and a seller.',
    'Price must be greater than 0 and less than €1,000,000.',
    'Invalid item condition.',
    'Category name is required (up to 60 characters).',
    'Invalid ID.',
    'The submitted JSON is invalid.',
    'The request body must be a JSON object.',
    'The selected category no longer exists.',
    'Invalid listing status.',
    'The selected seller no longer exists.',
    'A category containing listings cannot be deleted.',
    'The selected listing no longer exists.',
    'The selected listing is not available.',
    'This order status transition is not allowed.',
    'This listing no longer exists.',
    'This listing is no longer available.',
    'Orders exported.',
];
$clientTranslations = array_combine($clientTranslationKeys, array_map('tr', $clientTranslationKeys));
?>
<script>window.HBFitnessI18n = <?= json_encode($clientTranslations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="Views/assets/css/style.css?v=3" rel="stylesheet">
<?php if ($isAdminLayout): ?>
<link href="Views/assets/css/backoffice.css?v=6" rel="stylesheet">
<?php else: ?>
<link href="Views/assets/css/frontoffice.css?v=3" rel="stylesheet">
<?php endif; ?>
<link href="Views/assets/css/blog.css?v=2" rel="stylesheet">
<?php if (($currentPage ?? '') === 'store'): ?>
<link href="Views/assets/css/store.css?v=1" rel="stylesheet">
<?php endif; ?>
