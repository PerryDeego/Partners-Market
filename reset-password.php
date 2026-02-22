<?php
/* reset-password.php */
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'includes/db_connection.php';

// Redirect if already logged in
if (isset($_SESSION['partner_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

// Get token from URL
$token = $_GET['token'] ?? '';

if (!$token) {
    $error = 'Invalid or missing reset token.';
} else {
    // Check if token is valid and not expired
    $stmt = $pdo->prepare("SELECT email, created_at FROM password_resets WHERE token = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    
    if (!$reset) {
        $error = 'Invalid reset token.';
    } elseif (strtotime($reset['created_at']) < strtotime('-1 hour')) {
        $error = 'Reset token has expired. Please request a new one.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (!$password) {
            $error = 'Please enter a new password.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            try {
                // Update user password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE partners SET password = ? WHERE email = ?");
                $stmt->execute([$hashed_password, $reset['email']]);
                
                // Delete used token
                $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt->execute([$token]);
                
                $success = 'Your password has been successfully reset. You can now login with your new password.';
                
                // Redirect to login page after a short delay
                header("refresh:3;url=login.php?reset=success");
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
    <title>Reset Password - Partners Market</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <meta name="description" content="Reset your Partners Market account password" />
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
                <h1>Create New Password</h1>
                <p>Enter your new password below</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$error && !$success): ?>
            <form method="POST" action="reset-password.php?token=<?= htmlspecialchars($token) ?>" id="resetPasswordForm" novalidate>
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> New Password
                    </label>
                    <div class="password-input-container">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            required
                            placeholder="Enter your new password" />
                        <button type="button" id="togglePassword" class="toggle-password" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-meter">
                            <div class="strength-meter-fill" id="password-strength-meter"></div>
                        </div>
                        <p class="strength-text" id="password-strength-text">Enter a password</p>
                    </div>
                    <div class="error-message" id="password-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Confirm New Password
                    </label>
                    <div class="password-input-container">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            autocomplete="new-password"
                            required
                            placeholder="Confirm your new password" />
                        <button type="button" id="toggleConfirmPassword" class="toggle-password" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="confirm-password-error"></div>
                </div>
                
                <button type="submit" class="login-btn" id="submitBtn">
                    <span id="btnText">Reset Password</span>
                    <span id="btnLoader" class="loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Updating...
                    </span>
                </button>
            </form>
            <?php endif; ?>
            
            <div class="login-footer">
                <p>Remember your password? <a href="login.php">Back to login</a></p>
            </div>
        </div>
        
        <div class="login-info">
            <div class="info-content">
                <h2>Create a Strong Password</h2>
                <p>For your security, please create a strong password that you don't use elsewhere.</p>
                
                <div class="features">
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <h3>Minimum 8 Characters</h3>
                            <p>Use at least 8 characters for your password</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-font"></i>
                        <div>
                            <h3>Mix Characters</h3>
                            <p>Combine letters, numbers, and symbols</p>
                        </div>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-user-shield"></i>
                        <div>
                            <h3>Unique Password</h3>
                            <p>Don't reuse passwords from other sites</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password visibility toggles
            const togglePassword = document.getElementById('togglePassword');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            const passwordInput = document.getElementById('password');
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
            
            // Password strength meter
            const newPasswordInput = document.getElementById('password');
            const strengthMeter = document.getElementById('password-strength-meter');
            const strengthText = document.getElementById('password-strength-text');
            
            if (newPasswordInput) {
                newPasswordInput.addEventListener('input', function() {
                    const password = this.value;
                    let strength = 0;
                    
                    if (password.length >= 8) strength += 1;
                    if (password.match(/[a-z]+/)) strength += 1;
                    if (password.match(/[A-Z]+/)) strength += 1;
                    if (password.match(/[0-9]+/)) strength += 1;
                    if (password.match(/[$@#&!]+/)) strength += 1;
                    
                    // Update strength meter
                    strengthMeter.style.width = (strength * 20) + '%';
                    
                    // Update strength text
                    if (strength === 0) {
                        strengthText.textContent = 'Enter a password';
                        strengthMeter.style.backgroundColor = '#e74c3c';
                    } else if (strength <= 2) {
                        strengthText.textContent = 'Weak password';
                        strengthMeter.style.backgroundColor = '#e74c3c';
                    } else if (strength === 3) {
                        strengthText.textContent = 'Medium password';
                        strengthMeter.style.backgroundColor = '#f39c12';
                    } else if (strength === 4) {
                        strengthText.textContent = 'Strong password';
                        strengthMeter.style.backgroundColor = '#27ae60';
                    } else {
                        strengthText.textContent = 'Very strong password';
                        strengthMeter.style.backgroundColor = '#27ae60';
                    }
                });
            }
            
            // Form validation
            const resetPasswordForm = document.getElementById('resetPasswordForm');
            const passwordError = document.getElementById('password-error');
            const confirmPasswordError = document.getElementById('confirm-password-error');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            
            if (resetPasswordForm) {
                resetPasswordForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Reset error messages
                    passwordError.textContent = '';
                    confirmPasswordError.textContent = '';
                    
                    // Validate password
                    if (!passwordInput.value) {
                        passwordError.textContent = 'Please enter a new password';
                        passwordInput.focus();
                        return;
                    } elseif (passwordInput.value.length < 8) {
                        passwordError.textContent = 'Password must be at least 8 characters long';
                        passwordInput.focus();
                        return;
                    }
                    
                    // Validate confirm password
                    if (!confirmPasswordInput.value) {
                        confirmPasswordError.textContent = 'Please confirm your new password';
                        confirmPasswordInput.focus();
                        return;
                    } elseif (passwordInput.value !== confirmPasswordInput.value) {
                        confirmPasswordError.textContent = 'Passwords do not match';
                        confirmPasswordInput.focus();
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
            
            // Auto-focus password field if it has no value
            if (passwordInput && !passwordInput.value) {
                passwordInput.focus();
            }
        });
    </script>
</body>
</html>