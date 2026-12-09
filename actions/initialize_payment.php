
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../classes/order_class.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/paystack_config.php';

// Check customer login.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: ../index.php');
    exit;
}

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../checkout.php');
    exit;
}

// Validate CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    header('Location: ../checkout.php?error=invalid_request');
    exit;
}

// Get checkout information safely.
$delivery_method = $_POST['delivery_method'] ?? '';
$delivery_address = $_POST['delivery_address'] ?? '';
$customer_note = $_POST['customer_note'] ?? '';

if (
    !is_string($delivery_method) ||
    !is_string($delivery_address) ||
    !is_string($customer_note)
) {
    header('Location: ../checkout.php?error=invalid_request');
    exit;
}

$delivery_address = trim($delivery_address);
$customer_note = trim($customer_note);

// Validate delivery method.
if (!in_array($delivery_method, ['pickup', 'delivery'], true)) {
    header('Location: ../checkout.php?error=invalid_delivery');
    exit;
}

// Delivery address is required for home delivery.
if ($delivery_method === 'delivery' && $delivery_address === '') {
    header('Location: ../checkout.php?error=missing_address');
    exit;
}

$orderModel = null;
$order_id = null;

try {

    $orderModel = new order_class();
    $db = db_connection::connect();

    // Get customer email.
    $stmt = $db->prepare("
        SELECT email
        FROM final_user
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->execute([(int) $_SESSION['user_id']]);
    $customer = $stmt->fetch();

    if (
        !$customer ||
        !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)
    ) {
        header('Location: ../checkout.php?error=invalid_email');
        exit;
    }

    // Create pending order and reserve stock.
    $result = $orderModel->create_pending_order(
        (int) $_SESSION['user_id'],
        $delivery_method,
        $delivery_address,
        $customer_note
    );

    if (!$result['success']) {
        header('Location: ../checkout.php?error=order_failed');
        exit;
    }

    $order_id = (int) $result['order_id'];
    $total_xof = (float) $result['total_amount'];

    // Convert FCFA to GHS pesewas for Paystack.
    $paystack_amount = convert_xof_to_paystack_amount($total_xof);

    // Validate converted amount.
    if ($paystack_amount < 1) {

        $orderModel->cancel_pending_order($order_id);

        header('Location: ../checkout.php?error=invalid_amount');
        exit;
    }

    // Generate unique Paystack reference.
    $reference = 'ND-PAY-' . date('YmdHis') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    // Save pending payment record.
    // The amount stored in our database remains FCFA.
    $paymentSaved = $orderModel->create_payment_record(
        $order_id,
        $reference,
        $total_xof
    );

    if (!$paymentSaved) {

        error_log(
            'Could not save Paystack payment record for order ' . $order_id
        );

        $orderModel->cancel_pending_order($order_id);

        header('Location: ../checkout.php?error=payment_record_failed');
        exit;
    }

    // Prepare Paystack transaction.
    $paymentData = [
        'email' => $customer['email'],
        'amount' => $paystack_amount,
        'currency' => PAYSTACK_CURRENCY,
        'reference' => $reference,
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
            'order_id' => $order_id,
            'order_number' => $result['order_number'],
            'original_currency' => 'XOF',
            'original_amount' => $total_xof
        ]
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');

    if ($ch === false) {

        error_log('Could not initialize cURL for Paystack.');

        $orderModel->mark_payment_failed($reference);

        header('Location: ../checkout.php?error=payment_connection');
        exit;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($paymentData),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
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

    // Handle connection errors.
    if ($response === false || $curlError !== '') {

        error_log('Paystack connection error: ' . $curlError);

        $orderModel->mark_payment_failed($reference);

        header('Location: ../checkout.php?error=payment_connection');
        exit;
    }

    $paystackResponse = json_decode($response, true);

    // Check Paystack initialization response.
    if (
        $httpCode !== 200 ||
        !is_array($paystackResponse) ||
        empty($paystackResponse['status']) ||
        empty($paystackResponse['data']['authorization_url'])
    ) {

        error_log('Paystack initialization failed: HTTP ' . $httpCode);

        $orderModel->mark_payment_failed($reference);

        header('Location: ../checkout.php?error=payment_init_failed');
        exit;
    }

    // Redirect customer to Paystack.
    header('Location: ' . $paystackResponse['data']['authorization_url']);
    exit;

} catch (Throwable $e) {

    error_log('Payment initialization error: ' . $e->getMessage());

    // Cancel the order and restore reserved stock if necessary.
    if ($orderModel !== null && $order_id !== null) {
        $orderModel->cancel_pending_order($order_id);
    }

    header('Location: ../checkout.php?error=payment_error');
    exit;
}
?>
