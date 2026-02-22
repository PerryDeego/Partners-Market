<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}
include '../includes/db_connection.php';

// Get order ID
$orderId = $_GET['id'] ?? 0;

// Fetch order info
$stmt = $pdo->prepare("
    SELECT o.*, l.partner_id, l.customer_name, p.id AS product_id, p.name AS product_name, p.price AS product_price, a.name AS agent_name
    FROM orders o
    JOIN leads l ON o.lead_id = l.id
    JOIN products p ON o.product_id = p.id
    LEFT JOIN agents a ON p.agent_id = a.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found.');
}

// Fetch partners
$partnersStmt = $pdo->prepare("SELECT id, name FROM partners WHERE status='active' ORDER BY name");
$partnersStmt->execute();
$partners = $partnersStmt->fetchAll();

// Fetch leads for the partner
$leadsStmt = $pdo->prepare("SELECT id, customer_name FROM leads WHERE partner_id = ? ORDER BY customer_name");
$leadsStmt->execute([$order['partner_id']]);
$leads = $leadsStmt->fetchAll();

// Fetch products for the partner
$productsStmt = $pdo->prepare("SELECT p.id, p.name, p.price, a.name AS agent_name FROM products p LEFT JOIN agents a ON p.agent_id = a.id WHERE p.partner_id = ? ORDER BY p.name");
$productsStmt->execute([$order['partner_id']]);
$products = $productsStmt->fetchAll();

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $partner_id = trim($_POST['partner_id'] ?? '');
    $lead_id = trim($_POST['lead_id'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');
    $order_reference = trim($_POST['order_reference'] ?? '');
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);
    $total_amount = filter_var($_POST['total_amount'], FILTER_VALIDATE_FLOAT);
    $priority = trim($_POST['priority'] ?? 'Medium');
    $estimated_delivery = trim($_POST['estimated_delivery'] ?? '');

    // Validation (similar to add.php)
    if (empty($partner_id)) {
        $errors[] = 'Partner is required.';
    }
    if (empty($lead_id)) {
        $errors[] = 'Lead is required.';
    }
    if (empty($product_id)) {
        $errors[] = 'Product is required.';
    }
    if (empty($order_reference)) {
        $errors[] = 'Order reference is required.';
    }
    if (!$quantity || $quantity < 1) {
        $errors[] = 'Quantity must be at least 1.';
    }
    if (!isset($total_amount) || $total_amount <= 0) {
        $errors[] = 'Enter a valid total amount.';
    }
    $validPriorities = ['Low', 'Medium', 'High'];
    if (!in_array($priority, $validPriorities)) {
        $errors[] = 'Invalid priority.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                UPDATE orders SET
                    lead_id = ?, product_id = ?, order_reference = ?, quantity = ?, total_amount = ?, priority = ?, estimated_delivery = ?
                WHERE id = ?
            ");
            $stmt->execute([$lead_id, $product_id, $order_reference, $quantity, $total_amount, $priority, $estimated_delivery ?: null, $orderId]);

            $pdo->commit();
            $_SESSION['success_message'] = 'Order updated successfully.';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h2>Edit Order</h2>
    <p>Edit details for order reference: <?= htmlspecialchars($order['order_reference']) ?></p>
</div>

<div class="filter-section">
    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="filter-form" novalidate>
        <!-- Partner -->
        <div class="form-group">
            <label for="partner_id">Partner *</label>
            <select id="partner_id" name="partner_id" required class="form-control">
                <option value="">-- Select Partner --</option>
                <?php foreach ($partners as $partner): ?>
                    <option value="<?= $partner['id'] ?>" <?= (isset($_POST['partner_id']) ? $_POST['partner_id'] : $order['partner_id']) == $partner['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($partner['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Lead -->
        <div class="form-group">
            <label for="lead_id">Lead *</label>
            <select id="lead_id" name="lead_id" required class="form-control">
                <option value="">-- Select Lead --</option>
                <?php foreach ($leads as $lead): ?>
                    <option value="<?= $lead['id'] ?>" <?= (isset($_POST['lead_id']) ? $_POST['lead_id'] : $order['lead_id']) == $lead['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lead['customer_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Product -->
        <div class="form-group">
            <label for="product_id">Product *</label>
            <select id="product_id" name="product_id" required class="form-control">
                <option value="">-- Select Product --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>" data-price="<?= $product['price'] ?>" <?= (isset($_POST['product_id']) ? $_POST['product_id'] : $order['product_id']) == $product['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($product['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Order Reference -->
        <div class="form-group">
            <label for="order_reference">Order Reference *</label>
            <input type="text" id="order_reference" name="order_reference" required class="form-control" value="<?= htmlspecialchars($_POST['order_reference'] ?? $order['order_reference']) ?>">
        </div>
        <!-- Quantity & Total -->
        <div class="form-row">
            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" min="1" required class="form-control" value="<?= htmlspecialchars($_POST['quantity'] ?? $order['quantity']) ?>">
            </div>
            <div class="form-group">
                <label for="total_amount">Total Amount ($) *</label>
                <input type="number" id="total_amount" name="total_amount" step="0.01" min="0.01" required class="form-control" value="<?= htmlspecialchars($_POST['total_amount'] ?? $order['total_amount']) ?>">
            </div>
        </div>
        <!-- Priority & Estimated Delivery -->
        <div class="form-row">
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" class="form-control">
                    <option value="Low" <?= (isset($_POST['priority']) ? $_POST['priority'] : $order['priority']) == 'Low' ? 'selected' : '' ?>>Low</option>
                    <option value="Medium" <?= (isset($_POST['priority']) ? $_POST['priority'] : $order['priority']) == 'Medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="High" <?= (isset($_POST['priority']) ? $_POST['priority'] : $order['priority']) == 'High' ? 'selected' : '' ?>>High</option>
                </select>
            </div>
            <div class="form-group">
                <label for="estimated_delivery">Estimated Delivery</label>
                <input type="date" id="estimated_delivery" name="estimated_delivery" class="form-control" value="<?= htmlspecialchars($_POST['estimated_delivery'] ?? $order['estimated_delivery']) ?>">
            </div>
        </div>
        <!-- Buttons -->
        <div class="form-actions" style="margin-top: 1.5rem;">
            <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Save Changes</button>
            <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>

<script>
  // Dynamic dropdowns similar to add.php
  const leadsByPartner = <?= json_encode($leads) ?>;
  const productsByPartner = <?= json_encode($products) ?>;

  document.addEventListener('DOMContentLoaded', () => {
    const partnerSelect = document.getElementById('partner_id');
    const leadSelect = document.getElementById('lead_id');
    const productSelect = document.getElementById('product_id');
    const quantityInput = document.getElementById('quantity');
    const totalAmountInput = document.getElementById('total_amount');

    // Populate leads based on partner
    function updateLeads() {
      const partnerId = partnerSelect.value;
      leadSelect.innerHTML = '<option value="">-- Select Lead --</option>';
      if (partnerId && leadsByPartner) {
        leadsByPartner.forEach(lead => {
          if (lead.partner_id == partnerId) {
            const option = document.createElement('option');
            option.value = lead.id;
            option.textContent = lead.customer_name;
            leadSelect.appendChild(option);
          }
        });
      }
      // Reset products
      document.getElementById('product_id').innerHTML = '<option value="">-- Select Product --</option>';
      document.getElementById('total_amount').value = '';
    }

    // Populate products based on lead
    function updateProducts() {
      const partnerId = partnerSelect.value;
      const leadId = leadSelect.value;
      productSelect.innerHTML = '<option value="">-- Select Product --</option>';
      if (partnerId && leadId && productsByPartner) {
        productsByPartner.forEach(prod => {
          if (prod.partner_id == partnerId) {
            const option = document.createElement('option');
            option.value = prod.id;
            option.setAttribute('data-price', prod.price);
            option.textContent = prod.name;
            if (prod.id == <?= json_encode($order['product_id']) ?>) {
              option.selected = true;
            }
            productSelect.appendChild(option);
          }
        });
      }
      updateTotal();
    }

    // Calculate total
    function updateTotal() {
      const selectedOption = productSelect.options[productSelect.selectedIndex];
      const price = selectedOption ? selectedOption.getAttribute('data-price') : null;
      const quantity = parseInt(quantityInput.value, 10);
      if (price && quantity && quantity > 0) {
        totalAmountInput.value = (parseFloat(price) * quantity).toFixed(2);
      } else {
        totalAmountInput.value = '';
      }
    }

    partnerSelect.addEventListener('change', () => {
      updateLeads();
      updateProducts();
    });
    leadSelect.addEventListener('change', updateProducts);
    document.getElementById('product_id').addEventListener('change', updateTotal);
    document.getElementById('quantity').addEventListener('input', updateTotal);

    // Trigger initial population
    if (partnerSelect.value) {
      updateLeads();
      updateProducts();
    }
  });
</script>