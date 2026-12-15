
<?php

/*
AI Declaration:

AI contribution: 30%
Independent contribution: 70%

AI provided assistance with reviewing and correcting parts of the
product deletion code.

I independently decided how product deletion should work, reviewed
the implementation and tested the functionality.
*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: products.php?error=csrf');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header('Location: products.php?error=invalid');
    exit;
}

try {
    $pdo = db_connection::connect();

    // Check whether the product exists.
    $checkStmt = $pdo->prepare(
        "SELECT product_id, product_image
         FROM final_product
         WHERE product_id = ?"
    );
    $checkStmt->execute([$productId]);
    $product = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php?error=notfound');
        exit;
    }

    // Delete the product. Existing order records may prevent deletion
    // because they reference this product.
    $deleteStmt = $pdo->prepare(
        "DELETE FROM final_product WHERE product_id = ?"
    );
    $deleteStmt->execute([$productId]);

    if ($deleteStmt->rowCount() === 1) {
        // Remove the uploaded image only after successful database deletion.
        if (!empty($product['product_image'])) {
            $imagePath = realpath(
                __DIR__ . '/../' . $product['product_image']
            );

            $uploadDirectory = realpath(__DIR__ . '/../uploads');

            if (
                $imagePath !== false &&
                $uploadDirectory !== false &&
                strpos($imagePath, $uploadDirectory . DIRECTORY_SEPARATOR) === 0 &&
                is_file($imagePath)
            ) {
                unlink($imagePath);
            }
        }

        header('Location: products.php?deleted=1');
        exit;
    }

    header('Location: products.php?error=delete');
    exit;

} catch (PDOException $e) {
    error_log('Product deletion error: ' . $e->getMessage());

    // A product used in an existing order should not be deleted.
    if ($e->getCode() === '23000') {
        header('Location: products.php?error=ordered');
    } else {
        header('Location: products.php?error=delete');
    }

    exit;
}
