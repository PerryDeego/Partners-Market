<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Include database connection and functions
include_once 'db_connection.php';
include_once 'functions.php';
include_once 'role-check.php';

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
if ($currentPage === 'index.php' && isset($_GET['page'])) {
    $currentPage = $_GET['page'];
}

// Get current directory for better active state detection
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// Generate base URL for absolute links
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' 
            || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname($_SERVER['SCRIPT_NAME']); // e.g., /partners-market/admin
// Ensure trailing slash
if (substr($scriptDir, -1) !== '/') {
    $scriptDir .= '/';
}
$baseUrl = $protocol . $host . $scriptDir;

// If we are in a subdirectory, adjust baseUrl to point to admin root
if ($currentDir !== 'admin') {
    $baseUrl = dirname($baseUrl) . '/';
}

// Get admin info from session or database if not available
if (!isset($_SESSION['admin_name']) || !isset($_SESSION['admin_email'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, name, email, status FROM admin_users WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (!$admin) {
            // If admin not found, redirect to login
            header("Location: login.php");
            exit;
        }

        // Set session variables
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_username'] = $admin['username'];
    } catch (PDOException $e) {
        // If query fails, redirect to login
        error_log("Database error in header.php: " . $e->getMessage());
        header("Location: login.php");
        exit;
    }
}

// Use session variables for admin info
$admin = [
    'id' => $_SESSION['admin_id'],
    'name' => $_SESSION['admin_name'],
    'email' => $_SESSION['admin_email'],
    'username' => $_SESSION['admin_username']
];

// Determine if user is admin/super admin using role-check functions
// This is more efficient than querying the database on every page load
$isAdmin = isAdmin();
$isSuperAdmin = isSuperAdmin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Admin Panel' ?> - Partners Market</title>
    <meta name="description" content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription) : 'Admin Panel for Partners Market' ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $baseUrl ?>assets/img/favicon.ico">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Stylesheets with correct paths -->
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/admin-style.css" />
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/profile.css" />

    <!-- Page specific styles -->
    <?php if (isset($pageStyles)): ?>
        <?= $pageStyles ?>
    <?php endif; ?>
</head>

<body>
    <div class="admin-container">
        <!-- Top Navigation -->
        <nav class="top-nav">
            <div class="nav-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="logo">
                    <a href="<?= $baseUrl ?>index.php">
                        <img src="<?= $baseUrl ?>assets/img/partners-shake.jpg" alt="Partners Market Logo" class="logo-img">
                        <span>Partners Market</span>
                    </a>
                </div>
            </div>

            <div class="nav-right">
                <div class="notifications">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="badge">5</span>
                    </button>
                </div>
                <!-- User Menu -->
                <div class="user-menu">
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($admin['name']) ?></span>
                        <span class="user-role"><?= $isSuperAdmin ? 'Super Admin' : ($isAdmin ? 'Admin' : 'User') ?></span>
                    </div>
                    <i class="fas fa-user-circle user-avatar" id="userMenuToggle"></i>

                    <!-- User Dropdown -->
                    <div class="user-dropdown" id="userDropdown">
                        <a href="<?= $baseUrl ?>profile.php">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="<?= $baseUrl ?>settings/index.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= $baseUrl ?>logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Admin Content -->
        <div class="admin-content" id="adminContent">
            <!-- Include Sidebar -->
            <?php include_once 'sidebar.php'; ?>

            <!-- Main Content -->
            <main class="main-content">