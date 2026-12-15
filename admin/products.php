
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting PHP code
for the admin dashboard, product management and category
management. AI also helped with database queries and debugging.

My contribution:
I provided the requirements for the admin functions and
guided how the owner should manage products, categories,
prices and stock. I used ideas from my Shoppn lab to guide
the application structure, made decisions about the features,
reviewed the code and tested the admin functions.

*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

$pdo = db_connection::connect();

$stmt = $pdo->query("
    SELECT p.*, c.category_name
    FROM final_product p
    LEFT JOIN final_category c ON p.category_id = c.category_id
    ORDER BY p.created_at DESC
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Products';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page">

    <section class="admin-heading">
        <p class="section-label">NIFA'S DÉLICES</p>
        <h1>Manage Products</h1>
        <p>Add products, update prices and manage availability.</p>
    </section>

    <div class="admin-product-toolbar">
        <a href="index.php" class="back-link">← Dashboard</a>
        <a href="add_product.php" class="admin-primary-button">
            + Add New Product
        </a>
    </div>

    <section class="admin-product-section">

        <h2>All Products (<?= count($products) ?>)</h2>

        <?php if (isset($_GET['updated'])): ?>
            <p class="success-message">
                Product updated successfully.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <p class="success-message">
                Product deleted successfully.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>

            <?php if ($_GET['error'] === 'ordered'): ?>
                <p class="error-message">
                    This product cannot be deleted because it is part of an existing order.
                    You can mark it as unavailable instead.
                </p>

            <?php elseif ($_GET['error'] === 'csrf'): ?>
                <p class="error-message">
                    Your session has expired. Please refresh the page and try again.
                </p>

            <?php elseif ($_GET['error'] === 'notfound'): ?>
                <p class="error-message">
                    The selected product could not be found.
                </p>

            <?php else: ?>
                <p class="error-message">
                    Unable to delete the product. Please try again.
                </p>
            <?php endif; ?>

        <?php endif; ?>

        <?php if (!empty($products)): ?>

            <div class="admin-table-wrapper">

                <table class="admin-product-table">

                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <td>
                                    <?php if (!empty($product['product_image'])): ?>

                                        <img
                                            class="admin-product-image"
                                            src="/~raicha.ibrahim/E-commerce/nifas-delices/<?= e(ltrim($product['product_image'], '/')) ?>"
                                            alt="<?= e($product['product_name']) ?>"
                                        >

                                    <?php else: ?>

                                        <span class="no-product-image">
                                            No photo
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= e($product['product_name']) ?>
                                </td>

                                <td>
                                    <?= e($product['category_name'] ?? 'Uncategorised') ?>
                                </td>

                                <td>
                                    <?= format_price($product['price']) ?>
                                </td>

                                <td>
                                    <?= (int)$product['stock_quantity'] ?>
                                </td>

                                <td>
                                    <?php if ((int)$product['is_available'] === 1): ?>

                                        <span class="status-available">
                                            Available
                                        </span>

                                    <?php else: ?>

                                        <span class="status-unavailable">
                                            Unavailable
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>

                                    <div class="product-action-buttons">

                                        <a
                                            href="edit_product.php?id=<?= (int)$product['product_id'] ?>"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="delete_product.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this product?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= (int)$product['product_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No products have been added yet.</p>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
