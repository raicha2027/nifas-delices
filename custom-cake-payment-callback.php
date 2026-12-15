
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the custom cake request
code, including form processing and debugging.

I independently provided the requirements for submitting custom cake
requests, decided what details customers should provide, guided the
development process, reviewed the code and tested the feature.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/db_class.php';
require_once __DIR__ . '/core/paystack_config.php';
require_once __DIR__ . '/core/functions.php';

$pageTitle = 'Custom Cake Payment | Nifa\'s Délices';

$reference = trim($_GET['reference'] ?? '');

$message = 'We could not identify this payment.';
$paymentSuccessful = false;

if ($reference !== '' && strlen($reference) <= 150) {

    $pdo = db_connection::connect();

    $stmt = $pdo->prepare("
        SELECT
            p.*,
            r.request_status,
            r.quoted_price,
            r.occasion
        FROM final_custom_cake_payment p
        JOIN final_custom_cake_request r
            ON p.request_id = r.request_id
        WHERE p.payment_reference = ?
        LIMIT 1
    ");

    $stmt->execute([$reference]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($payment) {

        if ($payment['payment_status'] === 'successful') {

            $paymentSuccessful = true;
            $message = 'Your custom cake payment has already been confirmed.';

        } elseif ($payment['payment_status'] === 'failed') {

            $message = 'This payment attempt was unsuccessful. You can try again from My Custom Cake Requests.';

        } else {

            // Verify payment directly with Paystack.
            $ch = curl_init(
                'https://api.paystack.co/transaction/verify/' .
                rawurlencode($reference)
            );

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                    'Cache-Control: no-cache'
                ],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30
            ]);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            curl_close($ch);

            $result = is_string($response)
                ? json_decode($response, true)
                : null;

            if (
                !$curlError &&
                $httpCode === 200 &&
                is_array($result) &&
                !empty($result['status']) &&
                isset($result['data'])
            ) {
                $transaction = $result['data'];
                $metadata = $transaction['metadata'] ?? [];

                $detailsMatch =
                    ($transaction['reference'] ?? '') === $reference &&
                    ($transaction['currency'] ?? '') === $payment['paystack_currency'] &&
                    (int) ($transaction['amount'] ?? 0) === (int) $payment['paystack_amount'] &&
                    (int) ($metadata['custom_request_id'] ?? 0) === (int) $payment['request_id'] &&
                    (int) ($metadata['user_id'] ?? 0) === (int) $payment['user_id'] &&
                    ($metadata['original_currency'] ?? '') === 'XOF' &&
                    round((float) ($metadata['original_amount'] ?? 0), 2) === round((float) $payment['amount'], 2);

                if ($detailsMatch && ($transaction['status'] ?? '') === 'success') {

                    try {
                        $pdo->beginTransaction();

                        $lockStmt = $pdo->prepare("
                            SELECT *
                            FROM final_custom_cake_payment
                            WHERE payment_reference = ?
                            FOR UPDATE
                        ");

                        $lockStmt->execute([$reference]);
                        $lockedPayment = $lockStmt->fetch(PDO::FETCH_ASSOC);

                        $requestStmt = $pdo->prepare("
                            SELECT *
                            FROM final_custom_cake_request
                            WHERE request_id = ?
                            FOR UPDATE
                        ");

                        $requestStmt->execute([$payment['request_id']]);
                        $lockedRequest = $requestStmt->fetch(PDO::FETCH_ASSOC);

                        if (
                            $lockedPayment &&
                            $lockedRequest &&
                            $lockedPayment['payment_status'] === 'pending' &&
                            $lockedRequest['request_status'] === 'quoted' &&
                            round((float) $lockedRequest['quoted_price'], 2) ===
                                round((float) $lockedPayment['amount'], 2)
                        ) {
                            $updatePayment = $pdo->prepare("
                                UPDATE final_custom_cake_payment
                                SET
                                    payment_status = 'successful',
                                    paid_at = NOW()
                                WHERE custom_payment_id = ?
                            ");

                            $updatePayment->execute([
                                $lockedPayment['custom_payment_id']
                            ]);

                            $updateRequest = $pdo->prepare("
                                UPDATE final_custom_cake_request
                                SET request_status = 'accepted'
                                WHERE request_id = ?
                            ");

                            $updateRequest->execute([
                                $lockedRequest['request_id']
                            ]);

                            $pdo->commit();

                            $paymentSuccessful = true;
                            $message = 'Your custom cake payment was successful. Your request has been accepted.';

                        } else {

                            $pdo->rollBack();

                            error_log(
                                'Custom cake payment requires review: ' . $reference
                            );

                            $message = 'Your payment was received, but we could not automatically update your request. Please contact Nifa\'s Délices with your payment reference.';
                        }

                    } catch (Throwable $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log('Custom cake callback error: ' . $e->getMessage());

                        $message = 'Your payment is being checked. Please contact Nifa\'s Délices if your request does not update.';
                    }

                } elseif (
                    $detailsMatch &&
                    in_array(
                        ($transaction['status'] ?? ''),
                        ['failed', 'abandoned'],
                        true
                    )
                ) {

                    $failStmt = $pdo->prepare("
                        UPDATE final_custom_cake_payment
                        SET payment_status = 'failed'
                        WHERE payment_reference = ?
                        AND payment_status = 'pending'
                    ");

                    $failStmt->execute([$reference]);

                    $message = 'Your payment was not completed. You can try again from My Custom Cake Requests.';

                } else {

                    error_log(
                        'Custom cake Paystack verification mismatch: ' . $reference
                    );

                    $message = 'We could not verify the payment details. Please contact Nifa\'s Délices with your payment reference.';
                }

            } else {

                error_log(
                    'Custom cake Paystack verification error: ' .
                    ($curlError ?: (string) $response)
                );

                $message = 'We could not verify your payment at this time. Please check My Custom Cake Requests again shortly.';
            }
        }

    } else {

        $message = 'The payment reference was not found.';
    }
}

include __DIR__ . '/views/header.php';
?>

<main class="payment-result-page">

    <div class="payment-result-card">

        <h1>
            <?= $paymentSuccessful ? 'Payment Successful!' : 'Payment Update' ?>
        </h1>

        <p><?= e($message) ?></p>

        <?php if ($reference !== ''): ?>
            <p>
                <strong>Payment Reference:</strong>
                <?= e($reference) ?>
            </p>
        <?php endif; ?>

        <a href="my-custom-requests.php" class="btn btn-primary">
            View My Custom Cake Requests
        </a>

    </div>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
