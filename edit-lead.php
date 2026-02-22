<?php
session_start();
include 'includes/db_connection.php';

// DEV ONLY: Display errors (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$partner_id = $_SESSION['partner_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Sanitize and validate inputs
        $lead_id = filter_input(INPUT_POST, 'lead_id', FILTER_VALIDATE_INT);
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_email = filter_var($_POST['customer_email'] ?? '', FILTER_VALIDATE_EMAIL);
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $status = trim($_POST['status'] ?? '');

        // Define allowed statuses
        $valid_statuses = ['New', 'Open', 'In Progress', 'Open deal', 'Unqualified', 'Attempted to contact', 'Connected', 'Bad timing'];

        // Validation
        if (!$lead_id || !$product_id || !$customer_email || empty($customer_name) || empty($customer_phone) || !in_array($status, $valid_statuses)) {
            throw new Exception("Invalid input. Please check all fields.");
        }

        // Check lead ownership
        $stmt = $pdo->prepare("SELECT id FROM leads WHERE id = ? AND partner_id = ?");
        $stmt->execute([$lead_id, $partner_id]);
        $lead = $stmt->fetch();

        if (!$lead) {
            throw new Exception("Lead not found or access denied.");
        }

        // Update lead
        $update = $pdo->prepare("UPDATE leads 
            SET customer_name = ?, customer_email = ?, customer_phone = ?, product_id = ?, status = ? 
            WHERE id = ? AND partner_id = ?");
        $update->execute([
            $customer_name,
            $customer_email,
            $customer_phone,
            $product_id,
            $status,
            $lead_id,
            $partner_id
        ]);

        // Redirect
        header("Location: leads.php");
        exit;

    } catch (Exception $e) {
        // Show error in development (or log it)
        echo "Error: " . $e->getMessage();
        exit;
    }
}

die("Invalid request method.");

