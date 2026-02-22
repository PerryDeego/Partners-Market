<?php
// Partners list for admin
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

// Set page variables
$pageTitle = 'Partners Management';
$pageDescription = 'Manage all partners in the system';
$currentPage = 'partners';

// Generate base URL for assets
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' 
            || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname(dirname($_SERVER['SCRIPT_NAME'])); // Go up to admin directory
if (substr($scriptDir, -1) !== '/') {
    $scriptDir .= '/';
}
$baseUrl = $protocol . $host . $scriptDir;

// Add page-specific CSS with correct path
$pageStyles = '<link rel="stylesheet" href="' . $baseUrl . 'assets/css/partners.css">';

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
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($status)) {
    $whereConditions[] = "p.status = ?";
    $params[] = $status;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total partners count
try {
    $countSql = "SELECT COUNT(*) FROM partners p WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalPartners = (int)$stmt->fetchColumn();

    // Get partners for current page
    $sql = "
        SELECT p.*, 
               (SELECT COUNT(*) FROM agents WHERE partner_id = p.id) as agents_count,
               (SELECT COUNT(*) FROM leads WHERE partner_id = p.id) as leads_count,
               (SELECT COUNT(*) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = p.id) as orders_count
        FROM partners p
        WHERE $whereClause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $partners = $stmt->fetchAll();

    // Get status counts for filters
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM partners 
        GROUP BY status
    ");
    $stmt->execute();
    $statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Partners Management</h1>
    <p>Manage all partners in the system</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <?php include '../includes/filter-search.php'; ?>

    <!-- Status Summary -->
    <div class="status-summary">
        <div class="status-card <?= empty($status) ? 'active' : '' ?>">
            <a href="index.php">
                <span class="status-count"><?= number_format(array_sum($statusCounts)) ?></span>
                <span class="status-label">All Partners</span>
            </a>
        </div>
        <div class="status-card <?= $status === 'active' ? 'active' : '' ?>">
            <a href="index.php?status=active">
                <span class="status-count"><?= number_format($statusCounts['active'] ?? 0) ?></span>
                <span class="status-label">Active</span>
            </a>
        </div>
        <div class="status-card <?= $status === 'inactive' ? 'active' : '' ?>">
            <a href="index.php?status=inactive">
                <span class="status-count"><?= number_format($statusCounts['inactive'] ?? 0) ?></span>
                <span class="status-label">Inactive</span>
            </a>
        </div>
        <div class="status-card <?= $status === 'pending' ? 'active' : '' ?>">
            <a href="index.php?status=pending">
                <span class="status-count"><?= number_format($statusCounts['pending'] ?? 0) ?></span>
                <span class="status-label">Pending</span>
            </a>
        </div>
    </div>

    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Partner
        </a>
        <button class="btn btn-secondary" onclick="exportPartners()">
            <i class="fas fa-download"></i> Export Partners
        </button>
    </div>

    <!-- Partners Table -->
    <?php if (empty($partners)): ?>
        <div class="empty-state">
            <i class="fas fa-building"></i>
            <h3>No partners found</h3>
            <p><?= empty($search) && empty($status) ? 'There are no partners in the system yet.' : 'No partners match your search criteria.' ?></p>
            <?php if (empty($search) && empty($status)): ?>
                <a href="add.php" class="btn btn-primary">Add Your First Partner</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Agents</th>
                        <th>Leads</th>
                        <th>Orders</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($partners as $partner): ?>
                        <tr>
                            <td><?= $partner['id'] ?></td>
                            <td><?= htmlspecialchars($partner['name']) ?></td>
                            <td><?= htmlspecialchars($partner['email']) ?></td>
                            <td><?= htmlspecialchars($partner['phone'] ?: 'N/A') ?></td>
                            <td>
                                <span class="status-badge status-<?= $partner['status'] ?>">
                                    <?= ucfirst($partner['status']) ?>
                                </span>
                            </td>
                            <td><?= number_format($partner['agents_count']) ?></td>
                            <td><?= number_format($partner['leads_count']) ?></td>
                            <td><?= number_format($partner['orders_count']) ?></td>
                            <td><?= formatDate($partner['created_at']) ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $partner['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $partner['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $partner['id'] ?>, '<?= htmlspecialchars($partner['name']) ?>')">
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
            function paginate($total, $perPage, $currentPage, $urlPattern)
            {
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

        echo paginate($totalPartners, $perPage, $page, "index.php?search=" . urlencode($search) . "&status=" . urlencode($status) . "&page=%d");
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
            <p>Are you sure you want to delete the partner "<span id="deletePartnerName"></span>"?</p>
            <p class="warning">This action cannot be undone and will also delete all associated agents, leads, and orders.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deletePartnerId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Partner</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deletePartnerId').value = id;
        document.getElementById('deletePartnerName').textContent = name;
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

    // Export partners function
    function exportPartners() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        
        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>