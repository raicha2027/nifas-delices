
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/order_class.php';
require_once __DIR__ . '/core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$orderModel = new order_class();

$orders = $orderModel->get_user_orders(
    (int) $_SESSION['user_id']
);

$pageTitle = 'My Orders';
include __DIR__ . '/views/header.php';
?>

<main class="my-orders-page">

    <section class="page-heading">
        <p class="section-label">YOUR PURCHASES</p>
        <h1>My Orders</h1>
        <p>View your orders, payment information and current status.</p>
    </section>

    <section class="my-orders-container">

        <?php if (!empty($orders)): ?>

            <?php foreach ($orders as $order): ?>

                <?php
                $orderItems = $orderModel->get_order_items(
                    (int) $order['order_id']
                );

                $payment = $orderModel->get_payment_by_order_id(
                    (int) $order['order_id']
                );
                ?>

                <article class="order-history-card">

                    <div class="order-history-header">
                        <div>
                            <span class="order-label">Order Number</span>
                            <h3><?php echo e($order['order_number']); ?></h3>
                        </div>

                        <span class="order-status status-<?php echo e($order['order_status']); ?>">
                            <?php echo e(ucwords(str_replace('_', ' ', $order['order_status']))); ?>
                        </span>
                    </div>

                    <div class="order-history-date">
                        Order Date:
                        <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                    </div>

                    <div class="order-history-products">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="order-history-item">
                                <div>
                                    <strong><?php echo e($item['product_name']); ?></strong>
                                    <small>Quantity: <?php echo (int) $item['quantity']; ?></small>
                                </div>

                                <strong>
                                    <?php echo format_price($item['line_total']); ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-history-details">

                        <div>
                            <span>Receiving Method</span>
                            <strong>
                                <?php echo $order['delivery_method'] === 'pickup' ? 'Pickup' : 'Home Delivery'; ?>
                            </strong>
                        </div>

                        <div>
                            <span>Delivery Fee</span>
                            <strong><?php echo format_price($order['delivery_fee']); ?></strong>
                        </div>

                        <div class="order-history-total">
                            <span>Total Amount</span>
                            <strong><?php echo format_price($order['total_amount']); ?></strong>
                        </div>

                    </div>

                    <div class="order-payment-details">
                        <h4>Payment Information</h4>

                        <?php if ($payment): ?>

                            <div>
                                <span>Payment Method</span>
                                <strong><?php echo e($payment['payment_method'] ?? 'Not specified'); ?></strong>
                            </div>

                            <div>
                                <span>Payment Status</span>
                                <strong>
                                    <?php echo e(ucfirst($payment['payment_status'])); ?>
                                </strong>
                            </div>

                        <?php else: ?>

                            <p>Payment information is not available.</p>

                        <?php endif; ?>
                    </div>

                    <?php if ($order['delivery_method'] === 'delivery' && !empty($order['delivery_address'])): ?>
                        <div class="order-history-address">
                            <strong>Delivery Address:</strong>
                            <?php echo nl2br(e($order['delivery_address'])); ?>
                        </div>
                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-orders">
                <h2>You haven't placed any orders yet.</h2>
                <p>Your orders will appear here when you make a purchase.</p>

                <a href="products.php" class="btn-continue-shopping">
                    Explore Our Products
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
