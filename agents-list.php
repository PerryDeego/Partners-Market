<?php
// agents-list.php
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Initialize variables
 $partner_id = $_SESSION['partner_id'];
 $errors = [];
 $success = false;

// Get search query if exists
 $searchQuery = $_GET['search'] ?? '';

 // Pagination setup
 $agentsPerPage = 6;
 $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
 $offset = ($page - 1) * $agentsPerPage;

// Handle edit action
if (isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['agent_id'])) {
    $agent_id = filter_input(INPUT_POST, 'agent_id', FILTER_VALIDATE_INT);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $messaging_tool = trim($_POST['messaging_tool'] ?? '');
    
    // Validate required fields
    if (empty($name)) {
        $errors[] = 'Agent name is required.';
    }
    
    if (!$agent_id) {
        $errors[] = 'Invalid agent ID.';
    }
    
    // Validate email if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    // Validate messaging tool if provided
    if (!empty($messaging_tool) && !in_array($messaging_tool, ['WhatsApp', 'Telegram', 'SMS', 'Email'])) {
        $errors[] = 'Please select a valid messaging tool.';
    }
    
    // Proceed if no errors
    if (empty($errors)) {
        try {
            // Verify the agent belongs to the current partner
            $stmt = $pdo->prepare("SELECT id FROM agents WHERE id = ? AND partner_id = ?");
            $stmt->execute([$agent_id, $partner_id]);
            $agent = $stmt->fetch();
            
            if ($agent) {
                // Update the agent
                $stmt = $pdo->prepare("
                    UPDATE agents 
                    SET name = ?, email = ?, phone = ?, whatsapp_number = ?, messaging_tool = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone, $whatsapp_number, $messaging_tool, $agent_id]);
                $_SESSION['success_message'] = 'Agent updated successfully.';
                header("Location: agents-list.php");
                exit;
            } else {
                $errors[] = 'Agent not found or access denied.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get total count of agents for pagination
try {
    $countSql = "
        SELECT COUNT(*) as total 
        FROM agents a 
        WHERE a.partner_id = ?
    ";
    $countParams = [$partner_id];
    
    // Add search condition if search query is provided
    if (!empty($searchQuery)) {
        $countSql .= " AND (a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ? OR a.whatsapp_number LIKE ?)";
        $searchTerm = '%' . $searchQuery . '%';
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
    }
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $totalAgents = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalAgents / $agentsPerPage);
    
    // Make sure page is within valid range
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
        $offset = ($page - 1) * $agentsPerPage;
    }
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
    $totalPages = 1;
}

// Fetch agents for this partner with search filter and pagination
try {
    $sql = "
        SELECT a.*, p.name as partner_name 
        FROM agents a 
        JOIN partners p ON a.partner_id = p.id 
        WHERE a.partner_id = ?
    ";
    $params = [$partner_id];
    
    // Add search condition if search query is provided
    if (!empty($searchQuery)) {
        $sql .= " AND (a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ? OR a.whatsapp_number LIKE ?)";
        $searchTerm = '%' . $searchQuery . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY a.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $agentsPerPage;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
    $agents = []; // Initialize empty array to prevent errors
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $agent_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($agent_id) {
        try {
            // Verify the agent belongs to the current partner
            $stmt = $pdo->prepare("SELECT id FROM agents WHERE id = ? AND partner_id = ?");
            $stmt->execute([$agent_id, $partner_id]);
            $agent = $stmt->fetch();
            if ($agent) {
                // Delete the agent
                $stmt = $pdo->prepare("DELETE FROM agents WHERE id = ?");
                $stmt->execute([$agent_id]);
                $_SESSION['success_message'] = 'Agent deleted successfully.';
                header("Location: agents-list.php");
                exit;
            } else {
                $errors[] = 'Agent not found or access denied.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $errors[] = 'Invalid agent ID.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Agents List - Partners Market</title>
    <meta name="description" content="Manage your agents in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/agents-list.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }
        
        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            transition: all 0.2s;
        }
        
        .page-link:hover {
            background-color: #f5f5f5;
            border-color: #007bff;
        }
        
        .page-link.current {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
    </style>
</head>

<body>
    <?php
    $pageTitle = 'Agents List - Partners Market';
    $pageDescription = 'Manage your agents in Partners Market.';
    $currentPage = 'agents-list';

    // Header Include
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
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-list" role="alert" aria-live="assertive">
                <i class="fas fa-exclamation-triangle"></i>
                <div><?= $_SESSION['error_message'] ?></div>
                <button type="button" id="closeErrorBtn" aria-label="Close error message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message" id="successMessage" role="alert" aria-live="polite">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" id="closeSuccessBtn" aria-label="Close success message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <h1><i class="fas fa-users"></i> Manage Agents</h1>

        <div class="page-header">
            <h2><i class="fas fa-users"></i> Your Agents</h2>
            <p class="head-description">Manage and track all your agents in one place</p>
        </div>
        <div class="agents-management">
            <!-- Modern Filter Section -->
            <section class="filter-section">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Agent Filters</h3>
                    <button id="toggleFilters" class="btn-toggle" aria-expanded="true">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>
                <form method="get" action="agents-list.php" class="agents-filter" id="filterForm">
                    <div class="form-group">
                        <label for="search">
                            <i class="fas fa-search"></i> Search
                        </label>
                        <div class="search-wrapper">
                            <input type="text" id="search" name="search" placeholder="Search by name, email, phone..." value="<?= htmlspecialchars($searchQuery) ?>" />
                            <button type="submit" class="search-btn" aria-label="Search">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <a href="add-agent.php" class="btn-add-agent" role="button" aria-label="Add New Agent">
                            <i class="fas fa-plus"></i> Add Agent
                        </a>
                    </div>
                </form>
            </section>
        </div>

        <?php if (empty($agents)): ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h3>No agents found</h3>
                <p><?php echo empty($searchQuery) ? 'You haven\'t added any agents yet. Add your first agent to get started.' : 'No agents match your search criteria.' ?></p>
                <a href="add-agent.php" class="btn-primary">
                    <i class="fas fa-plus"></i> Add Agent
                </a>
                <?php if (!empty($searchQuery)): ?>
                    <a href="agents-list.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Clear Search
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="agents-table-container">
                <table class="agents-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>WhatsApp</th>
                            <th>Messaging Tool</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rowNumber = ($page - 1) * $agentsPerPage + 1; ?>
                        <?php foreach ($agents as $agent): ?>
                            <tr
                                data-agent-id="<?= (int)$agent['id'] ?>"
                                data-agent-name="<?= htmlspecialchars($agent['name']) ?>"
                                data-agent-email="<?= htmlspecialchars($agent['email'] ?? '') ?>"
                                data-agent-phone="<?= htmlspecialchars($agent['phone'] ?? '') ?>"
                                data-agent-whatsapp="<?= htmlspecialchars($agent['whatsapp_number'] ?? '') ?>"
                                data-agent-messaging-tool="<?= htmlspecialchars($agent['messaging_tool'] ?? '') ?>">
                                <td data-label="No."><?= $rowNumber ?></td>
                                <td data-label="Name"><?= htmlspecialchars($agent['name']) ?></td>
                                <td data-label="Email"><?= htmlspecialchars($agent['email'] ?: 'N/A') ?></td>
                                <td data-label="Phone"><?= htmlspecialchars($agent['phone'] ?: 'N/A') ?></td>
                                <td data-label="WhatsApp"><?= htmlspecialchars($agent['whatsapp_number'] ?: 'N/A') ?></td>
                                <td data-label="Messaging Tool"><?= htmlspecialchars($agent['messaging_tool'] ?: 'N/A') ?></td>
                                <td data-label="Created"><?= date('M d, Y', strtotime($agent['created_at'])) ?></td>
                                <td data-label="Actions" class="actions">
                                    <a href="agent-details.php?id=<?= (int)$agent['id'] ?>" class="btn-action btn-view" title="Agent Details" aria-label="Agent Details">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                    <a href="#" class="btn-action btn-edit edit-agent-btn" data-agent-id="<?= (int)$agent['id'] ?>" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#" class="btn-action btn-delete" title="Delete" aria-label="Delete Agent" data-agent-id="<?= (int)$agent['id'] ?>" data-agent-name="<?= htmlspecialchars($agent['name']) ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php $rowNumber++; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination" role="navigation" aria-label="Pagination Navigation">
                        <?php if ($page > 1): ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&page=<?= $page - 1 ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        // Show limited page numbers for better UX
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        // Always show first page if not in range
                        if ($startPage > 1) {
                            ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&page=1" class="page-link">1</a>
                            <?php
                            if ($startPage > 2) {
                                echo '<span class="page-link">...</span>';
                            }
                        }
                        
                        // Show page numbers in range
                        for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="page-link current" aria-current="page"><?= $i ?></span>
                            <?php else: ?>
                                <a href="?search=<?= urlencode($searchQuery) ?>&page=<?= $i ?>" class="page-link"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php 
                        // Always show last page if not in range
                        if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) {
                                echo '<span class="page-link">...</span>';
                            }
                            ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&page=<?= $totalPages ?>" class="page-link"><?= $totalPages ?></a>
                            <?php
                        }
                        ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&page=<?= $page + 1 ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Edit Agent Modal Include -->
        <?php include 'modals/edit-agent-modal.php'; ?>
    </main>

    <!-- Footer Include -->
    <?php include 'includes/footer.php'; ?>

    <!-- ==================== SCRIPTS ==================== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Close buttons for messages
            document.addEventListener('click', e => {
                if (e.target.matches('#closeSuccessBtn')) {
                    document.getElementById('successMessage')?.remove();
                }
                if (e.target.matches('#closeErrorBtn')) {
                    document.querySelector('.error-list')?.remove();
                }
            });

            // Auto-hide success message
            const successMsg = document.querySelector('.success-message');
            if (successMsg) {
                setTimeout(() => {
                    successMsg.style.transition = 'opacity 0.5s ease';
                    successMsg.style.opacity = '0';
                    setTimeout(() => successMsg.remove(), 500);
                }, 5000);
            }

            // Auto-hide error message
            const errorMsg = document.querySelector('.error-list');
            if (errorMsg) {
                setTimeout(() => {
                    errorMsg.style.transition = 'opacity 0.5s ease';
                    errorMsg.style.opacity = '0';
                    setTimeout(() => errorMsg.remove(), 500);
                }, 5000);
            }

            // Modal handling
            const modal = document.getElementById('editAgentModal');
            const closeModalBtn = document.getElementById('closeEditModal');
            const cancelModalBtn = document.getElementById('cancelEditModal');
            
            // Populate modal on edit button click
            document.querySelectorAll('.edit-agent-btn').forEach(btn => {
                btn.addEventListener('click', e => {
                    e.preventDefault();
                    const row = btn.closest('tr');
                    document.getElementById('modalAgentId').value = btn.getAttribute('data-agent-id');
                    document.getElementById('modalAgentName').value = row.getAttribute('data-agent-name') || '';
                    document.getElementById('modalAgentEmail').value = row.getAttribute('data-agent-email') || '';
                    document.getElementById('modalAgentPhone').value = row.getAttribute('data-agent-phone') || '';
                    document.getElementById('modalAgentWhatsApp').value = row.getAttribute('data-agent-whatsapp') || '';
                    document.getElementById('modalAgentMessagingTool').value = row.getAttribute('data-agent-messaging-tool') || '';
                    // Show modal with animation
                    modal.style.display = 'flex';
                    setTimeout(() => {
                        modal.setAttribute('aria-hidden', 'false');
                    }, 10);
                    // Focus on first input for accessibility
                    document.getElementById('modalAgentName').focus();
                });
            });
            
            // Close modal handlers
            closeModalBtn.onclick = () => closeModal();
            cancelModalBtn.onclick = () => closeModal();
            window.onclick = e => {
                if (e.target === modal) {
                    closeModal();
                }
            };
            
            // Close modal with Escape key
            window.addEventListener('keydown', event => {
                if (event.key === 'Escape' && modal.getAttribute('aria-hidden') === 'false') {
                    closeModal();
                }
            });

            function closeModal() {
                modal.setAttribute('aria-hidden', 'true');
                setTimeout(() => {
                    modal.style.display = 'none';
                }, 300); // Wait for the transition to complete
            }

            // Handle edit form submission
            const editForm = document.getElementById('editAgentForm');
            if (editForm) {
                editForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(editForm);
                    formData.append('action', 'edit');
                    
                    fetch('agents-list.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(html => {
                        // Reload the page to show the updated data and success message
                        window.location.href = 'agents-list.php';
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        // Show error message
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'error-message';
                        errorDiv.innerHTML = 'An error occurred while updating the agent. Please try again.';
                        modal.querySelector('.modal-body').appendChild(errorDiv);
                    });
                });
            }

            // Delete functionality
            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const agentId = this.getAttribute('data-agent-id');
                    const agentName = this.getAttribute('data-agent-name');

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
                                <p>Are you sure you want to delete this agent?</p>
                                <p><strong>${agentName || 'Unknown'}</strong></p>
                                <p>This action cannot be undone.</p>
                            </div>
                            <div class="delete-modal-footer">
                                <button class="btn btn-secondary cancel-delete">Cancel</button>
                                <button class="btn btn-danger confirm-delete" data-agent-id="${agentId}">Delete</button>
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
                        const id = this.getAttribute('data-agent-id');

                        // Show loading state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                        this.disabled = true;

                        // Redirect to delete URL
                        window.location.href = `agents-list.php?action=delete&id=${id}`;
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