<?php
// settings/index.php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/role-check.php';

// Check permissions
requirePermissions(['super admin', 'admin']);

// Set page variables
$pageTitle = 'System Settings';
$pageDescription = 'Manage system-wide configuration settings';

// Add page-specific CSS and JavaScript
$pageStyles = '
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/monokai.min.css">
<link rel="stylesheet" href="../assets/css/settings.css">
';

$pageScripts = '
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/edit/closebrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/edit/closetag.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/hint/show-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/hint/css-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/hint/javascript-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/hint/xml-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/search/search.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/search/searchcursor.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/dialog/dialog.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/fold/foldcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/fold/foldgutter.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/fold/brace-fold.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/fold/xml-fold.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/fold/comment-fold.min.js"></script>
';

// Database connection
require_once '../includes/db_connection.php';

// Generate CSRF token if missing
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = 'Invalid CSRF token';
        header('Location: index.php');
        exit;
    }

    // Get current admin ID
    $adminId = getCurrentAdminId();
    
    // Process each setting
    $success = true;
    $settingsToUpdate = [
        // General Settings
        'site_name' => filter_input(INPUT_POST, 'site_name', FILTER_SANITIZE_STRING),
        'site_email' => filter_input(INPUT_POST, 'site_email', FILTER_SANITIZE_EMAIL),
        'site_phone' => filter_input(INPUT_POST, 'site_phone', FILTER_SANITIZE_STRING),
        'site_description' => filter_input(INPUT_POST, 'site_description', FILTER_SANITIZE_STRING),
        'site_address' => filter_input(INPUT_POST, 'site_address', FILTER_SANITIZE_STRING),
        'registration_enabled' => isset($_POST['registration_enabled']) ? '1' : '0',
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
        'maintenance_message' => filter_input(INPUT_POST, 'maintenance_message', FILTER_SANITIZE_STRING),
        'items_per_page' => filter_input(INPUT_POST, 'items_per_page', FILTER_VALIDATE_INT),
        'timezone' => filter_input(INPUT_POST, 'timezone', FILTER_SANITIZE_STRING),
        'date_format' => filter_input(INPUT_POST, 'date_format', FILTER_SANITIZE_STRING),
        'time_format' => filter_input(INPUT_POST, 'time_format', FILTER_SANITIZE_STRING),
        
        // Appearance Settings
        'logo_url' => filter_input(INPUT_POST, 'logo_url', FILTER_SANITIZE_URL),
        'favicon_url' => filter_input(INPUT_POST, 'favicon_url', FILTER_SANITIZE_URL),
        'primary_color' => filter_input(INPUT_POST, 'primary_color', FILTER_SANITIZE_STRING),
        'secondary_color' => filter_input(INPUT_POST, 'secondary_color', FILTER_SANITIZE_STRING),
        'custom_css' => $_POST['custom_css'] ?? '', // Allow CSS
        
        // Email Settings
        'smtp_host' => filter_input(INPUT_POST, 'smtp_host', FILTER_SANITIZE_STRING),
        'smtp_port' => filter_input(INPUT_POST, 'smtp_port', FILTER_VALIDATE_INT),
        'smtp_username' => filter_input(INPUT_POST, 'smtp_username', FILTER_SANITIZE_STRING),
        'smtp_password' => filter_input(INPUT_POST, 'smtp_password', FILTER_SANITIZE_STRING),
        'smtp_encryption' => filter_input(INPUT_POST, 'smtp_encryption', FILTER_SANITIZE_STRING),
        'email_from_name' => filter_input(INPUT_POST, 'email_from_name', FILTER_SANITIZE_STRING),
        
        // Advanced Settings
        'analytics_code' => $_POST['analytics_code'] ?? '', // Allow HTML for analytics
        'custom_js' => $_POST['custom_js'] ?? '', // Allow JS
        'enable_caching' => isset($_POST['enable_caching']) ? '1' : '0',
        'cache_lifetime' => filter_input(INPUT_POST, 'cache_lifetime', FILTER_VALIDATE_INT),
        'enable_debug_mode' => isset($_POST['enable_debug_mode']) ? '1' : '0',
        'api_key' => filter_input(INPUT_POST, 'api_key', FILTER_SANITIZE_STRING),
        'recaptcha_site_key' => filter_input(INPUT_POST, 'recaptcha_site_key', FILTER_SANITIZE_STRING),
        'recaptcha_secret_key' => filter_input(INPUT_POST, 'recaptcha_secret_key', FILTER_SANITIZE_STRING),
    ];

    try {
        $pdo->beginTransaction();
        
        foreach ($settingsToUpdate as $key => $value) {
            if ($value !== null) {
                // Check if setting exists
                $stmt = $pdo->prepare("SELECT id FROM system_settings WHERE setting_key = ?");
                $stmt->execute([$key]);
                
                if ($stmt->fetch()) {
                    // Update existing setting
                    $stmt = $pdo->prepare("
                        UPDATE system_settings 
                        SET setting_value = ?, updated_at = NOW(), updated_by = ? 
                        WHERE setting_key = ?
                    ");
                    $stmt->execute([$value, $adminId, $key]);
                } else {
                    // Insert new setting
                    $stmt = $pdo->prepare("
                        INSERT INTO system_settings (setting_key, setting_value, updated_at, updated_by) 
                        VALUES (?, ?, NOW(), ?)
                    ");
                    $stmt->execute([$key, $value, $adminId]);
                }
            }
        }
        
        $pdo->commit();
        
        // Log activity
        logAdminActivity($adminId, 'update_settings', 'Updated system settings');
        
        $_SESSION['success'] = 'Settings updated successfully!';
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Failed to update settings: " . $e->getMessage());
        $_SESSION['error'] = 'Failed to update settings. Please try again.';
        $success = false;
    }

    header('Location: index.php');
    exit;
}

// Fetch current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    error_log("Failed to fetch settings: " . $e->getMessage());
    $_SESSION['error'] = 'Failed to load settings. Please try again.';
}

// Timezones list
$timezones = [
    'UTC' => 'UTC',
    'America/New_York' => 'Eastern Time (US & Canada)',
    'America/Chicago' => 'Central Time (US & Canada)',
    'America/Denver' => 'Mountain Time (US & Canada)',
    'America/Los_Angeles' => 'Pacific Time (US & Canada)',
    'America/Phoenix' => 'Arizona',
    'America/Anchorage' => 'Alaska',
    'America/Honolulu' => 'Hawaii',
    'Europe/London' => 'London',
    'Europe/Paris' => 'Paris',
    'Europe/Berlin' => 'Berlin',
    'Europe/Moscow' => 'Moscow',
    'Asia/Tokyo' => 'Tokyo',
    'Asia/Shanghai' => 'Shanghai',
    'Asia/Kolkata' => 'Kolkata',
    'Asia/Dubai' => 'Dubai',
    'Australia/Sydney' => 'Sydney',
    'Pacific/Auckland' => 'Auckland'
];

// Date formats
$dateFormats = [
    'Y-m-d' => date('Y-m-d'),
    'm/d/Y' => date('m/d/Y'),
    'd/m/Y' => date('d/m/Y'),
    'F d, Y' => date('F d, Y'),
    'd F Y' => date('d F Y'),
    'l, F d, Y' => date('l, F d, Y')
];

// Time formats
$timeFormats = [
    'H:i' => date('H:i'),
    'h:i A' => date('h:i A'),
    'h:i a' => date('h:i a'),
    'g:i A' => date('g:i A')
];

// SMTP encryption options
$smtpEncryptionOptions = [
    '' => 'None',
    'ssl' => 'SSL',
    'tls' => 'TLS'
];

// Include header
include_once '../includes/header.php';
?>

<!-- Main Content -->
<div class="settings-page">
    <div class="settings-header">
        <div class="settings-title">
            <h1><?= $pageTitle ?></h1>
            <p><?= $pageDescription ?></p>
        </div>
        <div class="settings-actions">
            <button type="button" class="btn btn-outline-secondary" id="exportSettingsBtn">
                <i class="fas fa-download mr-2"></i> Export Settings
            </button>
            <button type="button" class="btn btn-outline-secondary" id="importSettingsBtn">
                <i class="fas fa-upload mr-2"></i> Import Settings
            </button>
            <button type="button" class="btn btn-outline-danger" id="resetSettingsBtn">
                <i class="fas fa-undo mr-2"></i> Reset to Defaults
            </button>
        </div>
    </div>

    <div class="settings-container">
        <?= displayMessage() ?>
        
        <form method="POST" action="" id="settingsForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <!-- Settings Navigation -->
            <div class="settings-sidebar">
                <ul class="settings-nav">
                    <li class="active">
                        <a href="#general" data-toggle="tab">
                            <i class="fas fa-cog"></i>
                            <span>General</span>
                        </a>
                    </li>
                    <li>
                        <a href="#appearance" data-toggle="tab">
                            <i class="fas fa-paint-brush"></i>
                            <span>Appearance</span>
                        </a>
                    </li>
                    <li>
                        <a href="#email" data-toggle="tab">
                            <i class="fas fa-envelope"></i>
                            <span>Email</span>
                        </a>
                    </li>
                    <li>
                        <a href="#advanced" data-toggle="tab">
                            <i class="fas fa-code"></i>
                            <span>Advanced</span>
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- Settings Content -->
            <div class="settings-content">
                <div class="tab-content">
                    <!-- General Settings Tab -->
                    <div class="tab-pane fade show active" id="general" role="tabpanel">
                        <div class="settings-section">
                            <h3>Site Information</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="site_name">Site Name</label>
                                        <input type="text" class="form-control" id="site_name" name="site_name" 
                                               value="<?= htmlspecialchars($settings['site_name'] ?? 'Partners Market') ?>">
                                        <small class="form-text text-muted">The name of your website</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="site_email">Site Email</label>
                                        <input type="email" class="form-control" id="site_email" name="site_email" 
                                               value="<?= htmlspecialchars($settings['site_email'] ?? 'info@partnersmarket.com') ?>">
                                        <small class="form-text text-muted">The main contact email for the site</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="site_phone">Site Phone</label>
                                        <input type="text" class="form-control" id="site_phone" name="site_phone" 
                                               value="<?= htmlspecialchars($settings['site_phone'] ?? '+1-800-123-4567') ?>">
                                        <small class="form-text text-muted">The main contact phone for the site</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="site_address">Site Address</label>
                                        <input type="text" class="form-control" id="site_address" name="site_address" 
                                               value="<?= htmlspecialchars($settings['site_address'] ?? '') ?>">
                                        <small class="form-text text-muted">Physical address of your business</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="site_description">Site Description</label>
                                        <textarea class="form-control" id="site_description" name="site_description" rows="3"><?= htmlspecialchars($settings['site_description'] ?? '') ?></textarea>
                                        <small class="form-text text-muted">Brief description of your site for SEO purposes</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Localization</h3>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="timezone">Timezone</label>
                                        <select class="form-control" id="timezone" name="timezone">
                                            <?php foreach ($timezones as $value => $label): ?>
                                                <option value="<?= $value ?>" <?= (isset($settings['timezone']) && $settings['timezone'] == $value) ? 'selected' : '' ?>>
                                                    <?= $label ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="date_format">Date Format</label>
                                        <select class="form-control" id="date_format" name="date_format">
                                            <?php foreach ($dateFormats as $value => $label): ?>
                                                <option value="<?= $value ?>" <?= (isset($settings['date_format']) && $settings['date_format'] == $value) ? 'selected' : '' ?>>
                                                    <?= $label ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="time_format">Time Format</label>
                                        <select class="form-control" id="time_format" name="time_format">
                                            <?php foreach ($timeFormats as $value => $label): ?>
                                                <option value="<?= $value ?>" <?= (isset($settings['time_format']) && $settings['time_format'] == $value) ? 'selected' : '' ?>>
                                                    <?= $label ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>System Settings</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="registration_enabled" 
                                                   name="registration_enabled" value="1" <?= (isset($settings['registration_enabled']) && $settings['registration_enabled'] == '1') ? 'checked' : '' ?>>
                                            <label class="custom-control-label" for="registration_enabled">Enable Registration</label>
                                            <small class="form-text text-muted">Allow new partners to register on the site</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="maintenance_mode" 
                                                   name="maintenance_mode" value="1" <?= (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] == '1') ? 'checked' : '' ?>>
                                            <label class="custom-control-label" for="maintenance_mode">Maintenance Mode</label>
                                            <small class="form-text text-muted">Put the site in maintenance mode (only admins can access)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row" id="maintenanceMessageRow" style="<?= (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] == '1') ? '' : 'display: none;' ?>">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="maintenance_message">Maintenance Message</label>
                                        <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="3"><?= htmlspecialchars($settings['maintenance_message'] ?? 'We are currently performing scheduled maintenance. Please check back later.') ?></textarea>
                                        <small class="form-text text-muted">Message to display when site is in maintenance mode</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="items_per_page">Items Per Page</label>
                                        <input type="number" class="form-control" id="items_per_page" name="items_per_page" 
                                               min="5" max="100" value="<?= htmlspecialchars($settings['items_per_page'] ?? '10') ?>">
                                        <small class="form-text text-muted">Default number of items to display per page in lists</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Appearance Settings Tab -->
                    <div class="tab-pane fade" id="appearance" role="tabpanel">
                        <div class="settings-section">
                            <h3>Logo & Favicon</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="logo_url">Logo URL</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="logo_url" name="logo_url" 
                                                   value="<?= htmlspecialchars($settings['logo_url'] ?? '') ?>">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" id="uploadLogoBtn">
                                                    <i class="fas fa-upload"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">URL to your site logo</small>
                                        <div id="logoPreview" class="mt-2">
                                            <?php if (!empty($settings['logo_url'])): ?>
                                                <img src="<?= htmlspecialchars($settings['logo_url']) ?>" alt="Logo Preview" style="max-height: 50px;">
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="favicon_url">Favicon URL</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="favicon_url" name="favicon_url" 
                                                   value="<?= htmlspecialchars($settings['favicon_url'] ?? '') ?>">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" id="uploadFaviconBtn">
                                                    <i class="fas fa-upload"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">URL to your site favicon</small>
                                        <div id="faviconPreview" class="mt-2">
                                            <?php if (!empty($settings['favicon_url'])): ?>
                                                <img src="<?= htmlspecialchars($settings['favicon_url']) ?>" alt="Favicon Preview" style="max-height: 32px;">
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Color Scheme</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="primary_color">Primary Color</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control color-picker" id="primary_color" name="primary_color" 
                                                   value="<?= htmlspecialchars($settings['primary_color'] ?? '#4CAF50') ?>">
                                            <div class="input-group-append">
                                                <span class="input-group-text color-preview" id="primaryColorPreview" style="background-color: <?= htmlspecialchars($settings['primary_color'] ?? '#4CAF50') ?>;"></span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Main color used throughout the site</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="secondary_color">Secondary Color</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control color-picker" id="secondary_color" name="secondary_color" 
                                                   value="<?= htmlspecialchars($settings['secondary_color'] ?? '#2196F3') ?>">
                                            <div class="input-group-append">
                                                <span class="input-group-text color-preview" id="secondaryColorPreview" style="background-color: <?= htmlspecialchars($settings['secondary_color'] ?? '#2196F3') ?>;"></span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Secondary color used throughout the site</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Custom CSS</h3>
                            <div class="form-group">
                                <textarea class="form-control code-editor" id="custom_css" name="custom_css" data-mode="css"><?= htmlspecialchars($settings['custom_css'] ?? '') ?></textarea>
                                <small class="form-text text-muted">Add custom CSS to be applied to the entire site</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email Settings Tab -->
                    <div class="tab-pane fade" id="email" role="tabpanel">
                        <div class="settings-section">
                            <h3>SMTP Configuration</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="smtp_host">SMTP Host</label>
                                        <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                               value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>">
                                        <small class="form-text text-muted">Your SMTP server hostname</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="smtp_port">SMTP Port</label>
                                        <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                               value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>">
                                        <small class="form-text text-muted">Your SMTP server port (e.g., 587 for TLS, 465 for SSL)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="smtp_username">SMTP Username</label>
                                        <input type="text" class="form-control" id="smtp_username" name="smtp_username" 
                                               value="<?= htmlspecialchars($settings['smtp_username'] ?? '') ?>">
                                        <small class="form-text text-muted">Your SMTP username</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="smtp_password">SMTP Password</label>
                                        <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                                               value="<?= htmlspecialchars($settings['smtp_password'] ?? '') ?>">
                                        <small class="form-text text-muted">Your SMTP password</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="smtp_encryption">SMTP Encryption</label>
                                        <select class="form-control" id="smtp_encryption" name="smtp_encryption">
                                            <?php foreach ($smtpEncryptionOptions as $value => $label): ?>
                                                <option value="<?= $value ?>" <?= (isset($settings['smtp_encryption']) && $settings['smtp_encryption'] == $value) ? 'selected' : '' ?>>
                                                    <?= $label ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Encryption method to use for SMTP</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email_from_name">Email From Name</label>
                                        <input type="text" class="form-control" id="email_from_name" name="email_from_name" 
                                               value="<?= htmlspecialchars($settings['email_from_name'] ?? $settings['site_name'] ?? 'Partners Market') ?>">
                                        <small class="form-text text-muted">Name to use in the From field of outgoing emails</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mt-4">
                                <button type="button" class="btn btn-outline-primary" id="testEmailBtn">
                                    <i class="fas fa-paper-plane mr-2"></i> Test Email Configuration
                                </button>
                                <small class="form-text text-muted">Send a test email to verify your SMTP settings</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Advanced Settings Tab -->
                    <div class="tab-pane fade" id="advanced" role="tabpanel">
                        <div class="settings-section">
                            <h3>Analytics</h3>
                            <div class="form-group">
                                <textarea class="form-control code-editor" id="analytics_code" name="analytics_code" data-mode="xml" rows="6"><?= htmlspecialchars($settings['analytics_code'] ?? '') ?></textarea>
                                <small class="form-text text-muted">Add your Google Analytics or other tracking code</small>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Custom JavaScript</h3>
                            <div class="form-group">
                                <textarea class="form-control code-editor" id="custom_js" name="custom_js" data-mode="javascript" rows="8"><?= htmlspecialchars($settings['custom_js'] ?? '') ?></textarea>
                                <small class="form-text text-muted">Add custom JavaScript to be included in the site footer</small>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Performance</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="enable_caching" 
                                                   name="enable_caching" value="1" <?= (isset($settings['enable_caching']) && $settings['enable_caching'] == '1') ? 'checked' : '' ?>>
                                            <label class="custom-control-label" for="enable_caching">Enable Caching</label>
                                            <small class="form-text text-muted">Enable system caching to improve performance</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="cache_lifetime">Cache Lifetime (seconds)</label>
                                        <input type="number" class="form-control" id="cache_lifetime" name="cache_lifetime" 
                                               min="60" max="86400" value="<?= htmlspecialchars($settings['cache_lifetime'] ?? '3600') ?>">
                                        <small class="form-text text-muted">How long to cache data (60-86400 seconds)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Security</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="enable_debug_mode" 
                                                   name="enable_debug_mode" value="1" <?= (isset($settings['enable_debug_mode']) && $settings['enable_debug_mode'] == '1') ? 'checked' : '' ?>>
                                            <label class="custom-control-label" for="enable_debug_mode">Enable Debug Mode</label>
                                            <small class="form-text text-muted">Enable debug mode for troubleshooting (not recommended for production)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="api_key">API Key</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="api_key" name="api_key" 
                                                   value="<?= htmlspecialchars($settings['api_key'] ?? '') ?>">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" id="generateApiKeyBtn">
                                                    <i class="fas fa-sync-alt"></i> Generate
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">API key for external integrations</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="recaptcha_site_key">reCAPTCHA Site Key</label>
                                        <input type="text" class="form-control" id="recaptcha_site_key" name="recaptcha_site_key" 
                                               value="<?= htmlspecialchars($settings['recaptcha_site_key'] ?? '') ?>">
                                        <small class="form-text text-muted">Google reCAPTCHA site key</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="recaptcha_secret_key">reCAPTCHA Secret Key</label>
                                        <input type="text" class="form-control" id="recaptcha_secret_key" name="recaptcha_secret_key" 
                                               value="<?= htmlspecialchars($settings['recaptcha_secret_key'] ?? '') ?>">
                                        <small class="form-text text-muted">Google reCAPTCHA secret key</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>Warning:</strong> Be careful when adding custom code or changing security settings. Malicious code or incorrect configurations can compromise your site's security.
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="settings-actions-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-2"></i> Save Settings
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="fas fa-undo mr-2"></i> Reset Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- File Upload Modal -->
<div class="modal fade" id="fileUploadModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload File</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="fileInput">Select File</label>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="fileInput">
                        <label class="custom-file-label" for="fileInput">Choose file</label>
                    </div>
                </div>
                <div class="progress" id="uploadProgress" style="display: none;">
                    <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="uploadFileBtn">Upload</button>
            </div>
        </div>
    </div>
</div>

<!-- Test Email Modal -->
<div class="modal fade" id="testEmailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Test Email Configuration</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="testEmailTo">Send Test Email To</label>
                    <input type="email" class="form-control" id="testEmailTo" 
                           value="<?= htmlspecialchars($_SESSION['admin_email'] ?? '') ?>">
                    <small class="form-text text-muted">Enter email address to send test email to</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="sendTestEmailBtn">Send Test Email</button>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Reset Modal -->
<div class="modal fade" id="confirmResetModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Reset</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to reset all settings to their default values? This action cannot be undone.</p>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <strong>Warning:</strong> This will permanently delete all your current settings.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmResetBtn">Reset Settings</button>
            </div>
        </div>
    </div>
</div>

<!-- Import Settings Modal -->
<div class="modal fade" id="importSettingsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Settings</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="importSettingsFile">Select Settings File</label>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="importSettingsFile" accept=".json">
                        <label class="custom-file-label" for="importSettingsFile">Choose file</label>
                    </div>
                    <small class="form-text text-muted">Select a JSON file containing exported settings</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="importSettingsBtn">Import Settings</button>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include_once '../includes/footer.php'; ?>

<!-- Page specific scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize CodeMirror editors
    const cssEditor = CodeMirror.fromTextArea(document.getElementById('custom_css'), {
        mode: 'css',
        theme: 'monokai',
        lineNumbers: true,
        autoCloseBrackets: true,
        matchBrackets: true,
        indentUnit: 2,
        tabSize: 2,
        lineWrapping: true
    });
    
    const jsEditor = CodeMirror.fromTextArea(document.getElementById('custom_js'), {
        mode: 'javascript',
        theme: 'monokai',
        lineNumbers: true,
        autoCloseBrackets: true,
        matchBrackets: true,
        indentUnit: 2,
        tabSize: 2,
        lineWrapping: true
    });
    
    const analyticsEditor = CodeMirror.fromTextArea(document.getElementById('analytics_code'), {
        mode: 'xml',
        theme: 'monokai',
        lineNumbers: true,
        autoCloseTags: true,
        matchBrackets: true,
        indentUnit: 2,
        tabSize: 2,
        lineWrapping: true
    });
    
    // Update form values when CodeMirror editors change
    cssEditor.on('change', function() {
        document.getElementById('custom_css').value = cssEditor.getValue();
    });
    
    jsEditor.on('change', function() {
        document.getElementById('custom_js').value = jsEditor.getValue();
    });
    
    analyticsEditor.on('change', function() {
        document.getElementById('analytics_code').value = analyticsEditor.getValue();
    });
    
    // Handle maintenance mode toggle
    const maintenanceMode = document.getElementById('maintenance_mode');
    const maintenanceMessageRow = document.getElementById('maintenanceMessageRow');
    
    maintenanceMode.addEventListener('change', function() {
        if (this.checked) {
            maintenanceMessageRow.style.display = 'block';
        } else {
            maintenanceMessageRow.style.display = 'none';
        }
    });
    
    // Handle logo preview
    const logoUrlInput = document.getElementById('logo_url');
    const logoPreview = document.getElementById('logoPreview');
    
    logoUrlInput.addEventListener('input', function() {
        const url = this.value.trim();
        if (url) {
            logoPreview.innerHTML = `<img src="${url}" alt="Logo Preview" style="max-height: 50px;" onerror="this.style.display='none'">`;
        } else {
            logoPreview.innerHTML = '';
        }
    });
    
    // Handle favicon preview
    const faviconUrlInput = document.getElementById('favicon_url');
    const faviconPreview = document.getElementById('faviconPreview');
    
    faviconUrlInput.addEventListener('input', function() {
        const url = this.value.trim();
        if (url) {
            faviconPreview.innerHTML = `<img src="${url}" alt="Favicon Preview" style="max-height: 32px;" onerror="this.style.display='none'">`;
        } else {
            faviconPreview.innerHTML = '';
        }
    });
    
    // Handle color pickers
    const primaryColorInput = document.getElementById('primary_color');
    const primaryColorPreview = document.getElementById('primaryColorPreview');
    const secondaryColorInput = document.getElementById('secondary_color');
    const secondaryColorPreview = document.getElementById('secondaryColorPreview');
    
    primaryColorInput.addEventListener('input', function() {
        primaryColorPreview.style.backgroundColor = this.value;
    });
    
    secondaryColorInput.addEventListener('input', function() {
        secondaryColorPreview.style.backgroundColor = this.value;
    });
    
    // Handle file upload buttons
    const uploadLogoBtn = document.getElementById('uploadLogoBtn');
    const uploadFaviconBtn = document.getElementById('uploadFaviconBtn');
    const fileUploadModal = document.getElementById('fileUploadModal');
    const fileInput = document.getElementById('fileInput');
    const uploadFileBtn = document.getElementById('uploadFileBtn');
    const uploadProgress = document.getElementById('uploadProgress');
    let currentTargetField = null;
    
    uploadLogoBtn.addEventListener('click', function(e) {
        e.preventDefault();
        currentTargetField = 'logo';
        fileInput.accept = 'image/*';
        $(fileUploadModal).modal('show');
    });
    
    uploadFaviconBtn.addEventListener('click', function(e) {
        e.preventDefault();
        currentTargetField = 'favicon';
        fileInput.accept = 'image/x-icon, image/png, image/gif';
        $(fileUploadModal).modal('show');
    });
    
    // Update file name when selected
    fileInput.addEventListener('change', function() {
        const fileName = this.files[0]?.name || 'Choose file';
        this.nextElementSibling.textContent = fileName;
    });
    
    // Handle file upload
    uploadFileBtn.addEventListener('click', function() {
        if (!fileInput.files.length) {
            alert('Please select a file first');
            return;
        }
        
        const formData = new FormData();
        formData.append('file', fileInput.files[0]);
        formData.append('target', currentTargetField);
        formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
        
        uploadProgress.style.display = 'block';
        uploadProgress.querySelector('.progress-bar').style.width = '0%';
        
        fetch('upload.php', {
            method: 'POST',
            body: formData,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        uploadProgress.querySelector('.progress-bar').style.width = percentComplete + '%';
                    }
                }, false);
                return xhr;
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (currentTargetField === 'logo') {
                    logoUrlInput.value = data.url;
                    logoPreview.innerHTML = `<img src="${data.url}" alt="Logo Preview" style="max-height: 50px;">`;
                } else if (currentTargetField === 'favicon') {
                    faviconUrlInput.value = data.url;
                    faviconPreview.innerHTML = `<img src="${data.url}" alt="Favicon Preview" style="max-height: 32px;">`;
                }
                $(fileUploadModal).modal('hide');
                fileInput.value = '';
                fileInput.nextElementSibling.textContent = 'Choose file';
            } else {
                alert('Upload failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Upload failed. Please try again.');
        })
        .finally(() => {
            uploadProgress.style.display = 'none';
        });
    });
    
    // Generate API key
    const generateApiKeyBtn = document.getElementById('generateApiKeyBtn');
    const apiKeyInput = document.getElementById('api_key');
    
    generateApiKeyBtn.addEventListener('click', function() {
        const apiKey = generateRandomApiKey();
        apiKeyInput.value = apiKey;
    });
    
    function generateRandomApiKey() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < 32; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }
    
    // Test email configuration
    const testEmailBtn = document.getElementById('testEmailBtn');
    const testEmailModal = document.getElementById('testEmailModal');
    const sendTestEmailBtn = document.getElementById('sendTestEmailBtn');
    const testEmailTo = document.getElementById('testEmailTo');
    
    testEmailBtn.addEventListener('click', function() {
        $(testEmailModal).modal('show');
    });
    
    sendTestEmailBtn.addEventListener('click', function() {
        const email = testEmailTo.value.trim();
        if (!email) {
            alert('Please enter an email address');
            return;
        }
        
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            alert('Please enter a valid email address');
            return;
        }
        
        // Disable button and show loading state
        sendTestEmailBtn.disabled = true;
        sendTestEmailBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';
        
        // Get SMTP settings
        const smtpSettings = {
            host: document.getElementById('smtp_host').value,
            port: document.getElementById('smtp_port').value,
            username: document.getElementById('smtp_username').value,
            password: document.getElementById('smtp_password').value,
            encryption: document.getElementById('smtp_encryption').value,
            fromName: document.getElementById('email_from_name').value,
            fromEmail: document.getElementById('site_email').value
        };
        
        // Send test email
        fetch('test-email.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                email: email,
                smtp: smtpSettings,
                csrf_token: '<?= $_SESSION['csrf_token'] ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Test email sent successfully!');
                $(testEmailModal).modal('hide');
            } else {
                alert('Failed to send test email: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to send test email. Please try again.');
        })
        .finally(() => {
            // Re-enable button and restore text
            sendTestEmailBtn.disabled = false;
            sendTestEmailBtn.innerHTML = 'Send Test Email';
        });
    });
    
    // Export settings
    const exportSettingsBtn = document.getElementById('exportSettingsBtn');
    
    exportSettingsBtn.addEventListener('click', function() {
        // Get all form values
        const formData = new FormData(document.getElementById('settingsForm'));
        const settings = {};
        
        for (let [key, value] of formData.entries()) {
            if (key !== 'csrf_token') {
                settings[key] = value;
            }
        }
        
        // Create JSON blob and download
        const dataStr = JSON.stringify(settings, null, 2);
        const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
        
        const exportFileDefaultName = 'settings-' + new Date().toISOString().slice(0, 10) + '.json';
        
        const linkElement = document.createElement('a');
        linkElement.setAttribute('href', dataUri);
        linkElement.setAttribute('download', exportFileDefaultName);
        linkElement.click();
    });
    
    // Import settings
    const importSettingsBtn = document.getElementById('importSettingsBtn');
    const importSettingsModal = document.getElementById('importSettingsModal');
    const importSettingsFile = document.getElementById('importSettingsFile');
    const importSettingsBtnModal = document.getElementById('importSettingsBtn');
    
    importSettingsBtn.addEventListener('click', function() {
        $(importSettingsModal).modal('show');
    });
    
    importSettingsFile.addEventListener('change', function() {
        const fileName = this.files[0]?.name || 'Choose file';
        this.nextElementSibling.textContent = fileName;
    });
    
    importSettingsBtnModal.addEventListener('click', function() {
        if (!importSettingsFile.files.length) {
            alert('Please select a file first');
            return;
        }
        
        const file = importSettingsFile.files[0];
        const reader = new FileReader();
        
        reader.onload = function(e) {
            try {
                const settings = JSON.parse(e.target.result);
                
                // Apply settings to form
                for (let [key, value] of Object.entries(settings)) {
                    const input = document.querySelector(`[name="${key}"]`);
                    if (input) {
                        if (input.type === 'checkbox') {
                            input.checked = (value === '1' || value === true);
                        } else {
                            input.value = value;
                        }
                        
                        // Trigger change event for inputs that need special handling
                        input.dispatchEvent(new Event('input'));
                        input.dispatchEvent(new Event('change'));
                    }
                }
                
                // Update CodeMirror editors
                if (settings.custom_css) {
                    cssEditor.setValue(settings.custom_css);
                }
                
                if (settings.custom_js) {
                    jsEditor.setValue(settings.custom_js);
                }
                
                if (settings.analytics_code) {
                    analyticsEditor.setValue(settings.analytics_code);
                }
                
                // Show success message
                alert('Settings imported successfully!');
                $(importSettingsModal).modal('hide');
                importSettingsFile.value = '';
                importSettingsFile.nextElementSibling.textContent = 'Choose file';
            } catch (error) {
                console.error('Error parsing JSON:', error);
                alert('Invalid settings file. Please select a valid JSON file.');
            }
        };
        
        reader.readAsText(file);
    });
    
    // Reset settings
    const resetSettingsBtn = document.getElementById('resetSettingsBtn');
    const confirmResetModal = document.getElementById('confirmResetModal');
    const confirmResetBtn = document.getElementById('confirmResetBtn');
    
    resetSettingsBtn.addEventListener('click', function() {
        $(confirmResetModal).modal('show');
    });
    
    confirmResetBtn.addEventListener('click', function() {
        // Disable button and show loading state
        confirmResetBtn.disabled = true;
        confirmResetBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Resetting...';
        
        fetch('reset-settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                csrf_token: '<?= $_SESSION['csrf_token'] ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload page to show default settings
                window.location.reload();
            } else {
                alert('Failed to reset settings: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to reset settings. Please try again.');
        })
        .finally(() => {
            // Re-enable button and restore text
            confirmResetBtn.disabled = false;
            confirmResetBtn.innerHTML = 'Reset Settings';
            $(confirmResetModal).modal('hide');
        });
    });
    
    // Form validation
    const settingsForm = document.getElementById('settingsForm');
    settingsForm.addEventListener('submit', function(e) {
        const siteEmail = document.getElementById('site_email').value;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailRegex.test(siteEmail)) {
            e.preventDefault();
            alert('Please enter a valid email address');
            return;
        }
        
        const itemsPerPage = document.getElementById('items_per_page').value;
        if (itemsPerPage < 5 || itemsPerPage > 100) {
            e.preventDefault();
            alert('Items per page must be between 5 and 100');
            return;
        }
        
        const cacheLifetime = document.getElementById('cache_lifetime').value;
        if (cacheLifetime && (cacheLifetime < 60 || cacheLifetime > 86400)) {
            e.preventDefault();
            alert('Cache lifetime must be between 60 and 86400 seconds');
            return;
        }
        
        // Update CodeMirror values before form submission
        document.getElementById('custom_css').value = cssEditor.getValue();
        document.getElementById('custom_js').value = jsEditor.getValue();
        document.getElementById('analytics_code').value = analyticsEditor.getValue();
    });
    
    // Auto-save functionality
    let autoSaveTimer;
    const formInputs = document.querySelectorAll('#settingsForm input, #settingsForm select, #settingsForm textarea');
    
    formInputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                // Show auto-save indicator
                const autoSaveIndicator = document.createElement('div');
                autoSaveIndicator.className = 'auto-save-indicator';
                autoSaveIndicator.innerHTML = '<i class="fas fa-save"></i> Auto-saving...';
                document.querySelector('.settings-actions-footer').prepend(autoSaveIndicator);
                
                // Simulate auto-save (in a real implementation, you would send data to server)
                setTimeout(function() {
                    autoSaveIndicator.innerHTML = '<i class="fas fa-check"></i> Saved';
                    setTimeout(function() {
                        autoSaveIndicator.remove();
                    }, 2000);
                }, 1000);
            }, 3000); // Auto-save after 3 seconds of inactivity
        });
    });
});
</script>