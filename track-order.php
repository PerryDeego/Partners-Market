<?php
// track-order.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Get partner ID from session and order ID from query parameter
$partner_id = $_SESSION['partner_id'];
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);


// Redirect if order ID is not valid
if (!$order_id) {
    header("Location: orders.php");
    exit;
}

// Function to format status badge
function formatStatusBadge($status) {
    $colors = [
        'Pending' => 'badge-pending',
        'Processing' => 'badge-processing',
        'Shipped' => 'badge-shipped',
        'Delivered' => 'badge-delivered',
        'Cancelled' => 'badge-cancelled',
    ];
    $class = $colors[$status] ?? 'badge-default';
    return "<span class=\"$class\">" . htmlspecialchars($status) . "</span>";
}

try {
    // Fetch order and verify partner's ownership
    $stmt = $pdo->prepare("
        SELECT o.*, l.customer_name, l.customer_email, l.customer_phone, p.name as product_name
        FROM orders o
        LEFT JOIN leads l ON o.lead_id = l.id
        LEFT JOIN products p ON o.product_id = p.id
        WHERE o.id = ? AND l.partner_id = ?
    ");
    $stmt->execute([$order_id, $partner_id]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found or access denied.");
    }

    // Fetch status history for this order - removed 'notes' column
    $stmt_history = $pdo->prepare("
        SELECT status, changed_at
        FROM order_status_history
        WHERE order_id = ?
        ORDER BY changed_at ASC
    ");
    $stmt_history->execute([$order['id']]);
    $history = $stmt_history->fetchAll(PDO::FETCH_ASSOC);

    // Fetch order logs for this order
    $stmt_logs = $pdo->prepare("
        SELECT log_time, log_message, user_name
        FROM order_logs
        WHERE order_id = ?
        ORDER BY log_time DESC
    ");
    $stmt_logs->execute([$order['id']]);
    $logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);

    $statuses = ['Pending', 'Processing', 'Shipped', 'Delivered'];
    $currentStatus = $order['status'];
    $currentIndex = array_search($currentStatus, $statuses);
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Track Order - Partners Market</title>
    <meta name="description" content="Track the status of your order in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/orders.css" />
    <link rel="stylesheet" href="./assets/css/track-order.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <?php
    $pageTitle = 'Track Order - Partners Market';
    $pageDescription = 'Track the status of your order in Partners Market.';
    $currentPage = 'track-order';

    // Include header
    include 'includes/header.php';
    ?>

    <!-- Main Content -->
    <main class="container" role="main">
        <div class="page-header">
            <h1><h1><i class="fas fa-shopping-cart"></i> Order Details</h1>
            <p>Tracking information for order reference: <strong><?= htmlspecialchars($order['order_reference']) ?></strong></p>
        </div>

        <div class="status-tracker">
            <?php foreach ($statuses as $index => $status): ?>
                <div class="step <?php
                                  if ($index < $currentIndex) echo 'completed';
                                  if ($index === $currentIndex) echo 'active';
                                  ?>" data-step="<?= htmlspecialchars($status) ?>">
                    <div class="circle"></div>
                    <div class="label"><?= htmlspecialchars($status) ?></div>
                </div>
            <?php endforeach; ?>
        </div>


        <div class="order-summary">
            <div class="order-info">
                <div class="order-reference">
                    <h2><?= htmlspecialchars($order['order_reference']) ?></h2>
                    <div class="status-badge"><?= formatStatusBadge($order['status']) ?></div>
                </div>
                <div class="product-info">
                    <h3><?= htmlspecialchars($order['product_name'] ?? 'Product') ?></h3>
                    <p>Quantity: <?= htmlspecialchars($order['quantity']) ?></p>
                    <p class="price">$<?= number_format($order['total_amount'], 2) ?></p>
                </div>
            </div>
            <div class="order-date">
                <p><i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($order['order_date'])) ?></p>
            </div>
        </div>
        <div class="details-section">
            <div class="card customer-details">
                <h2><i class="fas fa-user"></i> Customer Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?= htmlspecialchars($order['customer_email'] ?? 'N/A') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?></span>
                    </div>
                </div>
            </div>

            <div class="card order-actions">
                <h2><i class="fas fa-tasks"></i> Order Actions</h2>
                <div class="action-buttons">
                    <button id="viewHistoryBtn" class="btn-primary">
                        <i class="fas fa-history"></i> View Status History
                    </button>
                    <button id="viewLogsBtn" class="btn-secondary">
                        <i class="fas fa-clipboard-list"></i> View Order Logs
                    </button>
                    <a href="orders.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                </div>
            </div>
        </div>

        <!-- Modal for Order Status History -->
       <?php include 'modals/order-history-modal.php'; ?>

        <!-- Modal for Order Logs -->
        <?php include 'modals/order-log-modal.php'; ?>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    
    <!-- Modal control script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Status History Modal
            const historyModal = document.getElementById('statusHistoryModal');
            const historyBtn = document.getElementById('viewHistoryBtn');
            const closeHistoryModal = document.getElementById('closeHistoryModal');
            
            // Order Logs Modal
            const logsModal = document.getElementById('orderLogsModal');
            const logsBtn = document.getElementById('viewLogsBtn');
            const closeLogsModal = document.getElementById('closeLogsModal');
            
            // Status History Modal Controls
            if (historyBtn) {
                historyBtn.onclick = function() {
                    historyModal.setAttribute('aria-hidden', 'false');
                };
            }
            
            if (closeHistoryModal) {
                closeHistoryModal.onclick = function() {
                    historyModal.setAttribute('aria-hidden', 'true');
                };
            }
            
            // Order Logs Modal Controls
            if (logsBtn) {
                logsBtn.onclick = function() {
                    logsModal.setAttribute('aria-hidden', 'false');
                };
            }
            
            if (closeLogsModal) {
                closeLogsModal.onclick = function() {
                    logsModal.setAttribute('aria-hidden', 'true');
                };
            }
            
            // Close modals when clicking outside
            window.onclick = function(event) {
                if (event.target === historyModal) {
                    historyModal.setAttribute('aria-hidden', 'true');
                }
                if (event.target === logsModal) {
                    logsModal.setAttribute('aria-hidden', 'true');
                }
            };
        });
    </script>
    
</body>
</html>