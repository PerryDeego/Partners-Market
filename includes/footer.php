<footer>
  <div class="footer-content">
    <div class="footer-logo">
      <img src="./assets/img/partners-shake.jpg" alt="Partners Market logo" />
      <span>Partners Market</span>
    </div>
    <p class="footer-description">
      Partners Market is a dynamic sales and marketing company that partners with businesses across various industries to generate and meticulously track sales performance island-wide, offering comprehensive strategies and data-driven insights to enhance market presence, achieve tangible growth, and optimize revenue streams.
    </p>
    <div class="footer-contact">
      <div class="contact-item">
        <i class="fa-solid fa-envelope"></i>
        <a href="mailto:info@partnersmarket.com">info@partnersmarket.com</a>
      </div>
      <div class="contact-item">
        <i class="fa-solid fa-phone-volume"></i>
        <a href="tel:+8005550199">+800‑555‑0199</a>
      </div>
    </div>
    <div class="footer-social">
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
  
  <!-- Chat Interface -->
  <div class="chat-container">
    <!-- Chat Icon Button -->
    <div class="chat-icon">
      <i class="fas fa-comments"></i>
      <span class="chat-notification-badge">1</span>
    </div>

    <!-- Support Chat Window -->
    <div class="support-chat">
      <!-- Chat Header -->
      <div class="chat-header">
        <div class="chat-title-container">
          <span class="chat-status"></span>
          <span class="chat-title">Support Bot</span>
        </div>
        <button class="close-chat">&times;</button>
      </div>

      <!-- Chat Messages -->
      <div class="chat-box">
        <!-- Messages will load here -->
      </div>

      <!-- Quick Actions -->
      <div class="chat-quick-actions">
        <button class="quick-action-btn" data-question="Where can I get an agent?">Find Agent</button>
        <button class="quick-action-btn" data-question="How can I purchase an item?">Purchase Item</button>
        <button class="quick-action-btn" data-question="Show me my products">My Products</button>
        <button class="quick-action-btn" data-question="Show me my recent orders">My Orders</button>
      </div>

      <!-- User Input -->
      <form class="chat-form">
        <input type="text" class="partner-question" placeholder="Ask your question..." required>
        <button type="submit">
          <i class="fas fa-paper-plane"></i>
        </button>
      </form>
    </div>
  </div>
  
  <div class="copyright">
    &copy; <?= date('Y') ?> Partners Market. All rights reserved.
  </div>
</footer>

<!-- External JS and HubSpot -->
<script src="./assets/js/header-transition.js"></script>

<!-- Start of HubSpot Embed Code -->
<script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/50447557.js"></script>