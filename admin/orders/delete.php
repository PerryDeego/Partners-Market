<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}
include '../includes/db_connection.php';

$orderId = $_GET['id'] ?? 0;

// Fetch order for confirmation
$stmt = $pdo->prepare("SELECT order_reference FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error_message'] = 'Order not found.';
    header('Location: index.php');
    exit;
}

// Handle delete POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $pdo->beginTransaction();

        // Delete logs and status history first if necessary
        $pdo->prepare("DELETE FROM order_logs WHERE order_id = ?")->execute([$orderId]);
        $pdo->prepare("DELETE FROM order_status_history WHERE order_id = ?")->execute([$orderId]);
        // Delete the order
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);

        $pdo->commit();
        $_SESSION['success_message'] = 'Order deleted successfully.';
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['error_message'] = 'Failed to delete order.';
        header('Location: index.php');
        exit;
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h2>Delete Order</h2>
    <p>Are you sure you want to delete order: <strong><?= htmlspecialchars($order['order_reference']) ?></strong>?</p>
</div>

<div class="filter-section" style="margin-top: 2rem;">
    <form method="POST" class="filter-form">
        <div style="display:flex; gap:1rem; justify-content:center;">
            <button type="submit" name="confirm_delete" class="btn btn-danger"><i class="fas fa-trash"></i> Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>