<?php
// product.php - Product details page with enhanced agent contact options

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$partner_id = $_SESSION['partner_id'];

// Validate and get product ID from query parameter
 $product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
  die('Invalid product ID');
}

// Fetch product with agent info including photo path and direct contacts
 $stmt = $pdo->prepare('
    SELECT p.name, p.image_path, p.description, p.price,
           a.id AS agent_id, a.name AS agent_name, a.email AS agent_email, a.phone AS agent_phone,
           a.whatsapp_number, a.messaging_tool, a.photo_path AS agent_photo,
           c.name AS category_name, c.id AS category_id
    FROM products p
    LEFT JOIN agents a ON p.agent_id = a.id
    LEFT JOIN categories c ON p.category_id = c.id  -- FIXED: Changed from partner_categories to categories
    WHERE p.id = ?
');
 $stmt->execute([$product_id]);
 $product = $stmt->fetch();
if (!$product) {
  die('Product not found');
}

// Fetch all additional contacts for the agent from agent_contacts table
 $agentContacts = [];
if ($product['agent_id']) {
  $contactsStmt = $pdo->prepare('SELECT contact_type, contact_value FROM agent_contacts WHERE agent_id = ?');
  $contactsStmt->execute([$product['agent_id']]);
  $agentContacts = $contactsStmt->fetchAll();
}

// Combine all contact info
 $allContacts = [];
if (!empty($product['agent_email'])) {
  $allContacts[] = ['contact_type' => 'email', 'contact_value' => $product['agent_email']];
}
if (!empty($product['agent_phone'])) {
  $allContacts[] = ['contact_type' => 'phone', 'contact_value' => $product['agent_phone']];
}
if (!empty($product['messaging_tool']) && !in_array(strtolower($product['messaging_tool']), ['whatsapp', 'email', 'phone'])) {
  $allContacts[] = ['contact_type' => $product['messaging_tool'], 'contact_value' => ''];
}
foreach ($agentContacts as $contact) {
  if (strtolower($contact['contact_type']) !== 'whatsapp') {
    $allContacts[] = $contact;
  }
}

// Page title + meta tags
 $pageTitle = htmlspecialchars($product['name']) . " | Partners Market";
 $pageDescription = "Details and information for " . htmlspecialchars($product['name']) . " in the category " . htmlspecialchars($product['category_name']) . " at Partners Market.";
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($pageTitle ?? 'Partners Market') ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDescription ?? '') ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="./assets/css/product.css" />
  <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
  <?php
  $currentPage = 'product';

  // Include the header
  include 'includes/header.php';
  ?>

  <!-- ==================== MAIN CONTENT ==================== -->
  <main class="container product-page" role="main">
    <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="breadcrumb-nav">
      <ol>
        <li><a href="index.php" class="nav-link">Home</a><span aria-hidden="true"> </span></li>
        <li><a href="categories.php" class="nav-link">Categories</a><span aria-hidden="true"> </span></li>
        <li><a href="categories.php?id=<?= (int)$product['category_id'] ?>" class="nav-link"><?= htmlspecialchars($product['category_name']) ?></a><span aria-hidden="true"> </span></li>
        <li aria-current="page"><?= htmlspecialchars($product['name']) ?></li>
      </ol>
    </nav>
    <!-- Product Details Section -->
    <div class="product-section" aria-labelledby="product-title">
      <!-- Product Title -->
      <div class="product-header">
        <h1 class="product-title" id="product-title"><?= htmlspecialchars($product['name']) ?></h1>
        <div class="product-meta">
          <span class="category-badge"><?= htmlspecialchars($product['category_name']) ?></span>
          <span class="price-badge">$<?= number_format($product['price'], 2) ?></span>
        </div>
      </div>
      <div class="product-content">
        <!-- Product Images -->
        <div class="product-images">
          <?php if ($product['image_path']): ?>
            <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" />
          <?php else: ?>
            <img src="images/no-image-available.png" alt="No image available" loading="lazy" />
          <?php endif; ?>
        </div>
        <!-- Product Info -->
        <div class="product-info">
          <div class="product-description">
            <h3>Description</h3>
            <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
          </div>
          <!-- Agent Contact Section -->
          <?php if ($product['agent_name']): ?>
            <div class="agent-contact" aria-label="Contact agent section">
              <h3>Contact Agent</h3>
              <!-- Structured agent header -->
              <div class="agent-header">
                <div class="agent-info">
                  <p class="agent-name"><?= htmlspecialchars($product['agent_name']) ?></p>
                </div>
                <?php if (!empty($product['agent_photo'])): ?>
                  <div class="agent-photo-container">
                    <img src="<?= htmlspecialchars($product['agent_photo']) ?>" alt="Photo of <?= htmlspecialchars($product['agent_name']) ?>" class="agent-photo" />
                  </div>
                <?php endif; ?>
              </div>
              <!-- Contact Options -->
              <div class="contact-options">
                <!-- WhatsApp Button -->
                <?php if (!empty($product['whatsapp_number'])): ?>
                  <a href="https://wa.me/<?= preg_replace('/\D/', '', $product['whatsapp_number']) ?>" target="_blank" rel="noopener noreferrer" class="btn-whatsapp" aria-label="Contact via WhatsApp">
                    <i class="fab fa-whatsapp contact-icon"></i> WhatsApp
                  </a>
                <?php endif; ?>

                <!-- Telegram Button -->
                <?php if (!empty($product['messaging_tool']) && strtolower($product['messaging_tool']) === 'telegram'): ?>
                  <?php
                  // Get the Telegram contact value from agent_contacts if available
                  $telegramUsername = '';
                  foreach ($agentContacts as $contact) {
                    if (strtolower($contact['contact_type']) === 'telegram') {
                      $telegramUsername = $contact['contact_value'];
                      break;
                    }
                  }
                  ?>
                  <?php if (!empty($telegramUsername)): ?>
                    <a href="https://t.me/<?= htmlspecialchars($telegramUsername) ?>" target="_blank" rel="noopener noreferrer" class="btn-telegram" aria-label="Contact via Telegram">
                      <i class="fab fa-telegram contact-icon"></i> Telegram
                    </a>
                  <?php endif; ?>
                <?php endif; ?>

                <!-- Other contacts list -->
                <?php if (!empty($allContacts)): ?>
                  <div class="other-contacts">
                    <h4>Other Contacts:</h4>
                    <ul class="contacts-list">
                      <?php foreach ($allContacts as $contact): ?>
                        <?php
                        // Skip Telegram contacts since we already have a button for them
                        if (strtolower($contact['contact_type']) === 'telegram') {
                          continue;
                        }
                        ?>
                        <li class="contact-item" data-contact-type="<?= strtolower($contact['contact_type']) ?>">
                          <div class="contact-icon">
                            <?php
                            $type = strtolower($contact['contact_type']);
                            if ($type === 'email') {
                              echo '<i class="fas fa-envelope"></i>';
                            } elseif ($type === 'phone') {
                              echo '<i class="fas fa-phone"></i>';
                            } else {
                              echo '<i class="fas fa-address-card"></i>';
                            }
                            ?>
                          </div>
                          <div class="contact-content">
                            <span class="contact-type"><?= htmlspecialchars(ucwords($contact['contact_type'])) ?>:</span>
                            <div class="contact-value">
                              <?php
                              $value = htmlspecialchars($contact['contact_value']);
                              if ($type === 'email' && !empty($value)) {
                                echo '<a href="mailto:' . $value . '" class="contact-link">' . $value . '</a>';
                              } elseif (($type === 'phone' || $type === 'mobile') && !empty($value)) {
                                echo '<a href="tel:' . preg_replace('/\D/', '', $value) . '" class="contact-link">' . $value . '</a>';
                              } elseif (empty($value)) {
                                echo '<span class="contact-text">' . htmlspecialchars(ucwords($contact['contact_type'])) . '</span>';
                              } else {
                                echo '<span class="contact-text">' . $value . '</span>';
                              }
                              ?>
                            </div>
                          </div>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php elseif (empty($product['whatsapp_number']) && (empty($product['messaging_tool']) || strtolower($product['messaging_tool']) !== 'telegram')): ?>
                  <p><em>No contact information available for this agent.</em></p>
                <?php endif; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="no-agent">
              <p><em>No agent assigned yet.</em></p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <!-- Related Products Section -->
    <div class="related-products">
      <div class="section-header">
        <h2>Related Products</h2>
        <p>You might also like</p>
      </div>
      <div class="related-products-grid">
        <?php
        // Fetch related products from the same category
        $relatedStmt = $pdo->prepare('
          SELECT id, name, image_path, price 
          FROM products 
          WHERE category_id = ? AND id != ? 
          ORDER BY created_at DESC 
          LIMIT 4
        ');
        $relatedStmt->execute([$product['category_id'], $product_id]);
        $relatedProducts = $relatedStmt->fetchAll();

        if (empty($relatedProducts)):
          echo '<p class="no-related">No related products found.</p>';
        else:
          foreach ($relatedProducts as $related):
        ?>
            <div class="related-product-card">
              <div class="related-product-image">
                <?php if ($related['image_path']): ?>
                  <img src="<?= htmlspecialchars($related['image_path']) ?>" alt="<?= htmlspecialchars($related['name']) ?>" />
                <?php else: ?>
                  <img src="images/no-image-available.png" alt="No image available" />
                <?php endif; ?>
              </div>
              <div class="related-product-info">
                <h3><?= htmlspecialchars($related['name']) ?></h3>
                <div class="related-product-price">
                  <span class="price">$<?= number_format($related['price'], 2) ?></span>
                </div>
                <a href="product.php?id=<?= (int)$related['id'] ?>" class="view-product-btn">View Details</a>
              </div>
            </div>
        <?php
          endforeach;
        endif;
        ?>
      </div>
    </div>
  </main>

  <?php
  // Prepare contact link for the floating button
  $contactHref = '#contact-section'; // fallback link
  $contactLabel = 'Contact';
  $contactIcon = 'fa-envelope';

  // Use WhatsApp if available
  if (!empty($product['whatsapp_number'])) {
    $whatsappNumber = preg_replace('/\D/', '', $product['whatsapp_number']);
    $contactHref = 'https://wa.me/' . $whatsappNumber;
    $contactLabel = 'WhatsApp';
    $contactIcon = 'fab fa-whatsapp';
  }
  // Use Telegram if available and no WhatsApp
  elseif (!empty($product['messaging_tool']) && strtolower($product['messaging_tool']) === 'telegram') {
    foreach ($agentContacts as $contact) {
      if (strtolower($contact['contact_type']) === 'telegram' && !empty($contact['contact_value'])) {
        $contactHref = 'https://t.me/' . htmlspecialchars($contact['contact_value']);
        $contactLabel = 'Telegram';
        $contactIcon = 'fab fa-telegram';
        break;
      }
    }
  }
  // Use phone if WhatsApp and Telegram not available
  elseif (!empty($product['agent_phone'])) {
    $phoneNumber = preg_replace('/\D/', '', $product['agent_phone']);
    $contactHref = 'tel:' . $phoneNumber;
    $contactLabel = 'Call';
    $contactIcon = 'fa-phone';
  }
  ?>

  <!-- Floating Contact Button -->
  <a href="<?= htmlspecialchars($contactHref) ?>" target="_blank" rel="noopener noreferrer" class="floating-contact-btn" aria-label="Contact agent via <?= htmlspecialchars($contactLabel) ?>">
    <i class="<?= $contactIcon ?>"></i> <?= htmlspecialchars($contactLabel) ?>
  </a>

  <!-- Include the footer -->
  <?php include 'includes/footer.php'; ?>

</body>

</html>