<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'includes/db_connection.php';
include 'includes/functions.php';
include 'includes/role-check.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Rate limiting - check login attempts
if (!isset($_SESSION['admin_login_attempts'])) {
    $_SESSION['admin_login_attempts'] = 0;
}

// Lock account after 3 failed attempts
if ($_SESSION['admin_login_attempts'] >= 3) {
    if (!isset($_SESSION['admin_lockout_time']) || (time() - $_SESSION['admin_lockout_time']) > 900) { // 15 minutes lockout
        $_SESSION['admin_login_attempts'] = 0;
        unset($_SESSION['admin_lockout_time']);
    } else {
        $lockout_time_remaining = 900 - (time() - $_SESSION['admin_lockout_time']);
        $error = 'Account temporarily locked due to too many failed attempts. Please try again in ' . floor($lockout_time_remaining / 60) . ' minutes.';
    }
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Check for remember me cookie
$remember_token = $_COOKIE['admin_remember_token'] ?? '';
if (!empty($remember_token)) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE remember_token = ? AND status = 'active'");
        $stmt->execute([$remember_token]);
        $user = $stmt->fetch();
        
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $user['id'];
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Get admin roles and store in session
            $adminRoles = getAdminRoles($user['id']);
            $roleNames = array_column($adminRoles, 'name');
            $_SESSION['admin_roles'] = $roleNames;
            $_SESSION['is_admin'] = in_array('admin', $roleNames) || in_array('super admin', $roleNames);
            $_SESSION['is_super_admin'] = in_array('super admin', $roleNames);
            
            // Log successful login
            logAdminActivity($user['id'], 'login');
            
            header("Location: index.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Remember me login error: " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['admin_login_attempts'] < 5) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Security validation failed. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if ($email && $password) {
            try {
                // Fetch user with email
                $stmt = $pdo->prepare("SELECT id, username, password, name, email, status FROM admin_users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    // Check if account is active
                    if ($user['status'] !== 'active') {
                        $error = 'Your account is not active. Please contact support.';
                    } 
                    // Verify password
                    elseif (password_verify($password, $user['password'])) {
                        // Reset failed attempts on successful login
                        $_SESSION['admin_login_attempts'] = 0;
                        unset($_SESSION['admin_lockout_time']);
                        
                        // Update last login
                        $stmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        
                        // Get admin roles and store in session
                        $adminRoles = getAdminRoles($user['id']);
                        $roleNames = array_column($adminRoles, 'name');
                        
                        session_regenerate_id(true);
                        $_SESSION['admin_id'] = $user['id'];
                        $_SESSION['admin_name'] = $user['name'];
                        $_SESSION['admin_email'] = $user['email'];
                        $_SESSION['admin_username'] = $user['username'];
                        $_SESSION['admin_roles'] = $roleNames;
                        $_SESSION['is_admin'] = in_array('admin', $roleNames) || in_array('super admin', $roleNames);
                        $_SESSION['is_super_admin'] = in_array('super admin', $roleNames);
                        
                        // Log successful login
                        logAdminActivity($user['id'], 'login');
                        
                        // Set remember me cookie if checked
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expiry = time() + 86400 * 30; // 30 days
                            setcookie('admin_remember_token', $token, $expiry, '/admin/', '', true, true);
                            
                            // Store token in database
                            $stmt = $pdo->prepare("UPDATE admin_users SET remember_token = ? WHERE id = ?");
                            $stmt->execute([$token, $user['id']]);
                        }
                        
                        header("Location: index.php");
                        exit;
                    } else {
                        // Log failed login attempt
                        $stmt = $pdo->prepare("INSERT INTO admin_login_attempts (email, ip_address, successful) VALUES (?, ?, 0)");
                        $stmt->execute([$email, $_SERVER['REMOTE_ADDR']]);
                        
                        $_SESSION['admin_login_attempts']++;
                        if ($_SESSION['admin_login_attempts'] >= 3) {
                            $_SESSION['admin_lockout_time'] = time();
                            $error = 'Account temporarily locked due to too many failed attempts. Please try again in 15 minutes.';
                        } else {
                            $remaining_attempts = 3 - $_SESSION['admin_login_attempts'];
                            $error = 'Invalid email or password. ' . $remaining_attempts . ' attempts remaining.';
                        }
                    }
                } else {
                    // Log failed login attempt
                    $stmt = $pdo->prepare("INSERT INTO admin_login_attempts (email, ip_address, successful) VALUES (?, ?, 0)");
                    $stmt->execute([$email, $_SERVER['REMOTE_ADDR']]);
                    
                    $_SESSION['admin_login_attempts']++;
                    if ($_SESSION['admin_login_attempts'] >= 3) {
                        $_SESSION['admin_lockout_time'] = time();
                        $error = 'Account temporarily locked due to too many failed attempts. Please try again in 15 minutes.';
                    } else {
                        $remaining_attempts = 3 - $_SESSION['admin_login_attempts'];
                        $error = 'Invalid email or password. ' . $remaining_attempts . ' attempts remaining.';
                    }
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'Database error. Please try again later.';
            }
        } else {
            $error = 'Please enter both email and password.';
        }
    }
}

// Check for password reset success message
if (isset($_GET['reset']) && $_GET['reset'] == 'success') {
    $success = 'Your password has been successfully reset. Please login with your new password.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Login - Partners Market</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <meta name="description" content="Admin login for Partners Market" />
    <link rel="stylesheet" href="./assets/css/login.css" />
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="../assets/img/partners-shake.jpg" alt="Partners Market Logo" class="login-logo">
                <h1>Admin Portal</h1>
                <p>Please login to your admin account</p>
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
            
            <form method="POST" action="login.php" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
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
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="password-input-container">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            placeholder="Enter your password" />
                        <button type="button" id="togglePassword" class="toggle-password" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="password-error"></div>
                </div>
                
                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" value="1">
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                </div>
                
                <button type="submit" class="login-btn" id="loginBtn">
                    <span id="btnText">Login</span>
                    <span id="btnLoader" class="loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Authenticating...
                    </span>
                </button>
            </form>
            
            <div class="login-footer">
                <div class="help-link">
                    <a href="../index.php"><i class="fas fa-arrow-left"></i> Back to Main Site</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password visibility toggle
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    // Toggle the type attribute
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    // Toggle the icon
                    const icon = this.querySelector('i');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }
            
            // Form validation
            const loginForm = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-error');
            const passwordError = document.getElementById('password-error');
            const loginBtn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Reset error messages
                    emailError.textContent = '';
                    passwordError.textContent = '';
                    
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
                        passwordError.textContent = 'Please enter your password';
                        passwordInput.focus();
                        return;
                    }
                    
                    // Show loading state
                    loginBtn.disabled = true;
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