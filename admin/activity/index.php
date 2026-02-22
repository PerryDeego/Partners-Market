<?php
// Activity log
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

// Set page variables
$pageTitle = 'Activity Log';
$pageDescription = 'View system activity log';
$currentPage = 'activity';

// Check permissions
requirePermissions(['super admin', 'admin']);

// Get filter parameters
$userType = $_GET['user_type'] ?? '';
$activityType = $_GET['activity_type'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/activity-log.css">';

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($userType)) {
    if ($userType === 'admin') {
        $whereConditions[] = "activity_type IN ('login', 'logout', 'create_partner', 'update_partner', 'delete_partner', 'create_user', 'update_user', 'delete_user', 'create_role', 'update_role', 'delete_role', 'update_setting')";
    } elseif ($userType === 'partner') {
        $whereConditions[] = "activity_type IN ('login', 'logout', 'create_lead', 'update_lead', 'create_order', 'update_order', 'update_profile', 'change_password')";
    }
}

if (!empty($activityType)) {
    $whereConditions[] = "activity_type = ?";
    $params[] = $activityType;
}

if (!empty($dateFrom)) {
    $whereConditions[] = "created_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}

if (!empty($dateTo)) {
    $whereConditions[] = "created_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

$whereClause = implode(" AND ", $whereConditions);

// Get total activity count
try {
    $countSql = "
        SELECT COUNT(*) 
        FROM (
            SELECT id, activity_type, created_at FROM admin_activity WHERE $whereClause
            UNION ALL
            SELECT id, activity_type, created_at FROM partner_activity WHERE $whereClause
        ) as combined
    ";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalActivities = (int)$stmt->fetchColumn();
    
    // Get activity for current page
    $sql = "
        SELECT 'admin' as user_type, id, admin_id as user_id, activity_type, activity_details, ip_address, created_at
        FROM admin_activity 
        WHERE $whereClause
        UNION ALL
        SELECT 'partner' as user_type, id, partner_id as user_id, activity_type, activity_details, ip_address, created_at
        FROM partner_activity 
        WHERE $whereClause
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $activities = $stmt->fetchAll();
    
    // Get activity types for filter
    $stmt = $pdo->query("
        SELECT DISTINCT activity_type 
        FROM (
            SELECT activity_type FROM admin_activity
            UNION ALL
            SELECT activity_type FROM partner_activity
        ) as combined
        ORDER BY activity_type
    ");
    $activityTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Activity Log</h1>
    <p>View system activity log</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <div class="filters-section">
        <form method="get" action="index.php" class="filters-form">
            <div class="form-group">
                <label for="user_type">User Type</label>
                <select id="user_type" name="user_type">
                    <option value="">All Users</option>
                    <option value="admin" <?= $userType === 'admin' ? 'selected' : '' ?>>Admin Users</option>
                    <option value="partner" <?= $userType === 'partner' ? 'selected' : '' ?>>Partners</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="activity_type">Activity Type</label>
                <select id="activity_type" name="activity_type">
                    <option value="">All Activities</option>
                    <?php foreach ($activityTypes as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= $activityType === $type ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $type))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="date_from">Date From</label>
                <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            
            <div class="form-group">
                <label for="date_to">Date To</label>
                <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
    
    <!-- Activity Table -->
    <?php if (empty($activities)): ?>
        <div class="empty-state">
            <i class="fas fa-history"></i>
            <h3>No activity found</h3>
            <p>No activity matches your search criteria.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User Type</th>
                        <th>User</th>
                        <th>Activity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activities as $activity): ?>
                        <tr>
                            <td><?= formatDate($activity['created_at']) ?></td>
                            <td>
                                <span class="badge badge-<?= $activity['user_type'] ?>">
                                    <?= ucfirst($activity['user_type']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($activity['user_type'] === 'admin'): ?>
                                    <?= getAdminName($activity['user_id']) ?>
                                <?php else: ?>
                                    <?= getPartnerName($activity['user_id']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $activity['activity_type']))) ?></td>
                            <td><?= htmlspecialchars($activity['activity_details'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($activity['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?= paginate($totalActivities, $perPage, $page, "index.php?user_type=" . urlencode($userType) . "&activity_type=" . urlencode($activityType) . "&date_from=" . urlencode($dateFrom) . "&date_to=" . urlencode($dateTo) . "&page=%d") ?>
    <?php endif; ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>