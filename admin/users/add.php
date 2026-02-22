<?php
// Add new admin user
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

// Ensure only super admin can access
requirePermission('super admin');

// Set page variables
$pageTitle = 'Add New Admin User';
$pageDescription = 'Create a new admin user account';
$currentPage = 'users';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/users.css">';

// Initialize variables
$errors = [];
$success = '';
$username = '';
$name = '';
$email = '';
$status = 'active';
$roles = []; // For multiple roles if needed

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $assignedRoles = $_POST['roles'] ?? [];

    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required.";
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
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
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email address already exists.";
        }
    }

    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $passwordHash = password_hash('defaultpassword', PASSWORD_DEFAULT); // Or generate a random password
            $stmt = $pdo->prepare("
                INSERT INTO admin_users (username, name, email, password, status, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$username, $name, $email, $passwordHash, $status]);
            $newUserId = $pdo->lastInsertId();

            // Assign roles if applicable
            if (!empty($assignedRoles)) {
                foreach ($assignedRoles as $roleId) {
                    $stmtRole = $pdo->prepare("INSERT INTO admin_roles (admin_id, role_id) VALUES (?, ?)");
                    $stmtRole->execute([$newUserId, $roleId]);
                }
            }

            $success = "Admin user added successfully!";
            // Optionally, redirect after delay
            header("refresh:2;url=index.php");
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch roles for selection
try {
    $stmt = $pdo->prepare("SELECT id, name FROM roles");
    $stmt->execute();
    $allRoles = $stmt->fetchAll();
} catch (PDOException $e) {
    $allRoles = [];
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Add New Admin User</h1>
    <p>Create a new admin user account</p>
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

    <form method="POST" action="add.php" class="form">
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
                    <option value="<?= $role['id'] ?>"><?= htmlspecialchars($role['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save User
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>