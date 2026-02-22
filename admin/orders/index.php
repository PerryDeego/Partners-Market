<?php
// Orders list for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Redirect to login page with the current URL as a return parameter
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../login.php?redirect=$current_url");
    exit;
}

// Include database connection
include_once '../includes/db_connection.php';

// Set page variables
$pageTitle = 'Orders Management';
$pageDescription = 'Manage all orders in the system';
$currentPage = 'orders';

// Add page-specific CSS

$pageStyles = '<link rel="stylesheet" href="../assets/css/orders.css">';


// Generate base URL for assets
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' 
            || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname(dirname($_SERVER['SCRIPT_NAME'])); // Go up to admin directory
if (substr($scriptDir, -1) !== '/') {
    $scriptDir .= '/';
}
// $baseUrl = $protocol . $host . $scriptDir;

// Add page-specific CSS with correct path
//$pageStyles = '<link rel="stylesheet" href="' . $baseUrl . 'assets/css/orders.css">';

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
    error_log("Database error (admin info): " . $e->getMessage());
    die("System error. Please try again later.");
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$lead_id = $_GET['lead_id'] ?? '';
$product_id = $_GET['product_id'] ?? '';
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(o.order_reference LIKE ? OR l.customer_name LIKE ? OR l.customer_email LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($lead_id)) {
    $whereConditions[] = "o.lead_id = ?";
    $params[] = $lead_id;
}

if (!empty($product_id)) {
    $whereConditions[] = "o.product_id = ?";
    $params[] = $product_id;
}

if (!empty($status)) {
    $whereConditions[] = "o.status = ?";
    $params[] = $status;
}

if (!empty($priority)) {
    $whereConditions[] = "o.priority = ?";
    $params[] = $priority;
}

$whereClause = implode(" AND ", $whereConditions);

// Define order status options
$orderStatuses = [
    'Pending' => 'Pending',
    'Processing' => 'Processing',
    'Shipped' => 'Shipped',
    'Delivered' => 'Delivered',
    'Cancelled' => 'Cancelled'
];

// Define order priority options
$orderPriorities = [
    'Low' => 'Low',
    'Medium' => 'Medium',
    'High' => 'High'
];

// Get total orders count
try {
    $countSql = "SELECT COUNT(*) FROM orders o WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalOrders = (int)$stmt->fetchColumn();
    
    // Get orders for current page
    $sql = "
        SELECT o.*, 
               l.customer_name, l.customer_email, l.customer_phone,
               p.name as product_name,
               pt.name as partner_name
        FROM orders o
        LEFT JOIN leads l ON o.lead_id = l.id
        JOIN products p ON o.product_id = p.id
        LEFT JOIN partners pt ON l.partner_id = pt.id
        WHERE $whereClause
        ORDER BY o.order_date DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Get leads list for filter
    try {
        $stmt = $pdo->prepare("
            SELECT id, customer_name 
            FROM leads 
            ORDER BY customer_name ASC
        ");
        $stmt->execute();
        $leads = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Database error (leads): " . $e->getMessage());
        $leads = [];
    }
    
    // Get products list for filter
    try {
        $stmt = $pdo->prepare("
            SELECT id, name 
            FROM products 
            ORDER BY name ASC
        ");
        $stmt->execute();
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Database error (products): " . $e->getMessage());
        $products = [];
    }
    
    // Get status counts for filters
    $statusCounts = [];
    foreach ($orderStatuses as $statusKey => $statusLabel) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = ?");
            $stmt->execute([$statusKey]);
            $statusCounts[$statusKey] = (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Database error (status counts): " . $e->getMessage());
            $statusCounts[$statusKey] = 0;
        }
    }
    
    // Get priority counts for filters
    $priorityCounts = [];
    foreach ($orderPriorities as $priorityKey => $priorityLabel) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE priority = ?");
            $stmt->execute([$priorityKey]);
            $priorityCounts[$priorityKey] = (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Database error (priority counts): " . $e->getMessage());
            $priorityCounts[$priorityKey] = 0;
        }
    }
    
    // Get product counts for filters
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.name, COUNT(o.id) as order_count
            FROM products p
            LEFT JOIN orders o ON p.id = o.product_id
            GROUP BY p.id, p.name
            ORDER BY p.name ASC
        ");
        $stmt->execute();
        $productCounts = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Database error (product counts): " . $e->getMessage());
        $productCounts = [];
    }
    
} catch (PDOException $e) {
    error_log("Database error (main query): " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Orders Management</h1>
    <p>Manage all orders in the system</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <div class="filter-container">
        <form method="get" action="index.php" class="filter-form">
            <div class="filter-group">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search orders..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="filter-selects">
                    <select name="lead_id" class="filter-select">
                        <option value="">All Leads</option>
                        <?php foreach ($leads as $lead): ?>
                            <option value="<?= $lead['id'] ?>" <?= $lead_id == $lead['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lead['customer_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="product_id" class="filter-select">
                        <option value="">All Products</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= $product['id'] ?>" <?= $product_id == $product['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($product['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="status" class="filter-select">
                        <option value="">All Statuses</option>
                        <?php foreach ($orderStatuses as $statusKey => $statusLabel): ?>
                            <option value="<?= $statusKey ?>" <?= $status == $statusKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($statusLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="priority" class="filter-select">
                        <option value="">All Priorities</option>
                        <?php foreach ($orderPriorities as $priorityKey => $priorityLabel): ?>
                            <option value="<?= $priorityKey ?>" <?= $priority == $priorityKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($priorityLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Status Summary -->
    <div class="status-summary">
        <div class="status-card <?= empty($status) ? 'active' : '' ?>">
            <a href="index.php">
                <span class="status-count"><?= number_format($totalOrders) ?></span>
                <span class="status-label">All Orders</span>
            </a>
        </div>
        <?php foreach ($orderStatuses as $statusKey => $statusLabel): ?>
            <div class="status-card <?= $status == $statusKey ? 'active' : '' ?>">
                <a href="index.php?status=<?= $statusKey ?>">
                    <span class="status-count"><?= number_format($statusCounts[$statusKey]) ?></span>
                    <span class="status-label"><?= htmlspecialchars($statusLabel) ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Priority Summary -->
    <div class="status-summary">
        <div class="status-card <?= empty($priority) ? 'active' : '' ?>">
            <a href="index.php">
                <span class="status-count"><?= number_format($totalOrders) ?></span>
                <span class="status-label">All Priorities</span>
            </a>
        </div>
        <?php foreach ($orderPriorities as $priorityKey => $priorityLabel): ?>
            <div class="status-card <?= $priority == $priorityKey ? 'active' : '' ?>">
                <a href="index.php?priority=<?= $priorityKey ?>">
                    <span class="status-count"><?= number_format($priorityCounts[$priorityKey]) ?></span>
                    <span class="status-label"><?= htmlspecialchars($priorityLabel) ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Order
        </a>
        <button class="btn btn-secondary" onclick="exportOrders()">
            <i class="fas fa-download"></i> Export Orders
        </button>
    </div>
    
    <!-- Orders Table -->
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>No orders found</h3>
            <p><?= empty($search) && empty($lead_id) && empty($product_id) && empty($status) && empty($priority) ? 'There are no orders in the system yet.' : 'No orders match your search criteria.' ?></p>
            <?php if (empty($search) && empty($lead_id) && empty($product_id) && empty($status) && empty($priority)): ?>
                <a href="add.php" class="btn btn-primary">Add Your First Order</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order Reference</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Total Amount</th>
                        <th>Commission</th>
                        <th>Order Date</th>
                        <th>Delivery Date</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Partner</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= $order['id'] ?></td>
                            <td><?= htmlspecialchars($order['order_reference'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($order['customer_name'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($order['product_name']) ?></td>
                            <td><?= $order['quantity'] ?></td>
                            <td><?= formatCurrency($order['total_amount']) ?></td>
                            <td><?= formatCurrency($order['commission']) ?></td>
                            <td><?= formatDate($order['order_date']) ?></td>
                            <td><?= $order['estimated_delivery'] ? formatDate($order['estimated_delivery']) : 'N/A' ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>">
                                    <?= htmlspecialchars($order['status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="priority-badge priority-<?= strtolower($order['priority']) ?>">
                                    <?= htmlspecialchars($order['priority']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($order['partner_name'] ?: 'N/A') ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $order['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $order['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $order['id'] ?>, '<?= htmlspecialchars($order['order_reference'] ?: 'Order #' . $order['id']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php
        // Simple pagination function if paginate() doesn't exist
        if (!function_exists('paginate')) {
            function paginate($total, $perPage, $currentPage, $urlPattern) {
                $totalPages = ceil($total / $perPage);
                
                if ($totalPages <= 1) return '';
                
                $html = '<div class="pagination">';
                
                // Previous button
                if ($currentPage > 1) {
                    $prevPage = $currentPage - 1;
                    $html .= '<a href="' . sprintf($urlPattern, $prevPage) . '" class="page-link"><i class="fas fa-chevron-left"></i></a>';
                }
                
                // Page numbers
                for ($i = 1; $i <= $totalPages; $i++) {
                    if ($i == $currentPage) {
                        $html .= '<span class="page-link current">' . $i . '</span>';
                    } else {
                        $html .= '<a href="' . sprintf($urlPattern, $i) . '" class="page-link">' . $i . '</a>';
                    }
                }
                
                // Next button
                if ($currentPage < $totalPages) {
                    $nextPage = $currentPage + 1;
                    $html .= '<a href="' . sprintf($urlPattern, $nextPage) . '" class="page-link"><i class="fas fa-chevron-right"></i></a>';
                }
                
                $html .= '</div>';
                
                return $html;
            }
        }
        
        $queryParams = [
            'search' => $search,
            'lead_id' => $lead_id,
            'product_id' => $product_id,
            'status' => $status,
            'priority' => $priority
        ];
        
        $queryString = http_build_query($queryParams);
        $urlPattern = "index.php?" . $queryString . "&page=%d";
        
        echo paginate($totalOrders, $perPage, $page, $urlPattern);
        ?>
    <?php endif; ?>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the order "<span id="deleteOrderName"></span>"?</p>
            <p class="warning">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteOrderId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Order</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deleteOrderId').value = id;
        document.getElementById('deleteOrderName').textContent = name;
        document.getElementById('deleteModal').style.display = 'block';
    }
    
    // Close modal
    document.querySelectorAll('.close-modal').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('deleteModal').style.display = 'none';
        });
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
    
    // Export orders function
    function exportOrders() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        
        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>