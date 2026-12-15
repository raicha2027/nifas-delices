
<?php

/*
AI Declaration:
AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the order confirmation code,
including displaying order information and debugging errors.

I independently provided the requirements for order confirmation, guided the
development process, made decisions about what customers should see after
placing an order, reviewed the code, and tested the functionality.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/order_class.php';
require_once __DIR__ . '/core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$order_id || $order_id < 1) {
    header('Location: index.php');
    exit;
}

$orderModel = new order_class();

$order = $orderModel->get_order(
    $order_id,
    (int) $_SESSION['user_id']
);

if (!$order) {
    header('Location: index.php');
    exit;
}

$orderItems = $orderModel->get_order_items($order_id);

$pageTitle = 'Order Confirmation';
include __DIR__ . '/views/header.php';
?>

<main class="order-confirmation-page">

    <section class="confirmation-container">

        <div class="confirmation-icon">
            &#10003;
        </div>

        <p class="section-label">THANK YOU FOR CHOOSING US</p>

        <h1>Your Order Has Been Placed!</h1>

        <p class="confirmation-intro">
            Thank you for ordering from Nifa's Délices.
            We have received your order and will review it shortly.
        </p>

        <div class="confirmation-order-number">
            <span>Order Number</span>
            <strong><?php echo e($order['order_number']); ?></strong>
        </div>

        <div class="confirmation-card">

            <h2>Order Details</h2>

            <?php foreach ($orderItems as $item): ?>

                <div class="confirmation-item">

                    <div>
                        <strong><?php echo e($item['product_name']); ?></strong>

                        <small>
                            Quantity: <?php echo (int) $item['quantity']; ?>
                        </small>
                    </div>

                    <strong>
                        <?php echo format_price($item['line_total']); ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="confirmation-total-row">
                <span>Subtotal</span>
                <strong><?php echo format_price($order['subtotal']); ?></strong>
            </div>

            <div class="confirmation-total-row">
                <span>Delivery Fee</span>
                <strong><?php echo format_price($order['delivery_fee']); ?></strong>
            </div>

            <div class="confirmation-grand-total">
                <span>Total Amount</span>
                <strong><?php echo format_price($order['total_amount']); ?></strong>
            </div>

            <div class="confirmation-information">

                <p>
                    <strong>Receiving Method:</strong>
                    <?php echo $order['delivery_method'] === 'pickup' ? 'Pickup' : 'Home Delivery'; ?>
                </p>

                <?php if ($order['delivery_method'] === 'delivery'): ?>
                    <p>
                        <strong>Delivery Address:</strong><br>
                        <?php echo nl2br(e($order['delivery_address'])); ?>
                    </p>
                <?php endif; ?>

                <p>
                    <strong>Order Status:</strong>
                    <span class="confirmation-status">
                        <?php echo e(ucfirst($order['order_status'])); ?>
                    </span>
                </p>

            </div>

        </div>

        <p class="confirmation-note">
            Nifa's Délices will review your order and contact you with further details.
        </p>

        <a href="products.php" class="btn-confirmation">
            Continue Shopping
        </a>

    </section>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
