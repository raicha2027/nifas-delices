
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

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../checkout.php');
    exit;
}

$delivery_method = $_POST['delivery_method'] ?? '';
$delivery_address = trim($_POST['delivery_address'] ?? '');
$customer_note = trim($_POST['customer_note'] ?? '');

if (!in_array($delivery_method, ['pickup', 'delivery'], true)) {
    header('Location: ../checkout.php?error=order');
    exit;
}

if ($delivery_method === 'delivery' && $delivery_address === '') {
    header('Location: ../checkout.php?error=delivery');
    exit;
}

$orderModel = new order_class();

$result = $orderModel->place_order(
    (int) $_SESSION['user_id'],
    $delivery_method,
    $delivery_address,
    $customer_note
);

if ($result['success']) {
    header(
        'Location: ../order_confirmation.php?id=' .
        (int) $result['order_id']
    );
    exit;
}

$error = 'order';

if (strpos($result['message'], 'empty') !== false) {
    $error = 'empty';
} elseif (strpos($result['message'], 'available') !== false) {
    $error = 'stock';
}

header('Location: ../checkout.php?error=' . $error);
exit;
?>
