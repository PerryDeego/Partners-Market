<?php
// Edit product for admin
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
$pageTitle = 'Edit Product';
$pageDescription = 'Edit product information';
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

// Add page-specific CSS with correct path
$pageStyles = '<link rel="stylesheet" href="' . $baseUrl . 'assets/css/products-form.css">';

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

// Get product ID from URL
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    $_SESSION['error_message'] = 'Product ID is required.';
    header("Location: index.php");
    exit;
}

// Get categories list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM categories 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $categories = [];
}

// Get partners list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM partners 
        WHERE status = 'active'
        ORDER BY name ASC
    ");
    $stmt->execute();
    $partners = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $partners = [];
}

// Get agents list for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.name, p.name as partner_name
        FROM agents a
        JOIN partners p ON a.partner_id = p.id
        ORDER BY a.name ASC
    ");
    $stmt->execute();
    $agents = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $agents = [];
}

// Get product statuses
$productStatuses = ['active', 'inactive', 'draft'];

// Fetch product data
try {
    $stmt = $pdo->prepare("
        SELECT * FROM products WHERE id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error_message'] = 'Product not found.';
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = 'System error. Please try again later.';
    header("Location: index.php");
    exit;
}

// Initialize variables
$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $partner_id = trim($_POST['partner_id'] ?? '');
    $agent_id = trim($_POST['agent_id'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $remove_image = isset($_POST['remove_image']) ? true : false;
    
    // Handle image upload
    $image_path = $product['image_path']; // Keep existing image by default
    
    if ($remove_image) {
        // Remove existing image if checkbox is checked
        if (!empty($product['image_path']) && file_exists('../' . $product['image_path'])) {
            unlink('../' . $product['image_path']);
        }
        $image_path = '';
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Upload new image
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($file_info, $_FILES['image']['tmp_name']);
        finfo_close($file_info);
        
        $file_size = $_FILES['image']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = 'Invalid file type. Only JPEG, JPG, PNG, and GIF files are allowed.';
        } elseif ($file_size > $max_size) {
            $errors[] = 'File size too large. Maximum size is 5MB.';
        } else {
            $upload_dir = '../assets/uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Remove old image if exists
            if (!empty($product['image_path']) && file_exists('../' . $product['image_path'])) {
                unlink('../' . $product['image_path']);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_path = 'assets/uploads/products/' . $file_name;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }
    
    // Validation
    if (empty($name)) {
        $errors[] = 'Product name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Product name must be between 2 and 100 characters.';
    }
    
    if (empty($price)) {
        $errors[] = 'Product price is required.';
    } elseif (!is_numeric($price) || $price <= 0) {
        $errors[] = 'Product price must be a positive number.';
    }
    
    if (!empty($category_id)) {
        // Verify category exists
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    
    if (!empty($partner_id)) {
        // Verify partner exists
        $stmt = $pdo->prepare("SELECT id FROM partners WHERE id = ?");
        $stmt->execute([$partner_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Selected partner does not exist.';
        }
    }
    
    if (!empty($agent_id)) {
        // Verify agent exists
        $stmt = $pdo->prepare("SELECT id FROM agents WHERE id = ?");
        $stmt->execute([$agent_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Selected agent does not exist.';
        }
    }
    
    if (!empty($status) && !in_array($status, $productStatuses)) {
        $errors[] = 'Please select a valid product status.';
    }
    
    // If no validation errors, proceed to update product
    if (empty($errors)) {
        try {
            // Update product
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, description = ?, price = ?, category_id = ?, partner_id = ?, agent_id = ?, image_path = ?, status = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $price, $category_id, $partner_id, $agent_id, $image_path, $status, $product_id]);
            
            // Log activity
            $stmt = $pdo->prepare("
                INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
                VALUES (?, 'update_product', ?, ?)
            ");
            $details = "Updated product: $name (ID: $product_id)";
            $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
            
            // Set success message and redirect
            $_SESSION['success_message'] = 'Product updated successfully!';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Edit Product</h1>
    <p>Update product information</p>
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
    
    <form method="POST" action="edit.php?id=<?= $product_id ?>" class="product-form" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" required class="form-control" 
                   value="<?= htmlspecialchars(isset($_POST['name']) ? $_POST['name'] : $product['name']) ?>"
                   pattern=".{2,100}" title="Product name must be between 2 and 100 characters" />
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars(isset($_POST['description']) ? $_POST['description'] : $product['description']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="price">Price *</label>
            <div class="input-with-prefix">
                <span class="prefix">$</span>
                <input type="number" id="price" name="price" required class="form-control" 
                       value="<?= htmlspecialchars(isset($_POST['price']) ? $_POST['price'] : $product['price']) ?>"
                       min="0.01" step="0.01" title="Product price must be a positive number" />
            </div>
        </div>
        
        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>" <?= (isset($_POST['category_id']) ? $_POST['category_id'] : $product['category_id']) == $category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="partner_id">Partner</label>
            <select id="partner_id" name="partner_id" class="form-control">
                <option value="">-- Select Partner --</option>
                <?php foreach ($partners as $partner): ?>
                    <option value="<?= $partner['id'] ?>" <?= (isset($_POST['partner_id']) ? $_POST['partner_id'] : $product['partner_id']) == $partner['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($partner['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="agent_id">Agent</label>
            <select id="agent_id" name="agent_id" class="form-control">
                <option value="">-- Select Agent --</option>
                <?php foreach ($agents as $agent): ?>
                    <option value="<?= $agent['id'] ?>" <?= (isset($_POST['agent_id']) ? $_POST['agent_id'] : $product['agent_id']) == $agent['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($agent['name']) ?> (<?= htmlspecialchars($agent['partner_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">-- Select Status --</option>
                <?php foreach ($productStatuses as $statusOption): ?>
                    <option value="<?= $statusOption ?>" <?= (isset($_POST['status']) ? $_POST['status'] : $product['status']) === $statusOption ? 'selected' : '' ?>>
                        <?= ucfirst($statusOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="image">Product Image</label>
            <div class="file-upload">
                <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif" />
                <div class="file-upload-preview" id="imagePreview">
                    <?php if (!empty($product['image_path'])): ?>
                        <img src="../<?= htmlspecialchars($product['image_path']) ?>" alt="Current image" />
                    <?php else: ?>
                        <i class="fas fa-image"></i>
                        <span>No image selected</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($product['image_path'])): ?>
                <div class="form-check">
                    <input type="checkbox" id="remove_image" name="remove_image" class="form-check-input">
                    <label class="form-check-label" for="remove_image">Remove current image</label>
                </div>
                <?php endif; ?>
                <small class="form-text text-muted">Accepted formats: JPEG, JPG, PNG, GIF. Maximum size: 5MB.</small>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Product
            </button>
            <a href="view.php?id=<?= $product_id ?>" class="btn btn-info">
                <i class="fas fa-eye"></i> View Product
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Image preview functionality
    document.getElementById('image').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const preview = document.getElementById('imagePreview');
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" alt="Preview" />`;
            }
            
            reader.readAsDataURL(file);
        } else {
            <?php if (!empty($product['image_path'])): ?>
                preview.innerHTML = `<img src="../<?= htmlspecialchars($product['image_path']) ?>" alt="Current image" />`;
            <?php else: ?>
                preview.innerHTML = '<i class="fas fa-image"></i><span>No image selected</span>';
            <?php endif; ?>
        }
    });
    
    // Remove image checkbox functionality
    document.getElementById('remove_image').addEventListener('change', function(e) {
        const preview = document.getElementById('imagePreview');
        
        if (e.target.checked) {
            preview.innerHTML = '<i class="fas fa-image"></i><span>No image selected</span>';
            document.getElementById('image').value = '';
        } else {
            <?php if (!empty($product['image_path'])): ?>
                preview.innerHTML = `<img src="../<?= htmlspecialchars($product['image_path']) ?>" alt="Current image" />`;
            <?php else: ?>
                preview.innerHTML = '<i class="fas fa-image"></i><span>No image selected</span>';
            <?php endif; ?>
        }
    });
</script>