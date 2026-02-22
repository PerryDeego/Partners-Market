<?php
// View Lead for admin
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

// Include functions
include '../includes/functions.php';

// Set page variables
 $pageTitle = 'Lead Details';
 $pageDescription = 'View and manage lead details';
 $currentPage = 'leads';

// Add page-specific CSS
 $pageStyles = '<link rel="stylesheet" href="../assets/css/lead-details.css">';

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

// Get lead ID from URL
 $lead_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$lead_id) {
    $_SESSION['error_message'] = 'Invalid lead ID';
    header("Location: index.php");
    exit;
}

// Helper functions
function leadStatusBadge($status) {
      $map = [
        'New' => 'badge-new',
        'Open' => 'badge-open',
        'In Progress' => 'badge-in-progress',
        'Open Deal' => 'badge-open-deal',
        'Unqualified' => 'badge-unqualified',
        'Attempted to Contact' => 'badge-attempted-contact',
        'Contacted' => 'badge-contacted',
        'Bad Timing' => 'badge-bad-timing',
    ];
    $class = $map[$status] ?? 'badge-default';
    return "<span class=\"$class\">" . htmlspecialchars(str_replace('-', ' ', $status)) . "</span>";
}

function formatDateTime($datetime) {
    if (!$datetime) return 'N/A';
    return date('M d, Y, g:i A', strtotime($datetime));
}

// Fetch lead info
try {
    $stmt = $pdo->prepare("
        SELECT l.*, p.name AS product_name, pt.name AS partner_name
        FROM leads l
        LEFT JOIN products p ON l.product_id = p.id
        LEFT JOIN partners pt ON l.partner_id = pt.id
        WHERE l.id = ?
    ");
    $stmt->execute([$lead_id]);
    $lead = $stmt->fetch();
    
    if (!$lead) {
        $_SESSION['error_message'] = 'Lead not found';
        header("Location: index.php");
        exit;
    }

    // Fetch messages
    $stmt = $pdo->prepare("
        SELECT m.*, a.name AS agent_name 
        FROM messages m
        JOIN agents a ON m.agent_id = a.id
        WHERE m.lead_id = ? 
        ORDER BY m.sent_at ASC
    ");
    $stmt->execute([$lead_id]);
    $messages = $stmt->fetchAll();

    // Define lead status progression
    $statuses = ['New', 'In Progress', 'Closed-Won', 'Closed-Lost'];
    $currentStatus = $lead['status'];
    $currentIndex = array_search($currentStatus, $statuses);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("System error. Please try again later.");
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1><i class='fas fa-address-book'></i> Lead Details</h1>
    <p>Tracking information for lead: <strong><?= htmlspecialchars($lead['customer_name']) ?></strong></p>
</div>

<!-- Status Tracker -->
<div class="status-tracker">
    <?php foreach ($statuses as $index => $status): ?>
        <div class="step <?php 
                          if ($index < $currentIndex) echo 'completed';
                          if ($index === $currentIndex) echo 'active';
                          ?>" data-step="<?= htmlspecialchars($status) ?>">
            <div class="circle"></div>
            <div class="label"><?= htmlspecialchars(str_replace('-', ' ', $status)) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Lead Summary -->
<div class="lead-summary">
    <div class="lead-info">
        <div class="lead-reference">
            <h2><?= htmlspecialchars($lead['customer_name']) ?></h2>
            <div class="status-badge"><?= leadStatusBadge($lead['status']) ?></div>
        </div>
        <div class="product-info">
            <h3><?= htmlspecialchars($lead['product_name'] ?? 'Product') ?></h3>
            <p>Partner: <?= htmlspecialchars($lead['partner_name'] ?? 'N/A') ?></p>
            <p>Lead ID: <?= htmlspecialchars($lead['id']) ?></p>
            <p class="created-date"><i class="far fa-calendar-alt"></i> <?= formatDateTime($lead['created_at']) ?></p>
        </div>
    </div>
</div>

<div class="details-section">
    <!-- Lead Details Card -->
    <div class="card lead-details">
        <h2><i class="fas fa-user"></i> Lead Information</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Email:</span>
                <span class="info-value"><?= htmlspecialchars($lead['customer_email'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Phone:</span>
                <span class="info-value"><?= htmlspecialchars($lead['customer_phone'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Status:</span>
                <span class="info-value"><?= leadStatusBadge($lead['status']) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Product:</span>
                <span class="info-value"><?= htmlspecialchars($lead['product_name'] ?? 'N/A') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Partner:</span>
                <span class="info-value"><?= htmlspecialchars($lead['partner_name'] ?? 'N/A') ?></span>
            </div>
        </div>
    </div>

    <!-- Lead Actions Card -->
    <div class="card lead-actions">
        <h2><i class="fas fa-tasks"></i> Lead Actions</h2>
        <div class="action-buttons">
            <button id="viewMessagesBtn" class="btn btn-primary">
                <i class="fas fa-comments"></i> View All Messages
            </button>
            <a href="edit.php?id=<?= $lead_id ?>" class="btn btn-secondary">
                <i class="fas fa-edit"></i> Edit Lead
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Leads
            </a>
        </div>
    </div>
</div>

<!-- Messages Section -->
<div class="card messages-section">
    <h2><i class="fas fa-comments"></i> Recent Messages</h2>
    <div class="message-list" style="max-height: 300px; overflow-y: auto;">
        <?php if ($messages): ?>
            <?php foreach ($messages as $msg): ?>
                <article class="message-card">
                    <div class="message-header">
                        <strong><?= htmlspecialchars($msg['agent_name']) ?></strong>
                        <span class="channel-label"><?= htmlspecialchars($msg['channel']) ?></span>
                        <time datetime="<?= htmlspecialchars($msg['sent_at']) ?>"><?= formatDateTime($msg['sent_at']) ?></time>
                    </div>
                    <p class="message-text"><?= nl2br(htmlspecialchars($msg['message_text'])) ?></p>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No messages yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for All Messages -->
<div id="messagesModal" class="modal" aria-hidden="true">
    <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="messagesModalHeading">
        <span class="close-button" id="closeMessagesModal" role="button" aria-label="Close modal">&times;</span>
        <h2 id="messagesModalHeading"><i class="fas fa-comments"></i> All Messages</h2>
        <?php if ($messages): ?>
            <div class="message-list">
                <?php foreach ($messages as $msg): ?>
                    <article class="message-card">
                        <div class="message-header">
                            <strong><?= htmlspecialchars($msg['agent_name']) ?></strong>
                            <span class="channel-label"><?= htmlspecialchars($msg['channel']) ?></span>
                            <time datetime="<?= htmlspecialchars($msg['sent_at']) ?>"><?= formatDateTime($msg['sent_at']) ?></time>
                        </div>
                        <p class="message-text"><?= nl2br(htmlspecialchars($msg['message_text'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No messages available for this lead.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Messages Modal
    const messagesModal = document.getElementById('messagesModal');
    const messagesBtn = document.getElementById('viewMessagesBtn');
    const closeMessagesModal = document.getElementById('closeMessagesModal');
    
    // Messages Modal Controls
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
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target === messagesModal) {
            messagesModal.setAttribute('aria-hidden', 'true');
        }
    };
});
</script>

<?php include '../includes/footer.php'; ?>