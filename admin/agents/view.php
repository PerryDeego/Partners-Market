<?php
// View agent for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Redirect to login page with the current URL as a return parameter
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../login.php?redirect=$current_url");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Set page variables
$pageTitle = 'Agent Details';
$pageDescription = 'View agent details and related information';
$currentPage = 'agents';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/agent-details.css">';

// Get admin info
try {
    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // Admin not found, clear session and redirect to login
        session_unset();
        session_destroy();
        header("Location: ../login.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("System error. Please try again later.");
}

// Get agent ID from URL
$agent_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$agent_id) {
    $_SESSION['error_message'] = 'Agent ID is required.';
    header("Location: index.php");
    exit;
}

// Fetch agent info
try {
    $stmt = $pdo->prepare("
        SELECT a.*, p.name AS partner_name 
        FROM agents a 
        JOIN partners p ON a.partner_id = p.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch();

    if (!$agent) {
        $_SESSION['error_message'] = 'Agent not found.';
        header("Location: index.php");
        exit;
    }

    // Fetch agent's products
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.agent_id = ? 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$agent_id]);
    $agentProducts = $stmt->fetchAll();

    // Fetch agent's leads
    $stmt = $pdo->prepare("
        SELECT l.*, p.name AS product_name 
        FROM leads l 
        LEFT JOIN products p ON l.product_id = p.id 
        WHERE p.agent_id = ? 
        ORDER BY l.created_at DESC LIMIT 5
    ");
    $stmt->execute([$agent_id]);
    $agentLeads = $stmt->fetchAll();

    // Fetch agent's messages
    $stmt = $pdo->prepare("
        SELECT m.*, l.customer_name 
        FROM messages m 
        JOIN leads l ON m.lead_id = l.id 
        JOIN products p ON l.product_id = p.id 
        WHERE p.agent_id = ? 
        ORDER BY m.sent_at DESC LIMIT 5
    ");
    $stmt->execute([$agent_id]);
    $agentMessages = $stmt->fetchAll();

    // Fetch agent's orders
    $stmt = $pdo->prepare("
        SELECT o.*, l.customer_name, p.name AS product_name 
        FROM orders o 
        JOIN products p ON o.product_id = p.id 
        LEFT JOIN leads l ON o.lead_id = l.id 
        WHERE p.agent_id = ? 
        ORDER BY o.order_date DESC LIMIT 5
    ");
    $stmt->execute([$agent_id]);
    $agentOrders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("System error. Please try again later.");
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Agent Details</h1>
    <p>Information for agent: <strong><?= htmlspecialchars($agent['name']) ?></strong></p>
</div>

<!-- Agent Summary -->
<div class="agent-summary">
    <div class="agent-info">
        <div class="agent-reference">
            <h2><?= htmlspecialchars($agent['name']) ?></h2>
            <div class="status-badge">
                <span class="badge-active">Active</span>
            </div>
        </div>
        <div class="contact-info">
            <h3>Contact Information</h3>
            <p class="created-date"><i class="far fa-calendar-alt"></i> Created: <?= formatDate($agent['created_at']) ?></p>
        </div>
    </div>
</div>

<div class="details-section">
    <!-- Agent Details Card -->
    <div class="card agent-details">
        <h2><i class="fas fa-user"></i> Agent Information</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Partner:</span>
                <span class="info-value"><?= htmlspecialchars($agent['partner_name']) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Email:</span>
                <span class="info-value"><?= htmlspecialchars($agent['email'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Phone:</span>
                <span class="info-value"><?= htmlspecialchars($agent['phone'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">WhatsApp:</span>
                <span class="info-value"><?= htmlspecialchars($agent['whatsapp_number'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Messaging Tool:</span>
                <span class="info-value"><?= htmlspecialchars($agent['messaging_tool'] ?? 'N/A') ?></span>
            </div>
        </div>
    </div>

    <!-- Agent Actions Card -->
    <div class="card agent-actions">
        <h2><i class="fas fa-tasks"></i> Agent Actions</h2>
        <div class="action-buttons">
            <button id="viewProductsBtn" class="btn-primary">
                <i class="fas fa-box"></i> View Products
            </button>
            <button id="viewLeadsBtn" class="btn-secondary">
                <i class="fas fa-user-friends"></i> View Leads
            </button>
            <button id="viewMessagesBtn" class="btn-secondary">
                <i class="fas fa-comments"></i> View Messages
            </button>
            <button id="viewOrdersBtn" class="btn-secondary">
                <i class="fas fa-shopping-cart"></i> View Orders
            </button>
            <a href="edit.php?id=<?= $agent_id ?>" class="btn-secondary">
                <i class="fas fa-edit"></i> Edit Agent
            </a>
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Agents
            </a>
        </div>
    </div>
</div>

<!-- Products Section -->
<div class="card products-section">
    <h2><i class="fas fa-box"></i> Associated Products</h2>
    <div class="products-list" style="max-height: 300px; overflow-y: auto;">
        <?php if ($agentProducts): ?>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agentProducts as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= htmlspecialchars($product['category_name'] ?? 'N/A') ?></td>
                            <td><?= formatCurrency($product['price']) ?></td>
                            <td><?= formatDate($product['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>No products associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Leads Section -->
<div class="card leads-section">
    <h2><i class="fas fa-user-friends"></i> Recent Leads</h2>
    <div class="leads-list" style="max-height: 300px; overflow-y: auto;">
        <?php if ($agentLeads): ?>
            <table class="leads-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agentLeads as $lead): ?>
                        <tr>
                            <td><?= htmlspecialchars($lead['customer_name']) ?></td>
                            <td><?= htmlspecialchars($lead['product_name'] ?? 'N/A') ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $lead['status'])) ?>">
                                    <?= htmlspecialchars($lead['status']) ?>
                                </span>
                            </td>
                            <td><?= formatDate($lead['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <p>No leads associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Messages Section -->
<div class="card messages-section">
    <h2><i class="fas fa-comments"></i> Recent Messages</h2>
    <div class="messages-list" style="max-height: 300px; overflow-y: auto;">
        <?php if ($agentMessages): ?>
            <?php foreach ($agentMessages as $message): ?>
                <article class="message-card">
                    <div class="message-header">
                        <strong>Customer: <?= htmlspecialchars($message['customer_name']) ?></strong>
                        <span class="channel-label"><?= htmlspecialchars($message['channel']) ?></span>
                        <time datetime="<?= htmlspecialchars($message['sent_at']) ?>"><?= formatDate($message['sent_at']) ?></time>
                    </div>
                    <p class="message-text"><?= nl2br(htmlspecialchars($message['message_text'])) ?></p>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No messages associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Orders Section -->
<div class="card orders-section">
    <h2><i class="fas fa-shopping-cart"></i> Recent Orders</h2>
    <div class="orders-list" style="max-height: 300px; overflow-y: auto;">
        <?php if ($agentOrders): ?>
            <?php foreach ($agentOrders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-reference">
                            <?= htmlspecialchars($order['order_reference'] ?? 'N/A') ?>
                        </div>
                        <div class="order-date">
                            <?= formatDate($order['order_date']) ?>
                        </div>
                    </div>
                    <div class="order-details">
                        <div class="order-detail-item">
                            <span class="order-detail-label">Customer</span>
                            <span class="order-detail-value"><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="order-detail-item">
                            <span class="order-detail-label">Product</span>
                            <span class="order-detail-value"><?= htmlspecialchars($order['product_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="order-detail-item">
                            <span class="order-detail-label">Status</span>
                            <span class="order-detail-value">
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>">
                                    <?= htmlspecialchars($order['status']) ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <p>No orders associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for All Products -->
<div id="productsModal" class="modal" aria-hidden="true">
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="productsModalHeading">
        <span class="close-button" id="closeProductsModal" role="button" aria-label="Close modal">&times;</span>
        <h2 id="productsModalHeading"><i class="fas fa-box"></i> All Products</h2>
        <?php if ($agentProducts): ?>
            <div class="products-list">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agentProducts as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['name']) ?></td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'N/A') ?></td>
                                <td><?= formatCurrency($product['price']) ?></td>
                                <td><?= formatDate($product['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>No products associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for All Leads -->
<div id="leadsModal" class="modal" aria-hidden="true">
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="leadsModalHeading">
        <span class="close-button" id="closeLeadsModal" role="button" aria-label="Close modal">&times;</span>
        <h2 id="leadsModalHeading"><i class="fas fa-user-friends"></i> All Leads</h2>
        <?php if ($agentLeads): ?>
            <div class="leads-list">
                <table class="leads-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agentLeads as $lead): ?>
                            <tr>
                                <td><?= htmlspecialchars($lead['customer_name']) ?></td>
                                <td><?= htmlspecialchars($lead['product_name'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $lead['status'])) ?>">
                                        <?= htmlspecialchars($lead['status']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($lead['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <p>No leads associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for All Messages -->
<div id="messagesModal" class="modal" aria-hidden="true">
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="messagesModalHeading">
        <span class="close-button" id="closeMessagesModal" role="button" aria-label="Close modal">&times;</span>
        <h2 id="messagesModalHeading"><i class="fas fa-comments"></i> All Messages</h2>
        <?php if ($agentMessages): ?>
            <div class="messages-list">
                <?php foreach ($agentMessages as $message): ?>
                    <article class="message-card">
                        <div class="message-header">
                            <strong>Customer: <?= htmlspecialchars($message['customer_name']) ?></strong>
                            <span class="channel-label"><?= htmlspecialchars($message['channel']) ?></span>
                            <time datetime="<?= htmlspecialchars($message['sent_at']) ?>"><?= formatDate($message['sent_at']) ?></time>
                        </div>
                        <p class="message-text"><?= nl2br(htmlspecialchars($message['message_text'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No messages associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for All Orders -->
<div id="ordersModal" class="modal" aria-hidden="true">
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="ordersModalHeading">
        <span class="close-button" id="closeOrdersModal" role="button" aria-label="Close modal">&times;</span>
        <h2 id="ordersModalHeading"><i class="fas fa-shopping-cart"></i> All Orders</h2>
        <?php if ($agentOrders): ?>
            <div class="orders-list">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order Reference</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Order Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agentOrders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_reference'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($order['product_name'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($order['order_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <p>No orders associated with this agent.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Products Modal
        const productsModal = document.getElementById('productsModal');
        const productsBtn = document.getElementById('viewProductsBtn');
        const closeProductsModal = document.getElementById('closeProductsModal');

        if (productsBtn) {
            productsBtn.onclick = function() {
                productsModal.setAttribute('aria-hidden', 'false');
            };
        }

        if (closeProductsModal) {
            closeProductsModal.onclick = function() {
                productsModal.setAttribute('aria-hidden', 'true');
            };
        }

        // Leads Modal
        const leadsModal = document.getElementById('leadsModal');
        const leadsBtn = document.getElementById('viewLeadsBtn');
        const closeLeadsModal = document.getElementById('closeLeadsModal');

        if (leadsBtn) {
            leadsBtn.onclick = function() {
                leadsModal.setAttribute('aria-hidden', 'false');
            };
        }

        if (closeLeadsModal) {
            closeLeadsModal.onclick = function() {
                leadsModal.setAttribute('aria-hidden', 'true');
            };
        }

        // Messages Modal
        const messagesModal = document.getElementById('messagesModal');
        const messagesBtn = document.getElementById('viewMessagesBtn');
        const closeMessagesModal = document.getElementById('closeMessagesModal');

        if (messagesBtn) {
            messagesBtn.onclick = function() {
                messagesModal.setAttribute('aria-hidden', 'false');
            };
        }

        if (closeMessagesModal) {
            closeMessagesModal.onclick = function() {
                messagesModal.setAttribute('aria-hidden', 'true');
            };
        }

        // Orders Modal
        const ordersModal = document.getElementById('ordersModal');
        const ordersBtn = document.getElementById('viewOrdersBtn');
        const closeOrdersModal = document.getElementById('closeOrdersModal');

        if (ordersBtn) {
            ordersBtn.onclick = function() {
                ordersModal.setAttribute('aria-hidden', 'false');
            };
        }

        if (closeOrdersModal) {
            closeOrdersModal.onclick = function() {
                ordersModal.setAttribute('aria-hidden', 'true');
            };
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target === productsModal) {
                productsModal.setAttribute('aria-hidden', 'true');
            }
            if (event.target === leadsModal) {
                leadsModal.setAttribute('aria-hidden', 'true');
            }
            if (event.target === messagesModal) {
                messagesModal.setAttribute('aria-hidden', 'true');
            }
            if (event.target === ordersModal) {
                ordersModal.setAttribute('aria-hidden', 'true');
            }
        };
    });
</script>