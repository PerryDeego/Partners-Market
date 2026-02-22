<!--  Header file included on all pages for consistent navigation and branding
 * Contains the top info bar, logo, and main navigation menu
 * Uses Font Awesome for icons and includes ARIA attributes for accessibility
  -->
<header>
  <div class="header-top">
    <div class="container-fluid padding-side">
      <div class="header-top-inner">
        <!-- Info Section -->
        <ul class="info list-unstyled">
          <li class="location">
            <i class="fa-solid fa-location-dot"></i>
            <span>Dev Tech, 34 Ave, Miami</span>
          </li>
          <li class="phone">
            <i class="fa-solid fa-phone"></i>
            <a href="tel:+8005550199" aria-label="Call us at +800-555-0199">+800‑555‑0199</a>
          </li>
          <li class="email">
            <i class="fa-solid fa-envelope"></i>
            <a href="mailto:info@partnersmarket.com" aria-label="Email us at info@partnersmarket.com">info@partnersmarket.com</a>
          </li>
        </ul>
        <!-- Social Links -->
        <ul class="social-links list-unstyled" aria-label="Social media links">
          <li class="social">
            <a href="#" aria-label="Visit our Facebook page" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-facebook-f"></i>
            </a>
          </li>
          <li class="social">
            <a href="#" aria-label="Visit our Twitter page" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-x-twitter"></i>
            </a>
          </li>
          <li class="social">
            <a href="#" aria-label="Visit our LinkedIn page" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-linkedin-in"></i>
            </a>
          </li>
          <li class="social">
            <a href="#" aria-label="Visit our Instagram page" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-instagram"></i>
            </a>
          </li>
          <li class="social">
            <a href="#" aria-label="Visit our YouTube channel" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-youtube"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
  <div class="header-container">
    <!-- Logo -->
    <h1 class="logo-title">
       <a href="index.php"><img src="./assets/img/partners-shake.jpg" alt="Partners Market logo" /></a>
      <span>Partners Market</span>
    </h1>
    <!-- Toggle Button (positioned to the right on mobile) -->
    <button class="menu-toggle"
      aria-controls="main-nav"
      aria-expanded="false"
      aria-label="Toggle navigation"
      type="button">
      <span class="hamburger"></span>
      <span class="hamburger"></span>
      <span class="hamburger"></span>
    </button>
    <!-- Navigation -->
    <nav id="main-nav" aria-label="Primary Navigation" class="main-nav">
      <!-- Home -->
      <a href="index.php"
        class="nav-link nav-align-right <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"
        aria-current="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'page' : '' ?>">
        <i class="fa-solid fa-house"></i> <span>Home</span>
      </a>
       <!-- Partners Categories -->
      <a href="categories.php"
        class="nav-link nav-align-right <?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-th-large"></i> <span>Categories</span>
      </a>
      <!-- Manage Orders Dropdown -->
      <div class="dropdown">
        <a href="#" class="dropdown-toggle nav-link" role="button" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-shopping-cart"></i> <span>Orders</span> <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </a>
        <ul class="dropdown-menu order-dropdown-menu">
          <li><a href="orders.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-clipboard-list"></i> <span>Order List</span>
            </a></li>
          <li><a href="submit-order.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'submit-order.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-paper-plane"></i> <span>Submit Order</span>
            </a>
          </li>
        </ul>
      </div>
      <!-- Manage Leads Dropdown -->
      <div class="dropdown">
        <a href="#" class="dropdown-toggle nav-link" role="button" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-user-tie"></i> <span>Leads</span> <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </a>
        <ul class="dropdown-menu lead-dropdown-menu">
          <li><a href="leads.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'leads.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-address-card"></i> <span>Lead List</span>
            </a></li>
          <li><a href="submit-lead.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'submit-lead.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-user-check"></i> <span>Submit Lead</span>
            </a>
          </li>
        </ul>
      </div>
      <!-- Manage Agents Dropdown -->
      <div class="dropdown">
        <a href="#" class="dropdown-toggle nav-link" role="button" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-people-group"></i> <span>Agents</span> <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </a>
        <ul class="dropdown-menu agent-dropdown-menu">
          <li><a href="agents-list.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'agents-list.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-users"></i> <span>Agents List</span>
            </a></li>
          <li><a href="add-agent.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'add-agent.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-user-plus"></i> <span>Add Agent</span>
            </a>
          </li>
        </ul>
      </div>
      <!-- Manage Products Dropdown -->
      <div class="dropdown">
        <a href="#" class="dropdown-toggle nav-link" role="button" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-cube"></i> <span>Products</span> <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </a>
        <ul class="dropdown-menu product-dropdown-menu">
          <li><a href="products.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'products-list.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-cubes"></i> <span>Products List</span>
            </a></li>
          <li><a href="add-product.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'add-product.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-square-plus"></i> <span>Add Product</span>
            </a>
          </li>
        </ul>
      </div>
      <!-- Manage Setting Dropdown -->
      <div class="dropdown">
        <a href="#" class="dropdown-toggle nav-link" role="button" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-gear"></i> <span>Account</span> <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </a>
        <ul class="dropdown-menu setting-dropdown-menu">
          <li><a href="profile.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-circle-user"></i> <span>Profile</span>
            </a></li>
          <li><a href="logout.php"
              class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'logout.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
            </a>
          </li>
        </ul>
      </div>
    </nav>
  </div>
</header>