<?php
// Add Lead for admin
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
 $pageTitle = 'Add Lead';
 $pageDescription = 'Add a new lead to the system';
 $currentPage = 'leads';

// Add page-specific CSS
 $pageStyles = '<link rel="stylesheet" href="../assets/css/leads.css">';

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

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize variables
 $errors = [];
 $success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize and validate inputs
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_email = trim($_POST['customer_email'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $product_id = filter_var($_POST['product_id'], FILTER_VALIDATE_INT);
        $category_id = filter_var($_POST['category_id'], FILTER_VALIDATE_INT);

        // Validation
        if (empty($customer_name)) {
            $errors[] = 'Customer name is required.';
        } elseif (strlen($customer_name) < 2 || strlen($customer_name) > 100) {
            $errors[] = 'Customer name must be between 2 and 100 characters.';
        }

        if (!empty($customer_email) && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (!empty($customer_phone)) {
            $phoneDigits = preg_replace('/[^\d]/', '', $customer_phone);
            if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
                $errors[] = 'Phone number must contain 10-15 digits.';
            }
        }

        if (empty($category_id)) {
            $errors[] = 'Product category is required.';
        }

        if (empty($product_id)) {
            $errors[] = 'Product selection is required.';
        } else {
            // Verify product exists and belongs to a partner
            $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            if (!$stmt->fetch()) {
                $errors[] = 'Selected product does not exist.';
            }
        }

        // If no validation errors, proceed to insert lead
        if (empty($errors)) {
            try {
                // Insert lead
                $stmt = $pdo->prepare("
                    INSERT INTO leads (partner_id, product_id, customer_name, customer_email, customer_phone) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$admin['id'], $product_id, $customer_name, $customer_email, $customer_phone]);
                
                // Log activity
                $stmt = $pdo->prepare("
                    INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
                    VALUES (?, 'create_lead', ?, ?)
                ");
                $details = "Created new lead for customer: $customer_name, product ID: $product_id";
                $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
                
                // Set success message and redirect
                $_SESSION['success_message'] = 'Lead added successfully!';
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all categories
try {
    $categoryStmt = $pdo->prepare("SELECT id, name FROM partner_categories ORDER BY name");
    $categoryStmt->execute();
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $categories = [];
}

// Fetch all products for the partner
try {
    $productStmt = $pdo->prepare("SELECT id, name, category_id FROM products WHERE partner_id = ?");
    $productStmt->execute([$admin['id']]);
    $allProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $allProducts = [];
}

// Group products by category for JavaScript
 $productsByCategory = [];
foreach ($allProducts as $p) {
    $productsByCategory[$p['category_id']][] = ['id' => $p['id'], 'name' => $p['name']];
}

 $firstCategoryId = $categories[0]['id'] ?? null;
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Add New Lead</h1>
    <p>Create a new lead in the system</p>
</div>

<div class="form-container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="add.php" class="lead-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <div class="form-group">
            <label for="customer_name">Customer Name *</label>
            <input type="text" id="customer_name" name="customer_name" required class="form-control" 
                   value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>"
                   pattern=".{2,100}" title="Customer name must be between 2 and 100 characters" />
        </div>
        
        <div class="form-group">
            <label for="customer_email">Customer Email</label>
            <input type="email" id="customer_email" name="customer_email" class="form-control" 
                   value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>" />
        </div>
        
        <div class="form-group">
            <label for="customer_phone">Customer Phone</label>
            <input type="tel" id="customer_phone" name="customer_phone" class="form-control" 
                   value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>"
                   pattern="[\d\s\-\+\(\)]{10,20}" title="Enter a valid phone number (10-15 digits)" />
        </div>
        
        <div class="form-group">
            <label for="category_id">Product Category *</label>
            <select id="category_id" name="category_id" required class="form-control">
                <option value="">-- Choose a category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int)$category['id'] ?>"
                        <?= (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : (($firstCategoryId == $category['id'] && !isset($_POST['category_id'])) ? 'selected' : '') ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="product_id">Interested Product *</label>
            <select id="product_id" name="product_id" required class="form-control">
                <option value="">-- Choose a product --</option>
                <!-- Options will be populated by JavaScript -->
            </select>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Submit Lead
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const productsByCategory = <?= json_encode($productsByCategory); ?>;
    const categorySelect = document.getElementById('category_id');
    const productSelect = document.getElementById('product_id');
    
    // Previously selected product ID or null
    const previouslySelectedProductId = <?= json_encode($_POST['product_id'] ?? null); ?>;
    
    function populateProducts(categoryId) {
        productSelect.innerHTML = '<option value="">-- Choose a product --</option>';
        if (productsByCategory[categoryId]) {
            productsByCategory[categoryId].forEach(product => {
                const option = document.createElement('option');
                option.value = product.id;
                option.textContent = product.name;
                if (previouslySelectedProductId && previouslySelectedProductId == product.id) {
                    option.selected = true;
                }
                productSelect.appendChild(option);
            });
        }
    }
    
    categorySelect.addEventListener('change', function() {
        populateProducts(this.value);
    });
    
    // Initialize dropdowns on page load
    const initialCategoryId = categorySelect.value || <?= json_encode($firstCategoryId) ?>;
    categorySelect.value = initialCategoryId;
    populateProducts(initialCategoryId);
});
</script>

<?php include '../includes/footer.php'; ?>