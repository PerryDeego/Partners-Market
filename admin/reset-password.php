<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'includes/db_connection.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Check if token is provided
$token = $_GET['token'] ?? '';
if (empty($token)) {
    $error = 'Invalid or missing reset token.';
}

// Check if token is valid and not expired
if (empty($error)) {
    try {
        $stmt = $pdo->prepare("SELECT email, created_at FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);
        $resetData = $stmt->fetch();
        
        if (!$resetData) {
            $error = 'Invalid or expired reset token.';
        } else {
            // Check if token is expired (1 hour)
            $tokenTime = strtotime($resetData['created_at']);
            if ($tokenTime < time() - 3600) {
                $error = 'Reset token has expired. Please request a new one.';
                
                // Delete expired token
                $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt->execute([$token]);
            } else {
                $email = $resetData['email'];
            }
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Security validation failed. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($password) || empty($confirmPassword)) {
            $error = 'Please enter both password fields.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            try {
                // Get user ID from email
                $stmt = $pdo->prepare("SELECT id FROM partners WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    // Hash the new password
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Update user password
                    $stmt = $pdo->prepare("UPDATE partners SET password = ? WHERE id = ?");
                    $stmt->execute([$hashedPassword, $user['id']]);
                    
                    // Delete the reset token
                    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
                    $stmt->execute([$token]);
                    
                    // Log the password reset
                    $stmt = $pdo->prepare("INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) VALUES (?, 'password_reset', ?, ?)");
                    $stmt->execute([$user['id'], "Password reset successful for $email", $_SERVER['REMOTE_ADDR']]);
                    
                    // Redirect to login with success message
                    $_SESSION['reset_success'] = true;
                    header("Location: login.php?reset=success");
                    exit;
                } else {
                    $error = 'User not found.';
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
    <title>Reset Password - Partners Market</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <meta name="description" content="Reset password for Partners Market Admin" />
    <link rel="stylesheet" href="../assets/css/login.css" />
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="../assets/img/partners-shake.jpg" alt="Partners Market Logo" class="login-logo">
                <h1>Reset Password</h1>
                <p>Enter your new password</p>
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
            
            <?php if (empty($error)): ?>
                <form method="POST" action="reset-password.php?token=<?= htmlspecialchars($token) ?>" id="resetPasswordForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    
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
                        <div class="error-message" id="password-error"></div>
                        <small class="password-requirements">Password must be at least 8 characters long</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm Password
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
                    
                    <button type="submit" class="login-btn" id="resetBtn">
                        <span id="btnText">Reset Password</span>
                        <span id="btnLoader" class="loader" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Resetting...
                        </span>
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="login-footer">
                <div class="help-link">
                    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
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
            const resetPasswordForm = document.getElementById('resetPasswordForm');
            const passwordError = document.getElementById('password-error');
            const confirmPasswordError = document.getElementById('confirm-password-error');
            const resetBtn = document.getElementById('resetBtn');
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
                    resetBtn.disabled = true;
                    btnText.style.display = 'none';
                    btnLoader.style.display = 'inline-block';
                    
                    // Submit the form
                    this.submit();
                });
            }
            
            // Auto-focus password field
            if (passwordInput) {
                passwordInput.focus();
            }
        });
    </script>
</body>
</html>