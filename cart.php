
<?php

/*
AI DECLARATION

AI contribution: 45%
Independent contribution: 55%

AI-assisted sections:
AI was used to assist with database operations, debugging and 
improving some application features. This helped with development 
and error correction. However, the generated suggestions had to be 
reviewed and tested to ensure they worked correctly.

My contribution:
I independently identified the requirements for these pages,
decided how customers should use them, reviewed the code,
tested the functionality and made final decisions about
the implementation.

*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/cart_class.php';
require_once __DIR__ . '/core/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$cartModel = new cart_class();

$cartItems = $cartModel->get_cart_items(
    (int) $_SESSION['user_id']
);

$subtotal = 0;

foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}

$pageTitle = 'My Shopping Cart';
include __DIR__ . '/views/header.php';
?>

<main class="cart-page">

    <section class="page-heading">
        <p class="section-label">YOUR SELECTIONS</p>
        <h1>My Shopping Cart</h1>
        <p>Review your delicious treats before checkout.</p>
    </section>

    <section class="cart-section">

        <?php if (isset($_GET['added'])): ?>
            <p class="cart-message success">Product added to your cart successfully.</p>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <p class="cart-message success">Your cart has been updated.</p>
        <?php endif; ?>

        <?php if (isset($_GET['removed'])): ?>
            <p class="cart-message success">Product removed from your cart.</p>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <p class="cart-message error">We could not complete that action. Please check the quantity and available stock.</p>
        <?php endif; ?>

        <?php if (!empty($cartItems)): ?>

            <div class="cart-items">

                <?php foreach ($cartItems as $item): ?>

                    <article class="cart-item">

                        <div class="cart-item-image">
                            <?php if (!empty($item['product_image'])): ?>
                                <img
                                    src="<?php echo e($item['product_image']); ?>"
                                    alt="<?php echo e($item['product_name']); ?>"
                                >
                            <?php else: ?>
                                <div class="product-image-placeholder">
                                    Nifa's Délices
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="cart-item-details">

                            <h3><?php echo e($item['product_name']); ?></h3>

                            <p class="cart-item-price">
                                <?php echo format_price($item['price']); ?>
                            </p>

                            <p class="cart-item-stock">
                                <?php echo (int) $item['stock_quantity']; ?> available
                            </p>

                            <div class="cart-item-actions">

                                <form action="actions/update_cart.php" method="POST" class="cart-update-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                    <input
                                        type="hidden"
                                        name="cart_item_id"
                                        value="<?php echo (int) $item['cart_item_id']; ?>"
                                    >

                                    <label>
                                        Quantity:
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="<?php echo (int) $item['quantity']; ?>"
                                            min="1"
                                            max="<?php echo (int) $item['stock_quantity']; ?>"
                                            required
                                        >
                                    </label>

                                    <button type="submit" class="btn-update-cart">
                                        Update
                                    </button>

                                </form>

                                <form
                                    action="actions/remove_from_cart.php"
                                    method="POST"
                                    onsubmit="return confirm('Remove this product from your cart?');"
                                >
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input
                                        type="hidden"
                                        name="cart_item_id"
                                        value="<?php echo (int) $item['cart_item_id']; ?>"
                                    >

                                    <button type="submit" class="btn-remove-cart">
                                        Remove
                                    </button>
                                </form>

                            </div>

                        </div>

                        <div class="cart-item-total">
                            <strong>
                                <?php echo format_price($item['price'] * $item['quantity']); ?>
                            </strong>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <div class="cart-summary">

                <h2>Order Summary</h2>

                <div class="cart-summary-row">
                    <span>Subtotal</span>
                    <strong><?php echo format_price($subtotal); ?></strong>
                </div>

                <p>Delivery fees, if applicable, will be calculated during checkout.</p>

                <div class="cart-summary-total">
                    <span>Estimated Total</span>
                    <strong><?php echo format_price($subtotal); ?></strong>
                </div>

                <a href="checkout.php" class="btn-checkout">
                    Proceed to Checkout
                </a>

                <a href="products.php" class="btn-continue-shopping">
                    Continue Shopping
                </a>

            </div>

        <?php else: ?>

            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p>You haven't added any treats yet.</p>
                <a href="products.php" class="btn-continue-shopping">
                    Explore Our Products
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
