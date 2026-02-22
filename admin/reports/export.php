<?php
require 'includes/db_connection.php';

$report = $_GET['report'] ?? '';
parse_str($_SERVER['QUERY_STRING'], $params);

// Remove 'report' key
unset($params['report']);

$filters = $params;

function fetchData($pdo, $table, $filters) {
    $whereClauses = [];
    $bindings = [];
    foreach ($filters as $key => $value) {
        if ($value !== '') {
            $whereClauses[] = "$key = :$key";
            $bindings[":$key"] = $value;
        }
    }
    $whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
    $stmt = $pdo->prepare("SELECT * FROM $table $whereSQL");
    foreach ($bindings as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

switch ($report) {
    case 'partners':
        $data = fetchData($pdo, 'partners', $filters);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="partners_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Email', 'Status', 'Created At']);
        foreach ($data as $row) {
            fputcsv($output, [$row['name'], $row['email'], $row['status'], $row['created_at']]);
        }
        fclose($output);
        break;
    case 'agents':
        $data = fetchData($pdo, 'agents', $filters);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="agents_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Email', 'Status', 'Created At']);
        foreach ($data as $row) {
            fputcsv($output, [$row['name'], $row['email'], $row['status'], $row['created_at']]);
        }
        fclose($output);
        break;
    case 'leads':
        $data = fetchData($pdo, 'leads', $filters);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="leads_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Customer Name', 'Status', 'Partner Name', 'Created At']);
        foreach ($data as $row) {
            fputcsv($output, [$row['customer_name'], $row['status'], $row['partner_name'], $row['created_at']]);
        }
        fclose($output);
        break;
    case 'orders':
        $data = fetchData($pdo, 'orders', $filters);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="orders_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Order Reference', 'Status', 'Partner Name', 'Total Amount']);
        foreach ($data as $row) {
            fputcsv($output, [$row['order_reference'], $row['status'], $row['partner_name'], $row['total_amount']]);
        }
        fclose($output);
        break;
    case 'products':
        $data = fetchData($pdo, 'products', $filters);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="products_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Description', 'Price', 'Stock']);
        foreach ($data as $row) {
            fputcsv($output, [$row['name'], $row['description'], $row['price'], $row['stock']]);
        }
        fclose($output);
        break;
    case '':
        // similar logic
        break;
    default:
        die('Invalid report type');
}
?>