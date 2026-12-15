<?php


/*
AI DECLARATION

AI contribution: 30%
Independent contribution: 70%

AI-assisted sections:
AI was used to assist with writing and correcting some PHP
methods for handling user account information and communicating
with the database. AI also helped identify errors and suggest
solutions during development.

My contribution:
I provided the requirements for how customer accounts should
be managed. I guided the implementation of user registration,
login and account-related operations, including the security
requirements I wanted, such as password hashing. I reviewed
the code, made decisions about the implementation and tested
the account functions to ensure they worked correctly.

*/

require_once __DIR__ . '/db_class.php';

class user_class
{
    private $db;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    // Register a new customer and create their cart
    public function register($full_name, $email, $phone, $password)
    {
        try {
            $this->db->beginTransaction();

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO final_user
                    (full_name, email, phone, password_hash, role)
                    VALUES (?, ?, ?, ?, 'customer')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $full_name,
                $email,
                $phone,
                $password_hash
            ]);

            $user_id = $this->db->lastInsertId();

            $cart_sql = "INSERT INTO final_cart (user_id) VALUES (?)";
            $cart_stmt = $this->db->prepare($cart_sql);
            $cart_stmt->execute([$user_id]);

            $this->db->commit();

            return $user_id;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Registration error: " . $e->getMessage());
            return false;
        }

    }

    // Log in a customer or administrator
    public function login($email, $password)
    {
        $sql = "SELECT user_id, full_name, email, phone,
                       password_hash, role, is_active
                FROM final_user
                WHERE email = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if (!$user || !$user['is_active']) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        unset($user['password_hash']);

        return $user;
    }

    // Get a user's details
    public function get_user($user_id)
    {
        $sql = "SELECT user_id, full_name, email, phone, role, is_active
                FROM final_user
                WHERE user_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$user_id]);

        return $stmt->fetch();
    }

    // Check whether an email is already registered
    public function email_exists($email)
    {
        $sql = "SELECT user_id FROM final_user WHERE email = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        return $stmt->fetch() !== false;
    }

    // Update customer contact details
    public function update_profile($user_id, $full_name, $email, $phone)
    {
        $sql = "UPDATE final_user
                SET full_name = ?, email = ?, phone = ?
                WHERE user_id = ?";

        $stmt = $this->db->prepare($sql);

        try {
            return $stmt->execute([
                $full_name,
                $email,
                $phone,
                $user_id
            ]);
        } catch (PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            return false;
        }
    }
}
?>
