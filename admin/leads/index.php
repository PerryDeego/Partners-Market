<?php
// Leads list for admin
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
$pageTitle = 'Leads Management';
$pageDescription = 'Manage all leads in the system';
$currentPage = 'leads';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/leads.css">';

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

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$partner_id = $_GET['partner_id'] ?? '';
$product_id = $_GET['product_id'] ?? '';
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(l.customer_name LIKE ? OR l.customer_email LIKE ? OR l.customer_phone LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($partner_id)) {
    $whereConditions[] = "l.partner_id = ?";
    $params[] = $partner_id;
}

if (!empty($product_id)) {
    $whereConditions[] = "l.product_id = ?";
    $params[] = $product_id;
}

if (!empty($status)) {
    $whereConditions[] = "l.status = ?";
    $params[] = $status;
}

$whereClause = implode(" AND ", $whereConditions);

// Define lead status options
$leadStatuses = [
    'New' => 'New',
    'Open' => 'Open',
    'In Progress' => 'In Progress',
    'Open deal' => 'Open deal',
    'Unqualified' => 'Unqualified',
    'Attempted to contact' => 'Attempted to contact',
    'Connected' => 'Connected',
    'Bad timing' => 'Bad timing'
];

// Get total leads count
try {
    $countSql = "SELECT COUNT(*) FROM leads l WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalLeads = (int)$stmt->fetchColumn();
    
    // Get leads for current page
    $sql = "
        SELECT l.*, p.name as partner_name, pr.name as product_name
        FROM leads l
        JOIN partners p ON l.partner_id = p.id
        LEFT JOIN products pr ON l.product_id = pr.id
        WHERE $whereClause
        ORDER BY l.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $leads = $stmt->fetchAll();
    
    // Get partners list for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM partners 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $partners = $stmt->fetchAll();
    
    // Get products list for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM products 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // Get lead status counts for filters
    $statusCounts = [];
    foreach ($leadStatuses as $statusKey => $statusLabel) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE status = ?");
        $stmt->execute([$statusKey]);
        $statusCounts[$statusKey] = (int)$stmt->fetchColumn();
    }
    
    // Get partner counts for filters
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, COUNT(l.id) as lead_count
        FROM partners p
        LEFT JOIN leads l ON p.id = l.partner_id
        GROUP BY p.id, p.name
        ORDER BY p.name ASC
    ");
    $stmt->execute();
    $partnerCounts = $stmt->fetchAll();
    
    // Get product counts for filters
    $stmt = $pdo->prepare("
        SELECT pr.id, pr.name, COUNT(l.id) as lead_count
        FROM products pr
        LEFT JOIN leads l ON pr.id = l.product_id
        GROUP BY pr.id, pr.name
        ORDER BY pr.name ASC
    ");
    $stmt->execute();
    $productCounts = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Leads Management</h1>
    <p>Manage all leads in the system</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <div class="filter-container">
        <div class="filters-header">
            <h3>Filters</h3>
            <button id="toggleFilters" class="btn btn-toggle">
                <i class="fas fa-chevron-up"></i>
            </button>
        </div>
        <form method="get" action="index.php" class="filter-form">
            <div class="filter-group">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search leads..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="filter-selects">
                    <select name="partner_id" class="filter-select">
                        <option value="">All Partners</option>
                        <?php foreach ($partners as $partner): ?>
                            <option value="<?= $partner['id'] ?>" <?= $partner_id == $partner['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($partner['name']) ?>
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
                        <?php foreach ($leadStatuses as $statusKey => $statusLabel): ?>
                            <option value="<?= $statusKey ?>" <?= $status == $statusKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($statusLabel) ?>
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
                <span class="status-count"><?= number_format($totalLeads) ?></span>
                <span class="status-label">All Leads</span>
            </a>
        </div>
        <?php foreach ($leadStatuses as $statusKey => $statusLabel): ?>
            <div class="status-card <?= $status == $statusKey ? 'active' : '' ?>">
                <a href="index.php?status=<?= $statusKey ?>">
                    <span class="status-count"><?= number_format($statusCounts[$statusKey]) ?></span>
                    <span class="status-label"><?= htmlspecialchars($statusLabel) ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Lead
        </a>
        <button class="btn btn-secondary" onclick="exportLeads()">
            <i class="fas fa-download"></i> Export Leads
        </button>
    </div>
    
    <!-- Leads Table -->
    <?php if (empty($leads)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tie"></i>
            <h3>No leads found</h3>
            <p><?= empty($search) && empty($partner_id) && empty($product_id) && empty($status) ? 'There are no leads in the system yet.' : 'No leads match your search criteria.' ?></p>
            <?php if (empty($search) && empty($partner_id) && empty($product_id) && empty($status)): ?>
                <a href="add.php" class="btn btn-primary">Add Your First Lead</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Partner</th>
                        <th>Product</th>
                        <th>Created</th>
                        <th>Last Interaction</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leads as $lead): ?>
                        <tr>
                            <td><?= $lead['id'] ?></td>
                            <td><?= htmlspecialchars($lead['customer_name']) ?></td>
                            <td><?= htmlspecialchars($lead['customer_email'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($lead['customer_phone'] ?: 'N/A') ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $lead['status'])) ?>">
                                    <?= htmlspecialchars($lead['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($lead['partner_name']) ?></td>
                            <td><?= htmlspecialchars($lead['product_name'] ?: 'N/A') ?></td>
                            <td><?= formatDate($lead['created_at']) ?></td>
                            <td><?= $lead['last_interaction_at'] ? formatDate($lead['last_interaction_at']) : 'N/A' ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $lead['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $lead['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $lead['id'] ?>, '<?= htmlspecialchars($lead['customer_name']) ?>')">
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
            'partner_id' => $partner_id,
            'product_id' => $product_id,
            'status' => $status
        ];
        
        $queryString = http_build_query($queryParams);
        $urlPattern = "index.php?" . $queryString . "&page=%d";
        
        echo paginate($totalLeads, $perPage, $page, $urlPattern);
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
            <p>Are you sure you want to delete the lead for "<span id="deleteLeadName"></span>"?</p>
            <p class="warning">This action cannot be undone and will also delete all associated activities.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteLeadId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Lead</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deleteLeadId').value = id;
        document.getElementById('deleteLeadName').textContent = name;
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
    
    // Export leads function
    function exportLeads() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        
        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>