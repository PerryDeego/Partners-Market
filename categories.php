<?php


// =======================
// Database Connection
// =======================
// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

 $partner_id = $_SESSION['partner_id'];

// =======================
// Pagination Parameters
// =======================
 $limit = 12;
 $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) $page = 1;
 $offset = ($page - 1) * $limit;
 $category_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
 $search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

// =======================
// Category/Product Fetching
// =======================
if ($category_id) {
  // Count total products for pagination
  $countSql = 'SELECT COUNT(*) FROM products WHERE category_id = ?';
  $countParams = [$category_id];
  if ($search) {
    $countSql .= ' AND name LIKE ?';
    $countParams[] = "%$search%";
  }
  $countStmt = $pdo->prepare($countSql);
  $countStmt->execute($countParams);
  $totalProducts = $countStmt->fetchColumn();

  // Fetch products for current page
  $sql = '
    SELECT id, name, image_path, price, description
    FROM products
    WHERE category_id = ?';
  $params = [$category_id];
  if ($search) {
    $sql .= ' AND name LIKE ?';
    $params[] = "%$search%";
  }
  $sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
  $params[] = $limit;
  $params[] = $offset;
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $products = $stmt->fetchAll();

  // Fetch category name - FIXED: Changed from partner_categories to categories
  $catStmt = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
  $catStmt->execute([$category_id]);
  $category = $catStmt->fetch();
  if (!$category) {
    die('Invalid category ID');
  }
} else {
  // Fetch all categories - FIXED: Changed from partner_categories to categories
  $stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
  $categories = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <!-- =======================
       HTML Head Section
  ======================== -->
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($pageTitle ?? 'Partners Market') ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDescription ?? '') ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <!-- Load main CSS first -->
  <link rel="stylesheet" href="style.css" />
  <!-- Load Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <!-- Load categories-specific CSS after main CSS -->
  <link rel="stylesheet" href="./assets/css/categories.css" />
  <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
</head>
<body>
  <?php
  // =======================
  // Page Metadata & Header
  // =======================
  $pageTitle = 'Categories - Partners Market';
  $pageDescription = 'Browse categories and products at Partners Market.';
  $currentPage = 'categories';

  // Header Include
  include 'includes/header.php';
  ?>
  <main class="container">
    <!-- =======================
     Breadcrumbs
======================== -->
    <nav aria-label="breadcrumb" class="breadcrumb-nav">
      <ol>
        <li><a href="index.php" class="nav-link">Home</a><span aria-hidden="true"> </span></li>
        <?php if ($category_id): ?>
          <li><a href="categories.php" class="nav-link">Categories</a><span aria-hidden="true"> </span></li>
          <li aria-current="page"><?= htmlspecialchars($category['name']) ?></li>
        <?php else: ?>
          <li aria-current="page">Categories</li>
        <?php endif; ?>
      </ol>
    </nav>
    <!-- =======================
         Search Bar
    ======================== -->
    <?php if ($category_id): ?>
      <form class="search-form" method="get" action="categories.php" id="searchForm">
        <input type="hidden" name="id" value="<?= (int)$category_id ?>" />
        <div class="search-input-wrapper">
          <input type="search" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search ?? '') ?>" id="searchInput" />
        </div>
        <button type="submit"><i class="fas fa-search"></i> Search</button>
      </form>
    <?php endif; ?>
    <!-- =======================
         Hero Section
    ======================== -->
    <div class="intro">
      <h2><i class='fas fa-hands-helping'></i> Partners Market - Your Modern E-Commerce Experience.</h2>
      <p>Your one-stop destination to easily browse, compare, and access offerings from our trusted partners across a wide range of categories. Whether you're looking for the latest products, exclusive deals, or specialized services, Partners Market brings everything together in one convenient place, making it simple to find exactly what you need.</p>
    </div>
    <!-- =======================
         Main Content: Category or All Categories
    ======================== -->
    <?php if ($category_id): ?>
      <div aria-labelledby="category-title">
        <h2 id="category-title"><?= htmlspecialchars($category['name']) ?></h2>
        <?php if ($products): ?>
          <div class="category-list">
            <?php foreach ($products as $product): ?>
              <article class="category-card" tabindex="0" aria-labelledby="product-<?= (int)$product['id'] ?>-name product-<?= (int)$product['id'] ?>-desc">
                <h3 id="product-<?= (int)$product['id'] ?>-name"><?= htmlspecialchars($product['name']) ?></h3>
                <?php if ($product['image_path']): ?>
                  <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" />
                <?php else: ?>
                  <img src="images/no-image-available.png" alt="No image available" loading="lazy" />
                <?php endif; ?>
                <p><strong>Price:</strong> $<?= number_format($product['price'], 2) ?></p>
                <p><a href="product.php?id=<?= (int)$product['id'] ?>" class="nav-link">View Details</a></p>
              </article>
            <?php endforeach; ?>
          </div>
          <!-- =======================
               Pagination UI
          ======================== -->
          <?php if ($totalProducts > $limit): ?>
            <nav class="pagination" aria-label="Product Pagination">
              <?php
              $totalPages = ceil($totalProducts / $limit);
              $baseUrl = "categories.php?id=" . (int)$category_id;
              if ($search) $baseUrl .= "&search=" . urlencode($search);
              ?>
              <?php if ($page > 1): ?>
                <a href="<?= $baseUrl ?>&page=<?= $page - 1 ?>" class="prev" aria-label="Previous Page">Prev</a>
              <?php endif; ?>
              <?php
              $startPage = max(1, $page - 2);
              $endPage = min($totalPages, $page + 2);
              for ($p = $startPage; $p <= $endPage; $p++): ?>
                <?php if ($p == $page): ?>
                  <span class="current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                  <a href="<?= $baseUrl ?>&page=<?= $p ?>"><?= $p ?></a>
                <?php endif; ?>
              <?php endfor; ?>
              <?php if ($page < $totalPages): ?>
                <a href="<?= $baseUrl ?>&page=<?= $page + 1 ?>" class="next" aria-label="Next Page">Next</a>
              <?php endif; ?>
            </nav>
          <?php endif; ?>
        <?php else: ?>
          <p>No products found in this category.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="all-categories" aria-labelledby="all-categories-title">
        <h2 id="all-categories-title">All Categories</h2>
        <ul class="category-list">
          <?php foreach ($categories as $cat): ?>
            <li>
              <a href="categories.php?id=<?= (int)$cat['id'] ?>" class="nav-link"><?= htmlspecialchars($cat['name']) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <!-- =======================
     Partner Categories Carousel
======================== -->
    <div id="categories" class="container" aria-label="Partner Categories">
      <h2>Partner Categories</h2>
      <div class="category-list">
        <?php foreach ($categories as $cat): ?>
          <article class="category-partner" aria-labelledby="cat-<?= (int)$cat['id'] ?>">
            <h3 id="cat-<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></h3>
            <div class="carousel" id="carousel-<?= (int)$cat['id'] ?>">
              <div class="carousel-track-container">
                <ul class="carousel-track">
                  <?php
                  $stmt = $pdo->prepare('SELECT image_path, name FROM products WHERE category_id = ? ORDER BY created_at DESC LIMIT 10');
                  $stmt->execute([$cat['id']]);
                  $images = $stmt->fetchAll();
                  if ($images):
                    foreach ($images as $img): ?>
                      <li class="carousel-slide">
                        <img src="<?= htmlspecialchars($img['image_path']) ?>"
                          alt="<?= htmlspecialchars($img['name']) ?>"
                          class="carousel-image" />
                        <p class="carousel-item-name"><?= htmlspecialchars($img['name']) ?></p>
                      </li>
                    <?php endforeach;
                  else: ?>
                    <li class="carousel-slide">
                      <img src="images/icons/default-store.svg"
                        alt="<?= htmlspecialchars($cat['name']) ?>"
                        class="carousel-image" />
                      <p class="carousel-item-name"><?= htmlspecialchars($cat['name']) ?></p>
                    </li>
                  <?php endif; ?>
                </ul>
              </div>
              <button class="carousel-button left" aria-label="Previous Slide">&#10094;</button>
              <button class="carousel-button right" aria-label="Next Slide">&#10095;</button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- =======================
         Why Choose Us Section
    ======================== -->
    <div class="why-choose-us">
      <div class="why-choose-us-list">
        <div class="why-choose-us-item">
          <i class="fas fa-shipping-fast"></i>
          <div>
            <div class="why-choose-us-title">Free shipping & Return</div>
            <div class="why-choose-us-text">For all orders over $100</div>
          </div>
        </div>
        <div class="why-choose-us-item">
          <i class="fas fa-thumbs-up"></i>
          <div>
            <div class="why-choose-us-title">Customer Protection</div>
            <div class="why-choose-us-text">From click to delivery.</div>
          </div>
        </div>
        <div class="why-choose-us-item">
          <i class="fas fa-umbrella"></i>
          <div>
            <div class="why-choose-us-title">Safe Payment</div>
            <div class="why-choose-us-text">Use world's most secure payment methods.</div>
          </div>
        </div>
        <div class="why-choose-us-item">
          <i class="fas fa-life-ring"></i>
          <div>
            <div class="why-choose-us-title">Support 24/7</div>
            <div class="why-choose-us-text">We answer for question all time</div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer Include -->
  <?php include 'includes/footer.php'; ?>
  
  <!-- =======================
       Carousel JS
  ======================== -->
  <script>
    document.querySelectorAll('.carousel').forEach((carousel) => {
      const track = carousel.querySelector('.carousel-track');
      const slides = Array.from(track.children);
      const nextButton = carousel.querySelector('.carousel-button.right');
      const prevButton = carousel.querySelector('.carousel-button.left');
      const container = carousel.querySelector('.carousel-track-container');
      let currentIndex = 0;
      let slideWidth = slides[0]?.getBoundingClientRect().width || 240;
      const updateCarousel = () => {
        track.style.transform = `translateX(-${slideWidth * currentIndex}px)`;
      };
      nextButton.addEventListener('click', () => {
        currentIndex = (currentIndex + 1) % slides.length;
        updateCarousel();
      });
      prevButton.addEventListener('click', () => {
        currentIndex = (currentIndex - 1 + slides.length) % slides.length;
        updateCarousel();
      });
      // Autoplay
      const autoplayInterval = setInterval(() => {
        currentIndex = (currentIndex + 1) % slides.length;
        updateCarousel();
      }, 3500); // 3.5 seconds
      // Resize Handling
      window.addEventListener('resize', () => {
        slideWidth = slides[0]?.getBoundingClientRect().width || 240;
        updateCarousel();
      });
    });
  </script>
  
  <!-- =======================
       Search Input JS
  ======================== -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const searchInput = document.getElementById('searchInput');
      const searchForm = document.getElementById('searchForm');
      
      if (searchInput && searchForm) {
        // Listen for the search event (triggered by the browser's clear button)
        searchInput.addEventListener('search', function() {
          // When the input is cleared (either by user or the clear button)
          if (this.value === '') {
            // Submit the form to show all products
            searchForm.submit();
          }
        });
      }
    });
  </script>
  
</body>
</html>