
<?php

// Start the session if one has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load the database connection class
require_once __DIR__ . '/../classes/db_class.php';

// Create the database connection
$pdo = db_connection::connect();

?>
