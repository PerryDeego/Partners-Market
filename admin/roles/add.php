<?php
// roles/add.php
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

$pageTitle = 'Add New Role';
$pageDescription = 'Create a new system role';
$currentPage = 'roles';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/roles.css">';

requirePermission('super admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Basic validation
    if (empty($name)) {
        $error = 'Role name is required.';
    } else {
        try {
            // Check for duplicate name
            $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                $error = 'A role with this name already exists.';
            } else {
                // Insert new role
                $stmt = $pdo->prepare("INSERT INTO roles (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log("DB error: " . $e->getMessage());
            $error = 'System error. Please try again later.';
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Add New Role</h1>
    <p>Create a new system role and assign permissions.</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" action="add.php" class="form">
    <div class="form-group">
        <label for="name">Role Name</label>
        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label for="description">Description (optional)</label>
        <textarea id="description" name="description"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Create Role</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include '../includes/footer.php'; ?>