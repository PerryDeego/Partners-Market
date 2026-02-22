<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==================== SESSION & AUTH ====================
session_start();
include 'includes/db_connection.php';
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}
 $partner_id = $_SESSION['partner_id'];
 $lead_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$lead_id) {
    header("Location: leads.php");
    exit;
}

// ==================== HELPER FUNCTIONS ====================
function leadStatusBadge($status)
{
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

function formatDateTime($datetime)
{
    if (!$datetime) return 'N/A';
    return date('M d, Y, g:i A', strtotime($datetime));
}

// ==================== FETCH LEAD INFO ====================
try {
    $stmt = $pdo->prepare("SELECT l.*, p.name AS product_name FROM leads l
                           LEFT JOIN products p ON l.product_id = p.id
                           WHERE l.id = ? AND l.partner_id = ?");
    $stmt->execute([$lead_id, $partner_id]);
    $lead = $stmt->fetch();

    if (!$lead) {
        die("Lead not found or access denied.");
    }

    // ==================== FETCH MESSAGES ====================
    $msgs = $pdo->prepare("SELECT m.*, a.name AS agent_name FROM messages m
                           JOIN agents a ON m.agent_id = a.id
                           WHERE m.lead_id = ? ORDER BY m.sent_at ASC");
    $msgs->execute([$lead_id]);
    $messages = $msgs->fetchAll();

    // Define lead status progression - FIXED: Use simple array instead of associative
    $statuses = [
        'New',
        'Open',
        'In Progress',
        'Open Deal',
        'Unqualified',
        'Attempted to Contact',
        'Bad Timing',
        'Contacted',
    ];
    $currentStatus = $lead['status'];
    $currentIndex = array_search($currentStatus, $statuses);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ==================== HEAD SECTION ==================== -->
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Lead Status - Partners Market" />
    <meta name="keywords" content="partners, market, lead, status" />
    <title>Lead Status - Partners Market</title>
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/lead-status.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <!-- ==================== HEADER ==================== -->
    <?php
    $pageTitle = 'Lead Status - Partners Market';
    $pageDescription = 'View and manage lead status in Partners Market.';
    $currentPage = 'lead-status';

    // Include the header
    include 'includes/header.php';
    ?>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container" role="main">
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
                </div>
            </div>

            <!-- Lead Actions Card -->
            <div class="card lead-actions">
                <h2><i class="fas fa-tasks"></i> Lead Actions</h2>
                <div class="action-buttons">
                    <button id="viewMessagesBtn" class="btn-primary">
                        <i class="fas fa-comments"></i> View All Messages
                    </button>
                    <a href="leads.php" class="btn-back">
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
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include 'includes/footer.php'; ?>

    <!-- ==================== SCRIPTS ==================== -->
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

            // Progress Tracker Enhancement
            const statusTracker = document.querySelector('.status-tracker');
            const completedSteps = document.querySelectorAll('.step.completed').length;
            const totalSteps = document.querySelectorAll('.step').length;

            // Create progress line element
            const progressLine = document.createElement('div');
            progressLine.className = 'progress-line';
            statusTracker.appendChild(progressLine);

            // Calculate and set progress line width
            if (completedSteps > 0) {
                const widthPercent = (completedSteps / (totalSteps - 1)) * 80 + 10; // 10% to 90%
                progressLine.style.width = widthPercent + '%';
            }

            // Add hover effect to steps
            const steps = document.querySelectorAll('.step');
            steps.forEach(step => {
                step.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });

                step.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add click interaction to steps (optional)
            steps.forEach((step, index) => {
                step.addEventListener('click', function() {
                    // You could add functionality here to show details about each step
                    const stepName = this.querySelector('.label').textContent;
                    console.log('Clicked on step:', stepName);
                });
            });
        });
        
    </script>

</body>

</html>