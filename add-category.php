<?php
// add-category.php
session_start(); 
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    error_log('User not logged in');
    // Return JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'errors' => ['User not logged in']]);
    exit;
}

error_log('User is logged in with ID: ' . $_SESSION['partner_id']);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name'] ?? '');
    $category_description = trim($_POST['category_description'] ?? '');
    
    error_log('Category name: ' . $category_name);
    error_log('Category description: ' . $category_description);
    
    // Validate input
    if (empty($category_name)) {
        $errors[] = 'Category name is required.';
        error_log('Category name is empty');
    } else {
        try {
            // Check if category already exists
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->execute([$category_name]);
            if ($stmt->fetch()) {
                $errors[] = 'Category with this name already exists.';
                error_log('Category already exists');
            } else {
                // Insert new category
                $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $result = $stmt->execute([$category_name, $category_description]);
                
                error_log('Insert result: ' . ($result ? 'success' : 'failure'));
                
                // Set success message in session
                $_SESSION['success_message'] = 'Category added successfully.';
                
                // Return JSON response for success
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
            error_log('Database error: ' . $e->getMessage());
        }
    }
}

// If there are errors, return them as JSON
if (!empty($errors)) {
    error_log('Returning errors: ' . implode(', ', $errors));
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// This should never be reached, but just in case
error_log('Reached end of file without returning');
header('Content-Type: application/json');
echo json_encode(['success' => false, 'errors' => ['Unknown error occurred']]);
?>