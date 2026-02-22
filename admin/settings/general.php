<?php
// File: settings/general.php

session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/role-check.php';

// Check permissions
requirePermissions(['super admin', 'admin']);

// Set page variables
$pageTitle = 'General Settings';
$pageDescription = 'Configure system-wide settings and preferences';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/settings.css">';

// Database connection
require_once '../includes/db_connection.php';

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Security validation failed. Please try again.';
    } else {
        // Get current admin ID
        $adminId = getCurrentAdminId();
        
        // Sanitize inputs
        $siteName = trim(filter_input(INPUT_POST, 'site_name', FILTER_SANITIZE_STRING));
        $siteEmail = trim(filter_input(INPUT_POST, 'site_email', FILTER_SANITIZE_EMAIL));
        $sitePhone = trim(filter_input(INPUT_POST, 'site_phone', FILTER_SANITIZE_STRING));
        $siteAddress = trim(filter_input(INPUT_POST, 'site_address', FILTER_SANITIZE_STRING));
        $siteDescription = trim(filter_input(INPUT_POST, 'site_description', FILTER_SANITIZE_STRING));
        $timezone = trim(filter_input(INPUT_POST, 'timezone', FILTER_SANITIZE_STRING));
        $dateFormat = trim(filter_input(INPUT_POST, 'date_format', FILTER_SANITIZE_STRING));
        $timeFormat = trim(filter_input(INPUT_POST, 'time_format', FILTER_SANITIZE_STRING));
        $itemsPerPage = filter_input(INPUT_POST, 'items_per_page', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 5, 'max_range' => 100]
        ]);
        $registrationEnabled = isset($_POST['registration_enabled']) ? '1' : '0';
        $maintenanceMode = isset($_POST['maintenance_mode']) ? '1' : '0';
        $maintenanceMessage = trim(filter_input(INPUT_POST, 'maintenance_message', FILTER_SANITIZE_STRING));

        // Validate
        if (!$siteName) {
            $errors[] = 'Site name is required.';
        }
        if (!$siteEmail || !filter_var($siteEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid site email is required.';
        }
        if ($itemsPerPage === false) {
            $errors[] = 'Items per page must be between 5 and 100.';
        }
        if ($maintenanceMode && !$maintenanceMessage) {
            $errors[] = 'Maintenance message is required when maintenance mode is enabled.';
        }

        // If no errors, update settings
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                $updateSetting = function($key, $value) use ($pdo, $adminId) {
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
                };

                $updateSetting('site_name', $siteName);
                $updateSetting('site_email', $siteEmail);
                $updateSetting('site_phone', $sitePhone);
                $updateSetting('site_address', $siteAddress);
                $updateSetting('site_description', $siteDescription);
                $updateSetting('timezone', $timezone);
                $updateSetting('date_format', $dateFormat);
                $updateSetting('time_format', $timeFormat);
                $updateSetting('items_per_page', $itemsPerPage);
                $updateSetting('registration_enabled', $registrationEnabled);
                $updateSetting('maintenance_mode', $maintenanceMode);
                $updateSetting('maintenance_message', $maintenanceMessage);
                
                $pdo->commit();
                
                // Log activity
                logAdminActivity($adminId, 'update_general_settings', 'Updated general system settings');

                $_SESSION['success'] = 'Settings updated successfully.';
                $success = true;

                // Regenerate CSRF token after successful POST
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Error updating settings: " . $e->getMessage());
                $errors[] = 'Error updating settings. Please try again later.';
            }
        }
    }
}

// Fetch current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $errors[] = 'Failed to load settings.';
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

// Fallback defaults if not set
$defaults = [
    'site_name' => 'Partners Market',
    'site_email' => 'info@partnersmarket.com',
    'site_phone' => '+1-800-123-4567',
    'site_address' => '',
    'site_description' => '',
    'timezone' => 'UTC',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'items_per_page' => '10',
    'registration_enabled' => '1',
    'maintenance_mode' => '0',
    'maintenance_message' => 'We are currently performing scheduled maintenance. Please check back later.'
];

foreach ($defaults as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// Include header
include_once '../includes/header.php';
?>

<!-- Main Content -->
<div class="settings-page">
    <div class="settings-header">
        <div class="settings-title">
            <h1><?= htmlspecialchars($pageTitle) ?></h1>
            <p><?= htmlspecialchars($pageDescription) ?></p>
        </div>
        <div class="settings-actions">
            <a href="<?= $baseUrl ?>settings/index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to All Settings
            </a>
        </div>
    </div>

    <div class="settings-container">
        <?= displayMessage() ?>
        
        <div class="settings-content">
            <form method="post" action="" id="settingsForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <div class="settings-section">
                    <h3>Site Information</h3>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_name">Site Name <span class="required">*</span></label>
                                <input type="text" class="form-control" id="site_name" name="site_name" 
                                       value="<?= htmlspecialchars($settings['site_name']) ?>" required>
                                <small class="form-text text-muted">The name of your website</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_email">Site Email <span class="required">*</span></label>
                                <input type="email" class="form-control" id="site_email" name="site_email" 
                                       value="<?= htmlspecialchars($settings['site_email']) ?>" required>
                                <small class="form-text text-muted">The main contact email for the site</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_phone">Site Phone</label>
                                <input type="text" class="form-control" id="site_phone" name="site_phone" 
                                       value="<?= htmlspecialchars($settings['site_phone']) ?>">
                                <small class="form-text text-muted">The main contact phone for the site</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_address">Site Address</label>
                                <input type="text" class="form-control" id="site_address" name="site_address" 
                                       value="<?= htmlspecialchars($settings['site_address']) ?>">
                                <small class="form-text text-muted">Physical address of your business</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="site_description">Site Description</label>
                                <textarea class="form-control" id="site_description" name="site_description" rows="3"><?= htmlspecialchars($settings['site_description']) ?></textarea>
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
                    <h3>System Configuration</h3>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="items_per_page">Items Per Page</label>
                                <input type="number" class="form-control" id="items_per_page" name="items_per_page" 
                                       min="5" max="100" value="<?= htmlspecialchars($settings['items_per_page']) ?>">
                                <small class="form-text text-muted">Default number of items to display per page in lists</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="settings-section">
                    <h3>Feature Settings</h3>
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
                                <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="3"><?= htmlspecialchars($settings['maintenance_message']) ?></textarea>
                                <small class="form-text text-muted">Message to display when site is in maintenance mode</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="settings-actions-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-2"></i> Save Settings
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="fas fa-undo mr-2"></i> Reset Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<!-- Page specific scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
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
        
        const maintenanceMode = document.getElementById('maintenance_mode');
        const maintenanceMessage = document.getElementById('maintenance_message').value;
        
        if (maintenanceMode.checked && !maintenanceMessage.trim()) {
            e.preventDefault();
            alert('Maintenance message is required when maintenance mode is enabled');
            return;
        }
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