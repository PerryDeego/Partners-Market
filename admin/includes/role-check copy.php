<?php
// role-check.php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin has required role permission
function checkAdminPermission($requiredRole) {
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    
    // First check session variables for efficiency
    if (isset($_SESSION['admin_roles']) && is_array($_SESSION['admin_roles'])) {
        // Super admin has access to everything
        if (in_array('super admin', $_SESSION['admin_roles'])) {
            return true;
        }
        
        // Check if admin has required role
        return in_array($requiredRole, $_SESSION['admin_roles']);
    }
    
    // If session variables are not set, query the database
    global $pdo;
    
    try {
        // Get admin roles
        $stmt = $pdo->prepare("
            SELECT r.name 
            FROM admin_roles ar
            JOIN roles r ON ar.role_id = r.id
            WHERE ar.admin_id = ?
        ");
        $stmt->execute([$_SESSION['admin_id']]);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Set session variables for future requests
        $_SESSION['admin_roles'] = $roles;
        $_SESSION['is_admin'] = in_array('admin', $roles) || in_array('super admin', $roles);
        $_SESSION['is_super_admin'] = in_array('super admin', $roles);
        
        // Super admin has access to everything
        if (in_array('super admin', $roles)) {
            return true;
        }
        
        // Check if admin has required role
        return in_array($requiredRole, $roles);
    } catch (PDOException $e) {
        error_log("Error checking admin permission: " . $e->getMessage());
        return false;
    }
}

// Function to check if admin has any of the required roles
function checkAdminPermissions($requiredRoles) {
    // First check session variables for efficiency
    if (isset($_SESSION['admin_roles']) && is_array($_SESSION['admin_roles'])) {
        foreach ($requiredRoles as $role) {
            if (in_array($role, $_SESSION['admin_roles'])) {
                return true;
            }
        }
        return false;
    }
    
    // If session variables are not set, check each role individually
    foreach ($requiredRoles as $role) {
        if (checkAdminPermission($role)) {
            return true;
        }
    }
    return false;
}

// Function to redirect if no permission
function requirePermission($requiredRole) {
    if (!checkAdminPermission($requiredRole)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        header("Location: index.php");
        exit;
    }
}

// Function to redirect if none of the required permissions
function requirePermissions($requiredRoles) {
    if (!checkAdminPermissions($requiredRoles)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        header("Location: index.php");
        exit;
    }
}

// Function to check if current admin is a super admin
function isSuperAdmin() {
    return checkAdminPermission('super admin');
}

// Function to check if current admin is an admin (either admin or super admin)
function isAdmin() {
    return checkAdminPermissions(['admin', 'super admin']);
}