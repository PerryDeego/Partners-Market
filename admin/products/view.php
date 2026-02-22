<?php
// Products list for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Redirect to login page with the current URL as a return parameter
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../login.php?redirect=$current_url");
    exit;
}

// Include database connection
include_once '../includes/db_connection.php';

// Set page variables
$pageTitle = 'Products Management';
$pageDescription = 'Manage all products in the system';
$currentPage = 'products';

// Generate base URL for assets
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' 
            || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname(dirname($_SERVER['SCRIPT_NAME'])); // Go up to admin directory
if (substr($scriptDir, -1) !== '/') {
    $scriptDir .= '/';
}
$baseUrl = $protocol . $host . $scriptDir;

// Define the base image URL
$imageBaseUrl = $baseUrl . 'assets/img/';

// Add page-specific CSS with correct path
$pageStyles = '<link rel="stylesheet" href="' . $baseUrl . 'assets/css/products.css">';

// Get admin info
try {
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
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

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$partner_id = $_GET['partner_id'] ?? '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build query conditions
$whereConditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm]);
}

if (!empty($category_id)) {
    $whereConditions[] = "p.category_id = ?";
    $params[] = $category_id;
}

if (!empty($partner_id)) {
    $whereConditions[] = "p.partner_id = ?";
    $params[] = $partner_id;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total products count
try {
    $countSql = "SELECT COUNT(*) FROM products p WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalProducts = (int)$stmt->fetchColumn();

    // Get products for current page
    $sql = "
        SELECT p.*, c.name as category_name, pt.name as partner_name, a.name as agent_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN partners pt ON p.partner_id = pt.id
        LEFT JOIN agents a ON p.agent_id = a.id
        WHERE $whereClause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Get categories list for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM categories 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll();

    // Get partners list for filter
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM partners 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $partners = $stmt->fetchAll();

    // Get category counts for filters
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id, c.name
        ORDER BY c.name ASC
    ");
    $stmt->execute();
    $categoryCounts = $stmt->fetchAll();

    // Get partner counts for filters
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, COUNT(pr.id) as product_count
        FROM partners p
        LEFT JOIN products pr ON p.id = pr.partner_id
        GROUP BY p.id, p.name
        ORDER BY p.name ASC
    ");
    $stmt->execute();
    $partnerCounts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}

// Function to get product image URL
function getProductImageUrl($imagePath, $baseUrl) {
    if (empty($imagePath)) {
        return null;
    }
    
    // If it's already a full URL, return as is
    if (strpos($imagePath, 'http') === 0) {
        return $imagePath;
    }
    
    // Remove leading slash if present
    $imagePath = ltrim($imagePath, '/');
    
    // Construct full URL
    return $baseUrl . 'assets/img/' . $imagePath;
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Products Management</h1>
    <p>Manage all products in the system</p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Filters and Search -->
    <?php include '../includes/filter-search.php'; ?>
    
    <!-- Category Summary -->
    <div class="status-summary">
        <div class="status-card <?= empty($category_id) && empty($partner_id) ? 'active' : '' ?>">
            <a href="index.php">
                <span class="status-count"><?= number_format($totalProducts) ?></span>
                <span class="status-label">All Products</span>
            </a>
        </div>
        
        <?php foreach ($categoryCounts as $category): ?>
            <div class="status-card <?= $category_id == $category['id'] && empty($partner_id) ? 'active' : '' ?>">
                <a href="index.php?category_id=<?= $category['id'] ?>">
                    <span class="status-count"><?= number_format($category['product_count']) ?></span>
                    <span class="status-label"><?= htmlspecialchars($category['name']) ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Actions Bar -->
    <div class="actions-bar">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Product
        </a>
        <button class="btn btn-secondary" onclick="exportProducts()">
            <i class="fas fa-download"></i> Export Products
        </button>
    </div>
    
    <!-- Products Table -->
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="fas fa-box"></i>
            <h3>No products found</h3>
            <p><?= empty($search) && empty($category_id) && empty($partner_id) ? 'There are no products in the system yet.' : 'No products match your search criteria.' ?></p>
            <?php if (empty($search) && empty($category_id) && empty($partner_id)): ?>
                <a href="add.php" class="btn btn-primary">Add Your First Product</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Partner</th>
                        <th>Agent</th>
                        <th>Price</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <?php 
                        // Get the full image URL
                        $imageUrl = getProductImageUrl($product['image_path'], $baseUrl);
                        ?>
                        <tr>
                            <td><?= $product['id'] ?></td>
                            <td>
                                <?php if ($imageUrl): ?>
                                    <img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-thumb" onerror="this.src='<?= $baseUrl ?>assets/img/no-image.png'">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= htmlspecialchars($product['category_name'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($product['partner_name']) ?></td>
                            <td><?= htmlspecialchars($product['agent_name'] ?: 'N/A') ?></td>
                            <td><?= formatCurrency($product['price']) ?></td>
                            <td><?= formatDate($product['created_at']) ?></td>
                            <td class="actions">
                                <a href="view.php?id=<?= $product['id'] ?>" class="btn-action btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $product['id'] ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="javascript:void(0)" class="btn-action btn-delete" title="Delete" onclick="confirmDelete(<?= $product['id'] ?>, '<?= htmlspecialchars($product['name']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php
        // Simple pagination function if paginate() doesn't exist
        if (!function_exists('paginate')) {
            function paginate($total, $perPage, $currentPage, $urlPattern) {
                $totalPages = ceil($total / $perPage);
                
                if ($totalPages <= 1) return '';
                
                $html = '<div class="pagination">';
                
                // Previous button
                if ($currentPage > 1) {
                    $prevPage = $currentPage - 1;
                    $html .= '<a href="' . sprintf($urlPattern, $prevPage) . '" class="page-link"><i class="fas fa-chevron-left"></i></a>';
                }
                
                // Page numbers
                for ($i = 1; $i <= $totalPages; $i++) {
                    if ($i == $currentPage) {
                        $html .= '<span class="page-link current">' . $i . '</span>';
                    } else {
                        $html .= '<a href="' . sprintf($urlPattern, $i) . '" class="page-link">' . $i . '</a>';
                    }
                }
                
                // Next button
                if ($currentPage < $totalPages) {
                    $nextPage = $currentPage + 1;
                    $html .= '<a href="' . sprintf($urlPattern, $nextPage) . '" class="page-link"><i class="fas fa-chevron-right"></i></a>';
                }
                
                $html .= '</div>';
                
                return $html;
            }
        }
        
        echo paginate($totalProducts, $perPage, $page, "index.php?search=" . urlencode($search) . "&category_id=" . urlencode($category_id) . "&partner_id=" . urlencode($partner_id) . "&page=%d");
        ?>
    <?php endif; ?>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the product "<span id="deleteProductName"></span>"?</p>
            <p class="warning">This action cannot be undone and will also remove the product from any associated leads.</p>
        </div>
        <div class="modal-footer">
            <form id="deleteForm" method="post" action="delete.php">
                <input type="hidden" id="deleteProductId" name="id">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Product</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Delete confirmation
    function confirmDelete(id, name) {
        document.getElementById('deleteProductId').value = id;
        document.getElementById('deleteProductName').textContent = name;
        document.getElementById('deleteModal').style.display = 'block';
    }
    
    // Close modal
    document.querySelectorAll('.close-modal').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('deleteModal').style.display = 'none';
        });
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
    
    // Export products function
    function exportProducts() {
        // Build query parameters
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        
        // Redirect to export script
        window.location.href = 'export.php?' + params.toString();
    }
</script>