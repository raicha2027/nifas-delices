
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/order_class.php';
require_once __DIR__ . '/core/paystack_config.php';
require_once __DIR__ . '/core/functions.php';

$orderModel = new order_class();

$reference = trim($_GET['reference'] ?? $_GET['trxref'] ?? '');

$status = 'error';
$message = 'We could not verify your payment. Please contact Nifa\'s Délices.';
$payment = null;

if ($reference !== '') {

    // Find the payment record in our database.
    $payment = $orderModel->get_payment_by_reference($reference);

    if ($payment) {

        // Payment was already successfully processed.
        if ($payment['payment_status'] === 'successful') {

            $status = 'success';
            $message = 'Your payment has already been confirmed.';

        } elseif ($payment['payment_status'] === 'failed') {

            $status = 'failed';
            $message = 'This payment was unsuccessful. Your order was cancelled.';

        } else {

            // Verify the transaction directly with Paystack.
            $ch = curl_init(
                'https://api.paystack.co/transaction/verify/' .
                rawurlencode($reference)
            );

            if ($ch === false) {

                error_log('Could not initialize cURL for Paystack verification.');

                $status = 'pending';
                $message = 'We could not connect to Paystack. Please try again shortly.';

            } else {

                curl_setopt_array($ch, [
                    CURLOPT_HTTPGET => true,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                        'Cache-Control: no-cache'
                    ],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 30
                ]);

                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                curl_close($ch);

                if ($response !== false && $curlError === '' && $httpCode === 200) {

                    $verified = json_decode($response, true);

                    if (
                        is_array($verified) &&
                        !empty($verified['status']) &&
                        isset($verified['data']) &&
                        is_array($verified['data'])
                    ) {

                        $transaction = $verified['data'];

                        // Expected payment amount in GHS pesewas.
                        $expectedAmount = convert_xof_to_paystack_amount(
                            $payment['amount']
                        );

                        // Check transaction amount.
                        $amountMatches =
                            isset($transaction['amount']) &&
                            (int) $transaction['amount'] === $expectedAmount;

                        // Check transaction currency.
                        $currencyMatches =
                            isset($transaction['currency']) &&
                            $transaction['currency'] === PAYSTACK_CURRENCY;

                        // Check payment reference.
                        $referenceMatches =
                            isset($transaction['reference']) &&
                            $transaction['reference'] === $reference;

                        // Check order information sent in Paystack metadata.
                        $metadata = $transaction['metadata'] ?? [];

                        $metadataMatches =
                            is_array($metadata) &&
                            isset($metadata['order_id']) &&
                            isset($metadata['order_number']) &&
                            (int) $metadata['order_id'] === (int) $payment['order_id'] &&
                            (string) $metadata['order_number'] === (string) $payment['order_number'];

                        // All transaction details must match before
                        // changing the payment or order status.
                        $detailsMatch =
                            $amountMatches &&
                            $currencyMatches &&
                            $referenceMatches &&
                            $metadataMatches;

                        if (!$detailsMatch) {

                            $status = 'error';
                            $message = 'The payment details could not be matched with your order. Please contact Nifa\'s Délices.';

                            error_log(
                                'Paystack verification mismatch for reference: ' .
                                $reference
                            );

                        } elseif ($transaction['status'] === 'success') {

                            // Confirm the order only after all checks pass.
                            if ($orderModel->mark_payment_successful($reference)) {

                                $status = 'success';
                                $message = 'Your payment was successful! Your order has been confirmed.';

                            } else {

                                $status = 'error';
                                $message = 'Your payment was received, but we could not update your order. Please contact Nifa\'s Délices.';
                            }

                        } elseif (
                            in_array(
                                $transaction['status'],
                                ['failed', 'abandoned'],
                                true
                            )
                        ) {

                            // Only mark payment failed when all details match.
                            if ($orderModel->mark_payment_failed($reference)) {

                                $status = 'failed';
                                $message = 'Your payment was not completed. Your order has been cancelled.';

                            } else {

                                $status = 'error';
                                $message = 'We could not update your order status. Please contact Nifa\'s Délices.';
                            }

                        } else {

                            $status = 'pending';
                            $message = 'Your payment is still being processed. Please check your orders again shortly.';
                        }

                    } else {

                        $status = 'error';
                        $message = 'Paystack returned an invalid verification response. Please try again later.';
                    }

                } else {

                    error_log(
                        'Paystack verification error. HTTP: ' .
                        $httpCode .
                        '. cURL: ' .
                        $curlError
                    );

                    $status = 'pending';
                    $message = 'We could not reach Paystack to verify your payment. Please refresh this page shortly.';
                }
            }
        }

    } else {

        $status = 'error';
        $message = 'We could not find this payment reference.';
    }
}

// Show order details only to the customer who owns the order.
$isOrderOwner = (
    $payment &&
    isset($_SESSION['user_id']) &&
    (int) $_SESSION['user_id'] === (int) $payment['user_id']
);

$pageTitle = 'Payment Status';

require_once __DIR__ . '/views/header.php';
?>

<main class="container payment-result-page">

    <div class="payment-result-card">

        <?php if ($status === 'success'): ?>

            <div class="payment-result-icon success-icon">✓</div>

            <h1>Payment Successful!</h1>

            <p><?= e($message) ?></p>

            <?php if ($isOrderOwner): ?>

                <div class="payment-order-info">

                    <p>Order Number</p>

                    <strong><?= e($payment['order_number']) ?></strong>

                    <p>Total: <?= format_price($payment['amount']) ?></p>

                </div>

                <a href="my-orders.php" class="btn-primary">
                    View My Orders
                </a>

            <?php else: ?>

                <a href="login.php" class="btn-primary">
                    Login to View Your Order
                </a>

            <?php endif; ?>

        <?php elseif ($status === 'failed'): ?>

            <div class="payment-result-icon failed-icon">×</div>

            <h1>Payment Unsuccessful</h1>

            <p><?= e($message) ?></p>

            <a href="products.php" class="btn-primary">
                Continue Shopping
            </a>

        <?php elseif ($status === 'pending'): ?>

            <div class="payment-result-icon pending-icon">!</div>

            <h1>Payment Pending</h1>

            <p><?= e($message) ?></p>

            <a href="my-orders.php" class="btn-primary">
                Check My Orders
            </a>

        <?php else: ?>

            <div class="payment-result-icon failed-icon">!</div>

            <h1>Payment Verification Issue</h1>

            <p><?= e($message) ?></p>

            <a href="my-orders.php" class="btn-primary">
                View My Orders
            </a>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/views/footer.php'; ?>
