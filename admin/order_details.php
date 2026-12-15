
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the order details
code, including retrieving and displaying order information.

I independently provided the order management requirements,
reviewed the implementation and tested the page.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/order_class.php';
require_once __DIR__ . '/../core/functions.php';

$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$order_id || $order_id < 1) {
    header('Location: orders.php');
    exit;
}

$orderModel = new order_class();

$order = $orderModel->get_order_for_admin($order_id);

if (!$order) {
    header('Location: orders.php');
    exit;
}

$items = $orderModel->get_order_items($order_id);

$statuses = [
    'pending',
    'confirmed',
    'preparing',
    'ready',
    'out_for_delivery',
    'completed',
    'cancelled'
];

$paymentStatus = $order['payment_status'] ?? 'Not recorded';
$paymentMethod = $order['payment_method'] ?? 'Not recorded';

$isPaid = strtolower((string)$paymentStatus) === 'successful';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Nifa's Délices</title>
    <link rel="stylesheet" href="/~raicha.ibrahim/E-commerce/nifas-delices/css/style.css">
</head>
<body>

<div class="admin-order-details">

    <a href="orders.php" class="admin-back-button">
        <span>←</span> Back to Orders
    </a>

    <h1>Order Details</h1>

    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] === 'unpaid'): ?>
            <p class="error-message">
                This order cannot be marked as completed because payment has not been confirmed.
            </p>
        <?php else: ?>
            <p class="error-message">
                Unable to update the order status. Please try again.
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <p class="success-message">
            Order status updated successfully.
        </p>
    <?php endif; ?>

    <div class="admin-order-card">

        <h2><?= e($order['order_number']) ?></h2>

        <p>
            <strong>Order Date:</strong>
            <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?>
        </p>

        <p>
            <strong>Customer:</strong>
            <?= e($order['full_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= e($order['email']) ?>
        </p>

        <p>
            <strong>Delivery Method:</strong>
            <?= e(ucfirst($order['delivery_method'])) ?>
        </p>

        <?php if ($order['delivery_method'] === 'delivery'): ?>
            <p>
                <strong>Delivery Address:</strong>
                <?= nl2br(e($order['delivery_address'])) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($order['customer_note'])): ?>
            <p>
                <strong>Customer Note:</strong>
                <?= nl2br(e($order['customer_note'])) ?>
            </p>
        <?php endif; ?>

        <hr>

        <h3>Payment Information</h3>

        <p>
            <strong>Payment Method:</strong>
            <?= e($paymentMethod) ?>
        </p>

        <p>
            <strong>Payment Status:</strong>
            <?= e(ucwords(str_replace('_', ' ', (string)$paymentStatus))) ?>
        </p>

        <p>
            <strong>Order Status:</strong>
            <?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?>
        </p>

        <hr>

        <h3>Products Ordered</h3>

        <table class="admin-order-items">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td><?= format_price($item['unit_price']) ?></td>
                        <td><?= format_price($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="admin-order-total">

            <p>
                Subtotal:
                <strong><?= format_price($order['subtotal']) ?></strong>
            </p>

            <p>
                Delivery Fee:
                <strong><?= format_price($order['delivery_fee']) ?></strong>
            </p>

            <h3>
                Total:
                <?= format_price($order['total_amount']) ?>
            </h3>

        </div>

        <hr>

        <h3>Update Order Status</h3>

        <?php if (!$isPaid): ?>

            <p class="error-message">
                This order has not been successfully paid.
                Do not mark it as completed.
            </p>

        <?php endif; ?>

        <form action="/~raicha.ibrahim/E-commerce/nifas-delices/admin/update_order_status.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="order_id"
                value="<?= (int)$order['order_id'] ?>"
            >

            <label for="order_status">Order Status</label>

            <select name="order_status" id="order_status" required>

                <?php foreach ($statuses as $status): ?>

                    <?php if (!$isPaid && $status === 'completed'): ?>
                        <?php continue; ?>
                    <?php endif; ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= $order['order_status'] === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Update Status
            </button>

        </form>

    </div>

</div>

</body>
</html>
