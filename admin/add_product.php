
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the product addition
code, including database operations and form processing.

I independently provided the product management requirements, decided
what information should be collected, reviewed the code and tested it.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/product_class.php';
require_once __DIR__ . '/../classes/category_class.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

$productModel = new product_class();
$categoryModel = new category_class();

$categories = $categoryModel->get_all_categories();

$error = '';
$product_name = '';
$description = '';
$price = '';
$stock_quantity = '';
$category_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $stock_quantity = trim($_POST['stock_quantity'] ?? '');
    $category_id = filter_var(
        $_POST['category_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your session has expired. Please refresh and try again.';
    } elseif (
        $product_name === '' ||
        $description === '' ||
        $category_id === false ||
        $category_id <= 0 ||
        $price === '' ||
        $stock_quantity === ''
    ) {
        $error = 'Please complete all required fields.';
    } elseif (
        strlen($product_name) > 150 ||
        strlen($description) > 2000
    ) {
        $error = 'Product name or description is too long.';
    } elseif (
        !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
        (float)$price <= 0 ||
        (float)$price > 99999999
    ) {
        $error = 'Please enter a valid product price.';
    } elseif (
        filter_var($stock_quantity, FILTER_VALIDATE_INT) === false ||
        (int)$stock_quantity < 0 ||
        (int)$stock_quantity > 999999
    ) {
        $error = 'Stock quantity must be a valid whole number.';
    } else {
        $pdo = db_connection::connect();

        // Confirm that the selected category exists.
        $categoryStmt = $pdo->prepare(
            "SELECT category_id FROM final_category WHERE category_id = ?"
        );

        $categoryStmt->execute([$category_id]);

        if (!$categoryStmt->fetch()) {
            $error = 'Please select a valid category.';
        } else {
            $imagePath = null;
            $uploadSucceeded = true;

            if (
                isset($_FILES['product_image']) &&
                $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'There was a problem uploading the image.';
                    $uploadSucceeded = false;
                } elseif (
                    !is_uploaded_file($_FILES['product_image']['tmp_name'])
                ) {
                    $error = 'Invalid image upload.';
                    $uploadSucceeded = false;
                } elseif (
                    $_FILES['product_image']['size'] > 3 * 1024 * 1024
                ) {
                    $error = 'The image must be 3 MB or smaller.';
                    $uploadSucceeded = false;
                } else {
                    $temporaryFile = $_FILES['product_image']['tmp_name'];

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($temporaryFile);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowedTypes[$mimeType])) {
                        $error = 'Only JPG, PNG and WEBP images are allowed.';
                        $uploadSucceeded = false;
                    } elseif (@getimagesize($temporaryFile) === false) {
                        $error = 'The uploaded file is not a valid image.';
                        $uploadSucceeded = false;
                    } else {
                        $uploadFolder = __DIR__ . '/../uploads/';

                        if (
                            !is_dir($uploadFolder) &&
                            !mkdir($uploadFolder, 0755, true) &&
                            !is_dir($uploadFolder)
                        ) {
                            $error = 'The upload folder could not be created.';
                            $uploadSucceeded = false;
                        } elseif (!is_writable($uploadFolder)) {
                            $error = 'The upload folder is not writable.';
                            $uploadSucceeded = false;
                        } else {
                            $fileName = bin2hex(random_bytes(16))
                                . '.' . $allowedTypes[$mimeType];

                            $destination = $uploadFolder . $fileName;

                            if (move_uploaded_file($temporaryFile, $destination)) {
                                $imagePath = 'uploads/' . $fileName;
                            } else {
                                $error = 'The image could not be saved. Please try again.';
                                $uploadSucceeded = false;
                            }
                        }
                    }
                }
            }

            if ($uploadSucceeded) {
                $saved = $productModel->add_product(
                    $category_id,
                    $product_name,
                    $description,
                    (float)$price,
                    (int)$stock_quantity,
                    $imagePath,
                    $is_featured
                );

                if ($saved) {
                    header('Location: products.php?added=1');
                    exit;
                }

                if ($imagePath && file_exists(__DIR__ . '/../' . $imagePath)) {
                    unlink(__DIR__ . '/../' . $imagePath);
                }

                $error = 'The product could not be saved. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Product';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page">
    <section class="admin-heading">
        <p class="section-label">NIFA'S DÉLICES</p>
        <h1>Add New Product</h1>
        <p>Enter the details of the product you want to display in your shop.</p>
    </section>

    <div class="admin-product-toolbar">
        <a href="products.php" class="back-link">← Back to Products</a>
    </div>

    <section class="admin-form-card">
        <?php if ($error !== ''): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form
            method="POST"
            action="/~raicha.ibrahim/E-commerce/nifas-delices/admin/add_product.php"
            enctype="multipart/form-data"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label for="product_name">Product Name *</label>
            <input
                type="text"
                id="product_name"
                name="product_name"
                maxlength="150"
                value="<?= e($product_name) ?>"
                required
            >

            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" required>
                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int)$category['category_id'] ?>"
                        <?= $category_id == $category['category_id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="description">Product Description *</label>
            <textarea
                id="description"
                name="description"
                rows="4"
                maxlength="2000"
                required
            ><?= e($description) ?></textarea>

            <label for="price">Price (FCFA) *</label>
            <input
                type="number"
                id="price"
                name="price"
                min="1"
                max="99999999"
                step="1"
                value="<?= e($price) ?>"
                required
            >

            <label for="stock_quantity">Stock Quantity *</label>
            <input
                type="number"
                id="stock_quantity"
                name="stock_quantity"
                min="0"
                max="999999"
                step="1"
                value="<?= e($stock_quantity) ?>"
                required
            >

            <label for="product_image">Product Photo</label>
            <input
                type="file"
                id="product_image"
                name="product_image"
                accept=".jpg,.jpeg,.png,.webp"
            >
            <small>Allowed formats: JPG, PNG and WEBP. Maximum size: 3 MB.</small>

            <label class="featured-option">
                <input type="checkbox" name="is_featured" value="1">
                Display this product as a featured product on the homepage
            </label>

            <button type="submit" class="admin-primary-button">
                Save Product
            </button>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
