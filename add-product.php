<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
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
// Fetch categories
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
// Fetch agents for this partner
try {
    $stmt = $pdo->prepare("SELECT id, name FROM agents WHERE partner_id = ? ORDER BY name ASC");
    $stmt->execute([$partner_id]);
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
// Define mapping between category names and directory names
$category_dir_mapping = [
    'Furniture' => 'furnitures',
    'Clothing' => 'clothing',
    'Cars' => 'cars'
];
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $name = trim($_POST['name'] ?? '');
    $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $agent_id = filter_input(INPUT_POST, 'agent_id', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);

    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image_path']) && $_FILES['image_path']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image_path'];

        // Validate file type
        $allowed_types = [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/avif'
        ];
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = 'Only JPG, PNG, GIF, WebP, and AVIF images are allowed.';
        }

        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image size must be less than 2MB.';
        }

        // If no errors, process the image
        if (empty($errors)) {
            // Get category name for directory path
            $category_name = '';
            foreach ($categories as $category) {
                if ($category['id'] == $category_id) {
                    $category_name = $category['name'];
                    break;
                }
            }

            // Get the correct directory name from our mapping
            $dir_name = $category_dir_mapping[$category_name] ?? strtolower($category_name);

            // Create directory path based on category
            $category_dir = 'assets/img/categories/' . $dir_name;

            // Check if directory exists, create if it doesn't
            if (!file_exists($category_dir)) {
                if (!mkdir($category_dir, 0777, true)) {
                    $errors[] = 'Failed to create directory: ' . $category_dir;
                } else {
                    // Ensure proper permissions
                    chmod($category_dir, 0777);
                }
            }

            // Check if directory is writable
            if (!is_writable($category_dir)) {
                $errors[] = 'Directory is not writable: ' . $category_dir;
                // Try to fix permissions
                chmod($category_dir, 0777);
            }

            // Generate unique filename
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $destination = $category_dir . '/' . $filename;

            // Debug information before attempting to move the file
            $debug_info = [
                'temp_file' => $file['tmp_name'],
                'destination' => $destination,
                'category_dir_exists' => file_exists($category_dir) ? 'Yes' : 'No',
                'category_dir_writable' => is_writable($category_dir) ? 'Yes' : 'No',
                'file_size' => $file['size'],
                'file_type' => $file['type']
            ];

            // Move the file
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $image_path = $destination;
            } else {
                $errors[] = 'Failed to upload image.';
                $errors[] = 'Source: ' . $file['tmp_name'];
                $errors[] = 'Destination: ' . $destination;
                $errors[] = 'Directory exists: ' . (file_exists($category_dir) ? 'Yes' : 'No');
                $errors[] = 'Directory writable: ' . (is_writable($category_dir) ? 'Yes' : 'No');
                $errors[] = 'PHP Error: ' . error_get_last()['message'];

                // Add debug info
                foreach ($debug_info as $key => $value) {
                    $errors[] = $key . ': ' . $value;
                }
            }
        }
    }

    // Validation
    if (empty($name)) {
        $errors[] = 'Product name is required.';
    }

    if (!$category_id) {
        $errors[] = 'Please select a category.';
    }

    if (!$price || $price <= 0) {
        $errors[] = 'Please enter a valid price greater than zero.';
    }

    // If no validation errors, proceed to insert product
    if (empty($errors)) {
        try {
            // Insert product
            $stmt = $pdo->prepare("
                INSERT INTO products (partner_id, category_id, agent_id, name, description, price, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$partner_id, $category_id, $agent_id, $name, $description, $price, $image_path]);

            // Set success message and redirect
            $_SESSION['success_message'] = 'Product added successfully!';
            header("Location: products.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Add Product - Partners Market</title>
    <meta name="description" content="Add a new product in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/add-product.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $pageTitle = 'Add Product - Partners Market';
    $pageDescription = 'Add a new product in Partners Market.';
    $currentPage = 'add-product';

    // Header Include
    include 'includes/header.php';
    ?>
    <main class="container">
        <h1>Add New Product</h1>

        <div class="product-form-container">
            <h2><i class="fas fa-plus-square"></i> Product Information</h2>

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

            <form method="POST" action="add-product.php" novalidate id="productForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required aria-required="true"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" class="form-control" />
                </div>

                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required class="form-control">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="agent_id">Assign Agent</label>
                    <select id="agent_id" name="agent_id" class="form-control">
                        <option value="">-- Select Agent (Optional) --</option>
                        <?php foreach ($agents as $agent): ?>
                            <option value="<?= (int)$agent['id'] ?>" <?= (isset($_POST['agent_id']) && $_POST['agent_id'] == $agent['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($agent['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text">Assign an agent to handle this product. This is optional.</small>
                </div>

                <div class="form-group">
                    <label for="price">Price ($) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0.01" required aria-required="true"
                        value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" class="form-control" />
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" class="form-control"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image_path">Product Image</label>
                    <input type="file" id="image_path" name="image_path" accept="image/*" class="form-control">
                    <small class="form-text">Upload a product image (JPG, PNG, GIF). Max size: 2MB. Image will be saved in the category folder.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit-product">
                        <i class="fas fa-save"></i> Save Product
                    </button>
                    <a href="products.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer Include -->
    <?php include 'includes/footer.php'; ?>
</body>

</html>