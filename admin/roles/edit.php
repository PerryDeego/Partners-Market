<?php
// roles/edit.php
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/db_connection.php';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/roless.css">';

require_permission('super admin');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Invalid role ID.';
    header('Location: index.php');
    exit;
}

$roleId = (int)$_GET['id'];

// Protect default roles
if ($roleId <= 4) {
    $_SESSION['error'] = 'Default roles cannot be edited.';
    header('Location: index.php');
    exit;
}

// Fetch role data
try {
    $stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
    $stmt->execute([$roleId]);
    $role = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$role) {
        $_SESSION['error'] = 'Role not found.';
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Database error.';
    header('Location: index.php');
    exit;
}

$errors = [];
$roleName = $role['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleName = trim($_POST['name'] ?? '');

    if (empty($roleName)) {
        $errors[] = 'Role name is required.';
    } else {
        // Check for duplicate name
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ? AND id != ?");
        $stmt->execute([$roleName, $roleId]);
        if ($stmt->fetch()) {
            $errors[] = 'Role name already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE roles SET name = ? WHERE id = ?");
            $stmt->execute([$roleName, $roleId]);
            $_SESSION['success'] = 'Role updated successfully.';
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Edit Role</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="edit.php?id=<?= $roleId ?>" class="form">
    <div class="form-group">
        <label for="name">Role Name *</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($roleName) ?>" required>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>