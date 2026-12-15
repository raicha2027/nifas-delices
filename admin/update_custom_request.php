
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the custom cake
request update code, including updating request information and statuses.

I independently provided the requirements for managing custom cake
requests, decided how the request process should work, reviewed the
code and tested the functionality.
*/


require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: custom-requests.php');
    exit;
}

// Verify CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: custom-requests.php?error=csrf');
    exit;
}

// Validate request ID
$requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);

$status = $_POST['request_status'] ?? '';
$quotedPriceInput = $_POST['quoted_price'] ?? '';
$adminNote = $_POST['admin_note'] ?? '';

$allowedStatuses = [
    'pending',
    'reviewing',
    'quoted',
    'rejected',
    'completed'
];

if (
    !$requestId ||
    $requestId < 1 ||
    !is_string($status) ||
    !in_array($status, $allowedStatuses, true) ||
    !is_string($quotedPriceInput) ||
    !is_string($adminNote)
) {
    header('Location: custom-requests.php?error=invalid');
    exit;
}

$quotedPriceInput = trim($quotedPriceInput);
$adminNote = trim($adminNote);

$quotedPrice = null;

if ($quotedPriceInput !== '') {
    if (
        !is_numeric($quotedPriceInput) ||
        !is_finite((float)$quotedPriceInput) ||
        (float)$quotedPriceInput <= 0 ||
        (float)$quotedPriceInput > 99999999
    ) {
        header("Location: custom-request-details.php?id=$requestId&error=1");
        exit;
    }

    $quotedPrice = (float)$quotedPriceInput;
}

// A quoted request must have a final price.
if ($status === 'quoted' && $quotedPrice === null) {
    header("Location: custom-request-details.php?id=$requestId&error=1");
    exit;
}

// Limit admin note length.
if (strlen($adminNote) > 2000) {
    header("Location: custom-request-details.php?id=$requestId&error=1");
    exit;
}

try {
    $pdo = db_connection::connect();
    $pdo->beginTransaction();

    // Lock the request first.
    $stmt = $pdo->prepare("
        SELECT request_id, request_status
        FROM final_custom_cake_request
        WHERE request_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $pdo->rollBack();
        header('Location: custom-requests.php?error=notfound');
        exit;
    }

    // Check whether a payment is pending or successful.
    $paymentStmt = $pdo->prepare("
        SELECT custom_payment_id
        FROM final_custom_cake_payment
        WHERE request_id = ?
        AND payment_status IN ('pending', 'successful')
        LIMIT 1
    ");

    $paymentStmt->execute([$requestId]);
    $existingPayment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

    if ($existingPayment || $request['request_status'] === 'accepted') {
        $pdo->rollBack();

        header("Location: custom-request-details.php?id=$requestId&payment_locked=1");
        exit;
    }

    // Update the request.
    $updateStmt = $pdo->prepare("
        UPDATE final_custom_cake_request
        SET
            request_status = ?,
            quoted_price = ?,
            admin_note = ?
        WHERE request_id = ?
    ");

    $updateStmt->execute([
        $status,
        $quotedPrice,
        $adminNote !== '' ? $adminNote : null,
        $requestId
    ]);

    $pdo->commit();

    header("Location: custom-request-details.php?id=$requestId&updated=1");
    exit;

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Custom request update error: ' . $e->getMessage());

    header("Location: custom-request-details.php?id=$requestId&error=1");
    exit;
}
?>
