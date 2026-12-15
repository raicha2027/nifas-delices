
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

require_once __DIR__ . '/../classes/order_class.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/paystack_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../checkout.php');
    exit;
}

// CSRF validation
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

$user_id = (int)$_SESSION['user_id'];

$orderModel = null;
$order_id = null;
$payment_record_created = false;

try {
    $orderModel = new order_class();
    $db = db_connection::connect();

    // Get customer email
    $stmt = $db->prepare("
        SELECT email
        FROM final_user
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->execute([$user_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$customer ||
        !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)
    ) {
        header('Location: ../checkout.php?error=invalid_email');
        exit;
    }

    // Check whether this is a retry or a new checkout
    $retry_order_id = filter_input(
        INPUT_POST,
        'retry_order_id',
        FILTER_VALIDATE_INT
    );

    if ($retry_order_id) {

        // Prepare the existing order for another payment attempt
        $result = $orderModel->reserve_order_for_retry(
            $retry_order_id,
            $user_id
        );

        if (!$result['success']) {
            header('Location: ../my-orders.php?error=retry_failed');
            exit;
        }

        $order_id = (int)$result['order_id'];
        $total_xof = (float)$result['total_amount'];

        $order = $orderModel->get_order($order_id, $user_id);

        if (!$order) {
            header('Location: ../my-orders.php?error=order_not_found');
            exit;
        }

        $order_number = $order['order_number'];

    } else {

        // Normal checkout validation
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

        if (!in_array($delivery_method, ['pickup', 'delivery'], true)) {
            header('Location: ../checkout.php?error=invalid_delivery');
            exit;
        }

        if ($delivery_method === 'delivery' && $delivery_address === '') {
            header('Location: ../checkout.php?error=missing_address');
            exit;
        }

        // Create a new order without reserving stock
        $result = $orderModel->create_pending_order(
            $user_id,
            $delivery_method,
            $delivery_address,
            $customer_note
        );

        if (!$result['success']) {
            die('ORDER ERROR: ' . htmlspecialchars($result['message'] ?? 'Unknown error'));  
        }

        $order_id = (int)$result['order_id'];
        $total_xof = (float)$result['total_amount'];
        $order_number = $result['order_number'];
    }

    // Convert FCFA to Paystack GHS pesewas
    $paystack_amount = convert_xof_to_paystack_amount($total_xof);

    if ($paystack_amount < 1) {
        if (!$retry_order_id) {
            $orderModel->cancel_pending_order($order_id);
        }

        header('Location: ../checkout.php?error=invalid_amount');
        exit;
    }

    // Generate a fresh reference for every attempt
    $reference = 'ND-PAY-' . date('YmdHis') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    // Save payment attempt
    $paymentSaved = $orderModel->create_payment_record(
        $order_id,
        $reference,
        $total_xof
    );

    if (!$paymentSaved) {
        error_log('Could not save payment record for order ' . $order_id);

        header('Location: ../my-orders.php?error=payment_record_failed');
        exit;
    }

    $payment_record_created = true;

    // Prepare Paystack transaction
    $paymentData = [
        'email' => $customer['email'],
        'amount' => $paystack_amount,
        'currency' => PAYSTACK_CURRENCY,
        'reference' => $reference,
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
            'order_id' => $order_id,
            'order_number' => $order_number,
            'original_currency' => 'XOF',
            'original_amount' => $total_xof
        ]
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');

    if ($ch === false) {
        error_log('Could not initialize cURL for Paystack.');

        // Keep the payment pending because its status is uncertain.
        header('Location: ../my-orders.php?error=payment_connection');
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

    // A connection failure does not prove that Paystack did not initialize.
    if ($response === false || $curlError !== '') {
        error_log('Paystack connection error: ' . $curlError);

        header('Location: ../my-orders.php?error=payment_connection');
        exit;
    }

    $paystackResponse = json_decode($response, true);

    if (
        $httpCode !== 200 ||
        !is_array($paystackResponse) ||
        empty($paystackResponse['status']) ||
        empty($paystackResponse['data']['authorization_url'])
    ) {
        error_log('Paystack initialization failed: HTTP ' . $httpCode);

        // Leave the attempt pending until its status is checked.
        header('Location: ../my-orders.php?error=payment_init_failed');
        exit;
    }

    // Redirect to Paystack
    header('Location: ' . $paystackResponse['data']['authorization_url']);
    exit;

} catch (Throwable $e) {

    error_log('Payment initialization error: ' . $e->getMessage());

    // Do not automatically cancel an order if a payment attempt
    // may already have been created at Paystack.
    if ($orderModel !== null && $order_id !== null && !$payment_record_created) {
        $orderModel->cancel_pending_order($order_id);
    }

    header('Location: ../my-orders.php?error=payment_error');
    exit;
}
?>
