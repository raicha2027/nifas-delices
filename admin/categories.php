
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

$error = '';
$editCategory = null;

// Handle category actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: categories.php?error=csrf');
        exit;
    }

    $action = $_POST['category_action'] ?? '';

    try {

        // ADD CATEGORY
        if ($action === 'add') {

            $name = trim($_POST['category_name'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($name === '' || strlen($name) > 100) {
                header('Location: categories.php?error=invalid');
                exit;
            }

            if (strlen($description) > 2000) {
                header('Location: categories.php?error=description');
                exit;
            }

            $check = $pdo->prepare("
                SELECT category_id
                FROM final_category
                WHERE category_name = ?
            ");
            $check->execute([$name]);

            if ($check->fetch()) {
                header('Location: categories.php?error=exists');
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO final_category
                    (category_name, description)
                VALUES (?, ?)
            ");

            $stmt->execute([
                $name,
                $description !== '' ? $description : null
            ]);

            header('Location: categories.php?added=1');
            exit;
        }

        // EDIT CATEGORY
        elseif ($action === 'edit') {

            $categoryId = filter_var(
                $_POST['category_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $name = trim($_POST['category_name'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if (
                !$categoryId ||
                $categoryId < 1 ||
                $name === '' ||
                strlen($name) > 100
            ) {
                header('Location: categories.php?error=invalid');
                exit;
            }

            if (strlen($description) > 2000) {
                header('Location: categories.php?error=description');
                exit;
            }

            $check = $pdo->prepare("
                SELECT category_id
                FROM final_category
                WHERE category_name = ?
                  AND category_id != ?
            ");

            $check->execute([$name, $categoryId]);

            if ($check->fetch()) {
                header('Location: categories.php?error=exists');
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE final_category
                SET category_name = ?, description = ?
                WHERE category_id = ?
            ");

            $stmt->execute([
                $name,
                $description !== '' ? $description : null,
                $categoryId
            ]);

            header('Location: categories.php?updated=1');
            exit;
        }

        // DELETE CATEGORY
        elseif ($action === 'delete') {

            $categoryId = filter_var(
                $_POST['category_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (!$categoryId || $categoryId < 1) {
                header('Location: categories.php?error=invalid');
                exit;
            }

            // Check whether products still use this category.
            $check = $pdo->prepare("
                SELECT COUNT(*)
                FROM final_product
                WHERE category_id = ?
            ");

            $check->execute([$categoryId]);
            $productCount = (int)$check->fetchColumn();

            if ($productCount > 0) {
                header('Location: categories.php?error=hasproducts');
                exit;
            }

            $stmt = $pdo->prepare("
                DELETE FROM final_category
                WHERE category_id = ?
            ");

            $stmt->execute([$categoryId]);

            if ($stmt->rowCount() === 0) {
                header('Location: categories.php?error=notfound');
                exit;
            }

            header('Location: categories.php?deleted=1');
            exit;
        }

        else {
            header('Location: categories.php?error=invalid');
            exit;
        }

    } catch (Throwable $e) {
        error_log('Category management error: ' . $e->getMessage());

        header('Location: categories.php?error=general');
        exit;
    }
}

// Load category being edited.
if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM final_category
            WHERE category_id = ?
        ");

        $stmt->execute([$editId]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Get categories and number of products in each.
$stmt = $pdo->query("
    SELECT
        c.*,
        COUNT(p.product_id) AS product_count
    FROM final_category c
    LEFT JOIN final_product p
        ON c.category_id = p.category_id
    GROUP BY
        c.category_id,
        c.category_name,
        c.description,
        c.created_at
    ORDER BY c.category_name ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Categories';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page">

    <section class="admin-heading">
        <p class="section-label">NIFA'S DÉLICES</p>
        <h1>Manage Categories</h1>
        <p>Create, edit and manage the categories used to organise your products.</p>
    </section>

    <div class="admin-product-toolbar">
        <a href="index.php" class="back-link">← Dashboard</a>
        <a href="products.php" class="back-link">Manage Products</a>
    </div>

    <section class="admin-form-card">

        <?php if (isset($_GET['added'])): ?>
            <p class="success-message">Category added successfully.</p>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <p class="success-message">Category updated successfully.</p>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <p class="success-message">Category deleted successfully.</p>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>

            <?php
            $messages = [
                'csrf' => 'Your session expired. Please refresh and try again.',
                'invalid' => 'Please enter valid category details.',
                'description' => 'The description must not exceed 2,000 characters.',
                'exists' => 'A category with that name already exists.',
                'hasproducts' => 'This category still contains products. Reassign those products before deleting it.',
                'notfound' => 'The selected category could not be found.',
                'general' => 'Something went wrong. Please try again.'
            ];
            ?>

            <p class="error-message">
                <?= e($messages[$_GET['error']] ?? 'An error occurred.') ?>
            </p>

        <?php endif; ?>

        <?php if ($editCategory): ?>

            <h2>Edit Category</h2>

            <form method="POST" action="categories.php">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <input type="hidden" name="category_action" value="edit">

                <input type="hidden" name="category_id"
                       value="<?= (int)$editCategory['category_id'] ?>">

                <label for="edit_category_name">Category Name *</label>

                <input
                    type="text"
                    id="edit_category_name"
                    name="category_name"
                    maxlength="100"
                    value="<?= e($editCategory['category_name']) ?>"
                    required
                >

                <label for="edit_description">Description</label>

                <textarea
                    id="edit_description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                ><?= e($editCategory['description'] ?? '') ?></textarea>

                <button type="submit" class="admin-primary-button">
                    Save Changes
                </button>

                <a href="categories.php" class="back-link">
                    Cancel
                </a>

            </form>

        <?php else: ?>

            <h2>Add New Category</h2>

            <form method="POST" action="categories.php">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <input type="hidden" name="category_action" value="add">

                <label for="category_name">Category Name *</label>

                <input
                    type="text"
                    id="category_name"
                    name="category_name"
                    maxlength="100"
                    placeholder="e.g. Pizza"
                    required
                >

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    placeholder="Briefly describe this category"
                ></textarea>

                <button type="submit" class="admin-primary-button">
                    + Add Category
                </button>

            </form>

        <?php endif; ?>

    </section>

    <section class="admin-product-section">

        <h2>Existing Categories (<?= count($categories) ?>)</h2>

        <?php if (!empty($categories)): ?>

            <div class="admin-table-wrapper">

                <table class="admin-product-table">

                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($categories as $category): ?>

                            <tr>

                                <td>
                                    <?= e($category['category_name']) ?>
                                </td>

                                <td>
                                    <?= e($category['description'] ?? '') ?>
                                </td>

                                <td>
                                    <?= (int)$category['product_count'] ?>
                                </td>

                                <td>

                                    <div class="product-action-buttons">

                                        <a
                                            href="categories.php?edit=<?= (int)$category['category_id'] ?>"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="categories.php"
                                            onsubmit="return confirm('Are you sure you want to delete this category?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="category_action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="category_id"
                                                value="<?= (int)$category['category_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-delete"
                                                <?= (int)$category['product_count'] > 0 ? 'disabled' : '' ?>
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

            <p>No categories have been created yet.</p>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
