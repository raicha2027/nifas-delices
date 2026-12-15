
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

require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/paystack_config.php';

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'customer'
) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../my-custom-requests.php');
    exit;
}

// CSRF protection
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    header('Location: ../my-custom-requests.php?error=invalid_request');
    exit;
}

$requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);

if (!$requestId) {
    header('Location: ../my-custom-requests.php?error=invalid_request');
    exit;
}

$pdo = db_connection::connect();
$userId = (int) $_SESSION['user_id'];

// Get the customer's email from the database.
$emailStmt = $pdo->prepare("
    SELECT email
    FROM final_user
    WHERE user_id = ?
    LIMIT 1
");

$emailStmt->execute([$userId]);
$customer = $emailStmt->fetch(PDO::FETCH_ASSOC);
$customerEmail = $customer['email'] ?? '';

if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    error_log('Custom cake payment failed: Invalid email for user ID ' . $userId);
    header('Location: ../my-custom-requests.php?error=invalid_email');
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock the customer's request.
    $stmt = $pdo->prepare("
        SELECT *
        FROM final_custom_cake_request
        WHERE request_id = ?
        AND user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$requestId, $userId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $pdo->rollBack();
        header('Location: ../my-custom-requests.php?error=request_not_found');
        exit;
    }

    if (
        $request['request_status'] !== 'quoted' ||
        $request['quoted_price'] === null ||
        (float) $request['quoted_price'] <= 0
    ) {
        $pdo->rollBack();
        header('Location: ../my-custom-requests.php?error=not_ready');
        exit;
    }

    // Check the latest pending or successful payment.
    $paymentStmt = $pdo->prepare("
        SELECT
            custom_payment_id,
            payment_status,
            authorization_url
        FROM final_custom_cake_payment
        WHERE request_id = ?
        AND payment_status IN ('pending', 'successful')
        ORDER BY custom_payment_id DESC
        LIMIT 1
        FOR UPDATE
    ");

    $paymentStmt->execute([$requestId]);
    $existingPayment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

    if ($existingPayment) {

        if ($existingPayment['payment_status'] === 'successful') {
            $pdo->commit();
            header('Location: ../my-custom-requests.php?payment=already_paid');
            exit;
        }

        // If a payment URL was already saved, reuse that same payment session.
        if (!empty($existingPayment['authorization_url'])) {
            $authorizationUrl = $existingPayment['authorization_url'];

            $pdo->commit();

            header('Location: ' . $authorizationUrl);
            exit;
        }

        // Older pending records may not have a saved Paystack URL.
        // Mark that old attempt as failed so a fresh attempt can be created.
        $failOldPayment = $pdo->prepare("
            UPDATE final_custom_cake_payment
            SET payment_status = 'failed'
            WHERE custom_payment_id = ?
            AND payment_status = 'pending'
        ");

        $failOldPayment->execute([
            $existingPayment['custom_payment_id']
        ]);
    }

    $amount = round((float) $request['quoted_price'], 2);
    $paystackAmount = convert_xof_to_paystack_amount($amount);

    if ($paystackAmount <= 0) {
        $pdo->rollBack();
        header('Location: ../my-custom-requests.php?error=invalid_amount');
        exit;
    }

    $reference = 'ND-CUSTOM-' . date('YmdHis') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    // Store the original amount in FCFA.
    $insertStmt = $pdo->prepare("
        INSERT INTO final_custom_cake_payment (
            request_id,
            user_id,
            payment_reference,
            amount,
            paystack_amount,
            paystack_currency,
            payment_method,
            payment_status
        )
        VALUES (?, ?, ?, ?, ?, 'GHS', 'Paystack Test (GHS)', 'pending')
    ");

    $insertStmt->execute([
        $requestId,
        $userId,
        $reference,
        $amount,
        $paystackAmount
    ]);

    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Custom cake payment database error: ' . $e->getMessage());

    header('Location: ../my-custom-requests.php?error=payment_error');
    exit;
}

// Initialize the payment with Paystack.
$payload = [
    'email' => $customerEmail,
    'amount' => $paystackAmount,
    'currency' => PAYSTACK_CURRENCY,
    'reference' => $reference,
    'callback_url' => 'http://169.239.251.102:442/~raicha.ibrahim/E-commerce/nifas-delices/custom-cake-payment-callback.php',
    'metadata' => [
        'custom_request_id' => $requestId,
        'user_id' => $userId,
        'original_currency' => 'XOF',
        'original_amount' => $amount
    ]
];

$jsonPayload = json_encode($payload);

if ($jsonPayload === false) {
    $updateStmt = $pdo->prepare("
        UPDATE final_custom_cake_payment
        SET payment_status = 'failed'
        WHERE payment_reference = ?
        AND payment_status = 'pending'
    ");
    $updateStmt->execute([$reference]);

    error_log('Custom cake payment failed: Could not encode Paystack payload.');

    header('Location: ../my-custom-requests.php?error=payment_init_failed');
    exit;
}

$ch = curl_init('https://api.paystack.co/transaction/initialize');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $jsonPayload,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
        'Cache-Control: no-cache'
    ],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

$result = is_string($response) ? json_decode($response, true) : null;

if (
    $curlError ||
    $httpCode !== 200 ||
    !is_array($result) ||
    empty($result['status']) ||
    empty($result['data']['authorization_url'])
) {
    $updateStmt = $pdo->prepare("
        UPDATE final_custom_cake_payment
        SET payment_status = 'failed'
        WHERE payment_reference = ?
        AND payment_status = 'pending'
    ");
    $updateStmt->execute([$reference]);

    error_log(
        'Custom cake Paystack initialization failed. ' .
        'HTTP Code: ' . $httpCode .
        ' | cURL Error: ' . $curlError .
        ' | Paystack Response: ' . (is_string($response) ? $response : 'No response')
    );

    header('Location: ../my-custom-requests.php?error=payment_init_failed');
    exit;
}

// Save the Paystack page URL so the customer can return to it later.
$authorizationUrl = $result['data']['authorization_url'];

$urlParts = parse_url($authorizationUrl);

if (
    !is_array($urlParts) ||
    ($urlParts['scheme'] ?? '') !== 'https' ||
    ($urlParts['host'] ?? '') !== 'checkout.paystack.com'
) {
    $updateStmt = $pdo->prepare("
        UPDATE final_custom_cake_payment
        SET payment_status = 'failed'
        WHERE payment_reference = ?
        AND payment_status = 'pending'
    ");
    $updateStmt->execute([$reference]);

    error_log('Custom cake payment failed: Invalid Paystack authorization URL.');

    header('Location: ../my-custom-requests.php?error=payment_init_failed');
    exit;
}

$saveUrlStmt = $pdo->prepare("
    UPDATE final_custom_cake_payment
    SET authorization_url = ?
    WHERE payment_reference = ?
    AND payment_status = 'pending'
");

$saveUrlStmt->execute([
    $authorizationUrl,
    $reference
]);

if ($saveUrlStmt->rowCount() !== 1) {
    error_log('Could not save Paystack authorization URL for reference: ' . $reference);
}

// Redirect customer to Paystack.
header('Location: ' . $authorizationUrl);
exit;
