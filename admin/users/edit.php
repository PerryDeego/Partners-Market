<?php
// Edit admin user
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

// Ensure only super admin can access
requirePermission('super admin');

// Set page variables
$pageTitle = 'Edit Admin User';
$pageDescription = 'Update admin user information';
$currentPage = 'users';

// Get user ID from URL
$user_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id === 0) {
    header("Location: index.php");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT u.*, GROUP_CONCAT(r.name) as roles FROM admin_users u LEFT JOIN admin_roles ar ON u.id = ar.admin_id LEFT JOIN roles r ON ar.role_id = r.id WHERE u.id = ? GROUP BY u.id");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("System error. Please try again later.");
}

// Fetch all roles for assignment
try {
    $stmtRoles = $pdo->prepare("SELECT id, name FROM roles");
    $stmtRoles->execute();
    $allRoles = $stmtRoles->fetchAll();
} catch (PDOException $e) {
    $allRoles = [];
}

// Initialize variables
$errors = [];
$success = '';
$username = $user['username'];
$name = $user['name'];
$email = $user['email'];
$status = $user['status'];
$assignedRoles = explode(',', $user['roles'] ?? '');

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $rolesInput = $_POST['roles'] ?? [];

    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required.";
    } else {
        // Check if username exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Username already exists.";
        }
    }

    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } else {
        // Check if email exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Email address already exists.";
        }
    }

    // Validate roles if necessary
    $rolesToAssign = is_array($rolesInput) ? $rolesInput : [];

    // If no errors, update user
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE admin_users 
                SET username = ?, name = ?, email = ?, status = ? 
                WHERE id = ?
            ");
            $stmt->execute([$username, $name, $email, $status, $user_id]);

            // Update roles
            // First delete existing roles
            $pdo->prepare("DELETE FROM admin_roles WHERE admin_id = ?")->execute([$user_id]);
            // Assign new roles
            foreach ($rolesToAssign as $roleId) {
                $pdo->prepare("INSERT INTO admin_roles (admin_id, role_id) VALUES (?, ?)")->execute([$user_id, $roleId]);
            }

            $success = "Admin user updated successfully!";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT u.*, GROUP_CONCAT(r.name) as roles FROM admin_users u LEFT JOIN admin_roles ar ON u.id = ar.admin_id LEFT JOIN roles r ON ar.role_id = r.id WHERE u.id = ? GROUP BY u.id");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            $assignedRoles = explode(',', $user['roles'] ?? '');
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Edit Admin User</h1>
    <p>Update information for <?= htmlspecialchars($user['username']) ?></p>
</div>

<div class="form-container">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= $user_id ?>" class="form">
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" required>
        </div>

        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="form-group">
            <label for="roles">Assign Roles</label>
            <select multiple id="roles" name="roles[]">
                <?php foreach ($allRoles as $role): ?>
                    <option value="<?= $role['id'] ?>" <?= in_array($role['id'], $assignedRoles) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($role['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update User
            </button>
            <a href="view.php?id=<?= $user_id ?>" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>