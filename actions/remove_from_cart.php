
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

if (!$cart_item_id || $cart_item_id < 1) {
    header('Location: ../cart.php');
    exit;
}

$cartModel = new cart_class();

$removed = $cartModel->remove_item(
    (int) $_SESSION['user_id'],
    $cart_item_id
);

if ($removed) {
    header('Location: ../cart.php?removed=1');
} else {
    header('Location: ../cart.php?error=remove');
}

exit;
?>
