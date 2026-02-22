<?php
require '../includes/db_connection.php';

try {
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM partners GROUP BY status");
    $data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $data[$row['status']] = (int)$row['count'];
    }
    echo json_encode($data);
} catch (PDOException $e) {
    echo json_encode([]);
}
?>