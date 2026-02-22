<?php
// roles/index.php
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/role-check.php';

$pageTitle = 'Roles Management';
$pageDescription = 'Manage system roles and permissions';
$currentPage = 'roles';

requirePermission('super admin');

try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               (SELECT COUNT(*) FROM user_roles WHERE role_id = r.id) as user_count,
               (SELECT COUNT(*) FROM admin_roles WHERE role_id = r.id) as admin_count
        FROM roles r
        ORDER BY r.id
    ");
    $stmt->execute();
    $roles = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("DB error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Roles Management</h1>
    <p>Manage system roles and permissions</p>
</div>
<?php include '../includes/header.php'; ?>
<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <div class="actions-bar" style="margin-bottom:1rem;">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Role
        </a>
    </div>
    <?php if (empty($roles)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tag"></i>
            <h3>No roles found</h3>
            <p>There are no roles in the system yet.</p>
            <a href="add.php" class="btn btn-primary">Add Your First Role</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Users</th>
                        <th>Admins</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $role): ?>
                        <tr>
                            <td><?= $role['id'] ?></td>
                            <td><?= htmlspecialchars($role['name']) ?></td>
                            <td><?= htmlspecialchars($role['description'] ?: 'No description') ?></td>
                            <td><?= number_format($role['user_count']) ?></td>
                            <td><?= number_format($role['admin_count']) ?></td>
                            <td class="actions">
                                <a href="edit.php?id=<?= $role['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($role['id'] > 4): // Prevent deletion of default roles ?>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $role['id'] ?>, '<?= htmlspecialchars($role['name']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the role "<span id="deleteRoleName"></span>"?</p>
            <p class="warning">This action cannot be undone and will remove this role from all users and admins.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteRoleId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Role</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    function confirmDelete(id, name) {
        document.getElementById('deleteRoleId').value = id;
        document.getElementById('deleteRoleName').textContent = name;
        document.getElementById('deleteModal').style.display = 'block';
    }
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.onclick = () => document.getElementById('deleteModal').style.display = 'none';
    });
    window.onclick = (e) => {
        if (e.target === document.getElementById('deleteModal')) {
            document.getElementById('deleteModal').style.display = 'none';
        }
    };
</script>

