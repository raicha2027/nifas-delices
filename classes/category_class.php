
<?php
require_once __DIR__ . '/db_class.php';

class category_class
{
    private $db;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    // Get all categories and count their products.
    public function get_all_categories()
    {
        $sql = "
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
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one category.
    public function get_category($category_id)
    {
        $sql = "
            SELECT *
            FROM final_category
            WHERE category_id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category_id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Check whether a category name already exists.
    public function category_name_exists($category_name, $exclude_id = null)
    {
        if ($exclude_id !== null) {
            $sql = "
                SELECT COUNT(*)
                FROM final_category
                WHERE LOWER(category_name) = LOWER(?)
                AND category_id != ?
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$category_name, $exclude_id]);
        } else {
            $sql = "
                SELECT COUNT(*)
                FROM final_category
                WHERE LOWER(category_name) = LOWER(?)
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$category_name]);
        }

        return (int)$stmt->fetchColumn() > 0;
    }

    // Count products assigned to a category.
    public function get_product_count($category_id)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM final_product
            WHERE category_id = ?
        ");

        $stmt->execute([$category_id]);

        return (int)$stmt->fetchColumn();
    }

    // Add a category.
    public function add_category($category_name, $description)
    {
        $sql = "
            INSERT INTO final_category
                (category_name, description)
            VALUES (?, ?)
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $category_name,
            $description
        ]);
    }

    // Update a category.
    public function update_category($category_id, $category_name, $description)
    {
        $sql = "
            UPDATE final_category
            SET category_name = ?, description = ?
            WHERE category_id = ?
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $category_name,
            $description,
            $category_id
        ]);
    }

    // Delete only if no products belong to the category.
    public function delete_category($category_id)
    {
        $sql = "
            DELETE FROM final_category
            WHERE category_id = ?
            AND NOT EXISTS (
                SELECT 1
                FROM final_product
                WHERE final_product.category_id = final_category.category_id
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category_id]);

        return $stmt->rowCount() === 1;
    }
}
?>
