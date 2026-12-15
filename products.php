
<?php

/*
AI DECLARATION

AI contribution: 50%
Independent contribution: 50%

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

require_once __DIR__ . '/classes/product_class.php';
require_once __DIR__ . '/classes/category_class.php';
require_once __DIR__ . '/core/functions.php';

$productModel = new product_class();
$categoryModel = new category_class();

$categories = $categoryModel->get_all_categories();

$selectedCategory = isset($_GET['category'])
    ? (int) $_GET['category']
    : 0;
$searchTerm = trim((string) ($_GET['search'] ?? ''));

$products = $productModel->search_products(
    $searchTerm,
    $selectedCategory
);

$pageTitle = 'Our Products';
include __DIR__ . '/views/header.php';
?>

<main class="products-page">
    <section class="page-heading">
        <p class="section-label">MADE WITH LOVE</p>
        <h1>Our Delicious Treats</h1>
        <p>Explore our freshly made cakes, desserts and other treats.</p>
    </section>

    <section class="products-section">
        <form class="product-search" action="products.php" method="GET" role="search">
            <?php if ($selectedCategory > 0): ?>
                <input type="hidden" name="category" value="<?= $selectedCategory ?>">
            <?php endif; ?>
            <label for="product-search">Search products</label>
            <div class="product-search-row">
                <input
                    type="search"
                    id="product-search"
                    name="search"
                    value="<?= e($searchTerm) ?>"
                    placeholder="Search cakes, cookies, desserts..."
                >
                <button type="submit">Search</button>
            </div>
        </form>

        <div class="category-filters">
            <a href="products.php"
               class="<?php echo $selectedCategory === 0 ? 'active' : ''; ?>">
                All Products
            </a>

            <?php foreach ($categories as $category): ?>
                <a
                    href="products.php?category=<?php echo (int) $category['category_id']; ?>"
                    class="<?php echo $selectedCategory === (int) $category['category_id'] ? 'active' : ''; ?>"
                >
                    <?php echo e($category['category_name']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="products-grid">
            <?php if (!empty($products)): ?>

                <?php foreach ($products as $product): ?>
                    <article class="product-card">

                        <div class="product-image">
                            <?php if (!empty($product['product_image'])): ?>
                                <img
                                    src="<?php echo e($product['product_image']); ?>"
                                    alt="<?php echo e($product['product_name']); ?>"
                                >
                            <?php else: ?>
                                <div class="product-image-placeholder">
                                    Nifa's Délices
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="product-card-content">
                            <p class="product-category">
                                <?php echo e($product['category_name'] ?? 'Our Treats'); ?>
                            </p>

                            <h3><?php echo e($product['product_name']); ?></h3>

                            <?php
                            $stockQuantity = (int) $product['stock_quantity'];
                            $stockClass = $stockQuantity <= 3 ? 'stock-low' : 'stock-in';
                            ?>
                            <span class="stock-badge <?= $stockClass ?>">
                                <?php if ($stockQuantity <= 3): ?>
                                    Only <?= $stockQuantity ?> left
                                <?php else: ?>
                                    In stock
                                <?php endif; ?>
                            </span>

                            <p class="product-description">
                                <?php echo e($product['description'] ?? 'Freshly prepared with care.'); ?>
                            </p>

                            <div class="product-card-bottom">
                                <strong><?php echo format_price($product['price']); ?></strong>

                                <a href="product-details.php?id=<?php echo (int) $product['product_id']; ?>">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-products">
                    <h3>No products available yet</h3>
                    <p>Please check back soon for our delicious treats.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
