
<?php
session_start();

require_once __DIR__ . '/../classes/cart_class.php';
require_once __DIR__ . '/../core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../products.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($submittedToken)) {
    header('Location: ../cart.php?error=invalid_request');
    exit;
}

$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    header('Location: ../products.php');
    exit;
}

$cartModel = new cart_class();

$result = $cartModel->add_item(
    (int) $_SESSION['user_id'],
    $product_id,
    1
);

if ($result['success']) {
    header('Location: ../cart.php?added=1');
} else {
    header('Location: ../product-details.php?id=' . $product_id . '&error=1');
}

exit;
?>
