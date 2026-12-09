<?php
require_once __DIR__ . '/db_class.php';

class category_class
{
    private $db;

    public function __construct()
    {
        $this->db = db_connection::connect();
    }

    // Get all categories
    public function get_all_categories()
    {
        $sql = "SELECT * FROM final_category
                ORDER BY category_name ASC";

        return $this->db->query($sql)->fetchAll();
    }

    // Get one category
    public function get_category($category_id)
    {
        $sql = "SELECT * FROM final_category
                WHERE category_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category_id]);

        return $stmt->fetch();
    }

    // Add a category
    public function add_category($category_name, $description)
    {
        $sql = "INSERT INTO final_category
                (category_name, description)
                VALUES (?, ?)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $category_name,
            $description
        ]);
    }

    // Update a category
    public function update_category($category_id, $category_name, $description)
    {
        $sql = "UPDATE final_category
                SET category_name = ?, description = ?
                WHERE category_id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $category_name,
            $description,
            $category_id
        ]);
    }

    // Delete a category
    public function delete_category($category_id)
    {
        $sql = "DELETE FROM final_category
                WHERE category_id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$category_id]);
    }
}
?>
