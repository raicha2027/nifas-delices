
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../core/functions.php';

$isAdmin = isset($_SESSION['user_id'])
    && (($_SESSION['role'] ?? '') === 'admin');

$currentPage = str_replace('\\', '/', $_SERVER['PHP_SELF']);
$isAdminDashboard = ($currentPage === '/nifas-delices/admin/index.php');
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

    <link rel="stylesheet" href="/nifas-delices/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
</head>

<body>

<header class="site-header">
    <div class="container nav-container">

        <!-- TEXT BRAND -->
        <a href="/nifas-delices/index.php" class="brand">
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
            <a href="/nifas-delices/index.php">Home</a>
            <a href="/nifas-delices/index.php#about">About</a>
            <a href="/nifas-delices/products.php">Our Menu</a>
            <a href="/nifas-delices/custom-cake.php">Custom Cakes</a>
            <a href="/nifas-delices/contact.php">Contact</a>
        </nav>

        <!-- USER ACTIONS -->
        <div class="nav-actions">

            <?php if (isset($_SESSION['user_id'])): ?>

                <?php if ($isAdmin && !$isAdminDashboard): ?>
                    <a href="/nifas-delices/admin/index.php" class="nav-link">
                        Admin Dashboard
                    </a>
                <?php endif; ?>

                <?php if (($_SESSION['role'] ?? '') === 'customer'): ?>
                    <a href="/nifas-delices/my-orders.php" class="nav-link">My Orders</a>
                    <a href="/nifas-delices/my-custom-requests.php" class="nav-link">My Cake Requests</a>
                    <a href="/nifas-delices/cart.php" class="cart-link" aria-label="View cart with <?= $cartItemCount ?> items">
                        <span aria-hidden="true">Cart</span>
                        <span class="cart-count"><?= $cartItemCount ?></span>
                    </a>
                <?php endif; ?>

                <a href="/nifas-delices/logout.php" class="btn btn-outline">Logout</a>

            <?php else: ?>

                <a href="/nifas-delices/login.php" class="nav-link">Login</a>
                <a href="/nifas-delices/register.php" class="btn btn-primary">Sign Up</a>

            <?php endif; ?>

        </div>

    </div>
</header>
