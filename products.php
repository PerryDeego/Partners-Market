<?php
// products.php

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
 $success = false;

// Get search query if exists
 $searchQuery = $_GET['search'] ?? '';

// Pagination setup
 $productsPerPage = 6;
 $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
 $offset = ($page - 1) * $productsPerPage;

// Count total products for pagination
 $countSql = "SELECT COUNT(*) FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.partner_id = ?";
 $countParams = [$partner_id];

// Add search condition if search query is provided
if (!empty($searchQuery)) {
    $countSql .= " AND (p.name LIKE ? OR c.name LIKE ?)";
    $searchTerm = '%' . $searchQuery . '%';
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
}
 $countStmt = $pdo->prepare($countSql);
 $countStmt->execute($countParams);
 $totalProducts = (int)$countStmt->fetchColumn();
 $totalPages = ceil($totalProducts / $productsPerPage);

// Fetch products for this partner with search filter and pagination
try {
    $sql = "
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.partner_id = ?
    ";
    $params = [$partner_id];
    // Add search condition if search query is provided
    if (!empty($searchQuery)) {
        $sql .= " AND (p.name LIKE ? OR c.name LIKE ?)";
        $searchTerm = '%' . $searchQuery . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $productsPerPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($product_id) {
        try {
            // Verify the product belongs to the current partner
            $stmt = $pdo->prepare("SELECT id, image_path FROM products WHERE id = ? AND partner_id = ?");
            $stmt->execute([$product_id, $partner_id]);
            $product = $stmt->fetch();
            if ($product) {
                // Delete the product image if exists
                if (!empty($product['image_path']) && file_exists('./' . $product['image_path'])) {
                    unlink('./' . $product['image_path']);
                }
                // Delete the product
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $_SESSION['success_message'] = 'Product deleted successfully.';
                header("Location: products.php");
                exit;
            } else {
                $errors[] = 'Product not found or access denied.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $errors[] = 'Invalid product ID.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Products List - Partners Market</title>
    <meta name="description" content="Manage your products in Partners Market." />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="./assets/css/products-list.css" />
    <link rel="stylesheet" href="./assets/css/category-list.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
    <?php
    $pageTitle = 'Products List - Partners Market';
    $pageDescription = 'Manage your products in Partners Market.';
    $currentPage = 'products';

    // Include the header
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
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message" id="successMessage" role="alert" aria-live="polite">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" id="closeSuccessBtn" aria-label="Close success message" class="close-btn">&times;</button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <div class="page-header">
            <div class="header-details">
                <h1><i class="fas fa-cubes"></i> Manage Products</h1>
                <p>View and manage all your products in one place</p>
            </div>
            <div class="category-button">
                <button class="btn btn-add-category" id="openCategoryListModal">
                    <i class="fas fa-list"></i> Manage Categories
                </button>
            </div>
        </div>
        <div class="products-management">
            <!-- Modern Filter Section -->
            <section class="filter-section">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Product Filters</h3>
                    <button id="toggleFilters" class="btn-toggle" aria-expanded="true">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>
                <div class="filter-card" id="filterContent">
                    <form method="get" action="products.php" class="products-filter" id="filterForm">
                        <div class="form-group">
                            <label for="search">
                                <i class="fas fa-search"></i> Search
                            </label>
                            <div class="search-wrapper">
                                <input type="text" id="search" name="search" placeholder="Product name or category..." value="<?= htmlspecialchars($searchQuery) ?>" />
                                <button type="submit" class="search-btn" aria-label="Search">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <a href="add-product.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Product
                            </a>
                        </div>
                    </form>
                </div>
            </section>
        </div>
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>No products found</h3>
                <p><?php echo empty($searchQuery) ? 'You haven\'t added any products yet. Add your first product to get started.' : 'No products match your search criteria.' ?></p>
                <a href="add-product.php" class="btn btn-add-product">
                    <i class="fas fa-plus"></i> Add Product
                </a>
                <?php if (!empty($searchQuery)): ?>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear Search
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-sm">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowNumber = ($page - 1) * $productsPerPage + 1;
                        foreach ($products as $product):
                        ?>
                            <tr
                                data-product-id="<?= (int)$product['id'] ?>"
                                data-product-name="<?= htmlspecialchars($product['name']) ?>"
                                data-product-category="<?= htmlspecialchars($product['category_name'] ?: 'N/A') ?>"
                                data-product-price="<?= number_format($product['price'], 2) ?>">
                                <td data-label="ID"><?= $rowNumber ?></td>
                                <td data-label="Image" class="product-image">
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-thumb">
                                    <?php else: ?>
                                        <div class="no-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Name"><?= htmlspecialchars($product['name']) ?></td>
                                <td data-label="Category"><?= htmlspecialchars($product['category_name'] ?: 'N/A') ?></td>
                                <td data-label="Price">$<?= number_format($product['price'], 2) ?></td>
                                <td data-label="Created"><?= date('M d, Y', strtotime($product['created_at'])) ?></td>
                                <td data-label="Actions" class="actions">
                                    <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="btn-action btn-info" title="Product Details" aria-label="Product Details">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                    <a href="edit-product.php?id=<?= (int)$product['id'] ?>" class="btn-action btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#" class="btn-action btn-delete" title="Delete" aria-label="Delete Product" data-product-id="<?= (int)$product['id'] ?>" data-product-name="<?= htmlspecialchars($product['name']) ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php
                            $rowNumber++;
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination" role="navigation" aria-label="Pagination Navigation">
                    <?php if ($page > 1): ?>
                        <a href="?search=<?= urlencode($searchQuery) ?>&amp;page=<?= $page - 1 ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="page-link current" aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?search=<?= urlencode($searchQuery) ?>&amp;page=<?= $i ?>" class="page-link"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?search=<?= urlencode($searchQuery) ?>&amp;page=<?= $page + 1 ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </main>

    <!-- Include the modals -->
    <?php include 'modals/category-list-modal.php'; ?>
    <!-- Include the footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Filter toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleFilters');
            const filterCard = document.querySelector('.filter-card');

            if (toggleBtn && filterCard) {
                toggleBtn.addEventListener('click', function() {
                    filterCard.classList.toggle('collapsed');
                    toggleBtn.classList.toggle('collapsed');
                });
            }

            // Close buttons for messages
            document.addEventListener('click', e => {
                if (e.target.matches('#closeSuccessBtn')) {
                    document.getElementById('successMessage')?.remove();
                }
            });

            // Delete functionality
            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');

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
                                <p>Are you sure you want to delete this product?</p>
                                <p><strong>${productName || 'Unknown'}</strong></p>
                                <p>This action cannot be undone.</p>
                            </div>
                            <div class="delete-modal-footer">
                                <button class="btn btn-secondary cancel-delete">Cancel</button>
                                <button class="btn btn-danger confirm-delete" data-product-id="${productId}">Delete</button>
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
                        const id = this.getAttribute('data-product-id');

                        // Show loading state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                        this.disabled = true;

                        // Send delete request
                        fetch(`products.php?action=delete&id=${id}`, {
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
                                    Product deleted successfully.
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
                                    window.location.href = 'products.php';
                                }, 1000);
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                // Show error message
                                this.innerHTML = 'Delete';
                                this.disabled = false;

                                const errorDiv = document.createElement('div');
                                errorDiv.className = 'error-message';
                                errorDiv.innerHTML = 'An error occurred while deleting the product. Please try again.';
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

        // Category Modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Elements for Category List Modal
            const listModal = document.getElementById('categoryListModal');
            const listOpenBtn = document.getElementById('openCategoryListModal');
            const listCloseBtn = document.querySelector('.category-list-close-btn');
            const categoryListContainer = document.getElementById('categoryListContainer');
            const categorySuccessMessage = document.getElementById('categorySuccessMessage');
            const categorySuccessText = document.getElementById('categorySuccessText');
            const categoryCloseSuccessBtn = document.querySelector('.category-close-success-btn');

            // View elements
            const listView = document.getElementById('categoryListView');
            const formView = document.getElementById('categoryFormView');
            const deleteView = document.getElementById('categoryDeleteView');

            // Form elements
            const categoryForm = document.getElementById('categoryForm');
            const categoryIdInput = document.getElementById('category_id');
            const categoryNameInput = document.getElementById('category_name');
            const categoryDescriptionInput = document.getElementById('category_description');
            const saveCategoryBtn = document.getElementById('saveCategoryBtn');
            const cancelFormBtn = document.getElementById('cancelFormBtn');
            const addNewCategoryBtn = document.getElementById('addNewCategoryBtn');
            const formLoadingIndicator = document.getElementById('formLoadingIndicator');

            // Delete elements
            const deleteCategoryName = document.getElementById('deleteCategoryName');
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
            const deleteLoadingIndicator = document.getElementById('deleteLoadingIndicator');

            // Current category being edited/deleted
            let currentCategoryId = null;

            // Function to show a specific view
            function showView(viewName) {
                // Hide all views
                listView.style.display = 'none';
                formView.style.display = 'none';
                deleteView.style.display = 'none';
                categorySuccessMessage.style.display = 'none';

                // Show the requested view
                switch (viewName) {
                    case 'list':
                        listView.style.display = 'block';
                        break;
                    case 'form':
                        formView.style.display = 'block';
                        break;
                    case 'delete':
                        deleteView.style.display = 'block';
                        break;
                }
            }

            // Function to show success message
            function showSuccessMessage(message) {
                categorySuccessText.textContent = message;
                categorySuccessMessage.style.display = 'flex';
                showView('list');

                // Auto-hide after 5 seconds
                setTimeout(() => {
                    categorySuccessMessage.style.display = 'none';
                }, 5000);
            }

            // Function to reset form
            function resetForm() {
                categoryForm.reset();
                categoryIdInput.value = '';
                saveCategoryBtn.innerHTML = '<i class="fas fa-save"></i> Save Category';
            }

            // Function to load categories
            function loadCategories() {
                categoryListContainer.innerHTML = '<div class="category-loading"><i class="fas fa-spinner fa-spin"></i> Loading categories...</div>';

                fetch('get-categories.php')
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success && data.categories.length > 0) {
                            // Create table structure with header once
                            let html = `
                    <div class="table-sm">
                        <table class="categories-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>`;

                            // Add rows for each category
                            data.categories.forEach(category => {
                                html += `
                                        <tr>
                                            <td>${category.id}</td>
                                            <td>${category.name}</td>
                                            <td>${category.description || 'No description'}</td>
                                            <td>
                                                <button class="category-btn edit" data-id="${category.id}" data-name="${category.name}" data-description="${category.description || ''}" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="category-btn delete" data-id="${category.id}" data-name="${category.name}" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>`;
                            });

                            // Close table structure
                            html += `
                                            </tbody>
                                        </table>
                                    </div>`;

                            categoryListContainer.innerHTML = html;

                            // Add event listeners to edit and delete buttons
                            document.querySelectorAll('.category-btn.edit').forEach(btn => {
                                btn.addEventListener('click', function() {
                                    const id = this.getAttribute('data-id');
                                    const name = this.getAttribute('data-name');
                                    const description = this.getAttribute('data-description');

                                    currentCategoryId = id;
                                    categoryIdInput.value = id;
                                    categoryNameInput.value = name;
                                    categoryDescriptionInput.value = description;
                                    saveCategoryBtn.innerHTML = '<i class="fas fa-save"></i> Update Category';

                                    showView('form');
                                });
                            });

                            document.querySelectorAll('.category-btn.delete').forEach(btn => {
                                btn.addEventListener('click', function() {
                                    const id = this.getAttribute('data-id');
                                    const name = this.getAttribute('data-name');

                                    currentCategoryId = id;
                                    deleteCategoryName.textContent = name;

                                    showView('delete');
                                });
                            });
                        } else {
                            categoryListContainer.innerHTML = '<div class="category-empty"><i class="fas fa-folder-open"></i><p>No categories found</p></div>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        categoryListContainer.innerHTML = '<div class="category-empty"><i class="fas fa-exclamation-triangle"></i><p>Error loading categories</p></div>';
                    });
            }

            // Open modal
            if (listOpenBtn) {
                listOpenBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    listModal.style.display = 'block';
                    showView('list');
                    loadCategories();
                });
            }

            // Close modal
            if (listCloseBtn) {
                listCloseBtn.addEventListener('click', function() {
                    listModal.style.display = 'none';
                    resetForm();
                });
            }

            // Close success message
            if (categoryCloseSuccessBtn) {
                categoryCloseSuccessBtn.addEventListener('click', function() {
                    categorySuccessMessage.style.display = 'none';
                });
            }

            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === listModal) {
                    listModal.style.display = 'none';
                    resetForm();
                }
            });

            // Add new category button
            if (addNewCategoryBtn) {
                addNewCategoryBtn.addEventListener('click', function() {
                    resetForm();
                    showView('form');
                });
            }

            // Cancel form button
            if (cancelFormBtn) {
                cancelFormBtn.addEventListener('click', function() {
                    resetForm();
                    showView('list');
                });
            }

            // Cancel delete button
            if (cancelDeleteBtn) {
                cancelDeleteBtn.addEventListener('click', function() {
                    showView('list');
                });
            }

            // Handle form submission
            if (categoryForm) {
                categoryForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(categoryForm);
                    const isUpdate = categoryIdInput.value !== '';
                    const url = isUpdate ? 'edit-category.php' : 'add-category.php';

                    // Show loading indicator
                    if (formLoadingIndicator) {
                        formLoadingIndicator.style.display = 'block';
                    }

                    fetch(url, {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (formLoadingIndicator) {
                                formLoadingIndicator.style.display = 'none';
                            }

                            if (!response.ok) {
                                throw new Error('Network response was not ok: ' + response.status);
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                // Reset and show list view with success message
                                resetForm();
                                loadCategories();
                                const action = isUpdate ? 'updated' : 'added';
                                showSuccessMessage(`Category ${action} successfully!`);
                            } else {
                                // Display errors
                                const errorMsg = data.errors ? data.errors.join(', ') : 'Unknown error occurred';
                                alert('Error: ' + errorMsg);
                            }
                        })
                        .catch(error => {
                            if (formLoadingIndicator) {
                                formLoadingIndicator.style.display = 'none';
                            }

                            console.error('Error:', error);
                            alert('An unexpected error occurred. Please try again. Details: ' + error.message);
                        });
                });
            }

            // Handle delete confirmation
            if (confirmDeleteBtn) {
                confirmDeleteBtn.addEventListener('click', function() {
                    if (!currentCategoryId) return;

                    // Show loading indicator
                    if (deleteLoadingIndicator) {
                        deleteLoadingIndicator.style.display = 'block';
                    }

                    const formData = new FormData();
                    formData.append('category_id', currentCategoryId);

                    fetch('delete-category.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (deleteLoadingIndicator) {
                                deleteLoadingIndicator.style.display = 'none';
                            }

                            if (!response.ok) {
                                throw new Error('Network response was not ok: ' + response.status);
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                // Reset and show list view with success message
                                currentCategoryId = null;
                                loadCategories();
                                showSuccessMessage('Category deleted successfully!');
                            } else {
                                // Display errors
                                const errorMsg = data.errors ? data.errors.join(', ') : 'Unknown error occurred';
                                alert('Error: ' + errorMsg);
                            }
                        })
                        .catch(error => {
                            if (deleteLoadingIndicator) {
                                deleteLoadingIndicator.style.display = 'none';
                            }

                            console.error('Error:', error);
                            alert('An unexpected error occurred. Please try again. Details: ' + error.message);
                        });
                });
            }
        });
    </script>

</body>

</html>