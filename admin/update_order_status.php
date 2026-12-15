
<?php

/*
AI Declaration:

AI contribution: 30%
Independent contribution: 70%

AI provided assistance with reviewing and correcting parts of the
order status update code.

I independently decided which order statuses the administrator
should manage, reviewed the implementation and tested it.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

// Verify CSRF token.
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: orders.php?error=csrf');
    exit;
}

// Validate order ID.
$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

$allowed_statuses = [
    'pending',
    'confirmed',
    'preparing',
    'ready',
    'out_for_delivery',
    'completed',
    'cancelled'
];

$status = $_POST['order_status'] ?? '';

if (
    !$order_id ||
    $order_id < 1 ||
    !in_array($status, $allowed_statuses, true)
) {
    header('Location: orders.php?error=invalid');
    exit;
}

try {
    $db = db_connection::connect();

    // Confirm that the order exists.
    $check = $db->prepare("
        SELECT order_id
        FROM final_order
        WHERE order_id = ?
    ");

    $check->execute([$order_id]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        header('Location: orders.php?error=notfound');
        exit;
    }

    // Only allow completed status when a successful payment exists.
    if ($status === 'completed') {

        $paymentCheck = $db->prepare("
            SELECT payment_id
            FROM final_payment
            WHERE order_id = ?
              AND payment_status = 'successful'
            LIMIT 1
        ");

        $paymentCheck->execute([$order_id]);

        if (!$paymentCheck->fetch(PDO::FETCH_ASSOC)) {
            header(
                "Location: order_details.php?id=" .
                $order_id . "&error=unpaid"
            );
            exit;
        }
    }

    // Update order status.
    $stmt = $db->prepare("
        UPDATE final_order
        SET order_status = ?
        WHERE order_id = ?
    ");

    $stmt->execute([$status, $order_id]);

    header("Location: order_details.php?id=" . $order_id . "&updated=1");
    exit;

} catch (Throwable $e) {
    error_log('Order status update error: ' . $e->getMessage());

    header("Location: order_details.php?id=" . $order_id . "&error=1");
    exit;
}
?>
