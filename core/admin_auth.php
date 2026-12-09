
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication: user must be logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Authorization: only administrators can access admin pages.
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('403 Forbidden: You do not have permission to access this page.');
}

?>
