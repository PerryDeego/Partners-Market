<?php
// commission-details.php
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

 $partner_id = $_SESSION['partner_id'];
 $errors = [];
 $success = false;

// Get commission ID
 $commission_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($commission_id <= 0) {
    $errors[] = 'Invalid commission ID.';
}

// Fetch commission details
try {
    $stmt = $pdo->prepare("
        SELECT c.*, o.order_reference, o.total_amount as order_amount, o.order_date,
               l.customer_name, l.customer_email, l.customer_phone,
               p.name as product_name, p.category_id,
               a.name as agent_name, a.email as agent_email, a.phone as agent_phone,
               cat.name as category_name
        FROM commissions c
        JOIN orders o ON c.order_id = o.id
        JOIN leads l ON o.lead_id = l.id
        LEFT JOIN products p ON o.product_id = p.id
        LEFT JOIN agents a ON c.agent_id = a.id
        LEFT JOIN categories cat ON p.category_id = cat.id
        WHERE c.id = ? AND c.partner_id = ?
    ");
    $stmt->execute([$commission_id, $partner_id]);
    $commission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$commission) {
        $errors[] = 'Commission not found or access denied.';
    }
    
    // Check if commission_logs table exists and fetch commission history/logs
    $commissionLogs = [];
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'commission_logs'");
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare("
                SELECT * FROM commission_logs
                WHERE commission_id = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$commission_id]);
            $commissionLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Table doesn't exist, we'll continue without logs
    }
    
    // Fetch related order details
    $stmt = $pdo->prepare("
        SELECT * FROM order_logs
        WHERE order_id = ?
        ORDER BY log_time DESC
        LIMIT 10
    ");
    $stmt->execute([$commission['order_id']]);
    $orderLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage(); // Fixed syntax error here
}

// Handle form submission for updating commission status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_status' && isset($_POST['status'])) {
        $newStatus = $_POST['status'];
        $notes = $_POST['notes'] ?? '';
        
        // Validate status
        $validStatuses = ['pending', 'paid', 'cancelled'];
        if (!in_array($newStatus, $validStatuses)) {
            $errors[] = 'Invalid status value.';
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Update commission status
                $stmt = $pdo->prepare("
                    UPDATE commissions 
                    SET status = ?, updated_at = NOW()
                    WHERE id = ? AND partner_id = ?
                ");
                $stmt->execute([$newStatus, $commission_id, $partner_id]);
                
                // Check if commission_logs table exists
                $tableExists = false;
                try {
                    $stmt = $pdo->prepare("SHOW TABLES LIKE 'commission_logs'");
                    $stmt->execute();
                    $tableExists = $stmt->rowCount() > 0;
                } catch (PDOException $e) {
                    // Table doesn't exist, we'll skip logging
                }
                
                // Add commission log if table exists
                if ($tableExists) {
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO commission_logs 
                            (commission_id, previous_status, new_status, notes, created_by, created_at)
                            VALUES (?, ?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([
                            $commission_id, 
                            $commission['status'], 
                            $newStatus, 
                            $notes,
                            $_SESSION['partner_id']
                        ]);
                    } catch (PDOException $e) {
                        // Log failed, but continue with the transaction
                        error_log("Failed to add commission log: " . $e->getMessage());
                    }
                }
                
                // If status is being changed to 'paid', add a log to the order as well
                if ($newStatus === 'paid' && $commission['status'] !== 'paid') {
                    $stmt = $pdo->prepare("
                        INSERT INTO order_logs 
                        (order_id, log_time, log_message, user_name)
                        VALUES (?, NOW(), ?, ?)
                    ");
                    $stmt->execute([
                        $commission['order_id'], 
                        "Commission of $" . number_format($commission['commission_amount'], 2) . " marked as paid",
                        'Partner'
                    ]);
                }
                
                // Commit transaction
                $pdo->commit();
                
                $_SESSION['success_message'] = 'Commission status updated successfully.';
                header("Location: commission-details.php?id=$commission_id");
                exit;
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = 'Database error: ' . $e->getMessage(); // Fixed syntax error here
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Commission Details - Partners Market</title>
    <meta name="description" content="View commission details in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/commission-details.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $pageTitle = 'Commission Details - Partners Market';
    $pageDescription = 'View commission details in Partners Market.';
    $currentPage = 'commissions';

    // Include the header
    include 'includes/header.php';
    ?>
    <main class="container">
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
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button class="close-btn" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <div class="page-header">
            <div class="header-details">
                <h1><i class="fas fa-hand-holding-usd"></i> Commission Details</h1>
                <p>View detailed information about this commission</p>
            </div>
            <div class="header-actions">
                <a href="commissions.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Commissions
                </a>
            </div>
        </div>
        
        <?php if (isset($commission)): ?>
            <!-- Commission Summary Card -->
            <section class="commission-summary-card">
                <div class="card-header">
                    <h2><i class="fas fa-receipt"></i> Commission #<?= $commission['id'] ?></h2>
                    <div class="status-badge status-<?= $commission['status'] ?>">
                        <?= ucfirst($commission['status']) ?>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div class="summary-label">Order Reference</div>
                            <div class="summary-value"><?= htmlspecialchars($commission['order_reference']) ?></div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Order Amount</div>
                            <div class="summary-value">$<?= number_format($commission['order_amount'], 2) ?></div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Commission Rate</div>
                            <div class="summary-value"><?= number_format($commission['commission_rate'] * 100, 2) ?>%</div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Commission Amount</div>
                            <div class="summary-value highlight">$<?= number_format($commission['commission_amount'], 2) ?></div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Created Date</div>
                            <div class="summary-value"><?= date('M d, Y', strtotime($commission['created_at'])) ?></div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Last Updated</div>
                            <div class="summary-value"><?= date('M d, Y', strtotime($commission['updated_at'])) ?></div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Commission Status Update Form -->
            <section class="status-update-section">
                <h2><i class="fas fa-edit"></i> Update Commission Status</h2>
                <form method="post" action="commission-details.php?id=<?= $commission_id ?>" class="status-update-form">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <div class="select-wrapper">
                            <select id="status" name="status" required>
                                <option value="pending" <?= ($commission['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="paid" <?= ($commission['status'] === 'paid') ? 'selected' : '' ?>>Paid</option>
                                <option value="cancelled" <?= ($commission['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Add any notes about this status change..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Status
                        </button>
                        <a href="commissions.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </section>
            
            <!-- Related Information Tabs -->
            <section class="info-tabs-section">
                <div class="tabs-header">
                    <button class="tab-btn active" data-tab="customer">Customer Information</button>
                    <button class="tab-btn" data-tab="product">Product Information</button>
                    <button class="tab-btn" data-tab="agent">Agent Information</button>
                    <button class="tab-btn" data-tab="history">Commission History</button>
                    <button class="tab-btn" data-tab="order">Order History</button>
                </div>
                
                <div class="tabs-content">
                    <!-- Customer Information Tab -->
                    <div class="tab-pane active" id="customer-tab">
                        <div class="info-card">
                            <h3><i class="fas fa-user"></i> Customer Details</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Name</div>
                                    <div class="info-value"><?= htmlspecialchars($commission['customer_name']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Email</div>
                                    <div class="info-value"><?= htmlspecialchars($commission['customer_email']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Phone</div>
                                    <div class="info-value"><?= htmlspecialchars($commission['customer_phone']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Information Tab -->
                    <div class="tab-pane" id="product-tab">
                        <div class="info-card">
                            <h3><i class="fas fa-box"></i> Product Details</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Product Name</div>
                                    <div class="info-value"><?= htmlspecialchars($commission['product_name']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Category</div>
                                    <div class="info-value"><?= htmlspecialchars($commission['category_name']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Order Date</div>
                                    <div class="info-value"><?= date('M d, Y', strtotime($commission['order_date'])) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Agent Information Tab -->
                    <div class="tab-pane" id="agent-tab">
                        <div class="info-card">
                            <h3><i class="fas fa-user-tie"></i> Agent Details</h3>
                            <?php if ($commission['agent_name']): ?>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <div class="info-label">Agent Name</div>
                                        <div class="info-value"><?= htmlspecialchars($commission['agent_name']) ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Email</div>
                                        <div class="info-value"><?= htmlspecialchars($commission['agent_email']) ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Phone</div>
                                        <div class="info-value"><?= htmlspecialchars($commission['agent_phone']) ?></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="empty-message">No agent information available for this commission.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Commission History Tab -->
                    <div class="tab-pane" id="history-tab">
                        <div class="info-card">
                            <h3><i class="fas fa-history"></i> Commission History</h3>
                            <?php if (!empty($commissionLogs)): ?>
                                <div class="history-timeline">
                                    <?php foreach ($commissionLogs as $log): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-date"><?= date('M d, Y H:i', strtotime($log['created_at'])) ?></div>
                                            <div class="timeline-content">
                                                <div class="timeline-status">
                                                    Status changed from <span class="status-badge status-<?= $log['previous_status'] ?>"><?= ucfirst($log['previous_status']) ?></span>
                                                    to <span class="status-badge status-<?= $log['new_status'] ?>"><?= ucfirst($log['new_status']) ?></span>
                                                </div>
                                                <?php if (!empty($log['notes'])): ?>
                                                    <div class="timeline-notes"><?= htmlspecialchars($log['notes']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="empty-message">No history available for this commission.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Order History Tab -->
                    <div class="tab-pane" id="order-tab">
                        <div class="info-card">
                            <h3><i class="fas fa-clipboard-list"></i> Order History</h3>
                            <?php if (!empty($orderLogs)): ?>
                                <div class="history-timeline">
                                    <?php foreach ($orderLogs as $log): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-date"><?= date('M d, Y H:i', strtotime($log['log_time'])) ?></div>
                                            <div class="timeline-content">
                                                <div class="timeline-message"><?= htmlspecialchars($log['log_message']) ?></div>
                                                <div class="timeline-user">By: <?= htmlspecialchars($log['user_name']) ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="empty-message">No order history available.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Include the footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab functionality
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Remove active class from all buttons and panes
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));
                    
                    // Add active class to clicked button and corresponding pane
                    this.classList.add('active');
                    document.getElementById(tabId + '-tab').classList.add('active');
                });
            });
        });
    </script>

</body>

</html>