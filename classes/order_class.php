
<?php
require_once __DIR__ . '/db_class.php';

class order_class
{
    private $db;
    private $delivery_fee = 2000;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    public function get_delivery_fee()
    {
        return $this->delivery_fee;
    }

    // Create a pending order and reserve its stock
    public function create_pending_order(
        $user_id,
        $delivery_method,
        $delivery_address,
        $customer_note
    ) {
        if (!in_array($delivery_method, ['pickup', 'delivery'], true)) {
            return ['success' => false, 'message' => 'Invalid delivery method.'];
        }

        if ($delivery_method === 'delivery' && trim($delivery_address) === '') {
            return ['success' => false, 'message' => 'Please provide your delivery address.'];
        }

        if ($delivery_method === 'pickup') {
            $delivery_address = null;
        }

        $delivery_address = trim($delivery_address ?? '');
        $customer_note = trim($customer_note ?? '');

        try {
            $this->db->beginTransaction();

            // Lock the customer's cart
            $stmt = $this->db->prepare("
                SELECT cart_id
                FROM final_cart
                WHERE user_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$user_id]);

            // Prevent another pending order
            $stmt = $this->db->prepare("
                SELECT order_id
                FROM final_order
                WHERE user_id = ?
                  AND order_status = 'pending'
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$user_id]);

            if ($stmt->fetch()) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'You already have a pending payment. Please complete it before placing another order.'
                ];
            }

            // Get cart items and lock the products
            $stmt = $this->db->prepare("
                SELECT
                    ci.cart_item_id,
                    ci.product_id,
                    ci.quantity,
                    p.product_name,
                    p.price,
                    p.stock_quantity,
                    p.is_available
                FROM final_cart c
                INNER JOIN final_cart_item ci
                    ON c.cart_id = ci.cart_id
                INNER JOIN final_product p
                    ON ci.product_id = p.product_id
                WHERE c.user_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll();

            if (empty($items)) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Your shopping cart is empty.'
                ];
            }

            // Calculate subtotal and check stock
            $subtotal = 0;

            foreach ($items as $item) {
                if (
                    (int)$item['is_available'] !== 1 ||
                    (int)$item['quantity'] < 1 ||
                    (int)$item['quantity'] > (int)$item['stock_quantity']
                ) {
                    $this->db->rollBack();

                    return [
                        'success' => false,
                        'message' => 'One or more products are no longer available in the requested quantity.'
                    ];
                }

                $subtotal += (float)$item['price'] * (int)$item['quantity'];
            }

            $subtotal = round($subtotal, 2);

            $delivery = $delivery_method === 'delivery'
                ? $this->delivery_fee
                : 0;

            $total = round($subtotal + $delivery, 2);

            // Generate unique order number
            $order_number = 'ND-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(4)));

            // Create pending order
            $stmt = $this->db->prepare("
                INSERT INTO final_order (
                    user_id,
                    order_number,
                    subtotal,
                    delivery_fee,
                    total_amount,
                    delivery_method,
                    delivery_address,
                    customer_note,
                    order_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");

            $stmt->execute([
                $user_id,
                $order_number,
                $subtotal,
                $delivery,
                $total,
                $delivery_method,
                $delivery_address,
                $customer_note !== '' ? $customer_note : null
            ]);

            $order_id = (int)$this->db->lastInsertId();

            // Save the ordered products
            $insertItem = $this->db->prepare("
                INSERT INTO final_order_item (
                    order_id,
                    product_id,
                    product_name,
                    unit_price,
                    quantity,
                    line_total
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            // Reserve stock for this pending order
            $updateStock = $this->db->prepare("
                UPDATE final_product
                SET
                    stock_quantity = stock_quantity - ?,
                    is_available = CASE
                        WHEN stock_quantity - ? <= 0 THEN 0
                        ELSE is_available
                    END
                WHERE product_id = ?
                  AND stock_quantity >= ?
                  AND is_available = 1
            ");

            foreach ($items as $item) {
                $quantity = (int)$item['quantity'];
                $price = (float)$item['price'];

                $insertItem->execute([
                    $order_id,
                    $item['product_id'],
                    $item['product_name'],
                    $price,
                    $quantity,
                    round($price * $quantity, 2)
                ]);

                $updateStock->execute([
                    $quantity,
                    $quantity,
                    $item['product_id'],
                    $quantity
                ]);

                if ($updateStock->rowCount() !== 1) {
                    throw new Exception('Product stock could not be reserved.');
                }
            }

            $this->db->commit();

            return [
                'success' => true,
                'order_id' => $order_id,
                'order_number' => $order_number,
                'total_amount' => $total
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Pending order error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Could not create your order. Please try again.'
            ];
        }
    }

    // Save a pending Paystack payment
    public function create_payment_record($order_id, $reference, $amount)
    {
        $stmt = $this->db->prepare("
            INSERT INTO final_payment (
                order_id,
                payment_method,
                payment_reference,
                amount,
                payment_status
            )
            VALUES (?, 'Paystack Test (GHS)', ?, ?, 'pending')
        ");

        return $stmt->execute([
            $order_id,
            $reference,
            $amount
        ]);
    }

    // Get payment using its unique reference
    public function get_payment_by_reference($reference)
    {
        $stmt = $this->db->prepare("
            SELECT
                p.*,
                o.user_id,
                o.order_number,
                o.total_amount,
                o.order_status
            FROM final_payment p
            INNER JOIN final_order o
                ON p.order_id = o.order_id
            WHERE p.payment_reference = ?
            LIMIT 1
        ");

        $stmt->execute([$reference]);

        return $stmt->fetch();
    }

    // Get payment information for a specific order
    public function get_payment_by_order_id($order_id)
    {
        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM final_payment
                WHERE order_id = ?
                ORDER BY payment_id DESC
                LIMIT 1
            ");

            $stmt->execute([(int)$order_id]);

            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log('Get payment by order ID error: ' . $e->getMessage());
            return false;
        }
    }

    // Confirm payment after Paystack verification
    public function mark_payment_successful($reference)
    {
        try {
            $this->db->beginTransaction();

            // Lock payment record
            $stmt = $this->db->prepare("
                SELECT *
                FROM final_payment
                WHERE payment_reference = ?
                FOR UPDATE
            ");

            $stmt->execute([$reference]);
            $payment = $stmt->fetch();

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            // Prevent duplicate processing
            if ($payment['payment_status'] === 'successful') {
                $this->db->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $order_id = (int)$payment['order_id'];

            // Lock and check order
            $stmt = $this->db->prepare("
                SELECT order_status
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            // Mark payment successful
            $stmt = $this->db->prepare("
                UPDATE final_payment
                SET
                    payment_status = 'successful',
                    paid_at = NOW()
                WHERE payment_reference = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([$reference]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            // Confirm order
            $stmt = $this->db->prepare("
                UPDATE final_order
                SET order_status = 'confirmed'
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            // Delete cart items fully included in this order
            $stmt = $this->db->prepare("
                DELETE ci
                FROM final_cart_item ci
                INNER JOIN final_cart c
                    ON ci.cart_id = c.cart_id
                INNER JOIN final_order o
                    ON o.user_id = c.user_id
                INNER JOIN final_order_item oi
                    ON oi.order_id = o.order_id
                   AND oi.product_id = ci.product_id
                WHERE o.order_id = ?
                  AND ci.quantity <= oi.quantity
            ");

            $stmt->execute([$order_id]);

            // Reduce quantities for items with extra units remaining
            $stmt = $this->db->prepare("
                UPDATE final_cart_item ci
                INNER JOIN final_cart c
                    ON ci.cart_id = c.cart_id
                INNER JOIN final_order o
                    ON o.user_id = c.user_id
                INNER JOIN final_order_item oi
                    ON oi.order_id = o.order_id
                   AND oi.product_id = ci.product_id
                SET ci.quantity = ci.quantity - oi.quantity
                WHERE o.order_id = ?
                  AND ci.quantity > oi.quantity
            ");

            $stmt->execute([$order_id]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Payment success update error: " . $e->getMessage());

            return false;
        }
    }

    // Mark failed payment and restore reserved stock
    public function mark_payment_failed($reference)
    {
        try {
            $this->db->beginTransaction();

            // Lock payment record
            $stmt = $this->db->prepare("
                SELECT *
                FROM final_payment
                WHERE payment_reference = ?
                FOR UPDATE
            ");

            $stmt->execute([$reference]);
            $payment = $stmt->fetch();

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            // Prevent stock from being restored more than once
            if ($payment['payment_status'] !== 'pending') {
                $this->db->commit();

                return $payment['payment_status'] === 'failed';
            }

            $order_id = (int)$payment['order_id'];

            // Lock and check order
            $stmt = $this->db->prepare("
                SELECT order_status
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            // Get reserved products
            $stmt = $this->db->prepare("
                SELECT product_id, quantity
                FROM final_order_item
                WHERE order_id = ?
            ");

            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();

            // Restore reserved stock
            $restoreStock = $this->db->prepare("
                UPDATE final_product
                SET
                    stock_quantity = stock_quantity + ?,
                    is_available = 1
                WHERE product_id = ?
            ");

            foreach ($items as $item) {
                if ($item['product_id'] !== null) {
                    $restoreStock->execute([
                        (int)$item['quantity'],
                        (int)$item['product_id']
                    ]);
                }
            }

            // Mark payment failed
            $stmt = $this->db->prepare("
                UPDATE final_payment
                SET payment_status = 'failed'
                WHERE payment_reference = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([$reference]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Payment status could not be updated.');
            }

            // Cancel order
            $stmt = $this->db->prepare("
                UPDATE final_order
                SET order_status = 'cancelled'
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Order could not be cancelled.');
            }

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Payment failure update error: " . $e->getMessage());

            return false;
        }
    }

    // Cancel an order and restore its reserved stock
    public function cancel_pending_order($order_id)
    {
        try {
            $this->db->beginTransaction();

            // Lock payment records first
            $stmt = $this->db->prepare("
                SELECT payment_status
                FROM final_payment
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $payments = $stmt->fetchAll();

            foreach ($payments as $payment) {
                if ($payment['payment_status'] === 'successful') {
                    $this->db->rollBack();
                    return false;
                }
            }

            // Lock and check order
            $stmt = $this->db->prepare("
                SELECT order_status
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            // Get reserved products
            $stmt = $this->db->prepare("
                SELECT product_id, quantity
                FROM final_order_item
                WHERE order_id = ?
            ");

            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();

            // Restore reserved stock
            $restoreStock = $this->db->prepare("
                UPDATE final_product
                SET
                    stock_quantity = stock_quantity + ?,
                    is_available = 1
                WHERE product_id = ?
            ");

            foreach ($items as $item) {
                if ($item['product_id'] !== null) {
                    $restoreStock->execute([
                        (int)$item['quantity'],
                        (int)$item['product_id']
                    ]);
                }
            }

            // Mark pending payments as failed
            $stmt = $this->db->prepare("
                UPDATE final_payment
                SET payment_status = 'failed'
                WHERE order_id = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            // Cancel order
            $stmt = $this->db->prepare("
                UPDATE final_order
                SET order_status = 'cancelled'
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Order could not be cancelled.');
            }

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Order cancellation error: " . $e->getMessage());

            return false;
        }
    }

    // Get an order belonging to a specific customer
    public function get_order($order_id, $user_id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM final_order
            WHERE order_id = ?
              AND user_id = ?
        ");

        $stmt->execute([$order_id, $user_id]);

        return $stmt->fetch();
    }

    // Get products belonging to an order
    public function get_order_items($order_id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM final_order_item
            WHERE order_id = ?
            ORDER BY order_item_id ASC
        ");

        $stmt->execute([$order_id]);

        return $stmt->fetchAll();
    }

    // Get all orders belonging to a specific customer
    public function get_user_orders($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM final_order
            WHERE user_id = ?
            ORDER BY created_at DESC
        ");

        $stmt->execute([$user_id]);

        return $stmt->fetchAll();
    }

    // Get all customer orders for the admin
    public function get_all_orders()
    {
        $stmt = $this->db->prepare("
            SELECT
                o.*,
                u.full_name,
                u.email
            FROM final_order o
            JOIN final_user u
                ON o.user_id = u.user_id
            ORDER BY o.created_at DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Get one order with customer and payment information for the admin
    public function get_order_for_admin($order_id)
    {
        $stmt = $this->db->prepare("
            SELECT
                o.*,
                u.full_name,
                u.email,
                (
                    SELECT p.payment_status
                    FROM final_payment p
                    WHERE p.order_id = o.order_id
                    ORDER BY p.created_at DESC
                    LIMIT 1
                ) AS payment_status,
                (
                    SELECT p.payment_method
                    FROM final_payment p
                    WHERE p.order_id = o.order_id
                    ORDER BY p.created_at DESC
                    LIMIT 1
                ) AS payment_method
            FROM final_order o
            JOIN final_user u
                ON o.user_id = u.user_id
            WHERE o.order_id = ?
            LIMIT 1
        ");

        $stmt->execute([$order_id]);

        return $stmt->fetch();
    }
}
