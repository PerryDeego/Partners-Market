// header-toggle.js
document.addEventListener("DOMContentLoaded", function () {
  const menuToggle = document.querySelector(".menu-toggle");
  const mainNav = document.getElementById("main-nav");

  // Handle main menu toggle
  if (menuToggle && mainNav) {
    menuToggle.addEventListener("click", function () {
      const isExpanded = this.getAttribute("aria-expanded") === "true";

      // Toggle the navigation
      mainNav.classList.toggle("show");

      // Update ARIA attributes
      this.setAttribute("aria-expanded", !isExpanded);

      // Prevent body scroll when menu is open
      if (!isExpanded) {
        document.body.style.overflow = "hidden";
      } else {
        document.body.style.overflow = "";
      }
    });

    // Close menu when clicking outside
    document.addEventListener("click", function (event) {
      const isClickInsideNav = mainNav.contains(event.target);
      const isClickOnToggle = menuToggle.contains(event.target);

      if (
        !isClickInsideNav &&
        !isClickOnToggle &&
        mainNav.classList.contains("show")
      ) {
        mainNav.classList.remove("show");
        menuToggle.setAttribute("aria-expanded", "false");
        document.body.style.overflow = "";
      }
    });

    // Close menu when window is resized above mobile breakpoint
    window.addEventListener("resize", function () {
      if (window.innerWidth > 768 && mainNav.classList.contains("show")) {
        mainNav.classList.remove("show");
        menuToggle.setAttribute("aria-expanded", "false");
        document.body.style.overflow = "";
      }
    });
  }

  // Handle dropdown toggles in mobile view
  const dropdownToggles = document.querySelectorAll(".dropdown-toggle");

  dropdownToggles.forEach(function (toggle) {
    toggle.addEventListener("click", function (e) {
      // Only handle clicks in mobile view
      if (window.innerWidth <= 768) {
        e.preventDefault();
        e.stopPropagation();

        const dropdown = this.parentElement;
        const expanded = this.getAttribute("aria-expanded") === "true";

        // Close all other dropdowns
        document.querySelectorAll(".dropdown").forEach(function (d) {
          if (d !== dropdown) {
            d.classList.remove("show");
            const otherToggle = d.querySelector(".dropdown-toggle");
            if (otherToggle) {
              otherToggle.setAttribute("aria-expanded", "false");
            }
          }
        });

        // Toggle current dropdown
        dropdown.classList.toggle("show");
        this.setAttribute("aria-expanded", !expanded);
      }
    });
  });

  // Close dropdowns when clicking outside
  document.addEventListener("click", function (e) {
    if (window.innerWidth <= 768) {
      if (!e.target.closest(".dropdown")) {
        document.querySelectorAll(".dropdown").forEach(function (dropdown) {
          dropdown.classList.remove("show");
          const toggle = dropdown.querySelector(".dropdown-toggle");
          if (toggle) {
            toggle.setAttribute("aria-expanded", "false");
          }
        });
      }
    }
  });

  // Handle dropdowns on desktop (hover)
  if (window.innerWidth > 768) {
    const dropdowns = document.querySelectorAll(".dropdown");

    dropdowns.forEach(function (dropdown) {
      dropdown.addEventListener("mouseenter", function () {
        this.classList.add("show");
        const toggle = this.querySelector(".dropdown-toggle");
        if (toggle) {
          toggle.setAttribute("aria-expanded", "true");
        }
      });

      dropdown.addEventListener("mouseleave", function () {
        this.classList.remove("show");
        const toggle = this.querySelector(".dropdown-toggle");
        if (toggle) {
          toggle.setAttribute("aria-expanded", "false");
        }
      });
    });
  }

  // Handle window resize to switch between mobile and desktop behaviors
  let resizeTimer;
  window.addEventListener("resize", function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (window.innerWidth > 768) {
        // Reset mobile dropdown states when switching to desktop
        document.querySelectorAll(".dropdown").forEach(function (dropdown) {
          dropdown.classList.remove("show");
          const toggle = dropdown.querySelector(".dropdown-toggle");
          if (toggle) {
            toggle.setAttribute("aria-expanded", "false");
          }
        });
      }
    }, 250);
  });
});
  
// Chat functionality
document.addEventListener('DOMContentLoaded', function() {
  const chatIcon = document.querySelector('.chat-icon');
  const supportChat = document.querySelector('.support-chat');
  const closeChatBtn = document.querySelector('.close-chat');
  const chatForm = document.querySelector('.chat-form');
  const chatBox = document.querySelector('.chat-box');
  const questionInput = document.querySelector('.partner-question');
  const chatStatus = document.querySelector('.chat-status');
  const notificationBadge = document.querySelector('.chat-notification-badge');

  // Set initial status to online
  chatStatus.classList.remove('offline');
  
  // Hide notification badge initially
  if (notificationBadge) {
    notificationBadge.style.display = 'none';
  }

  // Toggle chat window
  chatIcon.addEventListener('click', () => {
    const isVisible = supportChat.style.display === 'flex';
    supportChat.style.display = isVisible ? 'none' : 'flex';
    
    // Hide notification badge when opening chat
    if (notificationBadge && !isVisible) {
      notificationBadge.style.display = 'none';
    }
    
    // Initialize chat with welcome message if empty
    if (!isVisible && chatBox.children.length === 0) {
      addBotMessage("Hello! I'm here to help. You can ask me about partner information, products, orders, leads, or agents.");
    }
  });

  closeChatBtn.addEventListener('click', () => {
    supportChat.style.display = 'none';
  });

  // Close chat if clicking outside
  window.addEventListener('click', (e) => {
    if (e.target === supportChat) {
      supportChat.style.display = 'none';
    }
  });

  // Handle chatbot form submission
  chatForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const question = questionInput.value.trim();
    if (!question) return;

    // Add user message
    addUserMessage(question);
    questionInput.value = '';

    // Show typing indicator
    showTypingIndicator();

    // Send question to backend
    fetch('partner-bot.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          question: question
        })
      })
      .then(res => {
        if (!res.ok) {
          throw new Error('Network response was not ok');
        }
        return res.json();
      })
      .then(data => {
        // Remove typing indicator
        hideTypingIndicator();
        
        // Add bot response
        addBotMessage(data.answer);
        
        // Show notification badge if chat is closed
        if (supportChat.style.display === 'none' && notificationBadge) {
          notificationBadge.style.display = 'flex';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        
        // Remove typing indicator
        hideTypingIndicator();
        
        // Add error message
        addBotMessage("Sorry, I encountered an error. Please try again later.", true);
      });
  });

  // Quick action buttons
  const quickActionBtns = document.querySelectorAll('.quick-action-btn');
  quickActionBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const question = btn.getAttribute('data-question');
      questionInput.value = question;
      chatForm.dispatchEvent(new Event('submit'));
    });
  });

  // Helper functions for chatbot
  function addUserMessage(message) {
    const userMsg = document.createElement('div');
    userMsg.innerHTML = `<strong>You:</strong> ${message}`;
    userMsg.className = 'user-message';
    chatBox.appendChild(userMsg);
    chatBox.scrollTop = chatBox.scrollHeight;
  }

  function addBotMessage(message, isError = false) {
    const botMsg = document.createElement('div');
    botMsg.innerHTML = `<strong>Partner Bot:</strong> ${message.replace(/\n/g, '<br>')}`;
    botMsg.className = isError ? 'bot-message error' : 'bot-message';
    chatBox.appendChild(botMsg);
    chatBox.scrollTop = chatBox.scrollHeight;
  }

  function showTypingIndicator() {
    const typingIndicator = document.createElement('div');
    typingIndicator.className = 'typing-indicator';
    typingIndicator.innerHTML = '<strong>Partner Bot:</strong> <span class="typing-dots">...</span>';
    chatBox.appendChild(typingIndicator);
    chatBox.scrollTop = chatBox.scrollHeight;
  }

  function hideTypingIndicator() {
    const indicator = document.querySelector('.typing-indicator');
    if (indicator) {
      indicator.remove();
    }
  }
});
