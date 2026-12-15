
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

    // Create a pending order without reserving stock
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

            $stmt = $this->db->prepare("
                SELECT
                    ci.product_id,
                    ci.quantity,
                    p.product_name,
                    p.price,
                    p.stock_quantity,
                    p.reserved_quantity,
                    p.is_available
                FROM final_cart c
                INNER JOIN final_cart_item ci ON c.cart_id = ci.cart_id
                INNER JOIN final_product p ON ci.product_id = p.product_id
                WHERE c.user_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Your shopping cart is empty.'
                ];
            }

            $subtotal = 0;

            foreach ($items as $item) {
                $available = (int)$item['stock_quantity']
                    - (int)$item['reserved_quantity'];

                if (
                    (int)$item['is_available'] !== 1 ||
                    (int)$item['quantity'] < 1 ||
                    (int)$item['quantity'] > $available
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

            $order_number = 'ND-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(4)));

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
                    order_status,
                    reservation_expires_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NULL)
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

    // Create a pending Paystack payment record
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

    // Get payment using its reference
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
            INNER JOIN final_order o ON p.order_id = o.order_id
            WHERE p.payment_reference = ?
            LIMIT 1
        ");

        $stmt->execute([$reference]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get the latest payment for an order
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

    // Prepare an existing order for another payment attempt
    public function reserve_order_for_retry($order_id, $user_id)
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_order
                WHERE order_id = ?
                  AND user_id = ?
                FOR UPDATE
            ");

            $stmt->execute([(int)$order_id, (int)$user_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['order_status'] !== 'pending') {
                throw new Exception('This order cannot be retried.');
            }

            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM final_payment
                WHERE order_id = ?
                  AND payment_status = 'successful'
            ");

            $stmt->execute([(int)$order_id]);

            if ((int)$stmt->fetchColumn() > 0) {
                throw new Exception('This order has already been paid.');
            }

            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM final_payment
                WHERE order_id = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([(int)$order_id]);

            if ((int)$stmt->fetchColumn() > 0) {
                throw new Exception(
                    'A payment attempt is still pending. Please check its status first.'
                );
            }

            // Release an old reservation, if this order was created
            // before the new no-reservation approach.
            if (!empty($order['reservation_expires_at'])) {
                $stmt = $this->db->prepare("
                    SELECT product_id, quantity
                    FROM final_order_item
                    WHERE order_id = ?
                ");

                $stmt->execute([(int)$order_id]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $releaseStock = $this->db->prepare("
                    UPDATE final_product
                    SET reserved_quantity = reserved_quantity - ?
                    WHERE product_id = ?
                      AND reserved_quantity >= ?
                ");

                foreach ($items as $item) {
                    if ($item['product_id'] !== null) {
                        $quantity = (int)$item['quantity'];

                        $releaseStock->execute([
                            $quantity,
                            (int)$item['product_id'],
                            $quantity
                        ]);

                        if ($releaseStock->rowCount() !== 1) {
                            throw new Exception('Old stock reservation could not be released.');
                        }
                    }
                }
            }

            $stmt = $this->db->prepare("
                UPDATE final_order
                SET reservation_expires_at = NULL
                WHERE order_id = ?
            ");

            $stmt->execute([(int)$order_id]);

            // Check that the products are still available for payment
            $stmt = $this->db->prepare("
                SELECT
                    oi.product_id,
                    oi.quantity,
                    p.stock_quantity,
                    p.reserved_quantity,
                    p.is_available
                FROM final_order_item oi
                INNER JOIN final_product p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([(int)$order_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                throw new Exception('This order has no products.');
            }

            foreach ($items as $item) {
                $available = (int)$item['stock_quantity']
                    - (int)$item['reserved_quantity'];

                if (
                    (int)$item['is_available'] !== 1 ||
                    (int)$item['quantity'] > $available
                ) {
                    throw new Exception(
                        'Some products are no longer available. Please contact Nifa\'s Délices.'
                    );
                }
            }

            $this->db->commit();

            return [
                'success' => true,
                'order_id' => (int)$order_id,
                'total_amount' => (float)$order['total_amount']
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Payment retry error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // Confirm payment after Paystack verification
    public function mark_payment_successful($reference)
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_payment
                WHERE payment_reference = ?
                FOR UPDATE
            ");

            $stmt->execute([$reference]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            if ($payment['payment_status'] === 'successful') {
                $this->db->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $order_id = (int)$payment['order_id'];

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("
                SELECT product_id, quantity
                FROM final_order_item
                WHERE order_id = ?
                ORDER BY product_id ASC
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $orderedItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($orderedItems)) {
                throw new Exception('Order contains no products.');
            }

            $hasOldReservation = !empty($order['reservation_expires_at']);

            $products = [];

            foreach ($orderedItems as $item) {
                if ($item['product_id'] === null) {
                    throw new Exception('An ordered product could not be found.');
                }

                $product_id = (int)$item['product_id'];

                if (!isset($products[$product_id])) {
                    $stmt = $this->db->prepare("
                        SELECT
                            product_id,
                            stock_quantity,
                            reserved_quantity,
                            is_available
                        FROM final_product
                        WHERE product_id = ?
                        FOR UPDATE
                    ");

                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$product) {
                        throw new Exception('An ordered product could not be found.');
                    }

                    $products[$product_id] = $product;
                }
            }

            // Deduct stock. Older orders with an active reservation
            // convert reserved stock into sold stock.
            foreach ($orderedItems as $item) {
                $product_id = (int)$item['product_id'];
                $quantity = (int)$item['quantity'];
                $product = $products[$product_id];

                if ($quantity < 1 || (int)$product['stock_quantity'] < $quantity) {
                    throw new Exception(
                        'There is not enough stock to complete this paid order.'
                    );
                }

                if ($hasOldReservation) {
                    if ((int)$product['reserved_quantity'] < $quantity) {
                        throw new Exception('The old stock reservation is insufficient.');
                    }

                    $stmt = $this->db->prepare("
                        UPDATE final_product
                        SET
                            stock_quantity = stock_quantity - ?,
                            reserved_quantity = reserved_quantity - ?
                        WHERE product_id = ?
                          AND stock_quantity >= ?
                          AND reserved_quantity >= ?
                    ");

                    $stmt->execute([
                        $quantity,
                        $quantity,
                        $product_id,
                        $quantity,
                        $quantity
                    ]);

                } else {
                    $stmt = $this->db->prepare("
                        UPDATE final_product
                        SET stock_quantity = stock_quantity - ?
                        WHERE product_id = ?
                          AND is_available = 1
                          AND (stock_quantity - reserved_quantity) >= ?
                    ");

                    $stmt->execute([
                        $quantity,
                        $product_id,
                        $quantity
                    ]);
                }

                if ($stmt->rowCount() !== 1) {
                    throw new Exception(
                        'Stock is no longer available. The payment needs manual review.'
                    );
                }
            }

            $stmt = $this->db->prepare("
                UPDATE final_payment
                SET payment_status = 'successful',
                    paid_at = NOW()
                WHERE payment_reference = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([$reference]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Payment status could not be updated.');
            }

            $stmt = $this->db->prepare("
                UPDATE final_order
                SET order_status = 'confirmed',
                    reservation_expires_at = NULL
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('Order could not be confirmed.');
            }

            // Remove purchased quantities from the customer's cart
            $stmt = $this->db->prepare("
                DELETE ci
                FROM final_cart_item ci
                INNER JOIN final_cart c ON ci.cart_id = c.cart_id
                INNER JOIN final_order o ON o.user_id = c.user_id
                INNER JOIN final_order_item oi
                    ON oi.order_id = o.order_id
                   AND oi.product_id = ci.product_id
                WHERE o.order_id = ?
                  AND ci.quantity <= oi.quantity
            ");

            $stmt->execute([$order_id]);

            $stmt = $this->db->prepare("
                UPDATE final_cart_item ci
                INNER JOIN final_cart c ON ci.cart_id = c.cart_id
                INNER JOIN final_order o ON o.user_id = c.user_id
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

    // Mark a verified failed payment and release old reservations
    public function mark_payment_failed($reference)
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_payment
                WHERE payment_reference = ?
                FOR UPDATE
            ");

            $stmt->execute([$reference]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            if ($payment['payment_status'] !== 'pending') {
                $this->db->commit();
                return $payment['payment_status'] === 'failed';
            }

            $order_id = (int)$payment['order_id'];

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM final_payment
                WHERE order_id = ?
                  AND payment_status = 'pending'
            ");

            $stmt->execute([$order_id]);

            if ((int)$stmt->fetchColumn() > 1) {
                $this->db->rollBack();
                return false;
            }

            // Release stock only for older orders that actually reserved it
            if (!empty($order['reservation_expires_at'])) {
                $stmt = $this->db->prepare("
                    SELECT product_id, quantity
                    FROM final_order_item
                    WHERE order_id = ?
                ");

                $stmt->execute([$order_id]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $releaseStock = $this->db->prepare("
                    UPDATE final_product
                    SET reserved_quantity = reserved_quantity - ?
                    WHERE product_id = ?
                      AND reserved_quantity >= ?
                ");

                foreach ($items as $item) {
                    if ($item['product_id'] !== null) {
                        $quantity = (int)$item['quantity'];

                        $releaseStock->execute([
                            $quantity,
                            (int)$item['product_id'],
                            $quantity
                        ]);

                        if ($releaseStock->rowCount() !== 1) {
                            throw new Exception('Old stock reservation could not be released.');
                        }
                    }
                }
            }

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

            $stmt = $this->db->prepare("
                UPDATE final_order
                SET reservation_expires_at = NULL
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([$order_id]);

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

    // Cancel an unpaid pending order
    public function cancel_pending_order($order_id)
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT *
                FROM final_order
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([(int)$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['order_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("
                SELECT payment_status
                FROM final_payment
                WHERE order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([(int)$order_id]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($payments as $payment) {
                if (
                    $payment['payment_status'] === 'successful' ||
                    $payment['payment_status'] === 'pending'
                ) {
                    $this->db->rollBack();
                    return false;
                }
            }

            // Release stock only for an older order with a reservation
            if (!empty($order['reservation_expires_at'])) {
                $stmt = $this->db->prepare("
                    SELECT product_id, quantity
                    FROM final_order_item
                    WHERE order_id = ?
                ");

                $stmt->execute([(int)$order_id]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $releaseStock = $this->db->prepare("
                    UPDATE final_product
                    SET reserved_quantity = reserved_quantity - ?
                    WHERE product_id = ?
                      AND reserved_quantity >= ?
                ");

                foreach ($items as $item) {
                    if ($item['product_id'] !== null) {
                        $quantity = (int)$item['quantity'];

                        $releaseStock->execute([
                            $quantity,
                            (int)$item['product_id'],
                            $quantity
                        ]);

                        if ($releaseStock->rowCount() !== 1) {
                            throw new Exception('Old stock reservation could not be released.');
                        }
                    }
                }
            }

            $stmt = $this->db->prepare("
                UPDATE final_order
                SET order_status = 'cancelled',
                    reservation_expires_at = NULL
                WHERE order_id = ?
                  AND order_status = 'pending'
            ");

            $stmt->execute([(int)$order_id]);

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

        return $stmt->fetch(PDO::FETCH_ASSOC);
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

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all orders belonging to a customer
    public function get_user_orders($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM final_order
            WHERE user_id = ?
            ORDER BY created_at DESC
        ");

        $stmt->execute([$user_id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all customer orders for admin
    public function get_all_orders()
    {
        $stmt = $this->db->prepare("
            SELECT
                o.*,
                u.full_name,
                u.email
            FROM final_order o
            JOIN final_user u ON o.user_id = u.user_id
            ORDER BY o.created_at DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one order with customer and latest payment information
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
                    ORDER BY p.payment_id DESC
                    LIMIT 1
                ) AS payment_status,
                (
                    SELECT p.payment_method
                    FROM final_payment p
                    WHERE p.order_id = o.order_id
                    ORDER BY p.payment_id DESC
                    LIMIT 1
                ) AS payment_method
            FROM final_order o
            JOIN final_user u ON o.user_id = u.user_id
            WHERE o.order_id = ?
            LIMIT 1
        ");

        $stmt->execute([$order_id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
