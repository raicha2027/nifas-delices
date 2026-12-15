
<?php


/*
AI DECLARATION

AI contribution: 50%
Independent contribution: 50%

AI-assisted sections:
AI was used to assist with implementing Paystack integration,
writing and correcting payment processing code, handling
payment responses and resolving errors during testing.

My contribution:
I provided the payment requirements and guided the integration
process. I decided how payment should work within the ordering
process, reviewed the implementation and tested successful
and failed payment scenarios. I also ensured that website prices
and delivery charges were displayed in FCFA because the business
operates in Niger, while Paystack was used in test mode.

*/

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

    $payment = $orderModel->get_payment_by_reference($reference);

    if ($payment) {

        if ($payment['payment_status'] === 'successful') {

            $status = 'success';
            $message = 'Your payment has already been confirmed.';

        } elseif ($payment['payment_status'] === 'failed') {

            $status = 'failed';
            $message = 'This payment attempt was unsuccessful. Your order has not been cancelled. You can try paying again from My Orders.';

        } else {

            // Verify the transaction directly with Paystack.
            $ch = curl_init(
                'https://api.paystack.co/transaction/verify/' .
                rawurlencode($reference)
            );

            if ($ch === false) {

                error_log('Could not initialize cURL for Paystack verification.');

                $status = 'pending';
                $message = 'We could not connect to Paystack. Please check your orders again shortly.';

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

                        // Verify the amount.
                        $amountMatches =
                            isset($transaction['amount']) &&
                            (int) $transaction['amount'] === $expectedAmount;

                        // Verify the currency.
                        $currencyMatches =
                            isset($transaction['currency']) &&
                            $transaction['currency'] === PAYSTACK_CURRENCY;

                        // Verify the payment reference.
                        $referenceMatches =
                            isset($transaction['reference']) &&
                            $transaction['reference'] === $reference;

                        // Verify the order information.
                        $metadata = $transaction['metadata'] ?? [];

                        $metadataMatches =
                            is_array($metadata) &&
                            isset($metadata['order_id']) &&
                            isset($metadata['order_number']) &&
                            (int) $metadata['order_id'] === (int) $payment['order_id'] &&
                            (string) $metadata['order_number'] === (string) $payment['order_number'];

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

                            // Only confirm after all verification checks pass.
                            if ($orderModel->mark_payment_successful($reference)) {

                                $status = 'success';
                                $message = 'Your payment was successful! Your order has been confirmed.';

                            } else {

                                $status = 'error';
                                $message = 'Paystack reports that your payment was successful, but we could not complete your order update. Please contact Nifa\'s Délices before making another payment.';

                                error_log(
                                    'Paystack payment succeeded but order update failed. Reference: ' .
                                    $reference
                                );
                            }

                        } elseif (
                            in_array(
                                $transaction['status'],
                                ['failed', 'abandoned'],
                                true
                            )
                        ) {

                            // Only release the reservation after Paystack
                            // confirms the transaction status and all details match.
                            if ($orderModel->mark_payment_failed($reference)) {

                                $status = 'failed';
                                $message = 'This payment attempt was not completed. Your order remains pending, and you can try paying again from My Orders.';

                            } else {

                                // Do not release stock if another payment
                                // attempt is still pending.
                                $status = 'pending';
                                $message = 'This payment attempt could not be closed yet. Another payment attempt may still be processing. Please check My Orders again shortly.';
                            }

                        } else {

                            $status = 'pending';
                            $message = 'Your payment is still being processed. Please check My Orders again shortly.';
                        }

                    } else {

                        $status = 'pending';
                        $message = 'Paystack returned an invalid verification response. Please check your orders again shortly.';
                    }

                } else {

                    error_log(
                        'Paystack verification error. HTTP: ' .
                        $httpCode .
                        '. cURL: ' .
                        $curlError
                    );

                    $status = 'pending';
                    $message = 'We could not reach Paystack to verify your payment. Your payment status has not been changed. Please check again shortly.';
                }
            }
        }

    } else {

        $status = 'error';
        $message = 'We could not find this payment reference.';
    }
}

// Show order information only to the customer who owns the order.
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

            <?php if ($isOrderOwner): ?>

                <a href="my-orders.php" class="btn-primary">
                    Return to My Orders
                </a>

            <?php else: ?>

                <a href="login.php" class="btn-primary">
                    Login to View Your Order
                </a>

            <?php endif; ?>

        <?php elseif ($status === 'pending'): ?>

            <div class="payment-result-icon pending-icon">!</div>

            <h1>Payment Pending</h1>

            <p><?= e($message) ?></p>

            <?php if ($isOrderOwner): ?>

                <a href="my-orders.php" class="btn-primary">
                    Check My Orders
                </a>

            <?php else: ?>

                <a href="login.php" class="btn-primary">
                    Login to View Your Order
                </a>

            <?php endif; ?>

        <?php else: ?>

            <div class="payment-result-icon failed-icon">!</div>

            <h1>Payment Verification Issue</h1>

            <p><?= e($message) ?></p>

            <?php if ($isOrderOwner): ?>

                <a href="my-orders.php" class="btn-primary">
                    View My Orders
                </a>

            <?php else: ?>

                <a href="login.php" class="btn-primary">
                    Login to View Your Order
                </a>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/views/footer.php'; ?>
