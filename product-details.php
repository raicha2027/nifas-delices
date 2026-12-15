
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

require_once __DIR__ . '/classes/db_class.php';
require_once __DIR__ . '/core/functions.php';

$pdo = db_connection::connect();

$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    header('Location: products.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.category_name
    FROM final_product p
    LEFT JOIN final_category c ON p.category_id = c.category_id
    WHERE p.product_id = ?
");

$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

$isAvailable = (
    (int) $product['is_available'] === 1 &&
    (int) $product['stock_quantity'] > 0
);

$pageTitle = $product['product_name'];
include __DIR__ . '/views/header.php';
?>

<main class="product-details-page">

    <div class="product-details-container">

        <a href="products.php" class="back-link">
            ← Back to Products
        </a>

        <?php if (isset($_GET['error'])): ?>
            <div class="product-cart-message error">
                We couldn't add this product to your cart. Please check its availability and try again.
            </div>
        <?php endif; ?>

        <div class="product-details-grid">

            <!-- PRODUCT IMAGE -->
            <div class="product-details-image">

                <?php if (!empty($product['product_image'])): ?>

                    <img
                        src="<?php echo e($product['product_image']); ?>"
                        alt="<?php echo e($product['product_name']); ?>"
                    >

                <?php else: ?>

                    <div class="no-product-image">
                        No image available
                    </div>

                <?php endif; ?>

            </div>

            <!-- PRODUCT INFORMATION -->
            <div class="product-details-info">

                <p class="section-label">
                    <?php echo e($product['category_name'] ?? "Nifa's Délices"); ?>
                </p>

                <h1>
                    <?php echo e($product['product_name']); ?>
                </h1>

                <p class="product-details-price">
                    <?php echo format_price($product['price']); ?>
                </p>

                <div class="product-details-description">

                    <h3>Product Description</h3>

                    <p>
                        <?php
                        echo !empty($product['description'])
                            ? nl2br(e($product['description']))
                            : 'Contact us for more information about this product.';
                        ?>
                    </p>

                </div>

                <!-- AVAILABILITY -->
                <div class="product-details-availability">

                    <?php if ($isAvailable): ?>

                        <span class="status-available">
                            Available
                        </span>

                        <p class="product-stock">
                            <?php echo (int) $product['stock_quantity']; ?> available
                        </p>

                    <?php else: ?>

                        <span class="status-unavailable">
                            Currently Unavailable
                        </span>

                    <?php endif; ?>

                </div>

                <!-- ADD TO CART -->
                <?php if ($isAvailable): ?>

                    <form
                        action="actions/add_to_cart.php"
                        method="POST"
                        class="add-to-cart-form"
                    >
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?php echo (int) $product['product_id']; ?>"
                        >

                        <button type="submit" class="btn-add-to-cart">
                            Add to Cart
                        </button>

                    </form>

                <?php else: ?>

                    <button
                        type="button"
                        class="btn-add-to-cart disabled"
                        disabled
                    >
                        Currently Unavailable
                    </button>

                <?php endif; ?>

                <p class="product-details-note">
                    Freshly prepared with care by Nifa's Délices.
                    Add this treat to your cart to continue your order.
                </p>

            </div>

        </div>

    </div>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
