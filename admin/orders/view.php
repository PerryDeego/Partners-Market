<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}
include '../includes/db_connection.php';

// Include functions
include '../includes/functions.php';

// Set page variables
 $pageTitle = 'Order Details';
 $pageDescription = 'View and manage order details';
 $currentPage = 'orders';

// Add page-specific CSS
 $pageStyles = '<link rel="stylesheet" href="../assets/css/order-details.css">';

// Get order ID from URL
$orderId = $_GET['id'] ?? 0;

// Fetch order details with related info
$stmt = $pdo->prepare("
    SELECT o.*, l.customer_name, p.name AS product_name, a.name AS agent_name, pa.name AS partner_name
    FROM orders o
    JOIN leads l ON o.lead_id = l.id
    JOIN products p ON o.product_id = p.id
    LEFT JOIN agents a ON p.agent_id = a.id
    LEFT JOIN partners pa ON l.partner_id = pa.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found.');
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h2>Order Details</h2>
    <p>View detailed information for order reference: <?= htmlspecialchars($order['order_reference']) ?></p>
</div>

<div class="filter-section">
    <table class="data-table">
        <thead>
            <tr>
                <th>Field</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Order Reference</td>
                <td><?= htmlspecialchars($order['order_reference']) ?></td>
            </tr>
            <tr>
                <td>Status</td>
                <td><?= htmlspecialchars($order['status']) ?></td>
            </tr>
            <tr>
                <td>Customer</td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
            </tr>
            <tr>
                <td>Partner</td>
                <td><?= htmlspecialchars($order['partner_name']) ?></td>
            </tr>
            <tr>
                <td>Product</td>
                <td><?= htmlspecialchars($order['product_name']) ?></td>
            </tr>
            <tr>
                <td>Agent</td>
                <td><?= htmlspecialchars($order['agent_name'] ?? 'N/A') ?></td>
            </tr>
            <tr>
                <td>Quantity</td>
                <td><?= htmlspecialchars($order['quantity']) ?></td>
            </tr>
            <tr>
                <td>Total Amount</td>
                <td>$<?= number_format($order['total_amount'], 2) ?></td>
            </tr>
            <tr>
                <td>Order Date</td>
                <td><?= htmlspecialchars($order['order_date']) ?></td>
            </tr>
            <tr>
                <td>Priority</td>
                <td><?= htmlspecialchars($order['priority']) ?></td>
            </tr>
            <tr>
                <td>Estimated Delivery</td>
                <td><?= htmlspecialchars($order['estimated_delivery'] ?? 'N/A') ?></td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top: 1.5rem;">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>