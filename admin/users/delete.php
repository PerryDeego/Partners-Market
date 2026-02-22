<?php
// Delete admin user
session_start();
include '../includes/auth.php';
include '../includes/role-check.php';

// Ensure only super admin can delete users
requirePermission('super admin');

// Get user ID from URL
$user_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id === 0) {
    header("Location: index.php");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Fetch user info for confirmation
try {
    $stmt = $pdo->prepare("SELECT username, name FROM admin_users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("System error. Please try again later.");
}

// Check if form submitted (confirmation)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Confirm deletion
    try {
        // Delete roles first due to foreign key constraints
        $pdo->prepare("DELETE FROM admin_roles WHERE admin_id = ?")->execute([$user_id]);

        // Delete user
        $pdo->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$user_id]);

        // Redirect to user list with success message
        $_SESSION['flash_message'] = "User '{$user['username']}' deleted successfully.";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        die("Database error. Please try again later.");
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Delete Admin User</h1>
    <p>Are you sure you want to delete user <strong><?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['name']) ?>)</strong>?</p>
</div>

<form method="POST" action="delete.php?id=<?= $user_id ?>" class="form-inline">
    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this user?');">
        <i class="fas fa-trash-alt"></i> Confirm Delete
    </button>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-times"></i> Cancel
    </a>
</form>

<?php include '../includes/footer.php'; ?>