<?php
// product-details.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}
$partner_id = $_SESSION['partner_id'];
$errors = [];
// Get product ID from URL
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    header("Location: products.php");
    exit;
}
// Fetch product details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, a.name as agent_name, a.email as agent_email, a.phone as agent_phone
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN agents a ON p.agent_id = a.id
        WHERE p.id = ? AND p.partner_id = ?
    ");
    $stmt->execute([$product_id, $partner_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header("Location: products.php");
        exit;
    }
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Product Details - Partners Market</title>
    <meta name="description" content="View product details in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/product-details.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        /* Action buttons */
        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 4px;
            margin: 0 3px;
            text-decoration: none;
            transition: var(--transition);
            background-color: transparent;
        }
        .btn-edit {
            color: var(--color-primary);
        }
        .btn-edit:hover {
            background-color: var(--color-primary);
            color: white;
        }
        .btn-delete {
            color: var(--color-error);
        }
        .btn-delete:hover {
            background-color: var(--color-error);
            color: white;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn-back:hover {
            color: var(--color-hover);
        }
        /* Agent info styling */
        .agent-info {
            background-color: var(--color-gray-light);
            border-radius: var(--border-radius);
            padding: var(--spacing-md);
            margin-top: var(--spacing-md);
        }
        .agent-info h3 {
            color: var(--color-primary);
            margin-bottom: var(--spacing-sm);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        .agent-info h3 i {
            font-size: var(--fs-lg);
        }
        .agent-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-md);
        }
        .agent-detail-item {
            display: flex;
            flex-direction: column;
        }
        .agent-detail-label {
            font-weight: var(--fw-bold);
            color: var(--color-text-secondary);
            margin-bottom: var(--spacing-xs);
            font-size: var(--fs-sm);
        }
        .agent-detail-value {
            color: var(--color-text-primary);
        }
        .no-agent {
            color: var(--color-text-secondary);
            font-style: italic;
            text-align: center;
            padding: var(--spacing-md) 0;
        }
    </style>
</head>

<body>
<?php
$pageTitle = 'Product Details - Partners Market';
$pageDescription = 'View product details in Partners Market.';
$currentPage = 'product-details';

// Include the header
include 'includes/header.php';
?>
<main class="container">
    <a href="products.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Back to Products
    </a>
    
    <h1><i class="fas fa-cubes"></i> Product Details</h1>
    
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
    
    <div class="product-details-container">
        <div class="product-header">
            <h2><?= htmlspecialchars($product['name']) ?></h2>
            <div class="product-actions">
                <a href="edit-product.php?id=<?= (int)$product['id'] ?>" class="btn-action btn-edit" title="Edit Product">
                    <i class="fas fa-edit"></i>
                </a>
                <a href="products.php?action=delete&id=<?= (int)$product['id'] ?>" 
                   class="btn-action btn-delete" 
                   title="Delete Product"
                   onclick="return confirm('Are you sure you want to delete this product?')">
                    <i class="fas fa-trash"></i>
                </a>
            </div>
        </div>
        
        <div class="product-info">
            <div class="product-image">
                <?php if (!empty($product['image_path'])): ?>
                    <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" />
                <?php else: ?>
                    <div class="no-image">
                        <i class="fas fa-image"></i>
                        <p>No Image Available</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="product-details">
                <div class="detail-row">
                    <div class="detail-label">Product ID:</div>
                    <div class="detail-value"><?= (int)$product['id'] ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Category:</div>
                    <div class="detail-value"><?= htmlspecialchars($product['category_name'] ?: 'N/A') ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Price:</div>
                    <div class="detail-value">$<?= number_format($product['price'], 2) ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Date Added:</div>
                    <div class="detail-value"><?= date('F d, Y', strtotime($product['created_at'])) ?></div>
                </div>
                
                <?php if (!empty($product['description'])): ?>
                <div class="detail-row description">
                    <div class="detail-label">Description:</div>
                    <div class="detail-value"><?= nl2br(htmlspecialchars($product['description'])) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Agent Information Section -->
        <div class="agent-info">
            <h3><i class="fas fa-user-tie"></i> Assigned Agent</h3>
            <?php if (!empty($product['agent_name'])): ?>
                <div class="agent-details">
                    <div class="agent-detail-item">
                        <div class="agent-detail-label">Agent Name</div>
                        <div class="agent-detail-value"><?= htmlspecialchars($product['agent_name']) ?></div>
                    </div>
                    
                    <?php if (!empty($product['agent_email'])): ?>
                    <div class="agent-detail-item">
                        <div class="agent-detail-label">Email</div>
                        <div class="agent-detail-value"><?= htmlspecialchars($product['agent_email']) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($product['agent_phone'])): ?>
                    <div class="agent-detail-item">
                        <div class="agent-detail-label">Phone</div>
                        <div class="agent-detail-value"><?= htmlspecialchars($product['agent_phone']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="no-agent">
                    <p>No agent assigned to this product.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- FOOTER -->
<?php include 'includes/footer.php'; ?>
</body>
</html>