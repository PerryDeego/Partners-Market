<?php
// edit-agent.php

// Start session and include database connection
session_start();

// Include database connection
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Get partner ID from session
 $partner_id = $_SESSION['partner_id'];
 $errors = [];

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method.';
    header("Location: agents-list.php");
    exit;
}

// Get and validate inputs
 $agent_id = filter_input(INPUT_POST, 'agent_id', FILTER_VALIDATE_INT);
 $name = trim($_POST['name'] ?? '');
 $email = trim($_POST['email'] ?? '');
 $phone = trim($_POST['phone'] ?? '');
 $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
 $messaging_tool = trim($_POST['messaging_tool'] ?? '');

// Validation
if (empty($name)) {
    $errors[] = 'Agent name is required.';
}

if (!$agent_id) {
    $errors[] = 'Invalid agent ID.';
}

// Validate email if provided
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

// Validate messaging tool if provided
if (!empty($messaging_tool) && !in_array($messaging_tool, ['WhatsApp', 'Telegram', 'SMS', 'Email'])) {
    $errors[] = 'Please select a valid messaging tool.';
}

// If no validation errors, proceed to update agent
if (empty($errors)) {
    try {
        // First verify the agent belongs to the current partner
        $stmt = $pdo->prepare("SELECT id FROM agents WHERE id = ? AND partner_id = ?");
        $stmt->execute([$agent_id, $partner_id]);
        $agent = $stmt->fetch();
        
        if (!$agent) {
            $errors[] = 'Agent not found or access denied.';
        } else {
            // Update agent
            $stmt = $pdo->prepare("
                UPDATE agents 
                SET name = ?, email = ?, phone = ?, whatsapp_number = ?, messaging_tool = ?
                WHERE id = ? AND partner_id = ?
            ");
            $stmt->execute([$name, $email, $phone, $whatsapp_number, $messaging_tool, $agent_id, $partner_id]);
            
            // Set success message and redirect
            $_SESSION['success_message'] = 'Agent updated successfully!';
            header("Location: agents-list.php");
            exit;
        }
    } catch (PDOException $e) {
        $errors[] = 'Database error: ' . $e->getMessage();
    }
}

// If we get here, there were errors
 $_SESSION['error_message'] = implode('<br>', $errors);
header("Location: agents-list.php");
exit;
?>