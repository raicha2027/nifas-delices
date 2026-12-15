
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the product editing
code, including form processing and database updates.

I independently provided the requirements for editing products,
reviewed the code and tested the functionality.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

$pdo = db_connection::connect();

$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    header('Location: products.php');
    exit;
}

// Get existing product.
$stmt = $pdo->prepare("
    SELECT * FROM final_product
    WHERE product_id = ?
");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: products.php');
    exit;
}

// Get categories.
$categoryStmt = $pdo->query("
    SELECT * FROM final_category
    ORDER BY category_name ASC
");
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = trim($_POST['product_name'] ?? '');
    $category_id = filter_var(
        $_POST['category_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $stock_quantity = trim($_POST['stock_quantity'] ?? '');

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    // Verify CSRF token.
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session has expired. Please refresh and try again.';
    }

    // Validate product details.
    if ($product_name === '') {
        $errors[] = 'Product name is required.';
    } elseif (strlen($product_name) > 150) {
        $errors[] = 'Product name is too long.';
    }

    if ($category_id === false || $category_id <= 0) {
        $errors[] = 'Please select a valid category.';
    }

    if ($description === '') {
        $errors[] = 'Product description is required.';
    } elseif (strlen($description) > 2000) {
        $errors[] = 'Product description is too long.';
    }

    if (
        !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
        (float)$price <= 0 ||
        (float)$price > 99999999
    ) {
        $errors[] = 'Enter a valid product price.';
    }

    if (
        filter_var($stock_quantity, FILTER_VALIDATE_INT) === false ||
        (int)$stock_quantity < 0 ||
        (int)$stock_quantity > 999999
    ) {
        $errors[] = 'Enter a valid stock quantity.';
    }

    // Confirm selected category exists.
    if ($category_id !== false && $category_id > 0) {
        $checkCategory = $pdo->prepare("
            SELECT COUNT(*) FROM final_category
            WHERE category_id = ?
        ");
        $checkCategory->execute([$category_id]);

        if ((int)$checkCategory->fetchColumn() === 0) {
            $errors[] = 'The selected category does not exist.';
        }
    }

    // Keep existing image unless a valid new image is uploaded.
    $imagePath = $product['product_image'];
    $newImageUploaded = false;
    $destination = null;

    // Only process image upload when all other validation succeeds.
    if (
        empty($errors) &&
        isset($_FILES['product_image']) &&
        $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $image = $_FILES['product_image'];

        if ($image['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image.';
        } elseif (!is_uploaded_file($image['tmp_name'])) {
            $errors[] = 'Invalid image upload.';
        } elseif ($image['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image must not exceed 3 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($image['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($allowedTypes[$mime]) ||
                @getimagesize($image['tmp_name']) === false
            ) {
                $errors[] = 'Only valid JPG, PNG and WEBP images are allowed.';
            } else {
                $uploadDirectory = __DIR__ . '/../uploads/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    $errors[] = 'The upload folder could not be created.';
                } elseif (!is_writable($uploadDirectory)) {
                    $errors[] = 'The upload folder is not writable.';
                } else {
                    $fileName = bin2hex(random_bytes(16))
                        . '.' . $allowedTypes[$mime];

                    $destination = $uploadDirectory . $fileName;

                    if (move_uploaded_file($image['tmp_name'], $destination)) {
                        $imagePath = 'uploads/' . $fileName;
                        $newImageUploaded = true;
                    } else {
                        $errors[] = 'Unable to save the uploaded image.';
                    }
                }
            }
        }
    }

    // Update only when all validation succeeds.
    if (empty($errors)) {
        try {
            $update = $pdo->prepare("
                UPDATE final_product
                SET
                    category_id = ?,
                    product_name = ?,
                    description = ?,
                    price = ?,
                    stock_quantity = ?,
                    product_image = ?,
                    is_featured = ?,
                    is_available = ?
                WHERE product_id = ?
            ");

            $update->execute([
                $category_id,
                $product_name,
                $description,
                (float)$price,
                (int)$stock_quantity,
                $imagePath,
                $is_featured,
                $is_available,
                $product_id
            ]);

            // Delete old image only after successful database update.
            if (
                $newImageUploaded &&
                !empty($product['product_image'])
            ) {
                $oldImage = realpath(
                    __DIR__ . '/../' . $product['product_image']
                );

                $uploadRoot = realpath(__DIR__ . '/../uploads');

                if (
                    $oldImage !== false &&
                    $uploadRoot !== false &&
                    strpos(
                        $oldImage,
                        $uploadRoot . DIRECTORY_SEPARATOR
                    ) === 0 &&
                    is_file($oldImage)
                ) {
                    unlink($oldImage);
                }
            }

            header('Location: products.php?updated=1');
            exit;

        } catch (Throwable $e) {

            // Remove newly uploaded image if database update fails.
            if (
                $newImageUploaded &&
                $destination !== null &&
                file_exists($destination)
            ) {
                unlink($destination);
            }

            error_log('Product update error: ' . $e->getMessage());
            $errors[] = 'Unable to update the product. Please try again.';
        }
    }

    // Refresh displayed values after validation errors.
    $product['product_name'] = $product_name;
    $product['category_id'] = $category_id;
    $product['description'] = $description;
    $product['price'] = $price;
    $product['stock_quantity'] = $stock_quantity;
    $product['product_image'] = $imagePath;
    $product['is_featured'] = $is_featured;
    $product['is_available'] = $is_available;
}

$pageTitle = 'Edit Product';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page">

    <section class="admin-heading">
        <p class="section-label">NIFA'S DÉLICES</p>
        <h1>Edit Product</h1>
        <p>Update the details of this product.</p>
    </section>

    <div class="admin-product-toolbar">
        <a href="products.php" class="back-link">← Back to Products</a>
    </div>

    <section class="admin-form-section">

        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="/~raicha.ibrahim/E-commerce/nifas-delices/admin/edit_product.php?id=<?= (int)$product_id ?>"
            enctype="multipart/form-data"
            class="admin-product-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="form-group">
                <label for="product_name">Product Name</label>
                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    maxlength="150"
                    value="<?= e($product['product_name']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select Category</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= (int)$category['category_id'] ?>"
                            <?= (int)$product['category_id'] === (int)$category['category_id'] ? 'selected' : '' ?>
                        >
                            <?= e($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    required
                ><?= e($product['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="price">Price (FCFA)</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    min="1"
                    max="99999999"
                    step="1"
                    value="<?= e($product['price']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="stock_quantity">Stock Quantity</label>
                <input
                    type="number"
                    id="stock_quantity"
                    name="stock_quantity"
                    min="0"
                    max="999999"
                    step="1"
                    value="<?= e($product['stock_quantity']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Current Product Image</label>

                <?php if (!empty($product['product_image'])): ?>
                    <img
                       src="/~raicha.ibrahim/E-commerce/nifas-delices/<?= e(ltrim($product['product_image'], '/')) ?>"
                        alt="Current product image"
                        style="width:150px; height:150px; object-fit:contain; display:block; margin:10px 0;"
                    >
                <?php else: ?>
                    <p>No image uploaded.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="product_image">Upload a New Image (Optional)</label>
                <input
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >
                <small>JPG, PNG or WEBP. Maximum size: 3 MB.</small>
            </div>

            <div class="form-group">
                <label>
                    <input
                        type="checkbox"
                        name="is_featured"
                        value="1"
                        <?= (int)$product['is_featured'] === 1 ? 'checked' : '' ?>
                    >
                    Show as a featured product
                </label>
            </div>

            <div class="form-group">
                <label>
                    <input
                        type="checkbox"
                        name="is_available"
                        value="1"
                        <?= (int)$product['is_available'] === 1 ? 'checked' : '' ?>
                    >
                    Product is available for customers
                </label>
            </div>

            <button type="submit" class="admin-primary-button">
                Save Changes
            </button>

            <a href="products.php" class="back-link">Cancel</a>

        </form>
    </section>
</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
