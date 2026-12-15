
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%


AI assisted with writing and correcting parts of the order
management code and database operations.

I independently provided the requirements for managing customer
orders, guided the development, reviewed the code and tested it.
*/


require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/order_class.php';
require_once __DIR__ . '/../core/functions.php';

$orderModel = new order_class();
$orders = $orderModel->get_all_orders();

$pageTitle = "Manage Orders";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Nifa's Délices</title>
    <link rel="stylesheet" href="/~raicha.ibrahim/E-commerce/nifas-delices/css/style.css">
</head>
<body>

<div class="admin-orders-page">

    <div class="admin-orders-header">
        <div>
            <h1>Customer Orders</h1>
            <p>View and manage orders placed by your customers.</p>
        </div>

        <a href="index.php" class="btn btn-outline">Back to Dashboard</a>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <p class="success-message">Order status updated successfully.</p>
    <?php endif; ?>

    <?php if (empty($orders)): ?>

        <div class="empty-orders">
            <h2>No orders yet</h2>
            <p>Customer orders will appear here.</p>
        </div>

    <?php else: ?>

        <div class="admin-orders-table-wrapper">
            <table class="admin-orders-table">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Delivery Method</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= e($order['order_number']) ?></td>

                            <td>
                                <?= e($order['full_name']) ?>
                                <small><?= e($order['email']) ?></small>
                            </td>

                            <td>
                                <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                            </td>

                            <td>
                                <?= e(ucfirst($order['delivery_method'])) ?>
                            </td>

                            <td>
                                <?= format_price($order['total_amount']) ?>
                            </td>

                            <td>
                                <span class="admin-status status-<?= e($order['order_status']) ?>">
                                    <?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="order_details.php?id=<?= (int)$order['order_id'] ?>"
                                    class="btn btn-primary"
                                >
                                    View Order
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
