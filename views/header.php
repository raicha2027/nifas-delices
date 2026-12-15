
<?php

/*
AI Declaration:

AI contribution: 30%
Independent contribution: 70%

AI assisted with reviewing and correcting parts of the header code,
including navigation and layout.

I independently decided the navigation links and header content,
reviewed the implementation and tested how it appeared on the website.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../core/functions.php';

$isAdmin = isset($_SESSION['user_id'])
    && (($_SESSION['role'] ?? '') === 'admin');

$currentPage = str_replace('\\', '/', $_SERVER['PHP_SELF']);
$isAdminDashboard = ($currentPage === '/~raicha.ibrahim/E-commerce/nifas-delices/admin/index.php');
$cartItemCount = 0;

if (isset($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'customer')) {
    require_once __DIR__ . '/../classes/cart_class.php';
    $headerCart = new cart_class();
    $cartItemCount = $headerCart->get_cart_item_count((int) $_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($pageTitle) ? e($pageTitle) : "Nifa's Délices" ?></title>

    <link rel="stylesheet" href="/~raicha.ibrahim/E-commerce/nifas-delices/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
</head>

<body>

<header class="site-header">
    <div class="container nav-container">

        <!-- TEXT BRAND -->
        <a href="/~raicha.ibrahim/E-commerce/nifas-delices/index.php" class="brand">
            <span class="brand-name">Nifa's <span>Délices</span></span>
            <small>MADE WITH LOVE</small>
        </a>

        <button class="nav-toggle" type="button"
                aria-expanded="false" aria-controls="main-navigation"
                aria-label="Open navigation menu">
            <span></span><span></span><span></span>
        </button>

        <!-- MAIN NAVIGATION -->
        <nav class="main-nav" id="main-navigation">
            <a href="/~raicha.ibrahim/E-commerce/nifas-delices/index.php">Home</a>
            <a href="/~raicha.ibrahim/E-commerce/nifas-delices/index.php#about">About</a>
            <a href="/~raicha.ibrahim/E-commerce/nifas-delices/products.php">Our Menu</a>
            <a href="/~raicha.ibrahim/E-commerce/nifas-delices/custom-cake.php">Custom Cakes</a>
            <a href="/~raicha.ibrahim/E-commerce/nifas-delices/contact.php">Contact</a>
        </nav>

        <!-- USER ACTIONS -->
        <div class="nav-actions">

            <?php if (isset($_SESSION['user_id'])): ?>

                <?php if ($isAdmin && !$isAdminDashboard): ?>
                    <a href="/~raicha.ibrahim/E-commerce/nifas-delices/admin/index.php" class="nav-link">
                        Admin Dashboard
                    </a>
                <?php endif; ?>

                <?php if (($_SESSION['role'] ?? '') === 'customer'): ?>
                    <a href="/~raicha.ibrahim/E-commerce/nifas-delices/my-orders.php" class="nav-link">My Orders</a>
                    <a href="/~raicha.ibrahim/E-commerce/nifas-delices/my-custom-requests.php" class="nav-link">My Cake Requests</a>
                    <a href="/~raicha.ibrahim/E-commerce/nifas-delices/cart.php" class="cart-link" aria-label="View cart with <?= $cartItemCount ?> items">
                        <span aria-hidden="true">Cart</span>
                        <span class="cart-count"><?= $cartItemCount ?></span>
                    </a>
                <?php endif; ?>

                <a href="/~raicha.ibrahim/E-commerce/nifas-delices/logout.php" class="btn btn-outline">Logout</a>

            <?php else: ?>

                <a href="/~raicha.ibrahim/E-commerce/nifas-delices/login.php" class="nav-link">Login</a>
                <a href="/~raicha.ibrahim/E-commerce/nifas-delices/register.php" class="btn btn-primary">Sign Up</a>
            <?php endif; ?>

        </div>

    </div>
</header>
