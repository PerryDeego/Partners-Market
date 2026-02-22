<?php
session_start();
include '../includes/auth.php';
require '../includes/db_connection.php';
require '../includes/functions.php';

$table = $_GET['table'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$itemsPerPage = 5;
$offset = ($page - 1) * $itemsPerPage;

$html = '';
$paginationHtml = '';

try {
    switch ($table) {
        case 'top-partners-table':
            $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM partners")->fetchColumn();
            $stmt = $pdo->prepare("SELECT p.id, p.name, COUNT(o.id) AS order_count, COALESCE(SUM(o.total_amount),0) AS total_sales
                FROM partners p
                LEFT JOIN products pr ON pr.partner_id = p.id
                LEFT JOIN orders o ON o.product_id = pr.id
                GROUP BY p.id
                ORDER BY total_sales DESC
                LIMIT :limit OFFSET :offset");
            break;
        case 'top-agents-table':
            $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM agents")->fetchColumn();
            $stmt = $pdo->prepare("SELECT a.id, a.name, COUNT(l.id) AS lead_count
                FROM agents a
                LEFT JOIN products pr ON pr.agent_id = a.id
                LEFT JOIN leads l ON l.product_id = pr.id
                GROUP BY a.id
                ORDER BY lead_count DESC
                LIMIT :limit OFFSET :offset");
            break;
        case 'top-products-table':
            $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
            $stmt = $pdo->prepare("SELECT p.id, p.name, COUNT(o.id) AS order_count, COALESCE(SUM(o.total_amount),0) AS total_sales
                FROM products p
                LEFT JOIN orders o ON o.product_id = p.id
                GROUP BY p.id
                ORDER BY total_sales DESC
                LIMIT :limit OFFSET :offset");
            break;
        default:
            echo json_encode(['html' => '<p>Invalid table requested.</p>', 'pagination' => '']);
            exit;
    }

    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $value) {
            $html .= '<td>' . htmlspecialchars($value) . '</td>';
        }
        $html .= '</tr>';
    }

    $paginationHtml = renderPagination($page, $totalCount, $itemsPerPage, $table, $table . '_page');

    echo json_encode(['html' => $html, 'pagination' => $paginationHtml]);

} catch (PDOException $e) {
    echo json_encode(['html' => '<p>Error loading data.</p>', 'pagination' => '']);
}
?>
