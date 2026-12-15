<?php


/*
AI DECLARATION

AI contribution: 35%
Independent contribution: 65%

AI-assisted sections:
AI was used to assist with writing and correcting some PHP
class methods, database operations and application logic.
AI also helped identify errors and suggest solutions during
development.

My contribution:
I provided the system requirements and guided how the
different classes should work together. I used the structure
and ideas from my Shoppn lab as a reference, decided how
database operations and application processes should be
handled, reviewed the code and tested the implemented
functions.

*/


require_once __DIR__ . '/../core/db_cred.php';

class db_connection
{
    private static $pdo = null;

    public static function connect()
    {
        if (self::$pdo === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST .
                       ";dbname=" . DB_NAME .
                       ";charset=utf8mb4";

                self::$pdo = new PDO($dsn, DB_USER, DB_PASS);

                self::$pdo->setAttribute(
                    PDO::ATTR_ERRMODE,
                    PDO::ERRMODE_EXCEPTION
                );

                self::$pdo->setAttribute(
                    PDO::ATTR_DEFAULT_FETCH_MODE,
                    PDO::FETCH_ASSOC
                );

                self::$pdo->setAttribute(
                    PDO::ATTR_EMULATE_PREPARES,
                    false
                );

            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                die("Unable to connect to the database. Please try again later.");
            }
        }

        return self::$pdo;
    }
}