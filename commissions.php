<?php
// commissions.php
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$partner_id = $_SESSION['partner_id'];
$errors = [];
$success = false;

// Get search query if exists
$searchQuery = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Pagination setup
$commissionsPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $commissionsPerPage;

// Count total commissions for pagination
$countSql = "SELECT COUNT(*) FROM commissions c 
             JOIN orders o ON c.order_id = o.id 
             JOIN leads l ON o.lead_id = l.id
             LEFT JOIN agents a ON c.agent_id = a.id
             WHERE c.partner_id = ?";
$countParams = [$partner_id];

// Add search condition if search query is provided
if (!empty($searchQuery)) {
    $countSql .= " AND (o.order_reference LIKE ? OR l.customer_name LIKE ? OR a.name LIKE ?)";
    $searchTerm = '%' . $searchQuery . '%';
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
}

// Add status filter if provided
if (!empty($statusFilter)) {
    $countSql .= " AND c.status = ?";
    $countParams[] = $statusFilter;
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$totalCommissions = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalCommissions / $commissionsPerPage);

// Fetch commissions for this partner with search filter and pagination
try {
    $sql = "
        SELECT c.*, o.order_reference, o.total_amount as order_amount, 
               l.customer_name, p.name as product_name, a.name as agent_name
        FROM commissions c
        JOIN orders o ON c.order_id = o.id
        JOIN leads l ON o.lead_id = l.id
        LEFT JOIN products p ON o.product_id = p.id
        LEFT JOIN agents a ON c.agent_id = a.id
        WHERE c.partner_id = ?
    ";
    $params = [$partner_id];

    // Add search condition if search query is provided
    if (!empty($searchQuery)) {
        $sql .= " AND (o.order_reference LIKE ? OR l.customer_name LIKE ? OR a.name LIKE ?)";
        $searchTerm = '%' . $searchQuery . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    // Add status filter if provided
    if (!empty($statusFilter)) {
        $sql .= " AND c.status = ?";
        $params[] = $statusFilter;
    }

    $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $commissionsPerPage;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary statistics
    $summarySql = "
        SELECT 
            SUM(CASE WHEN c.status = 'paid' THEN c.commission_amount ELSE 0 END) as totalPaid,
            SUM(CASE WHEN c.status = 'pending' THEN c.commission_amount ELSE 0 END) as totalPending,
            SUM(CASE WHEN c.status = 'cancelled' THEN c.commission_amount ELSE 0 END) as totalCancelled,
            COUNT(CASE WHEN c.status = 'paid' THEN 1 END) as countPaid,
            COUNT(CASE WHEN c.status = 'pending' THEN 1 END) as countPending,
            COUNT(CASE WHEN c.status = 'cancelled' THEN 1 END) as countCancelled
        FROM commissions c
        WHERE c.partner_id = ?
    ";
    $summaryStmt = $pdo->prepare($summarySql);
    $summaryStmt->execute([$partner_id]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    // Get monthly commission trends for the past 6 months
    $trendsSql = "
        SELECT 
            DATE_FORMAT(c.created_at, '%Y-%m') as month,
            SUM(c.commission_amount) as total,
            SUM(CASE WHEN c.status = 'paid' THEN c.commission_amount ELSE 0 END) as paid,
            SUM(CASE WHEN c.status = 'pending' THEN c.commission_amount ELSE 0 END) as pending
        FROM commissions c
        WHERE c.partner_id = ? AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(c.created_at, '%Y-%m')
        ORDER BY month ASC
    ";
    $trendsStmt = $pdo->prepare($trendsSql);
    $trendsStmt->execute([$partner_id]);
    $commissionTrends = $trendsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Commissions - Partners Market</title>
    <meta name="description" content="Manage your commissions in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/commissions.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php
    $pageTitle = 'Commissions - Partners Market';
    $pageDescription = 'Manage your commissions in Partners Market.';
    $currentPage = 'commissions';

    // Include the header
    include 'includes/header.php';
    ?>
    <main class="container">
        <?php if (!empty($errors)): ?>
            <div class="error-list" role="alert" aria-live="assertive">
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button class="close-btn" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <div class="page-header">
            <div class="header-details">
                <h1><i class="fas fa-hand-holding-usd"></i> Manage Commissions</h1>
                <p>Track and manage all your commission earnings in one place</p>
            </div>
        </div>

        <!-- Commission Summary Cards -->
        <section class="summary-grid" aria-label="Commission Summary">
            <div class="summary-box" tabindex="0" aria-label="Total Paid Commission">
                <h2><i class="fas fa-check-circle" aria-hidden="true"></i> Paid</h2>
                <p>$<?= number_format($summary['totalPaid'], 2) ?></p>
                <div class="summary-subtext"><?= $summary['countPaid'] ?> commissions</div>
            </div>
            <div class="summary-box" tabindex="0" aria-label="Total Pending Commission">
                <h2><i class="fas fa-clock" aria-hidden="true"></i> Pending</h2>
                <p>$<?= number_format($summary['totalPending'], 2) ?></p>
                <div class="summary-subtext"><?= $summary['countPending'] ?> commissions</div>
            </div>
            <div class="summary-box" tabindex="0" aria-label="Total Cancelled Commission">
                <h2><i class="fas fa-times-circle" aria-hidden="true"></i> Cancelled</h2>
                <p>$<?= number_format($summary['totalCancelled'], 2) ?></p>
                <div class="summary-subtext"><?= $summary['countCancelled'] ?> commissions</div>
            </div>
            <div class="summary-box" tabindex="0" aria-label="Total Commission">
                <h2><i class="fas fa-dollar-sign" aria-hidden="true"></i> Total</h2>
                <p>$<?= number_format($summary['totalPaid'] + $summary['totalPending'], 2) ?></p>
                <div class="summary-subtext"><?= $summary['countPaid'] + $summary['countPending'] ?> commissions</div>
            </div>
        </section>

        <!-- Commission Trends Chart -->
        <section aria-label="Commission Trends">
            <h2><i class="fas fa-chart-line"></i> Commission Trends (Last 6 Months)</h2>
            <div class="chart-container">
                <canvas id="commissionTrendsChart" aria-label="Commission Trends Chart" role="img"></canvas>
            </div>
        </section>

        <div class="commissions-management">
            <!-- Modern Filter Section -->
            <section class="filter-section">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Commission Filters</h3>
                    <button id="toggleFilters" class="btn-toggle" aria-expanded="true">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>
                <div class="filter-card" id="filterContent">
                    <form method="get" action="commissions.php" class="commissions-filter" id="filterForm">
                        <div class="form-group">
                            <label for="search">
                                <i class="fas fa-search"></i> Search
                            </label>
                            <div class="search-wrapper">
                                <input type="text" id="search" name="search" placeholder="Order reference, customer name, or agent..." value="<?= htmlspecialchars($searchQuery) ?>" />
                                <button type="submit" class="search-btn" aria-label="Search">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="status">
                                <i class="fas fa-list"></i> Status
                            </label>
                            <div class="select-wrapper">
                                <select id="status" name="status" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <option value="paid" <?= ($statusFilter === 'paid') ? 'selected' : '' ?>>Paid</option>
                                    <option value="pending" <?= ($statusFilter === 'pending') ? 'selected' : '' ?>>Pending</option>
                                    <option value="cancelled" <?= ($statusFilter === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                                <i class="fas fa-chevron-down select-icon"></i>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <!-- Commissions Table -->
        <?php if (empty($commissions)): ?>
            <div class="empty-state">
                <i class="fas fa-hand-holding-usd"></i>
                <h3>No commissions found</h3>
                <p class="empty-state-message"><?php echo empty($searchQuery) && empty($statusFilter) ? 'You don\'t have any commissions yet.' : 'No commissions match your search criteria.' ?></p>
                <?php if (!empty($searchQuery) || !empty($statusFilter)): ?>
                    <div class="empty-state-actions">
                        <a href="commissions.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-sm">
                <table class="commissions-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Agent</th>
                            <th>Order Amount</th>
                            <th>Commission Rate</th>
                            <th>Commission Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowNumber = ($page - 1) * $commissionsPerPage + 1;
                        foreach ($commissions as $commission):
                        ?>
                            <tr>
                                <td data-label="ID"><?= $rowNumber ?></td>
                                <td data-label="Order"><?= htmlspecialchars($commission['order_reference']) ?></td>
                                <td data-label="Customer"><?= htmlspecialchars($commission['customer_name']) ?></td>
                                <td data-label="Product"><?= htmlspecialchars($commission['product_name'] ?? 'N/A') ?></td>
                                <td data-label="Agent"><?= htmlspecialchars($commission['agent_name'] ?? 'N/A') ?></td>
                                <td data-label="Order Amount">$<?= number_format($commission['order_amount'], 2) ?></td>
                                <td data-label="Commission Rate"><?= number_format($commission['commission_rate'] * 100, 2) ?>%</td>
                                <td data-label="Commission Amount">$<?= number_format($commission['commission_amount'], 2) ?></td>
                                <td data-label="Status">
                                    <?php
                                    $statusClass = '';
                                    switch ($commission['status']) {
                                        case 'paid':
                                            $statusClass = 'badge-paid';
                                            break;
                                        case 'pending':
                                            $statusClass = 'badge-pending';
                                            break;
                                        case 'cancelled':
                                            $statusClass = 'badge-cancelled';
                                            break;
                                    }
                                    ?>
                                    <span class="<?= $statusClass ?>"><?= ucfirst($commission['status']) ?></span>
                                </td>
                                <td data-label="Date"><?= date('M d, Y', strtotime($commission['created_at'])) ?></td>
                                <td data-label="Actions" class="actions">
                                    <a href="commission-details.php?id=<?= (int)$commission['id'] ?>" class="btn-action btn-info" title="Commission Details" aria-label="Commission Details">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                    <?php if ($commission['status'] === 'pending'): ?>
                                        <a href="#" class="btn-action btn-edit" title="Mark as Paid" aria-label="Mark as Paid" data-id="<?= (int)$commission['id'] ?>">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                            $rowNumber++;
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination" role="navigation" aria-label="Pagination Navigation">
                    <?php if ($page > 1): ?>
                        <a href="?search=<?= urlencode($searchQuery) ?>&status=<?= urlencode($statusFilter) ?>&amp;page=<?= $page - 1 ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="page-link current" aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&status=<?= urlencode($statusFilter) ?>&amp;page=<?= $i ?>" class="page-link"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?search=<?= urlencode($searchQuery) ?>&status=<?= urlencode($statusFilter) ?>&amp;page=<?= $page + 1 ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </main>

    <!-- Include the footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Filter toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleFilters');
            const filterCard = document.querySelector('.filter-card');

            if (toggleBtn && filterCard) {
                toggleBtn.addEventListener('click', function() {
                    filterCard.classList.toggle('collapsed');
                    toggleBtn.classList.toggle('collapsed');
                });
            }

            // Handle mark as paid action
            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const commissionId = this.getAttribute('data-id');

                    if (confirm('Are you sure you want to mark this commission as paid?')) {
                        fetch('update-commission-status.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    id: commissionId,
                                    status: 'paid'
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    location.reload();
                                } else {
                                    alert('Error: ' + data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('An error occurred. Please try again.');
                            });
                    }
                });
            });
        });

        // Commission Trends Chart
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('commissionTrendsChart').getContext('2d');
            const commissionTrendsData = <?= json_encode($commissionTrends) ?>;
            const labels = commissionTrendsData.map(item => {
                const date = new Date(item.month + '-01');
                return date.toLocaleDateString('en-US', {
                    month: 'short',
                    year: 'numeric'
                });
            });
            const paidData = commissionTrendsData.map(item => parseFloat(item.paid));
            const pendingData = commissionTrendsData.map(item => parseFloat(item.pending));

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                            label: 'Paid Commissions',
                            data: paidData,
                            fill: true,
                            backgroundColor: 'rgba(40, 167, 69, 0.2)',
                            borderColor: 'rgba(40, 167, 69, 1)',
                            tension: 0.3,
                            pointBackgroundColor: 'rgba(40, 167, 69, 1)',
                        },
                        {
                            label: 'Pending Commissions',
                            data: pendingData,
                            fill: true,
                            backgroundColor: 'rgba(255, 193, 7, 0.2)',
                            borderColor: 'rgba(255, 193, 7, 1)',
                            tension: 0.3,
                            pointBackgroundColor: 'rgba(255, 193, 7, 1)',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += '$' + context.raw.toFixed(2);
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Commission Amount ($)'
                            }
                        }
                    }
                }
            });
        });
    </script>

</body>

</html>