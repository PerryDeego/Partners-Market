<?php
// Edit agent for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Redirect to login page with the current URL as a return parameter
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../login.php?redirect=$current_url");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Include functions
include '../includes/functions.php';

// Set page variables
$pageTitle = 'Edit Agent';
$pageDescription = 'Edit agent information';
$currentPage = 'agents';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/agents-form.css">';

// Get admin info
try {
    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // Admin not found, clear session and redirect to login
        session_unset();
        session_destroy();
        header("Location: ../login.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("System error. Please try again later.");
}

// Get agent ID from URL
$agent_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$agent_id) {
    $_SESSION['error_message'] = 'Agent ID is required.';
    header("Location: index.php");
    exit;
}

// Get partners list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM partners 
        WHERE status = 'active'
        ORDER BY name ASC
    ");
    $stmt->execute();
    $partners = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $partners = [];
}

// Fetch agent data
try {
    $stmt = $pdo->prepare("
        SELECT a.*, p.name as partner_name 
        FROM agents a 
        JOIN partners p ON a.partner_id = p.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch();
    
    if (!$agent) {
        $_SESSION['error_message'] = 'Agent not found.';
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = 'System error. Please try again later.';
    header("Location: index.php");
    exit;
}

// Initialize variables
$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $partner_id = trim($_POST['partner_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $messaging_tool = trim($_POST['messaging_tool'] ?? '');
    
    // Validation
    if (empty($partner_id)) {
        $errors[] = 'Partner selection is required.';
    } else {
        // Verify partner exists
        $stmt = $pdo->prepare("SELECT id FROM partners WHERE id = ?");
        $stmt->execute([$partner_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Selected partner does not exist.';
        }
    }
    
    if (empty($name)) {
        $errors[] = 'Agent name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Agent name must be between 2 and 100 characters.';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    // Phone number validation (optional but must be valid if provided)
    if (!empty($phone)) {
        $phoneDigits = preg_replace('/[^\d]/', '', $phone);
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
            $errors[] = 'Phone number must contain 10-15 digits.';
        }
    }
    
    // WhatsApp number validation (optional but must be valid if provided)
    if (!empty($whatsapp_number)) {
        $whatsappDigits = preg_replace('/[^\d]/', '', $whatsapp_number);
        if (strlen($whatsappDigits) < 10 || strlen($whatsappDigits) > 15) {
            $errors[] = 'WhatsApp number must contain 10-15 digits.';
        }
    }
    
    // Messaging tool validation
    $allowedTools = ['WhatsApp', 'Telegram', 'SMS', 'Email'];
    if (!empty($messaging_tool) && !in_array($messaging_tool, $allowedTools)) {
        $errors[] = 'Please select a valid messaging tool.';
    }
    
    // If no validation errors, proceed to update agent
    if (empty($errors)) {
        try {
            // Update agent
            $stmt = $pdo->prepare("
                UPDATE agents 
                SET partner_id = ?, name = ?, email = ?, phone = ?, whatsapp_number = ?, messaging_tool = ? 
                WHERE id = ?
            ");
            $stmt->execute([$partner_id, $name, $email, $phone, $whatsapp_number, $messaging_tool, $agent_id]);
            
            // Log activity
            $stmt = $pdo->prepare("
                INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
                VALUES (?, 'update_agent', ?, ?)
            ");
            $details = "Updated agent: $name (ID: $agent_id)";
            $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
            
            // Set success message and redirect
            $_SESSION['success_message'] = 'Agent updated successfully!';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Edit Agent</h1>
    <p>Update agent information</p>
</div>

<div class="form-container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="edit.php?id=<?= $agent_id ?>" class="agent-form" novalidate>
        <div class="form-group">
            <label for="partner_id">Partner *</label>
            <select id="partner_id" name="partner_id" required class="form-control">
                <option value="">-- Select Partner --</option>
                <?php foreach ($partners as $partner): ?>
                    <option value="<?= $partner['id'] ?>" <?= (isset($_POST['partner_id']) ? $_POST['partner_id'] : $agent['partner_id']) == $partner['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($partner['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="name">Agent Name *</label>
            <input type="text" id="name" name="name" required class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['name']) ? $_POST['name'] : $agent['name']) ?>"
                   pattern=".{2,100}" title="Agent name must be between 2 and 100 characters" />
        </div>
        
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : $agent['email']) ?>" />
        </div>
        
        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['phone']) ? $_POST['phone'] : $agent['phone']) ?>"
                   pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid phone number (10-15 digits)" />
        </div>
        
        <div class="form-group">
            <label for="whatsapp_number">WhatsApp Number</label>
            <input type="tel" id="whatsapp_number" name="whatsapp_number" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['whatsapp_number']) ? $_POST['whatsapp_number'] : $agent['whatsapp_number']) ?>"
                   pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid WhatsApp number (10-15 digits)" />
        </div>
        
        <div class="form-group">
            <label for="messaging_tool">Preferred Messaging Tool</label>
            <select id="messaging_tool" name="messaging_tool" class="form-control">
                <option value="">-- Select Tool --</option>
                <option value="WhatsApp" <?= (isset($_POST['messaging_tool']) ? $_POST['messaging_tool'] : $agent['messaging_tool']) === 'WhatsApp' ? 'selected' : '' ?>>WhatsApp</option>
                <option value="Telegram" <?= (isset($_POST['messaging_tool']) ? $_POST['messaging_tool'] : $agent['messaging_tool']) === 'Telegram' ? 'selected' : '' ?>>Telegram</option>
                <option value="SMS" <?= (isset($_POST['messaging_tool']) ? $_POST['messaging_tool'] : $agent['messaging_tool']) === 'SMS' ? 'selected' : '' ?>>SMS</option>
                <option value="Email" <?= (isset($_POST['messaging_tool']) ? $_POST['messaging_tool'] : $agent['messaging_tool']) === 'Email' ? 'selected' : '' ?>>Email</option>
            </select>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Agent
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
            <a href="view.php?id=<?= $agent_id ?>" class="btn btn-info">
                <i class="fas fa-eye"></i> View Agent
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>