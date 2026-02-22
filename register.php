<?php
/* register.php */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include 'includes/db_connection.php';

// Redirect if already logged in
if (isset($_SESSION['partner_id'])) {
    header("Location: index.php");
    exit;
}
// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize error and success messages
$error = '';
$success = '';

// Initialize form data
$name = '';
$email = '';
$phone = '';
$address = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Security validation failed. Please try again.';
    } else {
        // Retrieve and sanitize form data
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate form data
        if (empty($name)) {
            $error = 'Please enter your name.';
        } elseif (empty($email)) {
            $error = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (empty($password)) {
            $error = 'Please enter a password.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM partners WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $error = 'An account with this email already exists.';
                } else {
                    // Hash the password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new partner into database
                    $stmt = $pdo->prepare("INSERT INTO partners (name, email, phone, address, password, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$name, $email, $phone, $address, $hashed_password]);
                    
                    // Get the new partner ID
                    $partner_id = $pdo->lastInsertId();
                    
                    // Insert default preferences for the new partner
                    $stmt = $pdo->prepare("INSERT INTO partner_preferences (partner_id, notification_email, notification_sms, language, timezone, date_format, theme) VALUES (?, 1, 0, 'en', 'UTC', 'Y-m-d', 'light')");
                    $stmt->execute([$partner_id]);
                    
                    // Set success message
                    $success = 'Registration successful! Your account is pending approval. You will be notified when it is activated.';
                    
                    // Clear form data
                    $name = '';
                    $email = '';
                    $phone = '';
                    $address = '';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Register - Partners Market</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <meta name="description" content="Register for a Partners Market account to start selling your products." />
    <meta name="keywords" content="Partners Market, register, account, partner, sell products" />
    <meta name="author" content="D. Perry" />
    <link rel="stylesheet" href="assets/css/login.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    
    <!-- Custom styles for register page -->
    <style>
        /* Adjust container height for register page */
        .login-container {
            min-height: 400px;
            max-height: 85vh;
            overflow-y: auto;
        }
        
        /* Reduce padding for register page */
        .login-card {
            padding: 15px;
        }
        
        .login-info {
            padding: 20px 15px;
        }
        
        /* Reduce margins for form elements */
        .form-group {
            margin-bottom: 8px;
        }
        
        .login-header {
            margin-bottom: 10px;
        }
        
        .login-footer {
            margin-top: 15px;
        }
        
        /* Adjust feature section */
        .features {
            margin-bottom: 15px;
        }
        
        .feature {
            margin-bottom: 10px;
        }
        
        /* Make password hint smaller */
        .password-hint {
            font-size: 0.7rem;
            color: var(--gray);
            margin-top: 2px;
        }
        
        /* Adjust testimonial section */
        .testimonial {
            padding: 10px;
            margin-top: auto;
        }
        
        .testimonial blockquote {
            font-size: 0.85rem;
            margin-bottom: 5px;
        }
        
        .testimonial cite {
            font-size: 0.75rem;
        }
        
        /* Logo styling for desktop */
        .login-logo {
            max-width: 120px;
            margin-bottom: 5px;
            margin-top: 60px;
            border-radius: 20px;
        }
        
        /* Reduce header font sizes */
        .login-header h1 {
            font-size: 1.4rem;
            margin-bottom: 5px;
        }
        
        .login-header p {
            font-size: 0.9rem;
        }
        
        /* Reduce input padding */
        .form-group input {
            padding: 8px 12px;
            font-size: 0.9rem;
        }
        
        /* Reduce button padding */
        .login-btn {
            padding: 8px;
            font-size: 0.95rem;
        }
        
        /* Reduce alert padding */
        .alert {
            padding: 6px 10px;
            font-size: 0.85rem;
            margin-bottom: 10px;
        }
        
        /* Remove social login section */
        .social-login {
            display: none;
        }
        
        /* Mobile-specific styles */
        @media (max-width: 768px) {
            /* Full width container for mobile */
            body {
                padding: 10px;
            }
            
            .login-container {
                flex-direction: column;
                max-width: 100%;
                max-height: none;
                min-height: auto;
                border-radius: 8px;
                overflow: hidden;
            }
            
            .login-card {
                padding: 20px 15px;
                order: 2;
            }
            
            .login-info {
                padding: 25px 15px;
                order: 1;
                min-height: 200px;
            }
            
            /* Center content on mobile */
            .login-header {
                text-align: center;
            }
            
            .login-logo {
                max-width: 100px;
                margin: 20px auto 10px;
                display: block;
            }
            
            .login-header h1 {
                font-size: 1.3rem;
            }
            
            .login-header p {
                font-size: 0.85rem;
                margin-bottom: 15px;
            }
            
            /* Form adjustments */
            .form-group {
                margin-bottom: 12px;
            }
            
            .form-group label {
                font-size: 0.85rem;
                margin-bottom: 5px;
            }
            
            .form-group input {
                padding: 10px 12px;
                font-size: 0.9rem;
                border-radius: 4px;
            }
            
            .password-input-container {
                position: relative;
            }
            
            .toggle-password {
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
            }
            
            .login-btn {
                padding: 12px;
                font-size: 1rem;
                border-radius: 4px;
                margin-top: 5px;
            }
            
            /* Alert adjustments */
            .alert {
                padding: 8px 12px;
                font-size: 0.85rem;
                border-radius: 4px;
            }
            
            .alert i {
                margin-right: 8px;
            }
            
            /* Footer adjustments */
            .login-footer {
                margin-top: 20px;
                text-align: center;
            }
            
            .login-footer p {
                font-size: 0.85rem;
                margin-bottom: 10px;
            }
            
            .help-link {
                font-size: 0.85rem;
            }
            
            /* Info section adjustments */
            .info-content {
                text-align: center;
            }
            
            .info-content h2 {
                font-size: 1.4rem;
                margin-bottom: 10px;
            }
            
            .info-content p {
                font-size: 0.9rem;
                margin-bottom: 20px;
            }
            
            .features {
                display: flex;
                flex-direction: column;
                gap: 15px;
                margin-bottom: 20px;
            }
            
            .feature {
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                margin-bottom: 0;
            }
            
            .feature i {
                font-size: 1.5rem;
                margin-right: 10px;
                margin-bottom: 0;
            }
            
            .feature h3 {
                font-size: 1rem;
                margin-bottom: 3px;
            }
            
            .feature p {
                font-size: 0.8rem;
                margin: 0;
            }
            
            .testimonial {
                text-align: center;
                padding: 15px;
                border-radius: 6px;
            }
            
            .testimonial blockquote {
                font-size: 0.85rem;
                margin-bottom: 8px;
                font-style: italic;
            }
            
            .testimonial cite {
                font-size: 0.8rem;
            }
        }
        
        /* Extra small mobile adjustments */
        @media (max-width: 480px) {
            body {
                padding: 5px;
            }
            
            .login-card {
                padding: 15px 10px;
            }
            
            .login-info {
                padding: 20px 10px;
            }
            
            .login-header h1 {
                font-size: 1.2rem;
            }
            
            .form-group input {
                padding: 10px;
                font-size: 0.85rem;
            }
            
            .login-btn {
                padding: 10px;
                font-size: 0.95rem;
            }
            
            .feature i {
                font-size: 1.3rem;
            }
            
            .feature h3 {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <!-- Fixed logo with proper path and error handling -->
                <img src="./assets/img/partners-shake.jpg" alt="Partners Market Logo" class="login-logo" onerror="this.onerror=null; this.src='https://via.placeholder.com/100x35/4cbebc/ffffff?text=Partners+Market';">
                <h1>Create Account</h1>
                <p>Join Partners Market to start selling</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" id="successAlert" role="alert">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="register.php" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <div class="form-group">
                    <label for="name">
                        <i class="fas fa-user"></i> Full Name
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        autocomplete="name"
                        required
                        value="<?= htmlspecialchars($name) ?>"
                        placeholder="Company Name" />
                    <div class="error-message" id="name-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        autocomplete="email"
                        required
                        value="<?= htmlspecialchars($email) ?>"
                        placeholder="your@email.com" />
                    <div class="error-message" id="email-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="phone">
                        <i class="fas fa-phone"></i> Phone
                    </label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        autocomplete="tel"
                        value="<?= htmlspecialchars($phone) ?>"
                        placeholder="+1-555-123-4567" />
                    <div class="error-message" id="phone-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="address">
                        <i class="fas fa-map-marker-alt"></i> Address
                    </label>
                    <input
                        type="text"
                        id="address"
                        name="address"
                        autocomplete="street-address"
                        value="<?= htmlspecialchars($address) ?>"
                        placeholder="Your business address" />
                    <div class="error-message" id="address-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="password-input-container">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            required
                            placeholder="Create password" />
                        <button type="button" id="togglePassword" class="toggle-password" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="password-error"></div>
                    <small class="password-hint">8+ characters, mix letters & numbers</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Confirm
                    </label>
                    <div class="password-input-container">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            autocomplete="new-password"
                            required
                            placeholder="Confirm password" />
                        <button type="button" id="toggleConfirmPassword" class="toggle-password" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="confirm_password-error"></div>
                </div>
                
                <button type="submit" class="login-btn" id="registerBtn">
                    <span id="btnText">Create Account</span>
                    <span id="btnLoader" class="loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Creating...
                    </span>
                </button>
            </form>
            
            <div class="login-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
                <div class="help-link">
                    <a href="help.php"><i class="fas fa-question-circle"></i> Need help?</a>
                </div>
            </div>
        </div>
        
        <div class="login-info">
            <div class="info-content">
                <h2>Join Partners Market</h2>
                <p>Create an account to start selling your products.</p>
                
                <div class="features">
                    <div class="feature">
                        <i class="fas fa-chart-line"></i>
                        <div>
                            <h3>Grow Your Business</h3>
                            <p>Access tools to expand your customer base</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-handshake"></i>
                        <div>
                            <h3>Partnership Benefits</h3>
                            <p>Exclusive benefits and support</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-shipping-fast"></i>
                        <div>
                            <h3>Order Processing</h3>
                            <p>Streamlined order management</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial">
                    <blockquote>
                        "Joining Partners Market increased our sales by 40% in the first quarter."
                    </blockquote>
                    <cite>- D. Perry, Partner since 2025</cite>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password visibility toggle
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    const icon = this.querySelector('i');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }
            
            if (toggleConfirmPassword && confirmPasswordInput) {
                toggleConfirmPassword.addEventListener('click', function() {
                    const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    confirmPasswordInput.setAttribute('type', type);
                    
                    const icon = this.querySelector('i');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }
            
            // Form validation
            const registerForm = document.getElementById('registerForm');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const phoneInput = document.getElementById('phone');
            const addressInput = document.getElementById('address');
            const nameError = document.getElementById('name-error');
            const emailError = document.getElementById('email-error');
            const phoneError = document.getElementById('phone-error');
            const addressError = document.getElementById('address-error');
            const passwordError = document.getElementById('password-error');
            const confirmPasswordError = document.getElementById('confirm_password-error');
            const registerBtn = document.getElementById('registerBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            
            if (registerForm) {
                registerForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Reset error messages
                    nameError.textContent = '';
                    emailError.textContent = '';
                    phoneError.textContent = '';
                    addressError.textContent = '';
                    passwordError.textContent = '';
                    confirmPasswordError.textContent = '';
                    
                    // Validate name
                    if (!nameInput.value.trim()) {
                        nameError.textContent = 'Please enter your name';
                        nameInput.focus();
                        return;
                    }
                    
                    // Validate email
                    if (!emailInput.value.trim()) {
                        emailError.textContent = 'Please enter your email address';
                        emailInput.focus();
                        return;
                    } else if (!isValidEmail(emailInput.value.trim())) {
                        emailError.textContent = 'Please enter a valid email address';
                        emailInput.focus();
                        return;
                    }
                    
                    // Validate password
                    if (!passwordInput.value) {
                        passwordError.textContent = 'Please enter a password';
                        passwordInput.focus();
                        return;
                    } else if (passwordInput.value.length < 8) {
                        passwordError.textContent = 'Password must be at least 8 characters long';
                        passwordInput.focus();
                        return;
                    }
                    
                    // Validate confirm password
                    if (!confirmPasswordInput.value) {
                        confirmPasswordError.textContent = 'Please confirm your password';
                        confirmPasswordInput.focus();
                        return;
                    } else if (passwordInput.value !== confirmPasswordInput.value) {
                        confirmPasswordError.textContent = 'Passwords do not match';
                        confirmPasswordInput.focus();
                        return;
                    }
                    
                    // Show loading state
                    registerBtn.disabled = true;
                    btnText.style.display = 'none';
                    btnLoader.style.display = 'inline-block';
                    
                    // Submit the form
                    this.submit();
                });
            }
            
            // Email validation helper
            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }
            
            // Auto-focus name field if it has no value
            if (nameInput && !nameInput.value) {
                nameInput.focus();
            }
            
            // Auto-hide success message after 5 seconds
            const successAlert = document.getElementById('successAlert');
            if (successAlert) {
                setTimeout(function() {
                    // Fade out the alert
                    successAlert.style.opacity = '0';
                    
                    // Remove the alert from DOM after fade out completes
                    setTimeout(function() {
                        successAlert.remove();
                    }, 500); // Wait for the fade transition to complete
                }, 5000); // 5 seconds
            }
        });
    </script>
    <!-- Start of HubSpot Embed Code -->
    <script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/50447557.js"></script>
    <!-- End of HubSpot Embed Code -->
</body>
</html>