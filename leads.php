<?php
// leads.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $lead_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($lead_id) {
        try {
            // Verify the lead belongs to the current partner
            $stmt = $pdo->prepare("SELECT id FROM leads WHERE id = ? AND partner_id = ?");
            $stmt->execute([$lead_id, $_SESSION['partner_id']]);
            $lead = $stmt->fetch();

            if ($lead) {
                // Delete the lead
                $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
                $stmt->execute([$lead_id]);

                $_SESSION['success_message'] = 'Lead deleted successfully.';
                header("Location: leads.php");
                exit;
            } else {
                $_SESSION['error_message'] = 'Lead not found or access denied.';
                header("Location: leads.php");
                exit;
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
            header("Location: leads.php");
            exit;
        }
    } else {
        $_SESSION['error_message'] = 'Invalid lead ID.';
        header("Location: leads.php");
        exit;
    }
}

$partner_id = $_SESSION['partner_id'];
$filterStatus = $_GET['status'] ?? '';

// Validate filterStatus against allowed statuses
$valid_statuses = ['New', 'Open', 'In Progress', 'Open deal', 'Unqualified', 'Attempted to contact', 'Connected', 'Bad timing'];
if ($filterStatus !== '' && !in_array($filterStatus, $valid_statuses, true)) {
    $filterStatus = '';
}

// Pagination setup
$leadsPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $leadsPerPage;

// Count total leads for pagination
$countSql = "SELECT COUNT(*) FROM leads l WHERE l.partner_id = ?";
$countParams = [$partner_id];
if (!empty($filterStatus)) {
    $countSql .= " AND l.status = ?";
    $countParams[] = $filterStatus;
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$totalLeads = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalLeads / $leadsPerPage);

// Fetch leads with pagination
$sql = "
    SELECT 
        l.id AS lead_id,
        l.customer_name,
        l.customer_email,
        l.customer_phone,
        l.status,
        l.created_at,
        p.id AS product_id,
        p.name AS product_name
    FROM leads l
    LEFT JOIN products p ON l.product_id = p.id
    WHERE l.partner_id = ?";
$params = [$partner_id];
if (!empty($filterStatus)) {
    $sql .= " AND l.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $leadsPerPage;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

// Status options
$statuses = $valid_statuses;

// Fetch products
$productsStmt = $pdo->prepare("SELECT id, name FROM products ORDER BY name");
$productsStmt->execute();
$products = $productsStmt->fetchAll();

// Helper: Status Badge
function formatLeadStatusBadge($status)
{
    $colors = [
        'New' => 'badge-new',
        'Open' => 'badge-open',
        'In Progress' => 'badge-in-progress',
        'Open deal' => 'badge-open-deal',
        'Unqualified' => 'badge-unqualified',
        'Attempted to contact' => 'badge-attempted-contact',
        'Connected' => 'badge-connected',
        'Bad timing' => 'badge-bad-timing',
    ];
    $class = $colors[$status] ?? 'badge-default';
    return "<span class=\"$class\">" . htmlspecialchars($status) . "</span>";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Leads - Partners Market</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/leads.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $currentPage = 'leads';

    // Include the header
    include 'includes/header.php';
    ?>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container">
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message" role="alert" aria-live="polite" id="successMessage">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" id="closeSuccessBtn" aria-label="Close success message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-message" role="alert" aria-live="assertive" id="errorMessage">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" id="closeErrorBtn" aria-label="Close error message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <h1><i class="fas fa-address-book"></i> Manage Leads</h1>

        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-address-book"></i> Manage Leads</h1>

            <p>Track and manage all your leads in one place</p>

            <!-- Quick Stats Cards -->
            <div class="stats-cards">
                <?php
                // Calculate counts for each status
                $statusCounts = [
                    'New' => 0,
                    'Open' => 0,
                    'In Progress' => 0,
                    'Open deal' => 0,
                    'Unqualified' => 0,
                    'Attempted to contact' => 0,
                    'Connected' => 0,
                    'Bad timing' => 0
                ];

                // Get counts from database
                $countSql = "SELECT l.status, COUNT(*) as count FROM leads l 
                 WHERE l.partner_id = ? GROUP BY l.status";
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute([$partner_id]);
                $counts = $countStmt->fetchAll();

                // Update counts array with actual values
                foreach ($counts as $count) {
                    if (isset($statusCounts[$count['status']])) {
                        $statusCounts[$count['status']] = (int)$count['count'];
                    }
                }
                ?>

                <div class="stats-card new">
                    <div class="stats-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">New</div>
                        <div class="stats-number"><?= $statusCounts['New'] ?></div>
                    </div>
                </div>

                <div class="stats-card open">
                    <div class="stats-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Open</div>
                        <div class="stats-number"><?= $statusCounts['Open'] ?></div>
                    </div>
                </div>

                <div class="stats-card in-progress">
                    <div class="stats-icon">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">In Progress</div>
                        <div class="stats-number"><?= $statusCounts['In Progress'] ?></div>
                    </div>
                </div>

                <div class="stats-card open-deal">
                    <div class="stats-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Open Deal</div>
                        <div class="stats-number"><?= $statusCounts['Open deal'] ?></div>
                    </div>
                </div>

                <div class="stats-card unqualified">
                    <div class="stats-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Unqualified</div>
                        <div class="stats-number"><?= $statusCounts['Unqualified'] ?></div>
                    </div>
                </div>

                <div class="stats-card attempted-contact">
                    <div class="stats-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Attempted to Contact</div>
                        <div class="stats-number"><?= $statusCounts['Attempted to contact'] ?></div>
                    </div>
                </div>

                <div class="stats-card connected">
                    <div class="stats-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Connected</div>
                        <div class="stats-number"><?= $statusCounts['Connected'] ?></div>
                    </div>
                </div>

                <div class="stats-card bad-timing">
                    <div class="stats-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-title">Bad Timing</div>
                        <div class="stats-number"><?= $statusCounts['Bad timing'] ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="leads-management">
            <!-- Modern Filter Section -->
            <section class="filter-section">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Lead Filters</h3>
                    <button id="toggleFilters" class="btn-toggle" aria-expanded="true">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>
                <div class="filter-card" id="filterContent">
                    <form method="get" action="leads.php" class="leads-filter" id="filterForm">
                        <div class="form-group">
                            <label for="status">
                                <i class="fas fa-list"></i> Status
                            </label>
                            <div class="select-wrapper">
                                <select id="status" name="status" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <?php foreach ($statuses as $statusOption): ?>
                                        <option value="<?= htmlspecialchars($statusOption) ?>" <?= ($filterStatus === $statusOption) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($statusOption) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fas fa-chevron-down select-icon"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="dynamicFilter">
                                <i class="fas fa-search"></i> Search
                            </label>
                            <input type="text" id="dynamicFilter" placeholder="Search by name, email, phone..." aria-label="Search Leads" />
                        </div>
                        <div class="form-group">
                            <a href="submit-lead.php" class="btn btn-primary" role="button" aria-label="Submit New Lead">
                                <i class="fas fa-plus"></i> Add Lead
                            </a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <!-- Leads Table -->
        <?php if (empty($leads)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No leads found.</p>
            </div>
        <?php else: ?>
            <div class="table-sm">
                <table class="leads-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowNumber = ($page - 1) * $leadsPerPage + 1;
                        foreach ($leads as $lead):
                        ?>
                            <tr
                                data-customer-email="<?= htmlspecialchars($lead['customer_email']) ?>"
                                data-customer-phone="<?= htmlspecialchars($lead['customer_phone']) ?>"
                                data-product-id="<?= (int)$lead['product_id'] ?>"
                                data-status="<?= htmlspecialchars($lead['status']) ?>"
                                data-customer-name="<?= htmlspecialchars($lead['customer_name']) ?>"
                                data-lead-id="<?= (int)$lead['lead_id'] ?>">
                                <td data-label="No."><?= $rowNumber ?></td>
                                <td data-label="Customer"><?= htmlspecialchars($lead['customer_name']) ?></td>
                                <td data-label="Product"><?= htmlspecialchars($lead['product_name'] ?? 'N/A') ?></td>
                                <td data-label="Status"><?= formatLeadStatusBadge($lead['status']) ?></td>
                                <td data-label="Created At"><?= htmlspecialchars($lead['created_at']) ?></td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <a href="#" class="btn-action btn-edit" data-lead-id="<?= $lead['lead_id'] ?>" title="Edit Lead" aria-label="Edit Lead">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="lead-status.php?id=<?= urlencode($lead['lead_id']) ?>" class="btn-action btn-info" title="Lead Status" aria-label="Lead Status">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        <a href="#" class="btn-action btn-delete" title="Delete" aria-label="Delete Lead" data-lead-id="<?= (int)$lead['lead_id'] ?>" data-lead-name="<?= htmlspecialchars($lead['customer_name']) ?>">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php
                            $rowNumber++;
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination" role="navigation" aria-label="Pagination Navigation">
                <?php if ($page > 1): ?>
                    <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $page - 1 ?>" class="page-link">Prev</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $i ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?status=<?= urlencode($filterStatus) ?>&amp;page=<?= $page + 1 ?>" class="page-link">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Include your modal for editing leads -->
        <?php include 'modals/edit-lead-modal.php'; ?>

    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Inline JavaScript for interactivity -->
    <script>
        // Filter toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleFilters');
            const filterCard = document.getElementById('filterContent');

            if (toggleBtn && filterCard) {
                toggleBtn.addEventListener('click', function() {
                    filterCard.classList.toggle('collapsed');
                    toggleBtn.classList.toggle('collapsed');
                });
            }

            // Toggle advanced filters
            document.querySelectorAll('.advanced-filters-toggle').forEach(button => {
                button.addEventListener('click', function() {
                    const advancedFilters = this.closest('.advanced-filters');
                    advancedFilters.classList.toggle('expanded');
                });
            });

            // Clear filters
            document.querySelectorAll('.clear-filters').forEach(button => {
                button.addEventListener('click', function() {
                    // Reset form
                    const form = document.getElementById('filterForm');
                    if (form) {
                        form.reset();
                        form.submit();
                    }
                });
            });

            // Close buttons for messages
            document.addEventListener('click', e => {
                if (e.target.matches('#closeSuccessBtn')) {
                    document.getElementById('successMessage')?.remove();
                }
                if (e.target.matches('#closeErrorBtn')) {
                    document.getElementById('errorMessage')?.remove();
                }
            });

            // Modal and form fields
            const modal = document.getElementById('editLeadModal');
            const closeModalBtn = document.getElementById('closeEditModal');
            const cancelModalBtn = document.getElementById('cancelEditModal');
            const modalLeadId = document.getElementById('modalLeadId');
            const modalCustomerName = document.getElementById('modalCustomerName');
            const modalCustomerEmail = document.getElementById('modalCustomerEmail');
            const modalCustomerPhone = document.getElementById('modalCustomerPhone');
            const modalProductId = document.getElementById('modalProductId');
            const modalStatus = document.getElementById('modalStatus');

            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const row = btn.closest('tr');
                    // Data from row attributes
                    const leadId = row.getAttribute('data-lead-id');
                    const customerName = row.getAttribute('data-customer-name') || '';
                    const customerEmail = row.getAttribute('data-customer-email') || '';
                    const customerPhone = row.getAttribute('data-customer-phone') || '';
                    const productId = row.getAttribute('data-product-id') || '';
                    const status = row.getAttribute('data-status') || '';

                    modalLeadId.value = leadId;
                    modalCustomerName.value = customerName;
                    modalCustomerEmail.value = customerEmail;
                    modalCustomerPhone.value = customerPhone;
                    modalProductId.value = productId;
                    modalStatus.value = status;

                    modal.style.display = 'flex';
                    modal.setAttribute('aria-hidden', 'false');

                    // Focus on first input for accessibility
                    modalCustomerName.focus();

                    // Trap focus inside modal
                    trapFocus(modal);
                });
            });

            // Close modal handlers
            closeModalBtn.onclick = () => closeModal();
            cancelModalBtn.onclick = () => closeModal();

            window.onclick = event => {
                if (event.target === modal) {
                    closeModal();
                }
            };

            window.addEventListener('keydown', event => {
                if (event.key === 'Escape' && modal.style.display === 'flex') {
                    closeModal();
                }
            });

            function closeModal() {
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
                releaseFocusTrap();
            }

            // Focus trap implementation
            let focusableEls = [];
            let firstFocusableEl = null;
            let lastFocusableEl = null;

            function trapFocus(element) {
                focusableEls = element.querySelectorAll('a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1]")');
                if (focusableEls.length === 0) return;
                firstFocusableEl = focusableEls[0];
                lastFocusableEl = focusableEls[focusableEls.length - 1];
                element.addEventListener('keydown', handleFocusTrap);
            }

            function releaseFocusTrap() {
                modal.removeEventListener('keydown', handleFocusTrap);
            }

            function handleFocusTrap(e) {
                if (e.key !== 'Tab') return;
                if (e.shiftKey) { // shift + tab
                    if (document.activeElement === firstFocusableEl) {
                        e.preventDefault();
                        lastFocusableEl.focus();
                    }
                } else { // tab
                    if (document.activeElement === lastFocusableEl) {
                        e.preventDefault();
                        firstFocusableEl.focus();
                    }
                }
            }

            // Client-side dynamic filtering
            const searchInput = document.getElementById('dynamicFilter');
            const tableRows = document.querySelectorAll('table tbody tr');

            searchInput.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase();
                tableRows.forEach(row => {
                    const customer = row.querySelector('td[data-label="Customer"]').innerText.toLowerCase();
                    const product = row.querySelector('td[data-label="Product"]').innerText.toLowerCase();
                    const status = row.getAttribute('data-status').toLowerCase();
                    const customerEmail = row.getAttribute('data-customer-email').toLowerCase();
                    const customerPhone = row.getAttribute('data-customer-phone').toLowerCase();
                    const createdAt = row.querySelector('td[data-label="Created At"]').innerText.toLowerCase();

                    if (
                        customer.includes(query) ||
                        product.includes(query) ||
                        status.includes(query) ||
                        customerEmail.includes(query) ||
                        customerPhone.includes(query) ||
                        createdAt.includes(query)
                    ) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });

            // Delete functionality
            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const leadId = this.getAttribute('data-lead-id');
                    const leadName = this.getAttribute('data-lead-name');

                    // Create confirmation modal
                    const modal = document.createElement('div');
                    modal.className = 'delete-modal';
                    modal.innerHTML = `
            <div class="delete-modal-content">
                <div class="delete-modal-header">
                    <h3>Confirm Delete</h3>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="delete-modal-body">
                    <p>Are you sure you want to delete this lead?</p>
                    <p><strong>${leadName || 'Unknown'}</strong></p>
                    <p>This action cannot be undone.</p>
                </div>
                <div class="delete-modal-footer">
                    <button class="btn btn-secondary cancel-delete">Cancel</button>
                    <button class="btn btn-danger confirm-delete" data-lead-id="${leadId}">Delete</button>
                </div>
            </div>
        `;

                    document.body.appendChild(modal);

                    // Show modal with animation
                    setTimeout(() => {
                        modal.classList.add('show');
                    }, 10);

                    // Handle close button
                    modal.querySelector('.close-modal').addEventListener('click', function() {
                        closeModal();
                    });

                    // Handle cancel button
                    modal.querySelector('.cancel-delete').addEventListener('click', function() {
                        closeModal();
                    });

                    // Handle confirm delete button
                    modal.querySelector('.confirm-delete').addEventListener('click', function() {
                        const id = this.getAttribute('data-lead-id');

                        // Show loading state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                        this.disabled = true;

                        // Send delete request
                        fetch(`leads.php?action=delete&id=${id}`, {
                                method: 'GET'
                            })
                            .then(response => response.text())
                            .then(html => {
                                // Close modal
                                closeModal();

                                // Show success message before reloading
                                const successDiv = document.createElement('div');
                                successDiv.className = 'success-message';
                                successDiv.setAttribute('role', 'alert');
                                successDiv.setAttribute('aria-live', 'polite');
                                successDiv.innerHTML = `
                    <i class="fas fa-check-circle"></i>
                    Lead deleted successfully.
                    <button type="button" id="closeSuccessBtn" aria-label="Close success message" class="close-btn">&times;</button>
                `;

                                // Add success message to the page
                                document.querySelector('main').insertBefore(successDiv, document.querySelector('main').firstChild);

                                // Auto-hide success message after 5 seconds
                                setTimeout(() => {
                                    if (successDiv && successDiv.parentNode) {
                                        successDiv.style.transition = 'opacity 0.5s ease';
                                        successDiv.style.opacity = '0';
                                        setTimeout(() => {
                                            if (successDiv.parentNode) {
                                                successDiv.parentNode.removeChild(successDiv);
                                            }
                                        }, 300);
                                    }
                                }, 5000);

                                // Close success message button
                                const closeBtn = document.getElementById('closeSuccessBtn');
                                if (closeBtn) {
                                    closeBtn.addEventListener('click', () => {
                                        successDiv.style.transition = 'opacity 0.5s ease';
                                        successDiv.style.opacity = '0';
                                        setTimeout(() => {
                                            if (successDiv.parentNode) {
                                                successDiv.parentNode.removeChild(successDiv);
                                            }
                                        }, 300);
                                    });
                                }

                                // Reload the page after a short delay to show the message
                                setTimeout(() => {
                                    window.location.href = 'leads.php';
                                }, 1000);
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                // Show error message
                                this.innerHTML = 'Delete';
                                this.disabled = false;

                                const errorDiv = document.createElement('div');
                                errorDiv.className = 'error-message';
                                errorDiv.innerHTML = 'An error occurred while deleting the lead. Please try again.';
                                modal.querySelector('.delete-modal-body').appendChild(errorDiv);

                                setTimeout(() => {
                                    closeModal();
                                }, 3000);
                            });
                    });

                    // Close modal when clicking outside
                    modal.addEventListener('click', function(e) {
                        if (e.target === modal) {
                            closeModal();
                        }
                    });

                    // Function to close modal
                    function closeModal() {
                        modal.classList.remove('show');
                        setTimeout(() => {
                            document.body.removeChild(modal);
                        }, 300);
                    }
                });
            });


        });
    </script>

</body>

</html>