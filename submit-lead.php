<?php
// submit-lead.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
  header("Location: login.php");
  exit;
}

// Initialize variables
 $partner_id = $_SESSION['partner_id'];
 $errors = [];

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Validate CSRF token
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $errors[] = 'Invalid form submission.';
  } else {
    // Sanitize and validate inputs
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $category_id = filter_var($_POST['category_id'], FILTER_VALIDATE_INT);
    $product_id = filter_var($_POST['product_id'], FILTER_VALIDATE_INT);

    // Enhanced validation to ensure no empty fields
    if (empty($customer_name)) {
      $errors[] = 'Customer name is required.';
    }
    
    if (empty($customer_email)) {
      $errors[] = 'Customer email is required.';
    } elseif (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'Invalid email format.';
    }
    
    if (empty($customer_phone)) {
      $errors[] = 'Customer phone is required.';
    } elseif (!preg_match('/^\+?[0-9\s\-]+$/', $customer_phone)) {
      $errors[] = 'Invalid phone number format.';
    }
    
    if (empty($category_id)) {
      $errors[] = 'Product category selection is required.';
    }
    
    if (empty($product_id)) {
      $errors[] = 'Product selection is required.';
    }

    if (empty($errors)) {
      $stmt = $pdo->prepare("INSERT INTO leads (partner_id, product_id, customer_name, customer_email, customer_phone) VALUES (?, ?, ?, ?, ?)");
      $stmt->execute([$partner_id, $product_id, $customer_name, $customer_email, $customer_phone]);

      // After inserting or updating lead successfully
      $_SESSION['success_message'] = 'Lead submitted successfully!';

      // Redirect to leads.php after successful submission
      header("Location: leads.php?success=1");
      exit;
    }
  }
}

// Fetch all categories
 $categoryStmt = $pdo->prepare("SELECT id, name FROM partner_categories ORDER BY name");
 $categoryStmt->execute();
 $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all products for the partner
 $productStmt = $pdo->prepare("SELECT id, name, category_id FROM products WHERE partner_id = ?");
 $productStmt->execute([$partner_id]);
 $allProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// Group products by category for JavaScript
 $productsByCategory = [];
foreach ($allProducts as $p) {
  $productsByCategory[$p['category_id']][] = ['id' => $p['id'], 'name' => $p['name']];
}

 $firstCategoryId = $categories[0]['id'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($pageTitle ?? 'Partners Market') ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDescription ?? '') ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="./assets/css/leads.css" />
  <link rel="stylesheet" href="./assets/css/submit-lead.css" />
  <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
  <?php
  $pageTitle = 'Submit Lead - Partners Market';
  $pageDescription = 'Submit a new lead in Partners Market.';
  $currentPage = 'submit-lead';

  // Include the header
  include 'includes/header.php';
  ?>

  <!-- Main Content -->
  <main class="container">
    <h1>Create New Leads</h1>
    <div class="lead-form-container">
      <h1><i class="fas fa-plus-circle"></i> Submit a New Lead</h1>

      <?php if ($errors): ?>
        <ul class="error-list" role="alert" aria-live="assertive">
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form method="POST" action="submit-lead.php" novalidate id="leadForm">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div class="form-group">
          <label for="customer_name">Customer Name <span class="required">*</span></label>
          <input type="text" id="customer_name" name="customer_name" required aria-required="true" 
                 value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" class="form-control" />
          <div class="error-message" id="customer_name-error">Customer name is required.</div>
        </div>

        <div class="form-group">
          <label for="customer_email">Customer Email <span class="required">*</span></label>
          <input type="email" id="customer_email" name="customer_email" required aria-required="true"
                 value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>" class="form-control" />
          <div class="error-message" id="customer_email-error">Please enter a valid email address.</div>
        </div>

        <div class="form-group">
          <label for="customer_phone">Customer Phone <span class="required">*</span></label>
          <input type="tel" id="customer_phone" name="customer_phone" required aria-required="true"
                 value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>" class="form-control" />
          <div class="error-message" id="customer_phone-error">Please enter a valid phone number.</div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="category_id">Product Category <span class="required">*</span></label>
            <select id="category_id" name="category_id" required aria-required="true" class="form-control">
              <option value="">-- Choose a category --</option>
              <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['id'] ?>"
                  <?= (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : (($firstCategoryId == $category['id'] && !isset($_POST['category_id'])) ? 'selected' : '') ?>>
                  <?= htmlspecialchars($category['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="error-message" id="category_id-error">Please select a product category.</div>
          </div>

          <div class="form-group">
            <label for="product_id">Interested Product <span class="required">*</span></label>
            <select id="product_id" name="product_id" required aria-required="true" class="form-control">
              <option value="">-- Choose a product --</option>
              <!-- Options will be populated by JavaScript -->
            </select>
            <div class="error-message" id="product_id-error">Please select a product.</div>
          </div>
        </div>
        
        <div class="form-actions">
          <button type="submit" class="btn-submit-lead">
            <i class="fas fa-check-circle"></i> Submit Lead
          </button>
          <a href="leads.php" class="btn-secondary">
            <i class="fas fa-times-circle"></i> Cancel
          </a>
        </div>
      </form>
    </div>
  </main>

  <!-- Include the footer -->
  <?php include 'includes/footer.php'; ?>

  <!-- JavaScript to handle dynamic product dropdown and form validation -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const productsByCategory = <?= json_encode($productsByCategory); ?>;
      const categorySelect = document.getElementById('category_id');
      const productSelect = document.getElementById('product_id');
      const form = document.getElementById('leadForm');
      
      // Form fields
      const customerNameInput = document.getElementById('customer_name');
      const customerEmailInput = document.getElementById('customer_email');
      const customerPhoneInput = document.getElementById('customer_phone');
      
      // Previously selected product ID or null
      const previouslySelectedProductId = <?= json_encode($_POST['product_id'] ?? null); ?>;

      // Add event listeners for real-time validation
      customerNameInput.addEventListener('blur', validateCustomerName);
      customerEmailInput.addEventListener('blur', validateCustomerEmail);
      customerPhoneInput.addEventListener('blur', validateCustomerPhone);
      categorySelect.addEventListener('change', validateCategory);
      productSelect.addEventListener('change', validateProduct);
      
      // Form submission validation
      form.addEventListener('submit', function(event) {
        let isValid = true;
        
        // Validate all fields
        if (!validateCustomerName()) isValid = false;
        if (!validateCustomerEmail()) isValid = false;
        if (!validateCustomerPhone()) isValid = false;
        if (!validateCategory()) isValid = false;
        if (!validateProduct()) isValid = false;
        
        // If form is not valid, prevent submission
        if (!isValid) {
          event.preventDefault();
          return false;
        }
      });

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
      
      // Validation functions
      function validateCustomerName() {
        const nameError = document.getElementById('customer_name-error');
        const value = customerNameInput.value.trim();
        
        if (value === '') {
          showError(customerNameInput, nameError, 'Customer name is required.');
          return false;
        } else {
          hideError(customerNameInput, nameError);
          return true;
        }
      }
      
      function validateCustomerEmail() {
        const emailError = document.getElementById('customer_email-error');
        const value = customerEmailInput.value.trim();
        
        if (value === '') {
          showError(customerEmailInput, emailError, 'Customer email is required.');
          return false;
        } else if (!isValidEmail(value)) {
          showError(customerEmailInput, emailError, 'Please enter a valid email address.');
          return false;
        } else {
          hideError(customerEmailInput, emailError);
          return true;
        }
      }
      
      function validateCustomerPhone() {
        const phoneError = document.getElementById('customer_phone-error');
        const value = customerPhoneInput.value.trim();
        
        if (value === '') {
          showError(customerPhoneInput, phoneError, 'Customer phone is required.');
          return false;
        } else if (!isValidPhone(value)) {
          showError(customerPhoneInput, phoneError, 'Please enter a valid phone number.');
          return false;
        } else {
          hideError(customerPhoneInput, phoneError);
          return true;
        }
      }
      
      function validateCategory() {
        const categoryError = document.getElementById('category_id-error');
        const value = categorySelect.value;
        
        if (value === '') {
          showError(categorySelect, categoryError, 'Please select a product category.');
          return false;
        } else {
          hideError(categorySelect, categoryError);
          return true;
        }
      }
      
      function validateProduct() {
        const productError = document.getElementById('product_id-error');
        const value = productSelect.value;
        
        if (value === '') {
          showError(productSelect, productError, 'Please select a product.');
          return false;
        } else {
          hideError(productSelect, productError);
          return true;
        }
      }
      
      function showError(input, errorElement, message) {
        input.classList.add('error');
        errorElement.textContent = message;
        errorElement.style.display = 'block';
      }
      
      function hideError(input, errorElement) {
        input.classList.remove('error');
        errorElement.style.display = 'none';
      }
      
      function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
      }
      
      function isValidPhone(phone) {
        const phoneRegex = /^\+?[0-9\s\-]+$/;
        return phoneRegex.test(phone);
      }
    });
  </script>

</body>

</html>