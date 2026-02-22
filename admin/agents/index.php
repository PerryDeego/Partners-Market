<?php
// Agents list for admin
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
$pageTitle = 'Agents Management';
$pageDescription = 'Manage all agents in the system';
$currentPage = 'agents';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/agents.css">';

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
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ? OR a.whatsapp_number LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($partner_id)) {
    $whereConditions[] = "a.partner_id = ?";
    $params[] = $partner_id;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total agents count
try {
    $countSql = "SELECT COUNT(*) FROM agents a WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalAgents = (int)$stmt->fetchColumn();

    // Get agents for current page
    $sql = "
        SELECT a.*, p.name as partner_name
        FROM agents a
        JOIN partners p ON a.partner_id = p.id
        WHERE $whereClause
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $agents = $stmt->fetchAll();

    // Get partners list for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM partners 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $partners = $stmt->fetchAll();

    // Get partner counts for filters
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, COUNT(a.id) as agent_count
        FROM partners p
        LEFT JOIN agents a ON p.id = a.partner_id
        GROUP BY p.id, p.name
        ORDER BY p.name ASC
    ");
    $stmt->execute();
    $partnerCounts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Agents Management</h1>
    <p>Manage all agents in the system</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <?php include '../includes/filter-search.php'; ?>

    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Agent
        </a>
        <button class="btn btn-secondary" onclick="exportAgents()">
            <i class="fas fa-download"></i> Export Agents
        </button>
    </div>

    <!-- Agents Table -->
    <?php if (empty($agents)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tie"></i>
            <h3>No agents found</h3>
            <p><?= empty($search) && empty($partner_id) ? 'There are no agents in the system yet.' : 'No agents match your search criteria.' ?></p>
            <?php if (empty($search) && empty($partner_id)): ?>
                <a href="add.php" class="btn btn-primary">Add Your First Agent</a>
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
                        <th>WhatsApp</th>
                        <th>Messaging Tool</th>
                        <th>Partner</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agents as $agent): ?>
                        <tr>
                            <td><?= $agent['id'] ?></td>
                            <td><?= htmlspecialchars($agent['name']) ?></td>
                            <td><?= htmlspecialchars($agent['email'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($agent['phone'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($agent['whatsapp_number'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($agent['messaging_tool'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($agent['partner_name']) ?></td>
                            <td><?= formatDate($agent['created_at']) ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $agent['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                  <a href="edit.php?id=<?= $agent['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $agent['id'] ?>, '<?= htmlspecialchars($agent['name']) ?>')">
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

        echo paginate($totalAgents, $perPage, $page, "index.php?search=" . urlencode($search) . "&partner_id=" . urlencode($partner_id) . "&page=%d");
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
            <p>Are you sure you want to delete the agent "<span id="deleteAgentName"></span>"?</p>
            <p class="warning">This action cannot be undone and will also delete all associated leads and activities.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteAgentId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Agent</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deleteAgentId').value = id;
        document.getElementById('deleteAgentName').textContent = name;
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

    // Export agents function
    function exportAgents() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');

        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>