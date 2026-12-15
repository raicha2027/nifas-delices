
<?php


/*
AI DECLARATION

AI contribution: 20%
Independent contribution: 80%

AI-assisted sections:
AI provided limited assistance with reviewing the PHP access
control process and explaining how administrator authentication
and session checks work.

My contribution:
I independently guided the security requirements for the
administrative section. I decided that only authorized
administrators should access the admin pages and that ordinary
customers must be prevented from accessing them. I reviewed
and tested the access control to ensure unauthorized users
were redirected away from administrative pages.

*/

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
