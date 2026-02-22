<?php
// orders.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
$partner_id = $_SESSION['partner_id'];
$filterStatus = $_GET['status'] ?? '';
// Validate filterStatus against allowed statuses
$valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
if ($filterStatus !== '' && !in_array($filterStatus, $valid_statuses, true)) {
    $filterStatus = '';
}
// Pagination setup
$ordersPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $ordersPerPage;
// Count total orders for pagination
$countSql = "SELECT COUNT(*) FROM orders o 
             JOIN leads l ON o.lead_id = l.id 
             WHERE l.partner_id = ?";
$countParams = [$partner_id];
if (!empty($filterStatus)) {
    $countSql .= " AND o.status = ?";
    $countParams[] = $filterStatus;
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$totalOrders = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalOrders / $ordersPerPage);
// Fetch orders with pagination
$sql = "
    SELECT 
        o.id AS order_id,
        o.order_reference,
        o.status,
        o.estimated_delivery,
        o.order_date,
        l.id AS lead_id,
        l.customer_name,
        p.id AS product_id,
        p.name AS product_name,
        a.name AS agent_name,
        o.quantity,
        o.priority
    FROM orders o
    JOIN leads l ON o.lead_id = l.id
    JOIN products p ON o.product_id = p.id
    LEFT JOIN agents a ON p.agent_id = a.id
    WHERE l.partner_id = ?";
$params = [$partner_id];
if (!empty($filterStatus)) {
    $sql .= " AND o.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY o.order_date DESC LIMIT ? OFFSET ?";
$params[] = $ordersPerPage;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
// Status options
$statuses = $valid_statuses;
$productsStmt = $pdo->prepare("SELECT id, name FROM products ORDER BY name");
$productsStmt->execute();
$products = $productsStmt->fetchAll();
function formatStatusBadge($status)
{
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Orders - Partners Market</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/orders.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $currentPage = 'orders';

    // Include the header
    include 'includes/header.php';
    ?>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container">
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message" role="alert" aria-live="polite" id="successMessage">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" id="closeSuccessBtn" aria-label="Close success message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-message" role="alert" aria-live="assertive" id="errorMessage">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" id="closeErrorBtn" aria-label="Close error message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <h1><i class="fas fa-shopping-cart"></i> Manage Orders</h1>

        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Manage Orders</h1>

            <p>Track and manage all your orders in one place</p>

            <!-- Quick Stats Cards -->
            <div class="stats-cards">
                <?php
                // Calculate counts for each status
                $statusCounts = [
                    'Pending' => 0,
                    'Processing' => 0,
                    'Shipped' => 0,
                    'Delivered' => 0,
                    'Cancelled' => 0
                ];

                // Get counts from database
                $countSql = "SELECT o.status, COUNT(*) as count FROM orders o 
                 JOIN leads l ON o.lead_id = l.id 
                 WHERE l.partner_id = ? GROUP BY o.status";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute([$partner_id]);
                $counts = $countStmt->fetchAll();

                // Update counts array with actual values
                foreach ($counts as $count) {
                    if (isset($statusCounts[$count['status']])) {
                        $statusCounts[$count['status']] = (int)$count['count'];
                    }
                }
                ?>

                <div class="stats-card pending">
                    <div class="stats-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Pending</div>
                        <div class="stats-number"><?= $statusCounts['Pending'] ?></div>
                    </div>
                </div>

                <div class="stats-card processing">
                    <div class="stats-icon">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Processing</div>
                        <div class="stats-number"><?= $statusCounts['Processing'] ?></div>
                    </div>
                </div>

                <div class="stats-card shipped">
                    <div class="stats-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Shipped</div>
                        <div class="stats-number"><?= $statusCounts['Shipped'] ?></div>
                    </div>
                </div>

                <div class="stats-card delivered">
                    <div class="stats-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Delivered</div>
                        <div class="stats-number"><?= $statusCounts['Delivered'] ?></div>
                    </div>
                </div>

                <div class="stats-card cancelled">
                    <div class="stats-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Cancelled</div>
                        <div class="stats-number"><?= $statusCounts['Cancelled'] ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="orders-management">
            <!-- Filter and Search Controls -->
            <section class="filter-section">
                <div class="filters-header">
                    <h3>Filters</h3>
                    <button id="toggleFilters" class="btn btn-toggle">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>
                <form method="get" action="orders.php" class="orders-filter" id="filterForm">
                    <div class="form-group">
                        <label for="status">Filter by Status:</label>
                        <div class="select-wrapper">
                            <select id="status" name="status" onchange="this.form.submit()">
                                <option value="">All</option>
                                <?php foreach ($statuses as $statusOption): ?>
                                    <option value="<?= htmlspecialchars($statusOption) ?>" <?= ($filterStatus === $statusOption) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($statusOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="dynamicFilter">Search Orders:</label>
                        <input type="text" id="dynamicFilter" placeholder="Search Orders..." aria-label="Search Orders" />
                    </div>
                    <div class="form-group">
                        <label for="btn-submit-order">Submit Order Form:</label>
                        <a href="submit-order.php" class="btn-submit-order" role="button" aria-label="Submit New Order">
                            <i class="fas fa-plus-circle"></i> Submit New Order
                        </a>
                    </div>
                </form>
            </section>
        </div>

        <!-- Orders Table -->
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No orders found.</p>
            </div>
        <?php else: ?>
            <div class="table-sm">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order Ref</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Estimated Delivery</th>
                            <th>Order Date</th>
                            <th>Qty</th>
                            <th>Agent</th>
                            <th>Priority</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rowNumber = 1;
                        foreach ($orders as $order): ?>
                            <tr
                                data-order-reference="<?= htmlspecialchars($order['order_reference']) ?>"
                                data-status="<?= htmlspecialchars($order['status']) ?>"
                                data-estimated-delivery="<?= htmlspecialchars($order['estimated_delivery'] ?? '') ?>"
                                data-order-date="<?= htmlspecialchars($order['order_date']) ?>"
                                data-product-id="<?= (int)$order['product_id'] ?>"
                                data-order-id="<?= (int)$order['order_id'] ?>">
                                <td data-label="No."><?= $rowNumber ?></td>
                                <td data-label="Order Ref"><?= htmlspecialchars($order['order_reference']) ?></td>
                                <td data-label="Customer"><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td data-label="Product"><?= htmlspecialchars($order['product_name']) ?></td>
                                <td data-label="Status"><?= formatStatusBadge($order['status']) ?></td>
                                <td data-label="Estimated Delivery"><?= $order['estimated_delivery'] ? htmlspecialchars($order['estimated_delivery']) : 'N/A' ?></td>
                                <td data-label="Order Date"><?= htmlspecialchars($order['order_date']) ?></td>
                                <td data-label="Quantity"><?= htmlspecialchars($order['quantity']) ?></td>
                                <td data-label="Agent"><?= htmlspecialchars($order['agent_name'] ?? 'N/A') ?></td>
                                <td>
                                    <select class="priority-select" data-order-id="<?= (int)$order['order_id'] ?>">
                                        <option value="Low" <?= ($order['priority'] == 'Low') ? 'selected' : '' ?>>Low</option>
                                        <option value="Medium" <?= ($order['priority'] == 'Medium') ? 'selected' : '' ?>>Medium</option>
                                        <option value="High" <?= ($order['priority'] == 'High') ? 'selected' : '' ?>>High</option>
                                    </select>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <a href="#" class="btn-action btn-edit" data-order-id="<?= (int)$order['order_id'] ?>" title="Edit Order" aria-label="Edit Order">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="track-order.php?id=<?= urlencode($order['order_id']) ?>" class="btn-action btn-track" title="Track Order" aria-label="Track Order">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        <a href="#" class="btn-action btn-logs" data-order-id="<?= (int)$order['order_id'] ?>" title="View Logs" aria-label="View Logs">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php $rowNumber++;
                        endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination" role="navigation" aria-label="Pagination Navigation">
                <?php if ($page > 1): ?>
                    <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $page - 1 ?>" class="page-link">Prev</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $i ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $page + 1 ?>" class="page-link">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Logs Modal -->
        <div id="logsModal">
            <div>
                <h2>Order Logs</h2>
                <div id="logsContainer">Loading logs...</div>
                <button id="closeLogs">Close</button>
            </div>
        </div>

        <!-- Include your modal for editing orders -->
        <?php include 'modals/edit-order-modal.php'; ?>

    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Inline JavaScript for interactivity -->
    <script>
        // Filter toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleFilters');
            const filterCard = document.querySelector('.filter-card');

            if (toggleBtn && filterCard) {
                toggleBtn.addEventListener('click', function() {
                    filterCard.classList.toggle('collapsed');
                    toggleBtn.classList.toggle('collapsed');
                });
            }

            // Toggle advanced filters
            document.querySelectorAll('.advanced-filters-toggle').forEach(button => {
                button.addEventListener('click', function() {
                    const advancedFilters = this.closest('.advanced-filters');
                    advancedFilters.classList.toggle('expanded');
                });
            });

            // Clear filters
            document.querySelectorAll('.clear-filters').forEach(button => {
                button.addEventListener('click', function() {
                    // Reset form
                    const form = document.getElementById('filterForm');
                    if (form) {
                        form.reset();
                        form.submit();
                    }
                });
            });

            // Close buttons for messages
            document.addEventListener('click', e => {
                if (e.target.matches('#closeSuccessBtn')) {
                    document.getElementById('successMessage')?.remove();
                }
                if (e.target.matches('#closeErrorBtn')) {
                    document.getElementById('errorMessage')?.remove();
                }
            });

            // Modal and form fields
            const modal = document.getElementById('editOrderModal');
            const closeModalBtn = document.getElementById('closeEditModal');
            const cancelModalBtn = document.getElementById('cancelEditModal');
            const modalOrderId = document.getElementById('modalOrderId');
            const modalOrderReference = document.getElementById('modalOrderReference');
            const modalStatus = document.getElementById('modalStatus');
            const modalEstimatedDelivery = document.getElementById('modalEstimatedDelivery');
            const modalProductId = document.getElementById('modalProductId');
            const modalProductIdHidden = document.getElementById('modalProductIdHidden');
            const modalQuantity = document.getElementById('modalQuantity');

            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const row = btn.closest('tr');
                    // Data from row attributes
                    const orderId = row.getAttribute('data-order-id');
                    const orderReference = row.getAttribute('data-order-reference') || '';
                    const status = row.getAttribute('data-status') || '';
                    const estimatedDelivery = row.getAttribute('data-estimated-delivery') || '';
                    const productId = row.getAttribute('data-product-id') || '';
                    const quantityCell = row.querySelector('td[data-label="Quantity"]');
                    const quantity = quantityCell ? quantityCell.textContent.trim() : '1';

                    modalOrderId.value = orderId;
                    modalOrderReference.value = orderReference;
                    modalStatus.value = status;
                    modalEstimatedDelivery.value = estimatedDelivery;
                    modalProductId.value = productId;
                    modalProductIdHidden.value = productId;
                    modalQuantity.value = quantity;

                    modal.style.display = 'flex';
                    modal.setAttribute('aria-hidden', 'false');

                    // Focus on first input for accessibility
                    modalOrderReference.focus();

                    // Trap focus inside modal
                    trapFocus(modal);
                });
            });

            // Close modal handlers
            closeModalBtn.onclick = () => closeModal();
            cancelModalBtn.onclick = () => closeModal();

            window.onclick = event => {
                if (event.target === modal) {
                    closeModal();
                }
            };

            window.addEventListener('keydown', event => {
                if (event.key === 'Escape' && modal.style.display === 'flex') {
                    closeModal();
                }
            });

            function closeModal() {
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
                releaseFocusTrap();
            }

            // Focus trap implementation
            let focusableEls = [];
            let firstFocusableEl = null;
            let lastFocusableEl = null;

            function trapFocus(element) {
                focusableEls = element.querySelectorAll('a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])');
                if (focusableEls.length === 0) return;
                firstFocusableEl = focusableEls[0];
                lastFocusableEl = focusableEls[focusableEls.length - 1];
                element.addEventListener('keydown', handleFocusTrap);
            }

            function releaseFocusTrap() {
                modal.removeEventListener('keydown', handleFocusTrap);
            }

            function handleFocusTrap(e) {
                if (e.key !== 'Tab') return;
                if (e.shiftKey) { // shift + tab
                    if (document.activeElement === firstFocusableEl) {
                        e.preventDefault();
                        lastFocusableEl.focus();
                    }
                } else { // tab
                    if (document.activeElement === lastFocusableEl) {
                        e.preventDefault();
                        firstFocusableEl.focus();
                    }
                }
            }

            // Client-side dynamic filtering
            const searchInput = document.getElementById('dynamicFilter');
            const tableRows = document.querySelectorAll('table tbody tr');

            searchInput.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase();
                tableRows.forEach(row => {
                    const customer = row.querySelector('td[data-label="Customer"]').innerText.toLowerCase();
                    const product = row.querySelector('td[data-label="Product"]').innerText.toLowerCase();
                    const orderRef = row.querySelector('td[data-label="Order Ref"]').innerText.toLowerCase();
                    const agent = row.querySelector('td[data-label="Agent"]').innerText.toLowerCase();
                    const status = row.getAttribute('data-status').toLowerCase();
                    const estimatedDelivery = row.getAttribute('data-estimated-delivery')?.toLowerCase() ?? '';
                    const orderDate = row.getAttribute('data-order-date').toLowerCase();

                    if (
                        customer.includes(query) ||
                        product.includes(query) ||
                        orderRef.includes(query) ||
                        agent.includes(query) ||
                        status.includes(query) ||
                        estimatedDelivery.includes(query) ||
                        orderDate.includes(query)
                    ) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });

            // Priority update
            document.querySelectorAll('.priority-select').forEach(select => {
                select.addEventListener('change', () => {
                    const orderId = select.getAttribute('data-order-id');
                    const newPriority = select.value;

                    fetch('update_priority.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                order_id: orderId,
                                priority: newPriority
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                alert('Priority updated successfully.');
                                // update UI if needed
                            } else {
                                alert('Error: ' + data.message);
                                // revert selection if desired
                            }
                        })
                        .catch(err => {
                            console.error('Error:', err);
                            alert('An error occurred. Please try again.');
                        });
                });
            });

            // View logs
            document.querySelectorAll('.btn-logs').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    console.log('Logs button clicked');
                    e.preventDefault();
                    const orderId = this.getAttribute('data-order-id');
                    console.log('Order ID:', orderId);

                    fetch(`get-order-logs.php?order_id=${orderId}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                const container = document.getElementById('logsContainer');
                                container.innerHTML = '';

                                if (data.logs.length === 0) {
                                    container.innerHTML = '<p>No logs available for this order.</p>';
                                } else {
                                    data.logs.forEach(log => {
                                        const div = document.createElement('div');
                                        div.innerHTML = `<p><strong>${log.log_time}:</strong> ${log.log_message} (by ${log.user_name})</p>`;
                                        container.appendChild(div);
                                    });
                                }

                                document.getElementById('logsModal').style.display = 'flex';
                            } else {
                                alert('Failed to fetch logs: ' + data.message);
                            }
                        })
                        .catch(() => alert('Error fetching logs.'));
                });
            });

            document.getElementById('closeLogs').onclick = () => {
                document.getElementById('logsModal').style.display = 'none';
            };
        });
    </script>

</body>

</html>