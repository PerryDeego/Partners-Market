<?php
// Common functions for admin panel

// Format date
function formatDate($date) {
    return date('M d, Y h:i A', strtotime($date));
}

// Format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Sanitize output
function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Get admin name by ID
function getAdminName($adminId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM admin_users WHERE id = ?");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();
    return $admin ? $admin['name'] : 'Unknown';
}

// Get partner name by ID
function getPartnerName($partnerId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM partners WHERE id = ?");
    $stmt->execute([$partnerId]);
    $partner = $stmt->fetch();
    return $partner ? $partner['name'] : 'Unknown';
}

// Get agent name by ID
function getAgentName($agentId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM agents WHERE id = ?");
    $stmt->execute([$agentId]);
    $agent = $stmt->fetch();
    return $agent ? $agent['name'] : 'Unknown';
}

// Get role name by ID
function getRoleName($roleId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
    $stmt->execute([$roleId]);
    $role = $stmt->fetch();
    return $role ? $role['name'] : 'Unknown';
}

// Get admin roles
function getAdminRoles($adminId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT r.id, r.name 
            FROM admin_roles ar
            JOIN roles r ON ar.role_id = r.id
            WHERE ar.admin_id = ?
        ");
        $stmt->execute([$adminId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting admin roles: " . $e->getMessage());
        return [];
    }
}

// Check if admin has a specific role
function adminHasRole($adminId, $roleName) {
    $roles = getAdminRoles($adminId);
    foreach ($roles as $role) {
        if ($role['name'] === $roleName) {
            return true;
        }
    }
    return false;
}

// Log admin activity
function logAdminActivity($adminId, $activityType, $activityDetails = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $adminId,
            $activityType,
            $activityDetails,
            $_SERVER['REMOTE_ADDR']
        ]);
    } catch (PDOException $e) {
        error_log("Failed to log admin activity: " . $e->getMessage());
    }
}

// Get system setting
function getSetting($key, $default = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (PDOException $e) {
        error_log("Failed to get system setting: " . $e->getMessage());
        return $default;
    }
}

// Update system setting
function updateSetting($key, $value, $adminId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            UPDATE system_settings 
            SET setting_value = ?, updated_at = NOW(), updated_by = ? 
            WHERE setting_key = ?
        ");
        $stmt->execute([$value, $adminId, $key]);
        logAdminActivity($adminId, 'update_setting', "Updated setting: $key");
        return true;
    } catch (PDOException $e) {
        error_log("Failed to update system setting: " . $e->getMessage());
        return false;
    }
}

// Display success/error message
function displayMessage() {
    $message = '';
    
    if (isset($_SESSION['success'])) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . clean($_SESSION['success']) . '</div>';
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['error'])) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> ' . clean($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
    }
    
    return $message;
}

// Get current admin ID from session
function getCurrentAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

// Get current admin info
function getCurrentAdmin() {
    $adminId = getCurrentAdminId();
    if (!$adminId) return null;
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id, username, name, email, status FROM admin_users WHERE id = ?");
        $stmt->execute([$adminId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting current admin: " . $e->getMessage());
        return null;
    }
}

// Render dynamic pagination (centralized)
if (!function_exists('renderPagination')) {
    function renderPagination($currentPage, $totalItems, $itemsPerPage, $tableId, $pageParam) {
        $totalPages = max(1, ceil($totalItems / $itemsPerPage));
        if ($totalPages <= 1) return '';
        
        $html = '<div class="pagination" data-table="' . htmlspecialchars($tableId) . '" data-page-param="' . htmlspecialchars($pageParam) . '">';
        
        if ($currentPage > 1) {
            $html .= '<a href="#" class="pagination-btn" data-page="' . ($currentPage - 1) . '"><i class="fas fa-chevron-left"></i></a>';
        } else {
            $html .= '<span class="pagination-btn disabled"><i class="fas fa-chevron-left"></i></span>';
        }
        
        $startPage = max(1, $currentPage - 2);
        $endPage = min($totalPages, $currentPage + 2);
        
        if ($startPage > 1) {
            $html .= '<a href="#" class="pagination-btn" data-page="1">1</a>';
            if ($startPage > 2) $html .= '<span class="pagination-dots">...</span>';
        }
        
        for ($i = $startPage; $i <= $endPage; $i++) {
            if ($i == $currentPage) {
                $html .= '<span class="pagination-btn active">' . $i . '</span>';
            } else {
                $html .= '<a href="#" class="pagination-btn" data-page="' . $i . '">' . $i . '</a>';
            }
        }
        
        if ($endPage < $totalPages) {
            if ($endPage < $totalPages - 1) $html .= '<span class="pagination-dots">...</span>';
            $html .= '<a href="#" class="pagination-btn" data-page="' . $totalPages . '">' . $totalPages . '</a>';
        }
        
        if ($currentPage < $totalPages) {
            $html .= '<a href="#" class="pagination-btn" data-page="' . ($currentPage + 1) . '"><i class="fas fa-chevron-right"></i></a>';
        } else {
            $html .= '<span class="pagination-btn disabled"><i class="fas fa-chevron-right"></i></span>';
        }
        
        $html .= '</div>';
        return $html;
    }
}
?>
