<?php
// edit-category.php

// Start session
session_start();

// Database connection
include 'includes/db_connection.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['success' => false, 'errors' => ['User not logged in']]);
    exit;
}

// Initialize variables and error array
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = trim($_POST['category_id'] ?? '');
    $category_name = trim($_POST['category_name'] ?? '');
    $category_description = trim($_POST['category_description'] ?? '');
    
    // Validate input
    if (empty($category_id)) {
        $errors[] = 'Category ID is required.';
    }
    
    if (empty($category_name)) {
        $errors[] = 'Category name is required.';
    } else {
        try {
            // Check if category exists
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            if (!$stmt->fetch()) {
                $errors[] = 'Category not found.';
            } else {
                // Check if another category with the same name already exists
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                $stmt->execute([$category_name, $category_id]);
                if ($stmt->fetch()) {
                    $errors[] = 'Category with this name already exists.';
                } else {
                    // Update category
                    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                    $result = $stmt->execute([$category_name, $category_description, $category_id]);
                    
                    if ($result) {
                        $_SESSION['success_message'] = 'Category updated successfully.';
                        echo json_encode(['success' => true]);
                        exit;
                    } else {
                        $errors[] = 'Failed to update category.';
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