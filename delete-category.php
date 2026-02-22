<?php
session_start();
include 'includes/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['success' => false, 'errors' => ['User not logged in']]);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = trim($_POST['category_id'] ?? '');
    
    // Validate input
    if (empty($category_id)) {
        $errors[] = 'Category ID is required.';
    } else {
        try {
            // Check if category exists
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            if (!$stmt->fetch()) {
                $errors[] = 'Category not found.';
            } else {
                // Check if category is being used by any products
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
                $stmt->execute([$category_id]);
                $productCount = $stmt->fetchColumn();
                
                if ($productCount > 0) {
                    $errors[] = 'Cannot delete category. It is being used by ' . $productCount . ' product(s).';
                } else {
                    // Delete category
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $result = $stmt->execute([$category_id]);
                    
                    if ($result) {
                        $_SESSION['success_message'] = 'Category deleted successfully.';
                        echo json_encode(['success' => true]);
                        exit;
                    } else {
                        $errors[] = 'Failed to delete category.';
                    }
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

echo json_encode(['success' => false, 'errors' => $errors]);
?>