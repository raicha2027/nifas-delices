
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting some PHP
code for order processing, checkout calculations, retrieving
order information and displaying order details. AI also
helped identify errors and suggest solutions during development.

My contribution:
I provided the requirements for how customers should place
orders and track their purchases. I guided the implementation
using ideas and examples from my Shoppn lab, made decisions
about the order process, reviewed the code and tested the
checkout and order management features to confirm they worked
as expected.

*/


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate a CSRF token for checkout.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/classes/cart_class.php';
require_once __DIR__ . '/classes/order_class.php';
require_once __DIR__ . '/core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: index.php');
    exit;
}

$cartModel = new cart_class();
$orderModel = new order_class();

$cartItems = $cartModel->get_cart_items((int) $_SESSION['user_id']);

if (empty($cartItems)) {
    header('Location: cart.php');
    exit;
}

$subtotal = 0;

foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}

$deliveryFee = $orderModel->get_delivery_fee();

$pageTitle = 'Checkout';
include __DIR__ . '/views/header.php';
?>

<main class="checkout-page">

    <section class="page-heading">
        <p class="section-label">ALMOST THERE</p>
        <h1>Checkout</h1>
        <p>Choose how you would like to receive your order.</p>
    </section>

    <section class="checkout-container">

        <?php if (isset($_GET['error'])): ?>

            <div class="checkout-message error">
                <?php
                $errorMessages = [
                    'empty' => 'Your cart is empty. Please add products before checkout.',
                    'stock' => 'Some products are no longer available in the requested quantity. Please review your cart.',
                    'delivery' => 'Please provide a valid delivery address.',
                    'order' => 'We could not place your order. Please try again.',
                    'invalid_request' => 'Your checkout session has expired or the request was invalid. Please try again.',
                    'invalid_delivery' => 'Please select a valid delivery method.',
                    'missing_address' => 'Please provide your delivery address.',
                    'invalid_email' => 'Your account email is invalid. Please update your email before payment.',
                    'order_failed' => 'We could not create your order. Please review your cart and try again.',
                    'invalid_amount' => 'The payment amount could not be processed. Please try again.',
                    'payment_record_failed' => 'We could not save your payment information. Please try again.',
                    'payment_connection' => 'We could not connect to the payment service. Please try again.',
                    'payment_init_failed' => 'We could not start your payment. Please try again.',
                    'payment_error' => 'Something went wrong while preparing your payment. Please try again.'
                ];

                echo e($errorMessages[$_GET['error']] ?? 'Something went wrong. Please try again.');
                ?>
            </div>

        <?php endif; ?>

        <form action="actions/initialize_payment.php" method="POST" id="checkout-form">

            <!-- CSRF protection -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e($_SESSION['csrf_token']); ?>"
            >

            <div class="checkout-grid">

                <!-- DELIVERY INFORMATION -->
                <div class="checkout-details">

                    <div class="checkout-card">

                        <h2>How would you like to receive your order?</h2>

                        <div class="delivery-options">

                            <label class="delivery-option">
                                <input
                                    type="radio"
                                    name="delivery_method"
                                    value="pickup"
                                    checked
                                >

                                <span class="delivery-option-content">
                                    <strong>Pickup</strong>
                                    <small>Collect your order. No delivery fee.</small>
                                </span>

                                <strong>Free</strong>
                            </label>

                            <label class="delivery-option">
                                <input
                                    type="radio"
                                    name="delivery_method"
                                    value="delivery"
                                >

                                <span class="delivery-option-content">
                                    <strong>Home Delivery</strong>
                                    <small>Have your order delivered to your address.</small>
                                </span>

                                <strong><?php echo format_price($deliveryFee); ?></strong>
                            </label>

                        </div>

                        <div class="delivery-address-section" id="delivery-address-section" hidden>

                            <label for="delivery_address">
                                Delivery Address
                            </label>

                            <textarea
                                name="delivery_address"
                                id="delivery_address"
                                rows="4"
                                placeholder="Enter your full delivery address in Niamey..."
                            ></textarea>

                            <small>
                                Please provide enough details for the delivery location to be found.
                            </small>

                        </div>

                    </div>

                    <div class="checkout-card">

                        <h2>Additional Instructions</h2>

                        <label for="customer_note">
                            Order Note (Optional)
                        </label>

                        <textarea
                            name="customer_note"
                            id="customer_note"
                            rows="4"
                            placeholder="Any special instructions for your order?"
                        ></textarea>

                    </div>

                </div>

                <!-- ORDER SUMMARY -->
                <div class="checkout-summary">

                    <h2>Your Order</h2>

                    <div class="checkout-products">

                        <?php foreach ($cartItems as $item): ?>

                            <div class="checkout-product">

                                <div class="checkout-product-image">

                                    <?php if (!empty($item['product_image'])): ?>

                                        <img
                                            src="<?php echo e($item['product_image']); ?>"
                                            alt="<?php echo e($item['product_name']); ?>"
                                        >

                                    <?php else: ?>

                                        <span>Nifa's Délices</span>

                                    <?php endif; ?>

                                </div>

                                <div class="checkout-product-info">

                                    <strong><?php echo e($item['product_name']); ?></strong>

                                    <small>
                                        Quantity: <?php echo (int) $item['quantity']; ?>
                                    </small>

                                </div>

                                <strong>
                                    <?php
                                    echo format_price(
                                        $item['price'] * $item['quantity']
                                    );
                                    ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="checkout-total-row">
                        <span>Subtotal</span>
                        <strong><?php echo format_price($subtotal); ?></strong>
                    </div>

                    <div class="checkout-total-row">
                        <span>Delivery Fee</span>
                        <strong id="checkout-delivery-fee">0 FCFA</strong>
                    </div>

                    <div class="checkout-grand-total">
                        <span>Total</span>
                        <strong id="checkout-total">
                            <?php echo format_price($subtotal); ?>
                        </strong>
                    </div>

                    <button type="submit" class="btn-place-order">
                        Place Order
                    </button>

                    <a href="cart.php" class="checkout-back-link">
                        ← Return to Cart
                    </a>

                </div>

            </div>

        </form>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const checkoutForm = document.getElementById('checkout-form');

    const deliveryOptions = document.querySelectorAll(
        'input[name="delivery_method"]'
    );

    const addressSection = document.getElementById(
        'delivery-address-section'
    );

    const addressInput = document.getElementById('delivery_address');

    const deliveryFeeDisplay = document.getElementById(
        'checkout-delivery-fee'
    );

    const totalDisplay = document.getElementById('checkout-total');

    const subtotal = <?php echo json_encode((float) $subtotal); ?>;
    const deliveryFee = <?php echo json_encode((float) $deliveryFee); ?>;

    function updateCheckout() {

        const selected = document.querySelector(
            'input[name="delivery_method"]:checked'
        ).value;

        if (selected === 'delivery') {

            addressSection.hidden = false;
            addressInput.required = true;

            deliveryFeeDisplay.textContent =
                deliveryFee.toLocaleString('fr-FR') + ' FCFA';

            totalDisplay.textContent =
                (subtotal + deliveryFee).toLocaleString('fr-FR') + ' FCFA';

        } else {

            addressSection.hidden = true;
            addressInput.required = false;
            addressInput.value = '';

            deliveryFeeDisplay.textContent = '0 FCFA';

            totalDisplay.textContent =
                subtotal.toLocaleString('fr-FR') + ' FCFA';
        }
    }

    deliveryOptions.forEach(function (option) {
        option.addEventListener('change', updateCheckout);
    });

    updateCheckout();

    // Prevent multiple clicks while payment is being initialized.
    checkoutForm.addEventListener('submit', function () {

        const button = this.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = true;
            button.textContent = 'Processing...';
        }

    });
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
