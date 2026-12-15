
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the application
initialization code and debugging errors.

I independently provided the application requirements, guided the setup
process, reviewed the code and tested the functionality.
*/

// Start the session if one has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load the database connection class
require_once __DIR__ . '/../classes/db_class.php';

// Create the database connection
$pdo = db_connection::connect();

?>
