<?php
// index.php
session_start();
include 'includes/db_connection.php';

// Generate CSRF token for future forms
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

 $partner_id = $_SESSION['partner_id'];

// Fetch partner name
 $stmt = $pdo->prepare("SELECT name FROM partners WHERE id = ?");
 $stmt->execute([$partner_id]);
 $partner = $stmt->fetch();

// Check if we need to invalidate cache (e.g., after commission status changes)
 $invalidateCache = isset($_GET['refresh']) && $_GET['refresh'] === 'true';
if ($invalidateCache) {
    unset($_SESSION['dashboard_data_' . $partner_id]);
}

// Cache key for dashboard data
 $cacheKey = 'dashboard_data_' . $partner_id;
 $cacheTime = 900; // 15 minutes cache

// Check if we have cached data
if (isset($_SESSION[$cacheKey]) && $_SESSION[$cacheKey]['expires'] > time() && !$invalidateCache) {
    $dashboardData = $_SESSION[$cacheKey]['data'];
    extract($dashboardData);
} else {
    try {
        // Process commissions for leads with 'Connected' status
        updateCommissionsForConnectedLeads($pdo, $partner_id);
        
        // Optimized single query for all metrics
        $stmt = $pdo->prepare("
            SELECT 
                (SELECT COUNT(*) FROM leads WHERE partner_id = ?) as totalLeadsCount,
                (SELECT COUNT(*) FROM leads WHERE partner_id = ? AND status = 'Connected') as connectedLeadsCount,
                (SELECT COUNT(*) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = ?) as totalOrdersCount,
                (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = ?) as totalSalesAmount,
                (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
                 JOIN orders o ON c.order_id = o.id 
                 JOIN leads l ON o.lead_id = l.id 
                 WHERE l.partner_id = ? AND c.status = 'paid') as totalPaidCommission,
                (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
                 JOIN orders o ON c.order_id = o.id 
                 JOIN leads l ON o.lead_id = l.id 
                 WHERE l.partner_id = ? AND c.status = 'pending') as totalPendingCommission,
                (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
                 JOIN orders o ON c.order_id = o.id 
                 JOIN leads l ON o.lead_id = l.id 
                 WHERE l.partner_id = ? AND c.status = 'cancelled') as totalCancelledCommission
        ");
        $stmt->execute([$partner_id, $partner_id, $partner_id, $partner_id, $partner_id, $partner_id, $partner_id]);
        $metrics = $stmt->fetch();
        extract($metrics);
        
        // Calculate total commission
        $totalCommission = $totalPaidCommission + $totalPendingCommission + $totalCancelledCommission;
        
        // Recent activity
        $stmt = $pdo->prepare("
            SELECT 'lead' AS type, id, customer_name AS name, status, created_at AS date
            FROM leads 
            WHERE partner_id = ?
            UNION ALL
            SELECT 'order', o.id, o.order_reference AS name, o.status, o.order_date AS date
            FROM orders o
            JOIN leads l ON o.lead_id = l.id
            WHERE l.partner_id = ?
            ORDER BY date DESC
            LIMIT 7
        ");
        $stmt->execute([$partner_id, $partner_id]);
        $recentActivity = $stmt->fetchAll();
        
        // Recent Orders and Leads
        $recentOrders = array_filter($recentActivity, fn($item) => $item['type'] === 'order');
        $recentLeads = array_filter($recentActivity, fn($item) => $item['type'] === 'lead');
        
        // Sales Trends last 7 days
        $stmt = $pdo->prepare("
            SELECT DATE(o.order_date) as sales_date, COALESCE(SUM(o.total_amount), 0) as daily_sales
            FROM orders o
            JOIN leads l ON o.lead_id = l.id
            WHERE l.partner_id = ? 
              AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY sales_date
            ORDER BY sales_date ASC
        ");
        $stmt->execute([$partner_id]);
        $salesTrendsLast7Days = $stmt->fetchAll();
        
        // Sales Trends current month
        $stmt = $pdo->prepare("
            SELECT DATE(o.order_date) as sales_date, COALESCE(SUM(o.total_amount), 0) as daily_sales
            FROM orders o
            JOIN leads l ON o.lead_id = l.id
            WHERE l.partner_id = ? 
              AND YEAR(o.order_date) = YEAR(CURDATE())
              AND MONTH(o.order_date) = MONTH(CURDATE())
            GROUP BY sales_date
            ORDER BY sales_date ASC
        ");
        $stmt->execute([$partner_id]);
        $salesTrendsCurrentMonth = $stmt->fetchAll();
        
        // Sales by category - Fixed to include all categories even with zero sales
        $stmt = $pdo->prepare("
            SELECT c.id, c.name AS category_name, COALESCE(SUM(o.total_amount), 0) AS total
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id
            LEFT JOIN orders o ON p.id = o.product_id
            LEFT JOIN leads l ON o.lead_id = l.id
            WHERE (l.partner_id = ? OR l.partner_id IS NULL)
            GROUP BY c.id, c.name
            ORDER BY total DESC
        ");
        $stmt->execute([$partner_id]);
        $categorySales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Lead status distribution
        $stmt = $pdo->prepare("
            SELECT status, COUNT(*) as count
            FROM leads
            WHERE partner_id = ?
            GROUP BY status
        ");
        $stmt->execute([$partner_id]);
        $leadStatusDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Top performing agents
        $stmt = $pdo->prepare("
            SELECT a.name, COUNT(l.id) as leads_count, COALESCE(SUM(o.total_amount), 0) as sales_amount
            FROM agents a
            JOIN leads l ON a.partner_id = l.partner_id
            LEFT JOIN orders o ON l.id = o.lead_id
            WHERE a.partner_id = ?
            GROUP BY a.id, a.name
            ORDER BY sales_amount DESC
            LIMIT 5
        ");
        $stmt->execute([$partner_id]);
        $topAgents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Commission status distribution - Fixed to include cancelled commissions
        $stmt = $pdo->prepare("
            SELECT c.status, COUNT(*) as count, COALESCE(SUM(c.commission_amount), 0) as total_amount
            FROM commissions c
            JOIN orders o ON c.order_id = o.id
            JOIN leads l ON o.lead_id = l.id
            WHERE l.partner_id = ?
            GROUP BY c.status
        ");
        $stmt->execute([$partner_id]);
        $commissionStatusDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Monthly performance metrics
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(o.order_date, '%Y-%m') as month,
                COUNT(DISTINCT o.id) as order_count,
                COALESCE(SUM(o.total_amount), 0) as sales_amount,
                COALESCE(SUM(c.commission_amount), 0) as commission_amount
            FROM orders o
            JOIN leads l ON o.lead_id = l.id
            LEFT JOIN commissions c ON o.id = c.order_id
            WHERE l.partner_id = ? 
              AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(o.order_date, '%Y-%m')
            ORDER BY month DESC
            LIMIT 6
        ");
        $stmt->execute([$partner_id]);
        $monthlyPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Cache the data
        $_SESSION[$cacheKey] = [
            'data' => compact(
                'totalLeadsCount', 'connectedLeadsCount', 'totalOrdersCount', 'totalSalesAmount', 
                'totalCommission', 'totalPaidCommission', 'totalPendingCommission', 'totalCancelledCommission',
                'recentActivity', 'recentOrders', 'recentLeads',
                'salesTrendsLast7Days', 'salesTrendsCurrentMonth', 'categorySales',
                'leadStatusDistribution', 'topAgents', 'commissionStatusDistribution', 'monthlyPerformance'
            ),
            'expires' => time() + $cacheTime
        ];
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $errorMessage = "System error. Please try again later.";
    }
}

/**
 * Function to update commissions for leads with 'Connected' status
 */
function updateCommissionsForConnectedLeads($pdo, $partner_id) {
    try {
        // Find leads with 'Connected' status that have orders but no commission record
        $stmt = $pdo->prepare("
            SELECT l.id as lead_id, o.id as order_id, o.total_amount, p.id as product_id, 
                   a.id as agent_id, p.category_id
            FROM leads l
            JOIN orders o ON l.id = o.lead_id
            JOIN products p ON o.product_id = p.id
            LEFT JOIN agents a ON l.partner_id = a.partner_id
            LEFT JOIN commissions c ON o.id = c.order_id
            WHERE l.partner_id = ? AND l.status = 'Connected' AND c.id IS NULL
        ");
        $stmt->execute([$partner_id]);
        $ordersWithoutCommission = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Define commission rates by category (can be moved to a settings table)
        $commissionRates = [
            1 => 0.05, // Furniture - 5%
            2 => 0.08, // Clothing - 8%
            3 => 0.10, // Cars - 10%
            8 => 0.12  // Jewellery - 12%
        ];
        
        // Default commission rate if category not found
        $defaultCommissionRate = 0.05;
        
        foreach ($ordersWithoutCommission as $order) {
            // Get commission rate for this product's category
            $categoryId = $order['category_id'];
            $commissionRate = isset($commissionRates[$categoryId]) ? $commissionRates[$categoryId] : $defaultCommissionRate;
            
            // Calculate commission amount
            $commissionAmount = $order['total_amount'] * $commissionRate;
            
            // Insert commission record
            $stmt = $pdo->prepare("
                INSERT INTO commissions (order_id, partner_id, agent_id, commission_amount, commission_rate, status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $order['order_id'], 
                $partner_id, 
                $order['agent_id'], 
                $commissionAmount, 
                $commissionRate
            ]);
            
            // Log the commission creation
            $stmt = $pdo->prepare("
                INSERT INTO order_logs (order_id, log_time, log_message, user_name)
                VALUES (?, NOW(), ?, 'System')
            ");
            $stmt->execute([
                $order['order_id'], 
                "Commission of $" . number_format($commissionAmount, 2) . " (" . ($commissionRate * 100) . "%) automatically allocated for connected lead"
            ]);
        }
        
        return count($ordersWithoutCommission);
    } catch (PDOException $e) {
        error_log("Error updating commissions: " . $e->getMessage());
        return 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - Partners Market</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <!-- Include header -->
  <?php include 'includes/header.php'; ?>
  <main class="container" role="main">
    <?php if (isset($errorMessage)): ?>
      <div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
    <?php else: ?>
      <h1 class="welcome-message">Welcome back, <?= htmlspecialchars($partner['name'] ?? 'Partner') ?></h1>
      
      <!-- Quick Actions -->
      <section class="quick-actions" aria-label="Quick Actions">
        <a href="submit-lead.php" class="btn btn-primary">
          <i class="fas fa-user-plus"></i> Submit Lead
        </a>
        <a href="submit-order.php" class="btn btn-secondary">
          <i class="fas fa-box"></i> Submit Order
        </a>
        <a href="commissions.php" class="btn btn-commission">
          <i class="fas fa-hand-holding-usd"></i> View Commissions
        </a>
        <button id="refreshData" class="btn btn-refresh">
          <i class="fas fa-sync-alt"></i> Refresh Data
        </button>
      </section>
      
      <!-- Notifications Panel -->
      <section class="notifications" aria-label="Notifications">
        <div class="notification-item">
          <i class="fas fa-info-circle"></i>
          <p>You have <?= count($recentLeads) ?> new leads and <?= count($recentOrders) ?> orders to review</p>
        </div>
        <?php if ($connectedLeadsCount > 0): ?>
        <div class="notification-item success">
          <i class="fas fa-check-circle"></i>
          <p><?= $connectedLeadsCount ?> connected leads have been processed for commission allocation</p>
        </div>
        <?php endif; ?>
        <?php if ($totalPendingCommission > 0): ?>
        <div class="notification-item pending">
          <i class="fas fa-clock"></i>
          <p>You have $<?= number_format($totalPendingCommission, 2) ?> in pending commissions</p>
        </div>
        <?php endif; ?>
        <?php if ($totalCancelledCommission > 0): ?>
        <div class="notification-item warning">
          <i class="fas fa-exclamation-triangle"></i>
          <p>You have $<?= number_format($totalCancelledCommission, 2) ?> in cancelled commissions</p>
        </div>
        <?php endif; ?>
        <div id="realtimeNotification" class="notification-item" style="display: none;">
          <i class="fas fa-bell"></i>
          <p id="realtimeMessage"></p>
        </div>
      </section>
      
      <!-- KPI Summary -->
      <section class="summary-grid" aria-label="Key Performance Indicators">
        <div class="summary-box" tabindex="0" aria-label="Total Leads">
          <h2><i class="fas fa-user-plus" aria-hidden="true"></i> Leads</h2>
          <p><?= number_format($totalLeadsCount) ?> total</p>
          <div class="summary-subtext"><?= number_format($connectedLeadsCount) ?> connected</div>
        </div>
        <div class="summary-box" tabindex="0" aria-label="Total Orders">
          <h2><i class="fas fa-box" aria-hidden="true"></i> Orders</h2>
          <p><?= number_format($totalOrdersCount) ?> total</p>
        </div>
        <div class="summary-box" tabindex="0" aria-label="Total Sales">
          <h2><i class="fas fa-dollar-sign" aria-hidden="true"></i> Sales</h2>
          <p>$<?= number_format($totalSalesAmount, 2) ?></p>
        </div>
        <div class="summary-box" tabindex="0" aria-label="Total Commission">
          <h2><i class="fas fa-hand-holding-usd" aria-hidden="true"></i> Commission</h2>
          <p>$<?= number_format($totalCommission, 2) ?></p>
          <div class="summary-subtext">
            $<?= number_format($totalPaidCommission, 2) ?> paid, 
            $<?= number_format($totalPendingCommission, 2) ?> pending
            <?php if ($totalCancelledCommission > 0): ?>
            , $<?= number_format($totalCancelledCommission, 2) ?> cancelled
            <?php endif; ?>
          </div>
        </div>
      </section>
      
      <!-- Monthly Performance -->
      <section aria-label="Monthly Performance">
        <h2><i class="fas fa-chart-bar"></i> Monthly Performance</h2>
        <div class="monthly-performance-grid">
          <?php if (!empty($monthlyPerformance)): ?>
            <?php foreach ($monthlyPerformance as $month): ?>
              <div class="month-card">
                <h3><?= date('F Y', strtotime($month['month'] . '-01')) ?></h3>
                <div class="metric">
                  <span class="metric-label">Orders:</span>
                  <span class="metric-value"><?= $month['order_count'] ?></span>
                </div>
                <div class="metric">
                  <span class="metric-label">Sales:</span>
                  <span class="metric-value">$<?= number_format($month['sales_amount'], 2) ?></span>
                </div>
                <div class="metric">
                  <span class="metric-label">Commission:</span>
                  <span class="metric-value">$<?= number_format($month['commission_amount'], 2) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="empty-message">No performance data available yet.</p>
          <?php endif; ?>
        </div>
      </section>
      
      <!-- Lead Status Distribution and Top Performing Agents in same flex row -->
      <section aria-label="Lead Status Distribution">
        <h2><i class="fas fa-chart-pie"></i> Lead Status Distribution</h2>
        <div class="charts__tabs">
          <div class="chart-tab--lead-status">
            <canvas id="leadStatusChart" aria-label="Lead Status Distribution Chart" role="img"></canvas>
          </div>
          <div class="chart-tab--top-agents">
            <h3><i class="fas fa-trophy"></i> Top Performing Agents</h3>
            <div class="top-agents-list">
              <?php if (!empty($topAgents)): ?>
                <?php foreach ($topAgents as $index => $agent): ?>
                  <div class="agent-item">
                    <div class="agent-rank"><?= $index + 1 ?></div>
                    <div class="agent-info">
                      <div class="agent-name"><?= htmlspecialchars($agent['name']) ?></div>
                      <div class="agent-stats">
                        <span class="agent-leads"><?= $agent['leads_count'] ?> leads</span>
                        <span class="agent-sales">$<?= number_format($agent['sales_amount'], 2) ?></span>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="empty-message">No agent data available yet.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
      
      <!-- Commission Status -->
      <section aria-label="Commission Status">
        <h2><i class="fas fa-coins"></i> Commission Status</h2>
        <div class="commission-status-container">
          <?php if (!empty($commissionStatusDistribution)): ?>
            <div class="commission-status-chart">
              <canvas id="commissionStatusChart" aria-label="Commission Status Distribution Chart" role="img"></canvas>
            </div>
            <div class="commission-status-details">
              <?php foreach ($commissionStatusDistribution as $status): ?>
                <div class="commission-status-item status-<?= strtolower($status['status']) ?>">
                  <div class="status-label"><?= ucfirst($status['status']) ?></div>
                  <div class="status-count"><?= $status['count'] ?> commissions</div>
                  <div class="status-amount">$<?= number_format($status['total_amount'], 2) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="empty-message">No commission data available yet.</p>
          <?php endif; ?>
        </div>
      </section>
      
      <!-- Recent Activity -->
      <section aria-label="Recent Activity">
        <h2><i class="fas fa-clock"></i> Recent Activity</h2>
        <?php if (empty($recentOrders) && empty($recentLeads)): ?>
          <p class="empty-message">No recent leads or orders yet.</p>
        <?php else: ?>
          <?php if (!empty($recentOrders)): ?>
            <h3><i class="fas fa-box"></i> Recent Orders</h3>
            <ul class="activity-list">
              <?php foreach ($recentOrders as $order): ?>
                <li class="activity-item" tabindex="0" aria-label="Order #<?= $order['id'] ?>, <?= htmlspecialchars($order['name']) ?>, Status: <?= htmlspecialchars($order['status']) ?>, Date: <?= date('M j, Y', strtotime($order['date'])) ?>">
                  <strong>Order #<?= $order['id'] ?>:</strong> <?= htmlspecialchars($order['name']) ?> – <?= htmlspecialchars($order['status']) ?> – <time datetime="<?= $order['date'] ?>"><?= date('M j, Y', strtotime($order['date'])) ?></time>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if (!empty($recentLeads)): ?>
            <h3><i class="fas fa-user-plus"></i> Recent Leads</h3>
            <ul class="activity-list">
              <?php foreach ($recentLeads as $lead): ?>
                <li class="activity-item" tabindex="0" aria-label="Lead #<?= $lead['id'] ?>, <?= htmlspecialchars($lead['name']) ?>, Status: <?= htmlspecialchars($lead['status']) ?>, Date: <?= date('M j, Y', strtotime($lead['date'])) ?>">
                  <strong>Lead #<?= $lead['id'] ?>:</strong> <?= htmlspecialchars($lead['name']) ?> – <?= htmlspecialchars($lead['status']) ?> – <time datetime="<?= $lead['date'] ?>"><?= date('M j, Y', strtotime($lead['date'])) ?></time>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        <?php endif; ?>
      </section>
      
      <!-- Sales Trends Charts Side by Side in same flex row -->
      <section aria-label="Sales Trends">
        <div class="charts__tabs">
          <div class="chart-tab--sales-trends">
            <h2><i class="fas fa-chart-line"></i> Sales Trends (Last 7 Days)</h2>
            <canvas id="salesTrendChartLast7Days" aria-label="Sales Trend Line Chart Last 7 Days" role="img"></canvas>
          </div>
          <div class="chart-tab--sales-trends">
            <h2><i class="fas fa-chart-line"></i> Sales Trends (Current Month)</h2>
            <canvas id="salesTrendChartCurrentMonth" aria-label="Sales Trend Line Chart Current Month" role="img"></canvas>
          </div>
        </div>
      </section>
      
      <!-- Sales by Category Charts -->
      <section aria-label="Sales by Category">
        <h2><i class="fas fa-layer-group"></i> Sales by Category</h2>
        <div class="charts__tabs" style="margin-bottom: 2rem;">
          <div class="chart-tab--category-sales">
            <canvas id="categorySalesPieChart" aria-label="Sales by Category Pie Chart" role="img"></canvas>
          </div>
          <div class="chart-tab--category-sales">
            <canvas id="categorySalesBarChart" aria-label="Sales by Category Bar Chart" role="img"></canvas>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <!-- Include footer -->
  <?php include 'includes/footer.php'; ?>
  
  <!-- Scripts for charts -->
  <?php if (!isset($errorMessage)): ?>
    <script>
      // Store chart instances globally so they can be accessed by the resize observer
      let chartInstances = {};
      
      // Real-time data update variables
      let lastUpdateTime = Date.now();
      let updateInterval;
      let isUpdating = false;
      
      document.addEventListener('DOMContentLoaded', function() {
        // Initialize all charts
        initializeCharts();
        
        // Set up real-time updates
        setupRealtimeUpdates();
        
        // Set up manual refresh button
        document.getElementById('refreshData').addEventListener('click', function() {
          this.querySelector('i').classList.add('fa-spin');
          updateDashboardData(true);
        });
        
        // Set up ResizeObserver to handle chart resizing
        setupChartResizeObserver();
      });
      
      function initializeCharts() {
        // Lead Status Distribution Chart
        const ctxLeadStatus = document.getElementById('leadStatusChart').getContext('2d');
        const leadStatusData = <?= json_encode($leadStatusDistribution) ?>;
        const leadStatusLabels = leadStatusData.map(item => item.status);
        const leadStatusCounts = leadStatusData.map(item => item.count);
        const leadStatusColors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1'];
        
        chartInstances.leadStatusChart = new Chart(ctxLeadStatus, {
          type: 'doughnut',
          data: {
            labels: leadStatusLabels,
            datasets: [{
              data: leadStatusCounts,
              backgroundColor: leadStatusColors.slice(0, leadStatusLabels.length),
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'bottom'
              }
            }
          }
        });
        
        // Commission Status Chart
        const ctxCommissionStatus = document.getElementById('commissionStatusChart').getContext('2d');
        const commissionStatusData = <?= json_encode($commissionStatusDistribution) ?>;
        const commissionStatusLabels = commissionStatusData.map(item => item.status);
        const commissionStatusAmounts = commissionStatusData.map(item => parseFloat(item.total_amount));
        const commissionStatusColors = ['#ffc107', '#28a745', '#dc3545']; // pending, paid, cancelled
        
        chartInstances.commissionStatusChart = new Chart(ctxCommissionStatus, {
          type: 'pie',
          data: {
            labels: commissionStatusLabels,
            datasets: [{
              data: commissionStatusAmounts,
              backgroundColor: commissionStatusColors.slice(0, commissionStatusLabels.length),
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'bottom'
              },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    let label = context.label || '';
                    if (label) {
                      label += ': ';
                    }
                    label += '$' + context.raw.toFixed(2);
                    return label;
                  }
                }
              }
            }
          }
        });
        
        // Sales Trends Last 7 Days Chart
        const ctxLast7 = document.getElementById('salesTrendChartLast7Days').getContext('2d');
        chartInstances.salesTrendChartLast7Days = new Chart(ctxLast7, {
          type: 'line',
          data: {
            labels: <?= json_encode(array_map(fn($d) => date('M j', strtotime($d['sales_date'])), $salesTrendsLast7Days)) ?>,
            datasets: [{
              label: 'Daily Sales ($)',
              data: <?= json_encode(array_map(fn($d) => floatval($d['daily_sales']), $salesTrendsLast7Days)) ?>,
              fill: true,
              backgroundColor: 'rgba(0,123,255,0.2)',
              borderColor: 'rgba(0,123,255,1)',
              tension: 0.3,
              pointBackgroundColor: 'rgba(0,123,255,1)',
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: { mode: 'index', intersect: false }
            },
            scales: {
              y: { beginAtZero: true }
            }
          }
        });
        
        // Sales Trends Current Month Chart
        const ctxCurrentMonth = document.getElementById('salesTrendChartCurrentMonth').getContext('2d');
        chartInstances.salesTrendChartCurrentMonth = new Chart(ctxCurrentMonth, {
          type: 'line',
          data: {
            labels: <?= json_encode(array_map(fn($d) => date('M j', strtotime($d['sales_date'])), $salesTrendsCurrentMonth)) ?>,
            datasets: [{
              label: 'Daily Sales ($)',
              data: <?= json_encode(array_map(fn($d) => floatval($d['daily_sales']), $salesTrendsCurrentMonth)) ?>,
              fill: true,
              backgroundColor: 'rgba(40,167,69,0.2)',
              borderColor: 'rgba(40,167,69,1)',
              tension: 0.3,
              pointBackgroundColor: 'rgba(40,167,69,1)',
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: { mode: 'index', intersect: false }
            },
            scales: {
              y: { beginAtZero: true }
            }
          }
        });
        
        // Sales by Category Pie Chart
        const ctxPie = document.getElementById('categorySalesPieChart').getContext('2d');
        const categoryNames = <?= json_encode(array_column($categorySales, 'category_name')) ?>;
        const categoryTotals = <?= json_encode(array_column($categorySales, 'total')) ?>;
        const pieColors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1', '#fd7e14', '#20c997'];
        
        // Filter out categories with zero sales for the pie chart
        const nonZeroCategories = categoryNames.map((name, index) => ({
          name: name,
          total: categoryTotals[index]
        })).filter(item => item.total > 0);
        
        chartInstances.categorySalesPieChart = new Chart(ctxPie, {
          type: 'pie',
          data: {
            labels: nonZeroCategories.map(item => item.name),
            datasets: [{
              data: nonZeroCategories.map(item => item.total),
              backgroundColor: pieColors.slice(0, nonZeroCategories.length),
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
          }
        });
        
        // Sales by Category Bar Chart
        const ctxBar = document.getElementById('categorySalesBarChart').getContext('2d');
        const barColors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1', '#fd7e14', '#20c997'];
        chartInstances.categorySalesBarChart = new Chart(ctxBar, {
          type: 'bar',
          data: {
            labels: categoryNames,
            datasets: [{
              label: 'Sales Amount ($)',
              data: categoryTotals,
              backgroundColor: barColors.slice(0, categoryNames.length),
              borderColor: barColors.slice(0, categoryNames.length),
              borderWidth: 1,
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: {
                beginAtZero: true,
                title: {
                  display: true,
                  text: 'Sales Amount ($)'
                }
              },
              x: {
                title: {
                  display: true,
                  text: 'Category'
                }
              }
            }
          }
        });
      }
      
      function setupRealtimeUpdates() {
        // Set up polling interval for real-time updates (every 30 seconds)
        updateInterval = setInterval(function() {
          updateDashboardData(false);
        }, 30000);
        
        // Set up visibility change event to pause/resume updates when tab is not visible
        document.addEventListener('visibilitychange', function() {
          if (document.hidden) {
            clearInterval(updateInterval);
          } else {
            updateInterval = setInterval(function() {
              updateDashboardData(false);
            }, 30000);
          }
        });
      }
      
      function updateDashboardData(manualRefresh) {
        if (isUpdating) return;
        
        isUpdating = true;
        
        fetch('api/dashboard-data.php', {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(data => {
          if (data.success) {
            // Update metrics
            updateMetrics(data.metrics);
            
            // Update charts
            updateCharts(data.charts);
            
            // Update activity
            updateActivity(data.activity);
            
            // Show notification if there are changes
            if (data.hasChanges && !manualRefresh) {
              showRealtimeNotification(data.notification);
            }
            
            lastUpdateTime = Date.now();
          } else {
            console.error('Error updating dashboard:', data.message);
          }
        })
        .catch(error => {
          console.error('Error updating dashboard:', error);
        })
        .finally(() => {
          isUpdating = false;
          
          // Stop spinning animation on refresh button
          const refreshBtn = document.getElementById('refreshData');
          if (refreshBtn) {
            refreshBtn.querySelector('i').classList.remove('fa-spin');
          }
        });
      }
      
      function updateMetrics(metrics) {
        // Update lead metrics
        document.querySelector('.summary-box:nth-child(1) p').textContent = metrics.totalLeadsCount.toLocaleString();
        document.querySelector('.summary-box:nth-child(1) .summary-subtext').textContent = metrics.connectedLeadsCount.toLocaleString() + ' connected';
        
        // Update order metrics
        document.querySelector('.summary-box:nth-child(2) p').textContent = metrics.totalOrdersCount.toLocaleString();
        
        // Update sales metrics
        document.querySelector('.summary-box:nth-child(3) p').textContent = '$' + metrics.totalSalesAmount.toLocaleString(undefined, {minimumFractionDigits: 2});
        
        // Update commission metrics
        document.querySelector('.summary-box:nth-child(4) p').textContent = '$' + metrics.totalCommission.toLocaleString(undefined, {minimumFractionDigits: 2});
        let commissionSubtext = '$' + metrics.totalPaidCommission.toLocaleString(undefined, {minimumFractionDigits: 2}) + ' paid, ';
        commissionSubtext += '$' + metrics.totalPendingCommission.toLocaleString(undefined, {minimumFractionDigits: 2}) + ' pending';
        if (metrics.totalCancelledCommission > 0) {
          commissionSubtext += ', $' + metrics.totalCancelledCommission.toLocaleString(undefined, {minimumFractionDigits: 2}) + ' cancelled';
        }
        document.querySelector('.summary-box:nth-child(4) .summary-subtext').textContent = commissionSubtext;
        
        // Update notification counts
        document.querySelector('.notification-item p').textContent = 
          `You have ${metrics.recentLeadsCount} new leads and ${metrics.recentOrdersCount} orders to review`;
      }
      
      function updateCharts(charts) {
        // Update commission status chart
        if (charts.commissionStatus) {
          const commissionStatusChart = chartInstances.commissionStatusChart;
          commissionStatusChart.data.labels = charts.commissionStatus.labels;
          commissionStatusChart.data.datasets[0].data = charts.commissionStatus.data;
          commissionStatusChart.update();
          
          // Update commission status details
          const commissionStatusDetails = document.querySelector('.commission-status-details');
          commissionStatusDetails.innerHTML = '';
          
          charts.commissionStatus.details.forEach(status => {
            const statusItem = document.createElement('div');
            statusItem.className = `commission-status-item status-${status.status.toLowerCase()}`;
            statusItem.innerHTML = `
              <div class="status-label">${status.status.charAt(0).toUpperCase() + status.status.slice(1)}</div>
              <div class="status-count">${status.count} commissions</div>
              <div class="status-amount">$${parseFloat(status.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</div>
            `;
            commissionStatusDetails.appendChild(statusItem);
          });
        }
        
        // Update sales by category charts
        if (charts.categorySales) {
          const categorySalesPieChart = chartInstances.categorySalesPieChart;
          const categorySalesBarChart = chartInstances.categorySalesBarChart;
          
          // Filter out categories with zero sales for the pie chart
          const nonZeroCategories = charts.categorySales.labels.map((label, index) => ({
            label: label,
            value: charts.categorySales.data[index]
          })).filter(item => item.value > 0);
          
          categorySalesPieChart.data.labels = nonZeroCategories.map(item => item.label);
          categorySalesPieChart.data.datasets[0].data = nonZeroCategories.map(item => item.value);
          categorySalesPieChart.update();
          
          categorySalesBarChart.data.labels = charts.categorySales.labels;
          categorySalesBarChart.data.datasets[0].data = charts.categorySales.data;
          categorySalesBarChart.update();
        }
      }
      
      function updateActivity(activity) {
        // Update recent orders
        if (activity.recentOrders) {
          const ordersList = document.querySelector('section[aria-label="Recent Activity"] ul:nth-of-type(1)');
          if (ordersList) {
            ordersList.innerHTML = '';
            activity.recentOrders.forEach(order => {
              const li = document.createElement('li');
              li.className = 'activity-item';
              li.setAttribute('tabindex', '0');
              li.setAttribute('aria-label', `Order #${order.id}, ${order.name}, Status: ${order.status}, Date: ${order.date}`);
              li.innerHTML = `<strong>Order #${order.id}:</strong> ${order.name} – ${order.status} – <time datetime="${order.date}">${order.date}</time>`;
              ordersList.appendChild(li);
            });
          }
        }
        
        // Update recent leads
        if (activity.recentLeads) {
          const leadsList = document.querySelector('section[aria-label="Recent Activity"] ul:nth-of-type(2)');
          if (leadsList) {
            leadsList.innerHTML = '';
            activity.recentLeads.forEach(lead => {
              const li = document.createElement('li');
              li.className = 'activity-item';
              li.setAttribute('tabindex', '0');
              li.setAttribute('aria-label', `Lead #${lead.id}, ${lead.name}, Status: ${lead.status}, Date: ${lead.date}`);
              li.innerHTML = `<strong>Lead #${lead.id}:</strong> ${lead.name} – ${lead.status} – <time datetime="${lead.date}">${lead.date}</time>`;
              leadsList.appendChild(li);
            });
          }
        }
      }
      
      function showRealtimeNotification(notification) {
        const notificationElement = document.getElementById('realtimeNotification');
        const messageElement = document.getElementById('realtimeMessage');
        
        // Set notification type
        notificationElement.className = 'notification-item';
        if (notification.type === 'success') {
          notificationElement.classList.add('success');
        } else if (notification.type === 'warning') {
          notificationElement.classList.add('warning');
        } else if (notification.type === 'pending') {
          notificationElement.classList.add('pending');
        }
        
        // Set message
        messageElement.textContent = notification.message;
        
        // Show notification
        notificationElement.style.display = 'flex';
        
        // Hide after 5 seconds
        setTimeout(() => {
          notificationElement.style.display = 'none';
        }, 5000);
      }
      
      // Function to set up the ResizeObserver for all chart containers
      function setupChartResizeObserver() {
        // Get all chart containers
        const chartContainers = document.querySelectorAll('.chart-tab--sales-trends, .chart-tab--category-sales, .chart-tab--lead-status, .commission-status-chart');
        
        // Create a ResizeObserver to watch for size changes
        const resizeObserver = new ResizeObserver(entries => {
          for (let entry of entries) {
            // Find the canvas inside this container
            const canvas = entry.target.querySelector('canvas');
            if (canvas) {
              // Get the chart instance associated with this canvas
              const chartId = canvas.id;
              const chart = chartInstances[chartId];
              
              if (chart) {
                // Resize the chart
                chart.resize();
              }
            }
          }
        });
        
        // Observe each chart container
        chartContainers.forEach(container => {
          resizeObserver.observe(container);
        });
      }
    </script>
  <?php endif; ?>

  <script>
  document.addEventListener('DOMContentLoaded', () => {
    // Toggle dropdowns on click
    document.querySelectorAll('.dropdown > a.dropdown-toggle').forEach(toggle => {
      toggle.addEventListener('click', e => {
        e.preventDefault(); // Prevent link navigation
        const parentLi = toggle.parentElement;
        parentLi.classList.toggle('open');
      });
    });
    // Close dropdowns when clicking outside
    document.addEventListener('click', e => {
      document.querySelectorAll('li.dropdown.open').forEach(dropdown => {
        if (!dropdown.contains(e.target)) {
          dropdown.classList.remove('open');
        }
      });
    });
  });
</script>
  
</body>
</html>