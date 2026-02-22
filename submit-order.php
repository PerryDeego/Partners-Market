<?php
// submit-order.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Use session to get partner ID
$partner_id = $_SESSION['partner_id'];
$errors = [];
$success = false;

// Fetch leads for this partner
try {
    $leads_stmt = $pdo->prepare("SELECT id, customer_name FROM leads WHERE partner_id = ? ORDER BY customer_name ASC");
    $leads_stmt->execute([$partner_id]);
    $leads = $leads_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch products for this partner
    $productStmt = $pdo->prepare("SELECT id, name, price FROM products WHERE partner_id = ? ORDER BY name ASC");
    $productStmt->execute([$partner_id]);
    $allProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare data for JavaScript in a single loop
    $productsForJS = [];
    $productRefs = [];
    foreach ($allProducts as $product) {
        $productId = $product['id'];
        $productsForJS[$productId] = [
            'name' => $product['name'],
            'code' => 'P' . $productId,
            'price' => (float)$product['price']
        ];
        $productRefs[$productId] = [
            'name' => $product['name'],
            'code' => 'P' . $productId
        ];
    }
    
    // Prepare lead references for JavaScript
    $leadRefs = [];
    foreach ($leads as $lead) {
        $leadId = $lead['id'];
        $leadRefs[$leadId] = [
            'customer_name' => $lead['customer_name'],
            'base_ref' => 'L' . $leadId
        ];
    }
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $lead_id = filter_input(INPUT_POST, 'lead_id', FILTER_VALIDATE_INT);
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $order_reference = trim($_POST['order_reference'] ?? '');
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);
    $total_amount = filter_var($_POST['total_amount'], FILTER_VALIDATE_FLOAT);
    
    // Validation
    if (!$lead_id) {
        $errors[] = 'Please select a lead.';
    }
    if (!$product_id) {
        $errors[] = 'Please select an interested product.';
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
    
    // If no validation errors, proceed to insert order and log
    if (empty($errors)) {
        try {
            // Begin transaction
            $pdo->beginTransaction();

            // Insert order
            $stmt = $pdo->prepare("INSERT INTO orders (lead_id, product_id, order_reference, quantity, total_amount) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$lead_id, $product_id, $order_reference, $quantity, $total_amount]);
            $order_id = $pdo->lastInsertId();

            // Insert initial status into order_status_history
            $initialStatus = 'Pending';
            $changedAt = date('Y-m-d H:i:s');

            // Insert into order_status_history (auto-increment id)
            $statusStmt = $pdo->prepare("INSERT INTO order_status_history (order_id, status, changed_at) VALUES (?, ?, ?)");
            $statusStmt->execute([$order_id, $initialStatus, $changedAt]);

            // Insert log into order_logs
            $user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Partner Sale';
            $log_message = 'Order created';
            $log_time = date('Y-m-d H:i:s');

            $logStmt = $pdo->prepare("INSERT INTO order_logs (order_id, log_time, log_message, user_name) VALUES (?, ?, ?, ?)");
            $logStmt->execute([$order_id, $log_time, $log_message, $user_name]);

            // Commit transaction
            $pdo->commit();

            // Set success message and redirect
            $_SESSION['success_message'] = 'Order submitted successfully!';
            header("Location: orders.php");
            exit;
        } catch (PDOException $e) {
            // Rollback on error
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?= htmlspecialchars($pageTitle ?? 'Partners Market') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription ?? '') ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/submit-order.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
<?php
$pageTitle = 'Submit Order - Partners Market';
$pageDescription = 'Submit a new order in Partners Market.';
$currentPage = 'submit-order';

// Include header
include 'includes/header.php';
?>

<!-- Main Content -->
<main class="container">
    <h1>Create New Orders</h1>
    <div class="order-form-container">
        <h1><i class="fas fa-plus-circle"></i> Submit New Order</h1>
        
        <?php if ($success): ?>
            <p class="success-message">Order submitted successfully!</p>
            <a href="index.php" class="nav-link">Back to Dashboard</a>
        <?php else: ?>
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
            
            <form method="POST" action="submit-order.php" novalidate id="orderForm">
                <div class="form-group">
                    <label for="lead_id">Select Lead *</label>
                    <select name="lead_id" id="lead_id" required aria-required="true" class="form-control">
                        <option value="">-- Choose a Lead --</option>
                        <?php foreach ($leads as $lead): ?>
                            <option value="<?= (int)$lead['id'] ?>" <?= (isset($_POST['lead_id']) && $_POST['lead_id'] == $lead['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lead['customer_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="product_id">Interested Product *</label>
                    <select name="product_id" id="product_id" required aria-required="true" class="form-control">
                        <?php if (empty($allProducts)): ?>
                            <option value="">No products available for your account</option>
                        <?php else: ?>
                            <option value="">-- Choose a product --</option>
                            <?php foreach ($allProducts as $product): ?>
                                <option value="<?= (int)$product['id'] ?>" <?= (isset($_POST['product_id']) && $_POST['product_id'] == $product['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($product['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="order_reference">Order Reference *</label>
                    <input type="text" id="order_reference" name="order_reference" required aria-required="true" 
                           value="<?= htmlspecialchars($_POST['order_reference'] ?? '') ?>" class="form-control" readonly />
                    <small class="form-text">This reference is auto-generated based on your selections</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="quantity">Quantity *</label>
                        <input type="number" id="quantity" name="quantity" min="1" required aria-required="true" 
                               value="<?= htmlspecialchars($_POST['quantity'] ?? '1') ?>" class="form-control" />
                    </div>
                    
                    <div class="form-group">
                        <label for="total_amount">Total Amount ($) *</label>
                        <input type="number" id="total_amount" name="total_amount" step="0.01" min="0.01" 
                               required aria-required="true" readonly class="form-control" />
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit-order">
                        <i class="fas fa-check-circle"></i> Submit Order
                    </button>
                    <a href="orders.php" class="btn-secondary">
                        <i class="fas fa-times-circle"></i> Cancel
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<!-- Footer -->
<?php include 'includes/footer.php'; ?>

<!-- JavaScript to handle dynamic form behavior -->
<script>
// Pass PHP data to JavaScript
const leadRefs = <?= json_encode($leadRefs) ?>;
const productRefs = <?= json_encode($productRefs) ?>;
const productsData = <?= json_encode($productsForJS) ?>;
document.addEventListener('DOMContentLoaded', () => {
    // Get form elements
    const leadSelect = document.getElementById('lead_id');
    const productSelect = document.getElementById('product_id');
    const quantityInput = document.getElementById('quantity');
    const totalAmountInput = document.getElementById('total_amount');
    const orderRefInput = document.getElementById('order_reference');
    
    // Update order reference based on selected lead and product
    function updateOrderReference() {
        const leadId = leadSelect.value;
        const productId = productSelect.value;
        
        if (leadId && productId && leadRefs[leadId] && productRefs[productId]) {
            const timestamp = Date.now().toString().slice(-5);
            const newRef = `${leadRefs[leadId].base_ref}-${productRefs[productId].code}-${timestamp}`;
            orderRefInput.value = newRef;
        } else {
            orderRefInput.value = '';
        }
    }
    
    // Calculate total amount based on product price and quantity
    function updateTotalAmount() {
        const productId = productSelect.value;
        const quantity = parseInt(quantityInput.value, 10);
        
        if (productsData[productId] && quantity && quantity > 0) {
            const price = productsData[productId].price;
            const total = price * quantity;
            totalAmountInput.value = total.toFixed(2);
        } else {
            totalAmountInput.value = '';
        }
    }
    
    // Add event listeners
    leadSelect.addEventListener('change', updateOrderReference);
    productSelect.addEventListener('change', () => {
        updateOrderReference();
        updateTotalAmount();
    });
    quantityInput.addEventListener('input', updateTotalAmount);
    
    // Initialize values
    updateOrderReference();
    updateTotalAmount();
});
</script>

</body>
</html>