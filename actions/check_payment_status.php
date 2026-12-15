
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting PHP code
that processes customer actions, including cart operations
and form submissions. AI also helped identify errors and
suggest solutions.

My contribution:
I provided the requirements for how customers should interact
with the website and guided how these actions should work.
I made decisions about the application flow, reviewed the code
and tested the different actions to confirm they worked
correctly.

*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../classes/order_class.php';
require_once __DIR__ . '/../core/paystack_config.php';
require_once __DIR__ . '/../core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../my-orders.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    header('Location: ../my-orders.php?payment_check=invalid');
    exit;
}

$reference = trim($_POST['payment_reference'] ?? '');

if ($reference === '') {
    header('Location: ../my-orders.php?payment_check=invalid');
    exit;
}

$orderModel = new order_class();

$payment = $orderModel->get_payment_by_reference($reference);

if (
    !$payment ||
    (int)$payment['user_id'] !== (int)$_SESSION['user_id']
) {
    header('Location: ../my-orders.php?payment_check=invalid');
    exit;
}

if ($payment['payment_status'] === 'successful') {
    header('Location: ../my-orders.php?payment_check=success');
    exit;
}

if ($payment['payment_status'] === 'failed') {
    header('Location: ../my-orders.php?payment_check=failed');
    exit;
}

$ch = curl_init(
    'https://api.paystack.co/transaction/verify/' .
    rawurlencode($reference)
);

if ($ch === false) {
    header('Location: ../my-orders.php?payment_check=pending');
    exit;
}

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

if ($response === false || $curlError !== '' || $httpCode !== 200) {
    error_log(
        'Paystack status check error. HTTP: ' .
        $httpCode . '. cURL: ' . $curlError
    );

    header('Location: ../my-orders.php?payment_check=pending');
    exit;
}

$verified = json_decode($response, true);

if (
    !is_array($verified) ||
    empty($verified['status']) ||
    !isset($verified['data']) ||
    !is_array($verified['data'])
) {
    header('Location: ../my-orders.php?payment_check=pending');
    exit;
}

$transaction = $verified['data'];

$expectedAmount = convert_xof_to_paystack_amount(
    $payment['amount']
);

$amountMatches =
    isset($transaction['amount']) &&
    (int)$transaction['amount'] === $expectedAmount;

$currencyMatches =
    isset($transaction['currency']) &&
    $transaction['currency'] === PAYSTACK_CURRENCY;

$referenceMatches =
    isset($transaction['reference']) &&
    $transaction['reference'] === $reference;

$metadata = $transaction['metadata'] ?? [];

$metadataMatches =
    is_array($metadata) &&
    isset($metadata['order_id']) &&
    isset($metadata['order_number']) &&
    (int)$metadata['order_id'] === (int)$payment['order_id'] &&
    (string)$metadata['order_number'] === (string)$payment['order_number'];

if (
    !$amountMatches ||
    !$currencyMatches ||
    !$referenceMatches ||
    !$metadataMatches
) {
    error_log(
        'Paystack status check mismatch for reference: ' . $reference
    );

    header('Location: ../my-orders.php?payment_check=invalid');
    exit;
}

if ($transaction['status'] === 'success') {

    if ($orderModel->mark_payment_successful($reference)) {
        header('Location: ../my-orders.php?payment_check=success');
        exit;
    }

    // Paystack reports success, but the order could not be updated.
    // Do not allow another payment attempt automatically.
    error_log(
        'Verified payment could not be applied to order. Reference: ' .
        $reference
    );

    header('Location: ../my-orders.php?payment_check=review');
    exit;
}

if (
    in_array(
        $transaction['status'],
        ['failed', 'abandoned'],
        true
    )
) {

    if ($orderModel->mark_payment_failed($reference)) {
        header('Location: ../my-orders.php?payment_check=failed');
        exit;
    }

    header('Location: ../my-orders.php?payment_check=pending');
    exit;
}

// Other statuses are not treated as failed.
header('Location: ../my-orders.php?payment_check=pending');
exit;
