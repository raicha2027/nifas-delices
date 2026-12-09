
<?php
session_start();

require_once __DIR__ . '/../classes/cart_class.php';
require_once __DIR__ . '/../core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../cart.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($submittedToken)) {
    header('Location: ../cart.php?error=invalid_request');
    exit;
}

$cart_item_id = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$cart_item_id || $cart_item_id < 1 || !$quantity || $quantity < 1) {
    header('Location: ../cart.php?error=quantity');
    exit;
}

$cartModel = new cart_class();

$result = $cartModel->update_quantity(
    (int) $_SESSION['user_id'],
    $cart_item_id,
    $quantity
);

if ($result['success']) {
    header('Location: ../cart.php?updated=1');
} else {
    header('Location: ../cart.php?error=stock');
}

exit;
?>
