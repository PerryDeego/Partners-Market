<?php
// add-agent.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Initialize variables
 $partner_id = $_SESSION['partner_id'];
 $errors = [];
 $success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $messaging_tool = trim($_POST['messaging_tool'] ?? '');
    
    // Validate required fields
    if (empty($name)) {
        $errors[] = 'Agent name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Agent name must be between 2 and 100 characters.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required.';
    } else {
        $phoneDigits = preg_replace('/[^\d]/', '', $phone);
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
            $errors[] = 'Phone number must contain 10-15 digits.';
        }
    }
    
    if (empty($whatsapp_number)) {
        $errors[] = 'WhatsApp number is required.';
    } else {
        $whatsappDigits = preg_replace('/[^\d]/', '', $whatsapp_number);
        if (strlen($whatsappDigits) < 10 || strlen($whatsappDigits) > 15) {
            $errors[] = 'WhatsApp number must contain 10-15 digits.';
        }
    }
    
    if (empty($messaging_tool)) {
        $errors[] = 'Please select a messaging tool.';
    } elseif (!in_array($messaging_tool, ['WhatsApp', 'Telegram', 'SMS', 'Email'])) {
        $errors[] = 'Please select a valid messaging tool.';
    }

    // Proceed if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO agents (partner_id, name, email, phone, whatsapp_number, messaging_tool) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$partner_id, $name, $email, $phone, $whatsapp_number, $messaging_tool]);
            $_SESSION['success_message'] = 'Agent added successfully!';
            header("Location: agents-list.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Add Agent - Partners Market</title>
    <meta name="description" content="Add a new agent in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/add-agent.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .form-control.error {
            border-color: #e74c3c;
            background-color: #fdecea;
        }
        .error-message {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
        .error-list {
            background-color: #fdecea;
            border: 1px solid #e74c3c;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .error-list ul {
            margin: 0;
            padding-left: 20px;
        }
        .error-list li {
            margin-bottom: 5px;
        }
        .btn-submit-agent, .btn-secondary {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-size: 16px;
        }
        .btn-submit-agent {
            background-color: #2ecc71;
            color: white;
        }
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
            margin-left: 10px;
        }
        .form-actions {
            margin-top: 30px;
        }
        .required {
            color: #e74c3c;
        }
    </style>
</head>
<body>
<?php
 $pageTitle = 'Add Agent - Partners Market';
 $pageDescription = 'Add a new agent in Partners Market.';
 $currentPage = 'add-agent';

// Header Include
include 'includes/header.php';
?>
<main class="container">
    <h1>Add New Agent</h1>
    
    <div class="agent-form-container">
        <h2><i class="fas fa-user-plus"></i> Agent Information</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="error-list" role="alert" aria-live="assertive">
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="add-agent.php" novalidate id="agentForm">
            <div class="form-group">
                <label for="name">Agent Name <span class="required">*</span></label>
                <input type="text" id="name" name="name" required aria-required="true" 
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" class="form-control" 
                       pattern=".{2,100}" title="Agent name must be between 2 and 100 characters" />
                <div class="error-message" id="name-error">Agent name is required.</div>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" required aria-required="true"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="form-control" />
                <div class="error-message" id="email-error">Please enter a valid email address.</div>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number <span class="required">*</span></label>
                <input type="tel" id="phone" name="phone" required aria-required="true"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" class="form-control" 
                       pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid phone number (10-15 digits)" />
                <div class="error-message" id="phone-error">Phone number must contain 10-15 digits.</div>
            </div>
            
            <div class="form-group">
                <label for="whatsapp_number">WhatsApp Number <span class="required">*</span></label>
                <input type="tel" id="whatsapp_number" name="whatsapp_number" required aria-required="true"
                       value="<?= htmlspecialchars($_POST['whatsapp_number'] ?? '') ?>" class="form-control" 
                       pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid WhatsApp number (10-15 digits)" />
                <div class="error-message" id="whatsapp_number-error">WhatsApp number must contain 10-15 digits.</div>
            </div>
            
            <div class="form-group">
                <label for="messaging_tool">Preferred Messaging Tool <span class="required">*</span></label>
                <select id="messaging_tool" name="messaging_tool" class="form-control" required aria-required="true">
                    <option value="">-- Select Tool --</option>
                    <option value="WhatsApp" <?= (isset($_POST['messaging_tool']) && $_POST['messaging_tool'] === 'WhatsApp') ? 'selected' : '' ?>>WhatsApp</option>
                    <option value="Telegram" <?= (isset($_POST['messaging_tool']) && $_POST['messaging_tool'] === 'Telegram') ? 'selected' : '' ?>>Telegram</option>
                    <option value="SMS" <?= (isset($_POST['messaging_tool']) && $_POST['messaging_tool'] === 'SMS') ? 'selected' : '' ?>>SMS</option>
                    <option value="Email" <?= (isset($_POST['messaging_tool']) && $_POST['messaging_tool'] === 'Email') ? 'selected' : '' ?>>Email</option>
                </select>
                <div class="error-message" id="messaging_tool-error">Please select a messaging tool.</div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-submit-agent">
                    <i class="fas fa-save"></i> Save Agent
                </button>
                <a href="agents-list.php" class="btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</main>

<!-- Footer Include -->
<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('agentForm');
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const whatsappInput = document.getElementById('whatsapp_number');
    const messagingToolSelect = document.getElementById('messaging_tool');
    
    // Add event listeners for real-time validation
    nameInput.addEventListener('blur', validateName);
    emailInput.addEventListener('blur', validateEmail);
    phoneInput.addEventListener('blur', validatePhone);
    whatsappInput.addEventListener('blur', validateWhatsApp);
    messagingToolSelect.addEventListener('change', validateMessagingTool);
    
    // Form submission validation
    form.addEventListener('submit', function(event) {
        let isValid = true;
        
        // Validate all fields
        if (!validateName()) isValid = false;
        if (!validateEmail()) isValid = false;
        if (!validatePhone()) isValid = false;
        if (!validateWhatsApp()) isValid = false;
        if (!validateMessagingTool()) isValid = false;
        
        // If form is not valid, prevent submission
        if (!isValid) {
            event.preventDefault();
            return false;
        }
    });
    
    function validateName() {
        const nameError = document.getElementById('name-error');
        const value = nameInput.value.trim();
        
        if (value === '') {
            showError(nameInput, nameError, 'Agent name is required.');
            return false;
        } else if (value.length < 2 || value.length > 100) {
            showError(nameInput, nameError, 'Agent name must be between 2 and 100 characters.');
            return false;
        } else {
            hideError(nameInput, nameError);
            return true;
        }
    }
    
    function validateEmail() {
        const emailError = document.getElementById('email-error');
        const value = emailInput.value.trim();
        
        if (value === '') {
            showError(emailInput, emailError, 'Email address is required.');
            return false;
        } else if (!isValidEmail(value)) {
            showError(emailInput, emailError, 'Please enter a valid email address.');
            return false;
        } else {
            hideError(emailInput, emailError);
            return true;
        }
    }
    
    function validatePhone() {
        const phoneError = document.getElementById('phone-error');
        const value = phoneInput.value.trim();
        
        if (value === '') {
            showError(phoneInput, phoneError, 'Phone number is required.');
            return false;
        } else {
            const digits = value.replace(/[^\d]/g, '');
            if (digits.length < 10 || digits.length > 15) {
                showError(phoneInput, phoneError, 'Phone number must contain 10-15 digits.');
                return false;
            }
        }
        
        hideError(phoneInput, phoneError);
        return true;
    }
    
    function validateWhatsApp() {
        const whatsappError = document.getElementById('whatsapp_number-error');
        const value = whatsappInput.value.trim();
        
        if (value === '') {
            showError(whatsappInput, whatsappError, 'WhatsApp number is required.');
            return false;
        } else {
            const digits = value.replace(/[^\d]/g, '');
            if (digits.length < 10 || digits.length > 15) {
                showError(whatsappInput, whatsappError, 'WhatsApp number must contain 10-15 digits.');
                return false;
            }
        }
        
        hideError(whatsappInput, whatsappError);
        return true;
    }
    
    function validateMessagingTool() {
        const messagingToolError = document.getElementById('messaging_tool-error');
        const value = messagingToolSelect.value;
        
        if (value === '') {
            showError(messagingToolSelect, messagingToolError, 'Please select a messaging tool.');
            return false;
        } else {
            hideError(messagingToolSelect, messagingToolError);
            return true;
        }
    }
    
    function showError(input, errorElement, message) {
        input.classList.add('error');
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
    
    function hideError(input, errorElement) {
        input.classList.remove('error');
        errorElement.style.display = 'none';
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});
</script>
</body>
</html>