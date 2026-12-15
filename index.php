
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

require_once 'classes/product_class.php';
require_once 'classes/category_class.php';

$pageTitle = "Home | Nifa's Délices";

$product_obj = new product_class();
$category_obj = new category_class();

$featured_products = $product_obj->get_featured_products();
$categories = $category_obj->get_all_categories();

require_once 'views/header.php';
?>

<main>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container hero-content">
            <div class="hero-text">
                <span class="eyebrow">A LITTLE TASTE OF HAPPINESS</span>

                <h1>Sweet moments<br>start <span>here.</span></h1>

                <p>
                    From beautiful celebration cakes to delicious everyday treats,
                    discover something special made with love.
                </p>

                <div class="hero-buttons">
                    <a href="products.php" class="btn btn-primary">
                        Explore Our Menu
                    </a>

                    <a href="custom-cake.php" class="btn btn-outline">
                        Order a Custom Cake
                    </a>
                </div>
            </div>

            <div class="hero-image">
                <img src="images/hero-cake.jpg" alt="Beautiful celebration cake">

                <div class="hero-note">
                    <strong>Made with love</strong>
                    <span>Freshness in every bite</span>
                </div>
            </div>
        </div>
    </section>


    <!-- WELCOME SECTION -->
    <section class="intro-section">
        <div class="container intro-content">

            <span class="eyebrow">WELCOME TO NIFA'S DÉLICES</span>

            <h2>Something delicious for every occasion.</h2>

            <p>
                Whether you're celebrating a special day or simply craving
                something sweet, we have a treat for you.
            </p>

        </div>
    </section>


    <!-- ABOUT SECTION -->
    <section class="about-section" id="about">
        <div class="container about-content">
            <div class="about-copy">
                <span class="eyebrow">ABOUT NIFA'S DÉLICES</span>
                <h2>Made in Niamey, shared with love.</h2>
                <p>
                    Nifa's Délices is a home-based bakery creating cakes,
                    cookies, desserts and savoury treats for birthdays,
                    celebrations and everyday moments in Niamey.
                </p>
                <p>
                    We combine fresh ingredients, careful preparation and
                    personal attention so every order feels special.
                </p>
            </div>
            <div class="about-highlights">
                <div><strong>Freshly prepared</strong><span>Made with care for each order</span></div>
                <div><strong>Custom designs</strong><span>Cakes tailored to your occasion</span></div>
                <div><strong>Local service</strong><span>Serving customers across Niamey</span></div>
            </div>
        </div>
    </section>


    <!-- CATEGORIES -->
    <section class="category-section">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="eyebrow">EXPLORE</span>
                    <h2>Browse Our Categories</h2>
                </div>

            </div>

            <div class="category-grid">

                <?php foreach ($categories as $category): ?>

                    <a class="category-card"
                       href="products.php?category=<?= (int)$category['category_id'] ?>">

                        <span><?= e($category['category_name']) ?></span>

                        <small>Discover our selection</small>

                    </a>

                <?php endforeach; ?>

            </div>
        </div>
    </section>


    <!-- FEATURED PRODUCTS -->
    <section class="featured-section container">

        <div class="section-heading">
            <div>
                <span class="eyebrow">OUR SELECTION</span>
                <h2>Customer Favourites</h2>
            </div>

            <a href="products.php" class="text-link">
                View all products →
            </a>
        </div>

        <div class="product-grid">

            <?php if (empty($featured_products)): ?>

                <p class="empty-message">
                    Our featured treats will be available here soon.
                </p>

            <?php else: ?>

                <?php foreach ($featured_products as $product): ?>

                    <article class="product-card">

                        <a href="product-details.php?id=<?= (int)$product['product_id'] ?>">

                            <div class="product-image">

                                <?php if (!empty($product['product_image'])): ?>

                                    <img
                                        src="<?= e($product['product_image']) ?>"
                                        alt="<?= e($product['product_name']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="image-placeholder">
                                        Nifa's Délices
                                    </div>

                                <?php endif; ?>

                            </div>

                        </a>

                        <div class="product-info">

                            <span class="product-category">
                                <?= e($product['category_name'] ?? 'Our Treats') ?>
                            </span>

                            <h3><?= e($product['product_name']) ?></h3>

                            <?php
                            $homeStock = (int) $product['stock_quantity'];
                            ?>
                            <span class="stock-badge <?= $homeStock <= 3 ? 'stock-low' : 'stock-in' ?>">
                                <?= $homeStock <= 3 ? 'Only ' . $homeStock . ' left' : 'In stock' ?>
                            </span>

                            <div class="product-bottom">

                                <strong>
                                    <?= format_price($product['price']) ?>
                                </strong>

                                <a
                                    href="product-details.php?id=<?= (int)$product['product_id'] ?>"
                                    class="view-product"
                                >
                                    View details →
                                </a>

                            </div>
                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </section>

</main>

<?php require_once 'views/footer.php'; ?>
