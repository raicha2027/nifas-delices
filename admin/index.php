
<?php

/*
AI Declaration:

AI contribution: 30%
Independent contribution: 70%

AI assisted with reviewing and correcting parts of the admin
homepage code.

I independently decided what information and management options
should appear on the dashboard, reviewed the code and tested it.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

$pdo = db_connection::connect();

$totalProducts = $pdo->query(
    "SELECT COUNT(*) FROM final_product"
)->fetchColumn();

$totalCustomers = $pdo->query(
    "SELECT COUNT(*) FROM final_user WHERE role = 'customer'"
)->fetchColumn();

$totalOrders = $pdo->query(
    "SELECT COUNT(*) FROM final_order"
)->fetchColumn();

$pendingOrders = $pdo->query(
    "SELECT COUNT(*) FROM final_order WHERE order_status = 'pending'"
)->fetchColumn();

$pendingCakeRequests = $pdo->query(
    "SELECT COUNT(*) FROM final_custom_cake_request WHERE request_status = 'pending'"
)->fetchColumn();

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page">
    <section class="admin-heading">
        <div>
            <p class="section-label">NIFA'S DÉLICES</p>
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?php echo e($_SESSION['full_name'] ?? 'Admin'); ?>.</p>
        </div>
    </section>

    <section class="admin-stats">
        <div class="admin-stat-card">
            <span>Total Products</span>
            <h2><?php echo (int) $totalProducts; ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Customers</span>
            <h2><?php echo (int) $totalCustomers; ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Total Orders</span>
            <h2><?php echo (int) $totalOrders; ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Pending Orders</span>
            <h2><?php echo (int) $pendingOrders; ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Pending Cake Requests</span>
            <h2><?php echo (int) $pendingCakeRequests; ?></h2>
        </div>
    </section>

    <section class="admin-management">
        <h2>Manage Your Business</h2>

        <div class="admin-actions">

            <a href="products.php" class="admin-action-card">
                <h3>Manage Products</h3>
                <p>Add new products, upload photos, edit prices and update availability.</p>
                <span>Manage Products →</span>
            </a>

            <a href="categories.php" class="admin-action-card">
                <h3>Manage Categories</h3>
                <p>Add, edit and remove product categories.</p>
                <span>Manage Categories →</span>
            </a>

            <a href="orders.php" class="admin-action-card">
                <h3>Manage Orders</h3>
                <p>View customer orders and update their order status.</p>
                <span>View Orders →</span>
            </a>

            <a href="custom-requests.php" class="admin-action-card">
                <h3>Custom Cake Requests</h3>
                <p>Review cake designs and customer requests.</p>
                <span>View Requests →</span>
            </a>

        </div>
    </section>
</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
