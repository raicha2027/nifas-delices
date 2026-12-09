
<?php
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
            "SELECT cart_id FROM final_cart WHERE user_id = ?"
        );
        $stmt->execute([$user_id]);

        $cart = $stmt->fetch();

        if ($cart) {
            return $cart['cart_id'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO final_cart (user_id) VALUES (?)"
        );
        $stmt->execute([$user_id]);

        return $this->db->lastInsertId();
    }

    // Add a product to the cart
    public function add_item($user_id, $product_id, $quantity = 1)
    {
        if ($quantity < 1) {
            return ['success' => false, 'message' => 'Invalid quantity.'];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT product_id, stock_quantity, is_available
                 FROM final_product
                 WHERE product_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product || !$product['is_available']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'This product is not available.'];
            }

            $cart_id = $this->get_or_create_cart($user_id);

            $stmt = $this->db->prepare(
                "SELECT cart_item_id, quantity
                 FROM final_cart_item
                 WHERE cart_id = ? AND product_id = ?"
            );
            $stmt->execute([$cart_id, $product_id]);
            $existing = $stmt->fetch();

            $new_quantity = $quantity;

            if ($existing) {
                $new_quantity += (int) $existing['quantity'];
            }

            if ($new_quantity > (int) $product['stock_quantity']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'There is not enough stock for that quantity.'];
            }

            if ($existing) {
                $stmt = $this->db->prepare(
                    "UPDATE final_cart_item
                     SET quantity = ?
                     WHERE cart_item_id = ?"
                );
                $stmt->execute([$new_quantity, $existing['cart_item_id']]);
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO final_cart_item (cart_id, product_id, quantity)
                     VALUES (?, ?, ?)"
                );
                $stmt->execute([$cart_id, $product_id, $quantity]);
            }

            $this->db->commit();

            return ['success' => true, 'message' => 'Product added to your cart.'];

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Add to cart error: " . $e->getMessage());

            return ['success' => false, 'message' => 'Unable to add this product to your cart.'];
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
                p.is_available
             FROM final_cart c
             INNER JOIN final_cart_item ci ON c.cart_id = ci.cart_id
             INNER JOIN final_product p ON ci.product_id = p.product_id
             WHERE c.user_id = ?
             ORDER BY ci.added_at DESC"
        );

        $stmt->execute([$user_id]);

        return $stmt->fetchAll();
    }

    public function get_cart_item_count($user_id)
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(ci.quantity), 0) AS item_count
             FROM final_cart c
             INNER JOIN final_cart_item ci ON c.cart_id = ci.cart_id
             WHERE c.user_id = ?"
        );
        $stmt->execute([(int) $user_id]);
        $result = $stmt->fetch();

        return (int) ($result['item_count'] ?? 0);
    }

    // Update the quantity of a cart item
    public function update_quantity($user_id, $cart_item_id, $quantity)
    {
        if ($quantity < 1) {
            return ['success' => false, 'message' => 'Quantity must be at least 1.'];
        }

        $stmt = $this->db->prepare(
            "SELECT ci.cart_item_id, p.stock_quantity, p.is_available
             FROM final_cart_item ci
             INNER JOIN final_cart c ON ci.cart_id = c.cart_id
             INNER JOIN final_product p ON ci.product_id = p.product_id
             WHERE ci.cart_item_id = ? AND c.user_id = ?"
        );

        $stmt->execute([$cart_item_id, $user_id]);
        $item = $stmt->fetch();

        if (!$item) {
            return ['success' => false, 'message' => 'Cart item not found.'];
        }

        if (!$item['is_available'] || $quantity > (int) $item['stock_quantity']) {
            return ['success' => false, 'message' => 'The requested quantity is not available.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE final_cart_item
             SET quantity = ?
             WHERE cart_item_id = ?"
        );

        $stmt->execute([$quantity, $cart_item_id]);

        return ['success' => true, 'message' => 'Cart updated successfully.'];
    }

    // Remove an item from the customer's cart
    public function remove_item($user_id, $cart_item_id)
    {
        $stmt = $this->db->prepare(
            "DELETE ci FROM final_cart_item ci
             INNER JOIN final_cart c ON ci.cart_id = c.cart_id
             WHERE ci.cart_item_id = ? AND c.user_id = ?"
        );

        $stmt->execute([$cart_item_id, $user_id]);

        return $stmt->rowCount() > 0;
    }
}
?>
