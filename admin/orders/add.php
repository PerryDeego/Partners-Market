<?php
// Add order for admin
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
$pageTitle = 'Add Order';
$pageDescription = 'Add a new order to the system';
$currentPage = 'orders';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/orders.css">';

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
    
    // Get leads for each partner
    $leadsByPartner = [];
    foreach ($partners as $partner) {
        $stmt = $pdo->prepare("
            SELECT id, customer_name 
            FROM leads 
            WHERE partner_id = ?
            ORDER BY customer_name ASC
        ");
        $stmt->execute([$partner['id']]);
        $leadsByPartner[$partner['id']] = $stmt->fetchAll();
    }
    
    // Get products for each partner
    $productsByPartner = [];
    foreach ($partners as $partner) {
        $stmt = $pdo->prepare("
            SELECT p.id, p.name, p.price, a.name as agent_name
            FROM products p
            LEFT JOIN agents a ON p.agent_id = a.id
            WHERE p.partner_id = ?
            ORDER BY p.name ASC
        ");
        $stmt->execute([$partner['id']]);
        $productsByPartner[$partner['id']] = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $partners = [];
    $leadsByPartner = [];
    $productsByPartner = [];
}

// Initialize variables
$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $partner_id = trim($_POST['partner_id'] ?? '');
    $lead_id = trim($_POST['lead_id'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');
    $order_reference = trim($_POST['order_reference'] ?? '');
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);
    $total_amount = filter_var($_POST['total_amount'], FILTER_VALIDATE_FLOAT);
    $priority = trim($_POST['priority'] ?? 'Medium');
    $estimated_delivery = trim($_POST['estimated_delivery'] ?? '');
    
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
    
    if (empty($lead_id)) {
        $errors[] = 'Lead selection is required.';
    } else {
        // Verify lead exists
        $stmt = $pdo->prepare("SELECT id FROM leads WHERE id = ?");
        $stmt->execute([$lead_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Selected lead does not exist.';
        }
    }
    
    if (empty($product_id)) {
        $errors[] = 'Product selection is required.';
    } else {
        // Verify product exists
        $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        if (!$product) {
            $errors[] = 'Selected product does not exist.';
        }
    }
    
    if (empty($order_reference)) {
        $errors[] = 'Order reference is required.';
    }
    
    if (!$quantity || $quantity < 1) {
        $errors[] = 'Quantity must be at least 1.';
    }
    
    if (!isset($total_amount) || $total_amount === false || $total_amount <= 0) {
        $errors[] = 'Enter a valid total amount greater than zero.';
    }
    
    // Validate priority
    $validPriorities = ['Low', 'Medium', 'High'];
    if (!in_array($priority, $validPriorities)) {
        $errors[] = 'Please select a valid priority level.';
    }
    
    // If no validation errors, proceed to insert order
    if (empty($errors)) {
        try {
            // Begin transaction
            $pdo->beginTransaction();
            
            // Insert order
            $stmt = $pdo->prepare("
                INSERT INTO orders (lead_id, product_id, order_reference, quantity, total_amount, priority, estimated_delivery) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$lead_id, $product_id, $order_reference, $quantity, $total_amount, $priority, $estimated_delivery ?: null]);
            $order_id = $pdo->lastInsertId();
            
            // Insert initial status into order_status_history
            $initialStatus = 'Pending';
            $changedAt = date('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO order_status_history (order_id, status, changed_at) VALUES (?, ?, ?)");
            $stmt->execute([$order_id, $initialStatus, $changedAt]);
            
            // Insert log into order_logs
            $stmt = $pdo->prepare("
                INSERT INTO order_logs (order_id, log_time, log_message, user_name) 
                VALUES (?, ?, ?, ?)
            ");
            $log_time = date('Y-m-d H:i:s');
            $log_message = 'Order created';
            $user_name = $admin['name'];
            $stmt->execute([$order_id, $log_time, $log_message, $user_name]);
            
            // Commit transaction
            $pdo->commit();
            
            // Log activity
            $stmt = $pdo->prepare("
                INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
                VALUES (?, 'create_order', ?, ?)
            ");
            $details = "Created new order: $order_reference for partner ID: $partner_id";
            $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
            
            // Set success message and redirect
            $_SESSION['success_message'] = 'Order added successfully!';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            // Rollback on error
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Add New Order</h1>
    <p>Create a new order in the system</p>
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
    
    <form method="POST" action="add.php" class="order-form" novalidate>
        <div class="form-group">
            <label for="partner_id">Partner *</label>
            <select id="partner_id" name="partner_id" required class="form-control">
                <option value="">-- Select Partner --</option>
                <?php foreach ($partners as $partner): ?>
                    <option value="<?= $partner['id'] ?>" <?= (isset($_POST['partner_id']) && $_POST['partner_id'] == $partner['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($partner['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="lead_id">Lead *</label>
            <select id="lead_id" name="lead_id" required class="form-control">
                <option value="">-- Select Lead --</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="product_id">Product *</label>
            <select id="product_id" name="product_id" required class="form-control">
                <option value="">-- Select Product --</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="order_reference">Order Reference *</label>
            <input type="text" id="order_reference" name="order_reference" required class="form-control" 
                   value="<?= htmlspecialchars($_POST['order_reference'] ?? '') ?>" />
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" min="1" required class="form-control" 
                       value="<?= htmlspecialchars($_POST['quantity'] ?? '1') ?>" />
            </div>
            
            <div class="form-group">
                <label for="total_amount">Total Amount ($) *</label>
                <input type="number" id="total_amount" name="total_amount" step="0.01" min="0.01" required class="form-control" 
                       value="<?= htmlspecialchars($_POST['total_amount'] ?? '') ?>" />
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="Low" <?= (isset($_POST['priority']) && $_POST['priority'] === 'Low') ? 'selected' : '' ?>>Low</option>
                    <option value="Medium" <?= (isset($_POST['priority']) && $_POST['priority'] === 'Medium') ? 'selected' : '' ?>>Medium</option>
                    <option value="High" <?= (isset($_POST['priority']) && $_POST['priority'] === 'High') ? 'selected' : '' ?>>High</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="estimated_delivery">Estimated Delivery</label>
                <input type="date" id="estimated_delivery" name="estimated_delivery" class="form-control" 
                       value="<?= htmlspecialchars($_POST['estimated_delivery'] ?? '') ?>" />
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Order
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Pass PHP data to JavaScript
    const leadsByPartner = <?= json_encode($leadsByPartner) ?>;
    const productsByPartner = <?= json_encode($productsByPartner) ?>;
    
    document.addEventListener('DOMContentLoaded', () => {
        // Get form elements
        const partnerSelect = document.getElementById('partner_id');
        const leadSelect = document.getElementById('lead_id');
        const productSelect = document.getElementById('product_id');
        const quantityInput = document.getElementById('quantity');
        const totalAmountInput = document.getElementById('total_amount');
        
        // Update leads dropdown when partner is selected
        partnerSelect.addEventListener('change', function() {
            const partnerId = this.value;
            leadSelect.innerHTML = '<option value="">-- Select Lead --</option>';
            
            if (partnerId && leadsByPartner[partnerId]) {
                leadsByPartner[partnerId].forEach(lead => {
                    const option = document.createElement('option');
                    option.value = lead.id;
                    option.textContent = lead.customer_name;
                    leadSelect.appendChild(option);
                });
            }
            
            // Reset product selection
            productSelect.innerHTML = '<option value="">-- Select Product --</option>';
            totalAmountInput.value = '';
        });
        
        // Update products dropdown when lead is selected
        leadSelect.addEventListener('change', function() {
            const partnerId = partnerSelect.value;
            const leadId = this.value;
            productSelect.innerHTML = '<option value="">-- Select Product --</option>';
            
            if (partnerId && leadId && productsByPartner[partnerId]) {
                productsByPartner[partnerId].forEach(product => {
                    const option = document.createElement('option');
                    option.value = product.id;
                    option.textContent = product.name;
                    option.setAttribute('data-price', product.price);
                    productSelect.appendChild(option);
                });
            }
            
            // Reset total amount
            totalAmountInput.value = '';
        });
        
        // Calculate total amount when product or quantity changes
        function updateTotalAmount() {
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            const quantity = parseInt(quantityInput.value, 10);
            
            if (price && quantity && quantity > 0) {
                const total = parseFloat(price) * quantity;
                totalAmountInput.value = total.toFixed(2);
            } else {
                totalAmountInput.value = '';
            }
        }
        
        productSelect.addEventListener('change', updateTotalAmount);
        quantityInput.addEventListener('input', updateTotalAmount);
        
        // Generate order reference
        function generateOrderReference() {
            const partnerId = partnerSelect.value;
            const leadId = leadSelect.value;
            const productId = productSelect.value;
            
            if (partnerId && leadId && productId) {
                const timestamp = Date.now().toString().slice(-5);
                const reference = `ORD-${partnerId}-${leadId}-${productId}-${timestamp}`;
                document.getElementById('order_reference').value = reference;
            }
        }
        
        partnerSelect.addEventListener('change', generateOrderReference);
        leadSelect.addEventListener('change', generateOrderReference);
        productSelect.addEventListener('change', generateOrderReference);
    });
</script>