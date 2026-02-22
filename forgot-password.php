<?php
/* forgot-password.php */

// Start session and include database connection
session_start();

// Database connection
include 'includes/db_connection.php';

// Redirect if already logged in
if (isset($_SESSION['partner_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (!$email) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email exists in database
            $stmt = $pdo->prepare("SELECT id, name, email FROM partners WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate password reset token
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, created_at) VALUES (?, ?, ?)");
                $stmt->execute([$email, $token, date('Y-m-d H:i:s')]);
                
                // In a real application, you would send an email with the reset link
                // For demo purposes, we'll just show a success message
                
                $reset_link = "https://yourdomain.com/reset-password.php?token=" . $token;
                
                $success = "Password reset link has been sent to your email address. Please check your inbox.";
                
                // For testing purposes, uncomment the line below to see the reset link
                // $success .= "<br><small>Debug: <a href='$reset_link'>$reset_link</a></small>";
            } else {
                // Don't reveal if email exists or not for security
                $success = "If your email address exists in our database, you will receive a password recovery link shortly.";
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Forgot Password - Partners Market</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <meta name="description" content="Recover your Partners Market account password" />
    <link rel="stylesheet" href="assets/css/login.css" />
    <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="./assets/img/logo.png" alt="Partners Market Logo" class="login-logo">
                <h1>Reset Password</h1>
                <p>Enter your email address and we'll send you a link to reset your password</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="forgot-password.php" id="forgotPasswordForm" novalidate>
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email address
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        autocomplete="email"
                        required
                        autofocus
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        placeholder="your@email.com" />
                    <div class="error-message" id="email-error"></div>
                </div>
                
                <button type="submit" class="login-btn" id="submitBtn">
                    <span id="btnText">Send Reset Link</span>
                    <span id="btnLoader" class="loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Sending...
                    </span>
                </button>
            </form>
            
            <div class="login-footer">
                <p>Remember your password? <a href="login.php">Back to login</a></p>
            </div>
        </div>
        
        <div class="login-info">
            <div class="info-content">
                <h2>Account Recovery</h2>
                <p>If you're having trouble accessing your account, we can help you reset your password securely.</p>
                
                <div class="features">
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <h3>Secure Process</h3>
                            <p>Your account security is our top priority</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h3>Quick Recovery</h3>
                            <p>Reset your password in just a few steps</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-headset"></i>
                        <div>
                            <h3>Support Available</h3>
                            <p>Our team is ready to assist if needed</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Form validation
            const forgotPasswordForm = document.getElementById('forgotPasswordForm');
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-error');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            
            if (forgotPasswordForm) {
                forgotPasswordForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Reset error messages
                    emailError.textContent = '';
                    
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
                    
                    // Show loading state
                    submitBtn.disabled = true;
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
            
            // Auto-focus email field if it has no value
            if (emailInput && !emailInput.value) {
                emailInput.focus();
            }
        });
    </script>
</body>
</html>