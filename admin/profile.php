<?php
// Admin profile page

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: login.php?redirect=$current_url");
    exit;
}

// Include database connection
include 'includes/db_connection.php';

// Include functions
include 'includes/functions.php';

// Set page variables
$pageTitle = 'Admin Profile';
$pageDescription = 'Manage your admin account details and preferences';
$currentPage = 'profile';

$admin_id = $_SESSION['admin_id'];
$errors = [];
$success = [];
$photo_error = '';
$photo_success = '';
$password_error = '';
$password_success = '';

// Fetch existing data
try {
    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();

    if (!$admin) {
        die("Admin user not found.");
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("System error. Please try again later.");
}

// Handle profile form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validate inputs
    if (!$name) $errors[] = "Name cannot be empty.";
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email required.";

    // Check if email is already in use by another account
    if ($email && $email !== $admin['email']) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM partners WHERE email = ? AND id != ?");
            $stmt->execute([$email, $admin_id]);
            if ($stmt->fetch()) {
                $errors[] = "Email is already in use by another account.";
            }
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $errors[] = "System error. Please try again later.";
        }
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare("UPDATE partners SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $update->execute([$name, $email, $phone, $address, $admin_id]);
            $success[] = "Profile updated successfully.";

            // Update session name if changed
            if ($name !== $admin['name']) {
                $_SESSION['admin_name'] = $name;
            }

            // Log profile update (if admin_activity table exists)
            try {
                $stmt = $pdo->prepare("INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) VALUES (?, 'update_profile', ?, ?)");
                $stmt->execute([$admin_id, "Admin profile updated", $_SERVER['REMOTE_ADDR']]);
            } catch (PDOException $e) {
                // Log file doesn't exist, just continue
                error_log("Could not log activity: " . $e->getMessage());
            }

            // Refresh admin data after update
            $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
            $stmt->execute([$admin_id]);
            $admin = $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $errors[] = "System error. Please try again later.";
        }
    }
}

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_photo'];

        // Check file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            $photo_error = "Only JPG, PNG, and GIF files are allowed.";
        }
        // Check file size (max 2MB)
        elseif ($file['size'] > 2 * 1024 * 1024) {
            $photo_error = "File size must be less than 2MB.";
        } else {
            // Create directory if it doesn't exist
            $upload_dir = '../assets/uploads/profile_photos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // Generate unique filename
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'admin_profile_' . $admin_id . '_' . time() . '.' . $file_ext;
            $destination = $upload_dir . $filename;

            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Update database
                try {
                    $update = $pdo->prepare("UPDATE partners SET profile_photo = ? WHERE id = ?");
                    $update->execute([$destination, $admin_id]);

                    // Delete old photo if exists
                    if (!empty($admin['profile_photo']) && file_exists($admin['profile_photo'])) {
                        unlink($admin['profile_photo']);
                    }

                    $photo_success = "Profile photo updated successfully.";

                    // Log photo update (if admin_activity table exists)
                    try {
                        $stmt = $pdo->prepare("INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) VALUES (?, 'update_photo', ?, ?)");
                        $stmt->execute([$admin_id, "Admin profile photo updated", $_SERVER['REMOTE_ADDR']]);
                    } catch (PDOException $e) {
                        // Log file doesn't exist, just continue
                        error_log("Could not log activity: " . $e->getMessage());
                    }

                    // Refresh admin data
                    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
                    $stmt->execute([$admin_id]);
                    $admin = $stmt->fetch();
                } catch (PDOException $e) {
                    error_log("Database error: " . $e->getMessage());
                    $photo_error = "Error updating database. Please try again.";
                }
            } else {
                $photo_error = "Error uploading file. Please try again.";
            }
        }
    } else {
        $photo_error = "Please select a valid image file.";
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Verify current password
    if (!password_verify($current_password, $admin['password'])) {
        $password_error = "Current password is incorrect.";
    }
    // Validate new password
    elseif (strlen($new_password) < 8) {
        $password_error = "New password must be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "New passwords do not match.";
    } else {
        try {
            // Hash and update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE partners SET password = ? WHERE id = ?");
            $update->execute([$hashed_password, $admin_id]);

            // Log password change (if admin_activity table exists)
            try {
                $stmt = $pdo->prepare("INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) VALUES (?, 'change_password', ?, ?)");
                $stmt->execute([$admin_id, "Admin password changed", $_SERVER['REMOTE_ADDR']]);
            } catch (PDOException $e) {
                // Log file doesn't exist, just continue
                error_log("Could not log activity: " . $e->getMessage());
            }

            $password_success = "Password changed successfully.";
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $password_error = "System error. Please try again later.";
        }
    }
}

// Define formatDate function if it doesn't exist
if (!function_exists('formatDate')) {
    function formatDate($dateString) {
        $date = new DateTime($dateString);
        return $date->format('M j, Y g:i A');
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="profile-header">
    <h1>Profile Information</h1>
    <p>Manage your account details and preferences</p>
</div>

<div class="profile-content">
    <!-- Left Column: Profile Photo and Account Actions -->
    <div class="profile-left-column">
        <!-- Profile Photo Section -->
        <div class="profile-photo-section">
            <div class="profile-photo-container">
                <img src="<?= !empty($admin['profile_photo']) ? htmlspecialchars($admin['profile_photo']) : '../assets/img/default_profile.jpg' ?>"
                    alt="Profile Photo" id="profile-photo-preview" />
            </div>

            <div class="photo-upload-form">
                <h3>Update Profile Photo</h3>
                <?php if ($photo_error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($photo_error) ?></div>
                <?php endif; ?>
                <?php if ($photo_success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($photo_success) ?></div>
                <?php endif; ?>

                <form method="POST" action="profile.php" enctype="multipart/form-data" id="photo-form">
                    <div class="form-group">
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*" />
                    </div>
                    <button type="submit" name="upload_photo" class="btn">Upload Photo</button>
                </form>
            </div>
        </div>

        <!-- Account Actions Section -->
        <div class="account-actions-container">
            <h2>Account Actions</h2>

            <div class="action-buttons">
                <button class="btn btn-danger" id="delete-account-btn">
                    <i class="fas fa-trash-alt"></i> Delete Account
                </button>

                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Profile Information Section -->
    <div class="profile-form-container">
        <h2>Personal Information</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="error-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php foreach ($success as $msg): ?>
                    <p><?= htmlspecialchars($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="profile-actions">
            <button id="edit-profile-btn" class="btn">
                <i class="fas fa-edit"></i> Edit Profile
            </button>
            <button id="cancel-edit-btn" class="btn btn-secondary" style="display: none;">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>

        <form method="POST" action="profile.php" id="profile-form">
            <input type="hidden" name="update_profile" value="1" />

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required
                    value="<?= htmlspecialchars($admin['name']) ?>" readonly />
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required
                    value="<?= htmlspecialchars($admin['email']) ?>" readonly />
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone"
                    value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" readonly />
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" readonly><?= htmlspecialchars($admin['address'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" id="save-profile-btn" class="btn" style="display: none;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Side-by-side sections: Password and Preferences -->
    <div class="flex-row-container">
        <!-- Password Change Section -->
        <div class="password-change-container">
            <h2>Change Password</h2>

            <?php if ($password_error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($password_error) ?></div>
            <?php endif; ?>

            <?php if ($password_success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($password_success) ?></div>
            <?php endif; ?>

            <form method="POST" action="profile.php" id="password-form">
                <input type="hidden" name="change_password" value="1" />

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <div class="password-input-container">
                        <input type="password" id="current_password" name="current_password" required />
                        <button type="button" class="toggle-password" data-target="current_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="password-input-container">
                        <input type="password" id="new_password" name="new_password" required />
                        <button type="button" class="toggle-password" data-target="new_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-meter">
                            <div class="strength-meter-fill" id="password-strength-meter"></div>
                        </div>
                        <p class="strength-text" id="password-strength-text">Enter a password</p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-input-container">
                        <input type="password" id="confirm_password" name="confirm_password" required />
                        <button type="button" class="toggle-password" data-target="confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </div>
            </form>
        </div>

        <!-- Account Preferences Section -->
        <div class="preferences-container">
            <h2>Account Preferences</h2>
            <p>Manage your notification and display preferences</p>

            <div class="preference-item">
                <div class="preference-info">
                    <h3>Email Notifications</h3>
                    <p>Receive email notifications for system updates</p>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>

            <div class="preference-item">
                <div class="preference-info">
                    <h3>SMS Notifications</h3>
                    <p>Receive SMS notifications for urgent updates</p>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="toggle-slider"></span>
                </label>
            </div>

            <div class="preference-item">
                <div class="preference-info">
                    <h3>Dark Mode</h3>
                    <p>Switch to dark theme for better night viewing</p>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div id="delete-account-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Delete Account</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete your account? This action cannot be undone.</p>
            <div class="form-group">
                <label for="delete-password">Enter your password to confirm:</label>
                <input type="password" id="delete-password" placeholder="Your password">
            </div>
        </div>
        <div class="modal-footer">
            <button id="cancel-delete-btn" class="btn btn-secondary">Cancel</button>
            <button id="confirm-delete-btn" class="btn btn-danger">Delete Account</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Profile form edit functionality
        const editBtn = document.getElementById('edit-profile-btn');
        const cancelBtn = document.getElementById('cancel-edit-btn');
        const saveBtn = document.getElementById('save-profile-btn');
        const form = document.getElementById('profile-form');

        editBtn.addEventListener('click', () => {
            // Make inputs (except email) editable
            Array.from(form.elements).forEach(el => {
                if (el.id !== 'email' && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA')) {
                    el.readOnly = false;
                    el.disabled = false;
                    el.classList.add('editable');
                }
            });
            // Show the save button and cancel button, hide edit button
            saveBtn.style.display = 'block';
            cancelBtn.style.display = 'block';
            editBtn.style.display = 'none';
        });

        cancelBtn.addEventListener('click', () => {
            // Reset form to original values
            form.reset();
            // Make inputs readonly again
            Array.from(form.elements).forEach(el => {
                if (el.id !== 'email' && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA')) {
                    el.readOnly = true;
                    el.disabled = false;
                    el.classList.remove('editable');
                }
            });
            // Hide the save button and cancel button, show edit button
            saveBtn.style.display = 'none';
            cancelBtn.style.display = 'none';
            editBtn.style.display = 'block';
        });

        // Password visibility toggle
        const toggleButtons = document.querySelectorAll('.toggle-password');
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);

                // Toggle the type attribute
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // Toggle the icon
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        });

        // Password strength meter
        const newPasswordInput = document.getElementById('new_password');
        const strengthMeter = document.getElementById('password-strength-meter');
        const strengthText = document.getElementById('password-strength-text');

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
                strengthMeter.style.backgroundColor = '#e74a3b';
            } else if (strength <= 2) {
                strengthText.textContent = 'Weak password';
                strengthMeter.style.backgroundColor = '#e74a3b';
            } else if (strength === 3) {
                strengthText.textContent = 'Medium password';
                strengthMeter.style.backgroundColor = '#f6c23e';
            } else if (strength === 4) {
                strengthText.textContent = 'Strong password';
                strengthMeter.style.backgroundColor = '#1cc88a';
            } else {
                strengthText.textContent = 'Very strong password';
                strengthMeter.style.backgroundColor = '#1cc88a';
            }
        });

        // Delete account modal
        const deleteBtn = document.getElementById('delete-account-btn');
        const deleteModal = document.getElementById('delete-account-modal');
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
        const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
        const closeModal = document.querySelector('.close-modal');

        deleteBtn.addEventListener('click', () => {
            deleteModal.style.display = 'block';
        });

        closeModal.addEventListener('click', () => {
            deleteModal.style.display = 'none';
        });

        cancelDeleteBtn.addEventListener('click', () => {
            deleteModal.style.display = 'none';
        });

        confirmDeleteBtn.addEventListener('click', () => {
            const password = document.getElementById('delete-password').value;
            if (password) {
                // Create form and submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'delete-account.php';

                const passwordInput = document.createElement('input');
                passwordInput.type = 'hidden';
                passwordInput.name = 'password';
                passwordInput.value = password;

                form.appendChild(passwordInput);
                document.body.appendChild(form);
                form.submit();
            } else {
                alert('Please enter your password to confirm account deletion.');
            }
        });

        // Close modal when clicking outside
        window.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
        });

        // Photo preview
        const photoInput = document.getElementById('profile_photo');
        const photoPreview = document.getElementById('profile-photo-preview');

        photoInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    photoPreview.src = e.target.result;
                }

                reader.readAsDataURL(this.files[0]);
            }
        });

        // Auto-hide success message after 5 seconds
        const successAlerts = document.querySelectorAll('.alert-success');
        successAlerts.forEach(alert => {
            setTimeout(function() {
                // Fade out the alert
                alert.style.opacity = '0';

                // Remove the alert from DOM after fade out completes
                setTimeout(function() {
                    alert.remove();
                }, 500); // Wait for the fade transition to complete
            }, 5000); // 5 seconds
        });
    });
</script>