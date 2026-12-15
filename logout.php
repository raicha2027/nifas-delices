
<?php


/*
AI DECLARATION

AI contribution: 20%
Independent contribution: 80%

AI-assisted sections:
AI provided limited assistance with reviewing the logout
process and explaining session termination in PHP.

My contribution:
I independently handled most of the logout implementation.
I determined how the logout process should work, including
ending the customer's session and redirecting the user after
logging out. I also reviewed and tested the functionality
to confirm that users were properly logged out.

*/


session_start();

$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;
