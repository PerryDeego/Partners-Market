<?php
// Edit lead for admin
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
 $pageTitle = 'Edit Lead';
 $pageDescription = 'Edit lead information';
 $currentPage = 'leads';

// Add page-specific CSS
 $pageStyles = '<link rel="stylesheet" href="../assets/css/leads.css">';

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

// Get lead ID from URL
 $lead_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$lead_id) {
    $_SESSION['error_message'] = 'Lead ID is required.';
    header("Location: index.php");
    exit;
}

// Get agents list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.name, p.name as partner_name
        FROM agents a
        JOIN partners p ON a.partner_id = p.id
        ORDER BY a.name ASC
    ");
    $stmt->execute();
    $agents = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $agents = [];
}

// Get products list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, name, price
        FROM products
        ORDER BY name ASC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $products = [];
}

// Get lead statuses from database or use defaults
try {
    $stmt = $pdo->prepare("SELECT status_name FROM lead_statuses ORDER BY display_order");
    $stmt->execute();
    $leadStatuses = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($leadStatuses)) {
        // Fallback to default statuses if table is empty
        $leadStatuses = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed-won', 'closed-lost'];
    }
} catch (PDOException $e) {
    // If table doesn't exist, use default statuses
    $leadStatuses = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed-won', 'closed-lost'];
}

// Fetch lead data
try {
    $stmt = $pdo->prepare("
        SELECT l.*, a.name as agent_name
        FROM leads l
        JOIN agents a ON l.agent_id = a.id
        WHERE l.id = ?
    ");
    $stmt->execute([$lead_id]);
    $lead = $stmt->fetch();
    
    if (!$lead) {
        $_SESSION['error_message'] = 'Lead not found.';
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
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize and validate inputs
        $agent_id = trim($_POST['agent_id'] ?? '');
        $customer_name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $product_id = trim($_POST['product_id'] ?? '');
        $status = trim($_POST['status'] ?? '');
        $source = trim($_POST['source'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        // Validation
        if (empty($agent_id)) {
            $errors[] = 'Agent selection is required.';
        } else {
            // Verify agent exists
            $stmt = $pdo->prepare("SELECT id FROM agents WHERE id = ?");
            $stmt->execute([$agent_id]);
            if (!$stmt->fetch()) {
                $errors[] = 'Selected agent does not exist.';
            }
        }
        
        if (empty($customer_name)) {
            $errors[] = 'Customer name is required.';
        } elseif (strlen($customer_name) < 2 || strlen($customer_name) > 100) {
            $errors[] = 'Customer name must be between 2 and 100 characters.';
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
        
        if (!empty($product_id)) {
            // Verify product exists
            $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            if (!$stmt->fetch()) {
                $errors[] = 'Selected product does not exist.';
            }
        }
        
        if (!empty($status) && !in_array($status, $leadStatuses)) {
            $errors[] = 'Please select a valid lead status.';
        }
        
        // If no validation errors, proceed to update lead
        if (empty($errors)) {
            try {
                // Update lead
                $stmt = $pdo->prepare("
                    UPDATE leads 
                    SET agent_id = ?, customer_name = ?, email = ?, phone = ?, product_id = ?, status = ?, source = ?, notes = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$agent_id, $customer_name, $email, $phone, $product_id, $status, $source, $notes, $lead_id]);
                
                // Log activity
                $stmt = $pdo->prepare("
                    INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
                    VALUES (?, 'update_lead', ?, ?)
                ");
                $details = "Updated lead: $customer_name (ID: $lead_id)";
                $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
                
                // Set success message and redirect
                $_SESSION['success_message'] = 'Lead updated successfully!';
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Edit Lead</h1>
    <p>Update lead information</p>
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
    
    <form method="POST" action="edit.php?id=<?= $lead_id ?>" class="lead-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <div class="form-group">
            <label for="agent_id">Agent *</label>
            <select id="agent_id" name="agent_id" required class="form-control">
                <option value="">-- Select Agent --</option>
                <?php foreach ($agents as $agent): ?>
                    <option value="<?= $agent['id'] ?>" <?= (isset($_POST['agent_id']) ? $_POST['agent_id'] : $lead['agent_id']) == $agent['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($agent['name']) ?> (<?= htmlspecialchars($agent['partner_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="customer_name">Customer Name *</label>
            <input type="text" id="customer_name" name="customer_name" required class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['customer_name']) ? $_POST['customer_name'] : $lead['customer_name']) ?>"
                   pattern=".{2,100}" title="Customer name must be between 2 and 100 characters" />
        </div>
        
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : $lead['email']) ?>" />
        </div>
        
        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['phone']) ? $_POST['phone'] : $lead['phone']) ?>"
                   pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid phone number (10-15 digits)" />
        </div>
        
        <div class="form-group">
            <label for="product_id">Product</label>
            <select id="product_id" name="product_id" class="form-control">
                <option value="">-- Select Product --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>" <?= (isset($_POST['product_id']) ? $_POST['product_id'] : $lead['product_id']) == $product['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($product['name']) ?> (<?= formatCurrency($product['price']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">-- Select Status --</option>
                <?php foreach ($leadStatuses as $statusOption): ?>
                    <option value="<?= $statusOption ?>" <?= (isset($_POST['status']) ? $_POST['status'] : $lead['status']) === $statusOption ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('-', ' ', $statusOption)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="source">Source</label>
            <input type="text" id="source" name="source" class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['source']) ? $_POST['source'] : $lead['source']) ?>"
                   placeholder="e.g., Website, Referral, Social Media" />
        </div>
        
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" class="form-control" rows="4"><?= htmlspecialchars(isset($_POST['notes']) ? $_POST['notes'] : $lead['notes']) ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Lead
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
            <a href="view.php?id=<?= $lead_id ?>" class="btn btn-info">
                <i class="fas fa-eye"></i> View Lead
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>