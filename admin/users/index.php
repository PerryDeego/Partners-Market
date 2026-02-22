<?php
// Admin roles list
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

// Ensure only super admin can access
requirePermission('super admin');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set page variables
$pageTitle = 'Admin Roles Management';
$pageDescription = 'Manage all admin roles in the system';
$currentPage = 'roles';

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$role_id = $_GET['role_id'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(u.username LIKE ? OR u.email LIKE ? OR u.name LIKE ? OR r.name LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($role_id)) {
    $whereConditions[] = "ar.role_id = ?";
    $params[] = $role_id;
}

$whereClause = implode(" AND ", $whereConditions);

// Fetch total count and roles
try {
    $countSql = "
        SELECT COUNT(*) 
        FROM admin_roles ar
        JOIN admin_users u ON ar.admin_id = u.id
        JOIN roles r ON ar.role_id = r.id
        WHERE $whereClause
    ";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalRoles = (int)$stmt->fetchColumn();

    $sql = "
        SELECT ar.*, 
               u.username, u.name as user_name, u.email,
               r.name as role_name,
               a.name as assigned_by_name
        FROM admin_roles ar
        JOIN admin_users u ON ar.admin_id = u.id
        JOIN roles r ON ar.role_id = r.id
        LEFT JOIN admin_users a ON ar.assigned_by = a.id
        WHERE $whereClause
        ORDER BY ar.assigned_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $roles = $stmt->fetchAll();

    // Get all roles for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM roles 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $allRoles = $stmt->fetchAll();
    
    // Get role counts for filters
    $stmt = $pdo->prepare("
        SELECT r.id, r.name, COUNT(ar.id) as role_count
        FROM roles r
        LEFT JOIN admin_roles ar ON r.id = ar.role_id
        GROUP BY r.id, r.name
        ORDER BY r.name ASC
    ");
    $stmt->execute();
    $roleCounts = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Admin Roles Management</h1>
    <p>Manage all admin roles in the system</p>
</div>
<?php include '../includes/header.php'; ?>
<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <div class="filter-container">
        <form method="get" action="index.php" class="filter-form">
            <div class="filter-group">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search roles..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="filter-selects">
                    <select name="role_id" class="filter-select">
                        <option value="">All Roles</option>
                        <?php foreach ($allRoles as $role): ?>
                            <option value="<?= $role['id'] ?>" <?= $role_id == $role['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($role['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Role Summary -->
    <div class="status-summary">
        <div class="status-card <?= empty($role_id) ? 'active' : '' ?>">
            <a href="index.php">
                <span class="status-count"><?= number_format($totalRoles) ?></span>
                <span class="status-label">All Role Assignments</span>
            </a>
        </div>
        <?php foreach ($roleCounts as $role): ?>
            <div class="status-card <?= $role_id == $role['id'] ? 'active' : '' ?>">
                <a href="index.php?role_id=<?= $role['id'] ?>">
                    <span class="status-count"><?= number_format($role['role_count']) ?></span>
                    <span class="status-label"><?= htmlspecialchars($role['name']) ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Assign New Role
        </a>
        <button class="btn btn-secondary" onclick="exportRoles()">
            <i class="fas fa-download"></i> Export Roles
        </button>
    </div>
    
    <!-- Roles Table -->
    <?php if (empty($roles)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tag"></i>
            <h3>No role assignments found</h3>
            <p><?= empty($search) && empty($role_id) ? 'There are no role assignments in the system yet.' : 'No role assignments match your search criteria.' ?></p>
            <?php if (empty($search) && empty($role_id)): ?>
                <a href="add.php" class="btn btn-primary">Assign Your First Role</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Assigned By</th>
                        <th>Assigned Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $role): ?>
                        <tr>
                            <td><?= $role['id'] ?></td>
                            <td><?= htmlspecialchars($role['user_name']) ?></td>
                            <td><?= htmlspecialchars($role['email']) ?></td>
                            <td><?= htmlspecialchars($role['role_name']) ?></td>
                            <td><?= htmlspecialchars($role['assigned_by_name'] ?: 'System') ?></td>
                            <td><?= formatDate($role['assigned_at']) ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $role['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $role['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $role['id'] ?>, '<?= htmlspecialchars($role['role_name']) ?> for <?= htmlspecialchars($role['user_name']) ?>')">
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
            'role_id' => $role_id
        ];
        
        $queryString = http_build_query($queryParams);
        $urlPattern = "index.php?" . $queryString . "&page=%d";
        
        echo paginate($totalRoles, $perPage, $page, $urlPattern);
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
            <p>Are you sure you want to delete the role assignment "<span id="deleteRoleName"></span>"?</p>
            <p class="warning">This action cannot be undone and will remove the role from the user.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteRoleId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Assignment</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deleteRoleId').value = id;
        document.getElementById('deleteRoleName').textContent = name;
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
    
    // Export roles function
    function exportRoles() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        
        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>