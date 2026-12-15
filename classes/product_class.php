
<?php
require_once __DIR__ . '/db_class.php';

class product_class
{
    private $db;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    // Get all available products with stock remaining
    public function get_all_products()
    {
        $sql = "SELECT
                    p.*,
                    c.category_name,
                    (p.stock_quantity - p.reserved_quantity) AS available_stock
                FROM final_product p
                LEFT JOIN final_category c
                    ON p.category_id = c.category_id
                WHERE p.is_available = 1
                  AND (p.stock_quantity - p.reserved_quantity) > 0
                ORDER BY p.created_at DESC";

        return $this->db->query($sql)->fetchAll();
    }

    // Get featured products for the homepage
    public function get_featured_products()
    {
        $sql = "SELECT
                    p.*,
                    c.category_name,
                    (p.stock_quantity - p.reserved_quantity) AS available_stock
                FROM final_product p
                LEFT JOIN final_category c
                    ON p.category_id = c.category_id
                WHERE p.is_available = 1
                  AND p.is_featured = 1
                  AND (p.stock_quantity - p.reserved_quantity) > 0
                ORDER BY p.created_at DESC";

        return $this->db->query($sql)->fetchAll();
    }

    // Get products under a particular category
    public function get_products_by_category($category_id)
    {
        $sql = "SELECT
                    p.*,
                    c.category_name,
                    (p.stock_quantity - p.reserved_quantity) AS available_stock
                FROM final_product p
                LEFT JOIN final_category c
                    ON p.category_id = c.category_id
                WHERE p.category_id = ?
                  AND p.is_available = 1
                  AND (p.stock_quantity - p.reserved_quantity) > 0
                ORDER BY p.product_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category_id]);

        return $stmt->fetchAll();
    }

    // Search available products
    public function search_products($search = '', $category_id = 0)
    {
        $search = trim((string)$search);
        $category_id = (int)$category_id;

        $sql = "SELECT
                    p.*,
                    c.category_name,
                    (p.stock_quantity - p.reserved_quantity) AS available_stock
                FROM final_product p
                LEFT JOIN final_category c
                    ON p.category_id = c.category_id
                WHERE p.is_available = 1
                  AND (p.stock_quantity - p.reserved_quantity) > 0";

        $params = [];

        if ($category_id > 0) {
            $sql .= " AND p.category_id = ?";
            $params[] = $category_id;
        }

        if ($search !== '') {
            $sql .= " AND (
                p.product_name LIKE ?
                OR p.description LIKE ?
                OR c.category_name LIKE ?
            )";

            $term = '%' . $search . '%';

            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY p.product_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Get one product using its ID
    public function get_product($product_id)
    {
        $sql = "SELECT
                    p.*,
                    c.category_name,
                    (p.stock_quantity - p.reserved_quantity) AS available_stock
                FROM final_product p
                LEFT JOIN final_category c
                    ON p.category_id = c.category_id
                WHERE p.product_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$product_id]);

        return $stmt->fetch();
    }

    // Add a new product
    public function add_product(
        $category_id,
        $product_name,
        $description,
        $price,
        $stock_quantity,
        $product_image,
        $is_featured = 0
    ) {
        $stock_quantity = (int)$stock_quantity;

        if ($stock_quantity < 0) {
            return false;
        }

        $sql = "INSERT INTO final_product
                (
                    category_id,
                    product_name,
                    description,
                    price,
                    stock_quantity,
                    reserved_quantity,
                    product_image,
                    is_available,
                    is_featured
                )
                VALUES (?, ?, ?, ?, ?, 0, ?, 1, ?)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $category_id,
            $product_name,
            $description,
            $price,
            $stock_quantity,
            $product_image,
            $is_featured
        ]);

        return $this->db->lastInsertId();
    }

    // Update an existing product
    // Prevent stock from being set below the reserved quantity
    public function update_product(
        $product_id,
        $category_id,
        $product_name,
        $description,
        $price,
        $stock_quantity,
        $product_image,
        $is_featured
    ) {
        $stock_quantity = (int)$stock_quantity;

        if ($stock_quantity < 0) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT reserved_quantity
                FROM final_product
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (
                !$product ||
                $stock_quantity < (int)$product['reserved_quantity']
            ) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("
                UPDATE final_product
                SET category_id = ?,
                    product_name = ?,
                    description = ?,
                    price = ?,
                    stock_quantity = ?,
                    product_image = ?,
                    is_featured = ?
                WHERE product_id = ?
            ");

            $stmt->execute([
                $category_id,
                $product_name,
                $description,
                $price,
                $stock_quantity,
                $product_image,
                $is_featured,
                $product_id
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log("Update product error: " . $e->getMessage());

            return false;
        }
    }

    // Make a product available or unavailable
    public function set_product_availability($product_id, $is_available)
    {
        $is_available = (int)$is_available;

        if (!in_array($is_available, [0, 1], true)) {
            return false;
        }

        $sql = "UPDATE final_product
                SET is_available = ?
                WHERE product_id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $is_available,
            $product_id
        ]);
    }
}
?>
