<?php
// get-categories.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY id");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'categories' => $categories]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'errors' => ['Network errror, please try back later.']]);
}
?>