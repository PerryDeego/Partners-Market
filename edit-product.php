<?php
// edit-product.php 

// Start session
session_start();
// Database connection
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}
$partner_id = $_SESSION['partner_id'];
$errors = [];
$product = null;

// Get product ID from URL
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    $_SESSION['error_message'] = 'Invalid product ID.';
    header("Location: products.php");
    exit;
}
// Fetch product details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, a.name as agent_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN agents a ON p.agent_id = a.id
        WHERE p.id = ? AND p.partner_id = ?
    ");
    $stmt->execute([$product_id, $partner_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $_SESSION['error_message'] = 'Product not found or access denied.';
        header("Location: products.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header("Location: products.php");
    exit;
}
// Fetch categories for dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
// Fetch agents for dropdown
try {
    $stmt = $pdo->prepare("SELECT id, name FROM agents WHERE partner_id = ? ORDER BY name ASC");
    $stmt->execute([$partner_id]);
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and validate inputs
    $name = trim($_POST['name'] ?? '');
    $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $agent_id = filter_input(INPUT_POST, 'agent_id', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);

    // Handle image upload
    $image_path = $product['image_path']; // Keep existing image by default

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
                    $category_name = strtolower($category['name']);
                    break;
                }
            }

            // Create directory path based on category
            $category_dir = './assets/img/categories/' . $category_name;
            if (!file_exists($category_dir)) {
                mkdir($category_dir, 0755, true);
            }

            // Generate unique filename
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $destination = $category_dir . '/' . $filename;

            // Move the file
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Delete old image if exists and it's in a different category
                if (!empty($product['image_path']) && file_exists('./' . $product['image_path'])) {
                    // Check if the category has changed
                    $old_category_path = dirname($product['image_path']);
                    $new_category_path = 'assets/img/categories/' . $category_name;

                    if ($old_category_path !== $new_category_path) {
                        unlink('./' . $product['image_path']);
                    }
                }

                $image_path = 'assets/img/categories/' . $category_name . '/' . $filename;
            } else {
                $errors[] = 'Failed to upload image.';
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

    // If no validation errors, proceed to update product
    if (empty($errors)) {
        try {
            // Update product
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, category_id = ?, agent_id = ?, description = ?, price = ?, image_path = ?
                WHERE id = ? AND partner_id = ?
            ");
            $stmt->execute([$name, $category_id, $agent_id, $description, $price, $image_path, $product_id, $partner_id]);

            // Set success message and redirect
            $_SESSION['success_message'] = 'Product updated successfully!';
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
    <title>Edit Product - Partners Market</title>
    <meta name="description" content="Edit a product in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/edit-product.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $pageTitle = 'Edit Product - Partners Market';
    $pageDescription = 'Edit a product in Partners Market.';
    $currentPage = 'products';

    // Include header
    include 'includes/header.php';
    ?>
    <main class="container">
        <h1><i class="fas fa-cubes"></i> Edit Product</h1>

        <div class="product-form-container">
            <h2><i class="fas fa-edit"></i> Product Information</h2>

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

            <form method="POST" action="edit-product.php?id=<?= (int)$product_id ?>" novalidate id="productForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required aria-required="true"
                        value="<?= htmlspecialchars($product['name']) ?>" class="form-control" />
                </div>

                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required class="form-control">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= ($product['category_id'] == $category['id']) ? 'selected' : '' ?>>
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
                            <option value="<?= (int)$agent['id'] ?>" <?= ($product['agent_id'] == $agent['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($agent['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text">Assign an agent to handle this product. This is optional.</small>
                </div>

                <div class="form-group">
                    <label for="price">Price ($) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0.01" required aria-required="true"
                        value="<?= htmlspecialchars($product['price']) ?>" class="form-control" />
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" class="form-control"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image_path">Product Image</label>
                    <div class="image-preview-container">
                        <?php if (!empty($product['image_path'])): ?>
                            <div class="current-image">
                                <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="Current product image" class="product-thumb">
                                <p>Current image</p>
                            </div>
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-image"></i>
                                <p>No image uploaded</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="file" id="image_path" name="image_path" accept="image/*" class="form-control">
                    <small class="form-text">Upload a new product image (JPG, PNG, GIF). Max size: 2MB. Image will be saved in the category folder. Leave empty to keep current image.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit-product">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="products.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>

    <!-- Include footer -->
    <?php include 'includes/footer.php'; ?>
</body>

</html>