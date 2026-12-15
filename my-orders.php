
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting some PHP
code for order processing, checkout calculations, retrieving
order information and displaying order details. AI also
helped identify errors and suggest solutions during development.

My contribution:
I provided the requirements for how customers should place
orders and track their purchases. I guided the implementation
using ideas and examples from my Shoppn lab, made decisions
about the order process, reviewed the code and tested the
checkout and order management features to confirm they worked
as expected.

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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$orderModel = new order_class();

$orders = $orderModel->get_user_orders(
    (int) $_SESSION['user_id']
);

$paymentCheckMessage = '';
$paymentCheckType = 'info';

switch ($_GET['payment_check'] ?? '') {
    case 'success':
        $paymentCheckMessage = 'Your payment has been confirmed. Check your order status below.';
        $paymentCheckType = 'success';
        break;

    case 'failed':
        $paymentCheckMessage = 'The payment was unsuccessful. You can try again from your order below.';
        $paymentCheckType = 'error';
        break;

    case 'pending':
        $paymentCheckMessage = 'Your payment is still processing, or Paystack could not be reached. Please check again shortly.';
        $paymentCheckType = 'info';
        break;

    case 'review':
        $paymentCheckMessage = 'Paystack reports a successful payment, but your order could not be updated. Please contact Nifa\'s Délices before making another payment.';
        $paymentCheckType = 'error';
        break;

    case 'invalid':
        $paymentCheckMessage = 'We could not verify the payment details. Please contact Nifa\'s Délices.';
        $paymentCheckType = 'error';
        break;
}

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

        <?php if ($paymentCheckMessage !== ''): ?>
            <div class="payment-check-message">
                <p><?php echo e($paymentCheckMessage); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($orders)): ?>

            <?php foreach ($orders as $order): ?>

                <?php
                $orderItems = $orderModel->get_order_items(
                    (int) $order['order_id']
                );

                $payment = $orderModel->get_payment_by_order_id(
                    (int) $order['order_id']
                );

                $isPendingOrder = $order['order_status'] === 'pending';

                $paymentStatus = $payment['payment_status'] ?? null;

                $canCheckPayment = (
                    $isPendingOrder &&
                    $paymentStatus === 'pending'
                );

                $canRetryPayment = (
                    $isPendingOrder &&
                    $paymentStatus === 'failed'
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
                                <strong>
                                    <?php echo e($payment['payment_method'] ?? 'Not specified'); ?>
                                </strong>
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

                    <?php if ($canCheckPayment): ?>

                        <div class="order-retry-payment">
                            <p>Your payment has not yet been confirmed. Check its status before trying again.</p>

                            <form action="actions/check_payment_status.php" method="POST">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="payment_reference"
                                    value="<?php echo e($payment['payment_reference']); ?>"
                                >

                                <button type="submit" class="btn-continue-shopping">
                                    Check Payment Status
                                </button>
                            </form>
                        </div>

                    <?php elseif ($canRetryPayment): ?>

                        <div class="order-retry-payment">
                            <p>Your previous payment was unsuccessful. You can try again.</p>

                            <form action="actions/initialize_payment.php" method="POST">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="retry_order_id"
                                    value="<?php echo (int) $order['order_id']; ?>"
                                >

                                <button type="submit" class="btn-continue-shopping">
                                    Retry Payment
                                </button>
                            </form>
                        </div>

                    <?php elseif ($isPendingOrder && !$payment): ?>

                        <div class="order-retry-payment">
                            <p>This order does not have a recorded payment attempt. Please contact Nifa's Délices for assistance.</p>
                        </div>

                    <?php endif; ?>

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
