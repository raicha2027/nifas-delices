
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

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

require_once __DIR__ . '/db_class.php';

class cart_class
{
    private $db;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    // Get the customer's cart or create one if it does not exist
    private function get_or_create_cart($user_id)
    {
        $stmt = $this->db->prepare(
            "SELECT cart_id
             FROM final_cart
             WHERE user_id = ?"
        );

        $stmt->execute([$user_id]);

        $cart = $stmt->fetch();

        if ($cart) {
            return $cart['cart_id'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO final_cart (user_id)
             VALUES (?)"
        );

        $stmt->execute([$user_id]);

        return $this->db->lastInsertId();
    }

    // Add a product to the cart
    public function add_item($user_id, $product_id, $quantity = 1)
    {
        $quantity = (int)$quantity;
        $product_id = (int)$product_id;
        $user_id = (int)$user_id;

        if ($quantity < 1) {
            return [
                'success' => false,
                'message' => 'Invalid quantity.'
            ];
        }

        try {
            $this->db->beginTransaction();

            // Get or create the customer's cart first
            $cart_id = $this->get_or_create_cart($user_id);

            // Lock the product while checking its available stock
            $stmt = $this->db->prepare(
                "SELECT
                    product_id,
                    stock_quantity,
                    reserved_quantity,
                    is_available
                 FROM final_product
                 WHERE product_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product || !(int)$product['is_available']) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'This product is not available.'
                ];
            }

            // Calculate stock customers can still purchase
            $available_stock =
                (int)$product['stock_quantity'] -
                (int)$product['reserved_quantity'];

            if ($available_stock < 1) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'This product is currently out of stock.'
                ];
            }

            // Check whether the product is already in the cart
            $stmt = $this->db->prepare(
                "SELECT cart_item_id, quantity
                 FROM final_cart_item
                 WHERE cart_id = ?
                   AND product_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$cart_id, $product_id]);
            $existing = $stmt->fetch();

            $new_quantity = $quantity;

            if ($existing) {
                $new_quantity += (int)$existing['quantity'];
            }

            if ($new_quantity > $available_stock) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Only ' . $available_stock . ' item(s) currently available.'
                ];
            }

            if ($existing) {
                $stmt = $this->db->prepare(
                    "UPDATE final_cart_item
                     SET quantity = ?
                     WHERE cart_item_id = ?"
                );

                $stmt->execute([
                    $new_quantity,
                    $existing['cart_item_id']
                ]);
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO final_cart_item
                        (cart_id, product_id, quantity)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $cart_id,
                    $product_id,
                    $quantity
                ]);
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Product added to your cart.'
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Add to cart error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to add this product to your cart.'
            ];
        }
    }

    // Get all items in a customer's cart
    public function get_cart_items($user_id)
    {
        $stmt = $this->db->prepare(
            "SELECT
                ci.cart_item_id,
                ci.quantity,
                p.product_id,
                p.product_name,
                p.description,
                p.price,
                p.product_image,
                p.stock_quantity,
                p.reserved_quantity,
                (p.stock_quantity - p.reserved_quantity) AS available_stock,
                p.is_available
             FROM final_cart c
             INNER JOIN final_cart_item ci
                ON c.cart_id = ci.cart_id
             INNER JOIN final_product p
                ON ci.product_id = p.product_id
             WHERE c.user_id = ?
             ORDER BY ci.added_at DESC"
        );

        $stmt->execute([$user_id]);

        return $stmt->fetchAll();
    }

    // Count all items in the customer's cart
    public function get_cart_item_count($user_id)
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(ci.quantity), 0) AS item_count
             FROM final_cart c
             INNER JOIN final_cart_item ci
                ON c.cart_id = ci.cart_id
             WHERE c.user_id = ?"
        );

        $stmt->execute([(int)$user_id]);
        $result = $stmt->fetch();

        return (int)($result['item_count'] ?? 0);
    }

    // Update the quantity of a cart item
    public function update_quantity($user_id, $cart_item_id, $quantity)
    {
        $quantity = (int)$quantity;

        if ($quantity < 1) {
            return [
                'success' => false,
                'message' => 'Quantity must be at least 1.'
            ];
        }

        try {
            $this->db->beginTransaction();

            // Find the cart item and lock its product
            $stmt = $this->db->prepare(
                "SELECT
                    ci.cart_item_id,
                    ci.product_id,
                    p.stock_quantity,
                    p.reserved_quantity,
                    p.is_available
                 FROM final_cart_item ci
                 INNER JOIN final_cart c
                    ON ci.cart_id = c.cart_id
                 INNER JOIN final_product p
                    ON ci.product_id = p.product_id
                 WHERE ci.cart_item_id = ?
                   AND c.user_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([
                $cart_item_id,
                $user_id
            ]);

            $item = $stmt->fetch();

            if (!$item) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Cart item not found.'
                ];
            }

            if (!(int)$item['is_available']) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'This product is no longer available.'
                ];
            }

            $available_stock =
                (int)$item['stock_quantity'] -
                (int)$item['reserved_quantity'];

            if ($available_stock < 1 || $quantity > $available_stock) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Only ' . max(0, $available_stock) . ' item(s) currently available.'
                ];
            }

            $stmt = $this->db->prepare(
                "UPDATE final_cart_item
                 SET quantity = ?
                 WHERE cart_item_id = ?"
            );

            $stmt->execute([
                $quantity,
                $cart_item_id
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Cart updated successfully.'
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Update cart quantity error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update your cart. Please try again.'
            ];
        }
    }

    // Remove an item from the customer's cart
    public function remove_item($user_id, $cart_item_id)
    {
        $stmt = $this->db->prepare(
            "DELETE ci
             FROM final_cart_item ci
             INNER JOIN final_cart c
                ON ci.cart_id = c.cart_id
             WHERE ci.cart_item_id = ?
               AND c.user_id = ?"
        );

        $stmt->execute([
            $cart_item_id,
            $user_id
        ]);

        return $stmt->rowCount() > 0;
    }
}
