<?php
// profile.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Redirect if not logged in
if (!isset($_SESSION['partner_id'])) {
  header("Location: login.php");
  exit;
}
 $partner_id = $_SESSION['partner_id'];
 $errors = [];
 $success = [];
 $photo_error = '';
 $photo_success = '';
 $password_error = '';
 $password_success = '';
// Fetch existing data
 $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
 $stmt->execute([$partner_id]);
 $partner = $stmt->fetch();
if (!$partner) {
  die("User not found.");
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
  if ($email && $email !== $partner['email']) {
    $stmt = $pdo->prepare("SELECT id FROM partners WHERE email = ? AND id != ?");
    $stmt->execute([$email, $partner_id]);
    if ($stmt->fetch()) {
      $errors[] = "Email is already in use by another account.";
    }
  }

  if (empty($errors)) {
    $update = $pdo->prepare("UPDATE partners SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
    $update->execute([$name, $email, $phone, $address, $partner_id]);
    $success[] = "Profile updated successfully.";

    // Update session name if changed
    if ($name !== $partner['name']) {
      $_SESSION['partner_name'] = $name;
    }

    // Refresh partner data after update
    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$partner_id]);
    $partner = $stmt->fetch();
  }
}


// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_photo'];

        // Check file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($file_type, $allowed_types)) {
            $photo_error = "Only JPG, PNG, and GIF files are allowed.";
        }
        // Check file size (max 2MB)
        elseif ($file['size'] > 2 * 1024 * 1024) {
            $photo_error = "File size must be less than 2MB.";
        } else {
            try {
                // Create directory if it doesn't exist - FIXED PATH
                $upload_dir = __DIR__ . '/assets/img/profile_photos/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        $photo_error = "Failed to create upload directory. Please contact support.";
                        error_log("Failed to create directory: " . $upload_dir);
                    }
                }

                // Generate unique filename
                $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $partner_id . '_' . time() . '.' . $file_ext;
                $destination = $upload_dir . $filename;

                // Make sure the directory is writable
                if (!is_writable($upload_dir)) {
                    $photo_error = "Upload directory is not writable. Please contact support.";
                    error_log("Directory not writable: " . $upload_dir);
                }
                // Move uploaded file
                elseif (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Store relative path in database - FIXED PATH
                    $relative_path = './assets/img/profile_photos/' . $filename;
                    
                    // Update database
                    $update = $pdo->prepare("UPDATE partners SET profile_photo = ? WHERE id = ?");
                    if ($update->execute([$relative_path, $partner_id])) {
                        // Delete old photo if exists - FIXED PATH HANDLING
                        if (!empty($partner['profile_photo'])) {
                            $old_photo_path = __DIR__ . '/' . ltrim($partner['profile_photo'], './');
                            if (file_exists($old_photo_path)) {
                                unlink($old_photo_path);
                            }
                        }

                        $photo_success = "Profile photo updated successfully.";

                        // Refresh partner data
                        $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
                        $stmt->execute([$partner_id]);
                        $partner = $stmt->fetch();
                    } else {
                        $photo_error = "Failed to update database. Please try again.";
                        error_log("Database update failed for profile photo");
                    }
                } else {
                    $photo_error = "Error uploading file. Please try again.";
                    error_log("Failed to move uploaded file from " . $file['tmp_name'] . " to " . $destination);
                    error_log("Upload directory exists: " . (is_dir($upload_dir) ? 'Yes' : 'No'));
                    error_log("Upload directory writable: " . (is_writable($upload_dir) ? 'Yes' : 'No'));
                    error_log("File permissions: " . substr(sprintf('%o', fileperms($upload_dir)), -4));
                }
            } catch (Exception $e) {
                $photo_error = "An error occurred during upload: " . $e->getMessage();
                error_log("Profile photo upload exception: " . $e->getMessage());
            }
        }
    } else {
        // Handle different upload errors
        switch ($_FILES['profile_photo']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $photo_error = "File size exceeds the maximum allowed limit.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $photo_error = "File was only partially uploaded.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $photo_error = "No file was selected.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $photo_error = "Missing temporary folder.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $photo_error = "Failed to write file to disk.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $photo_error = "A PHP extension stopped the file upload.";
                break;
            default:
                $photo_error = "Unknown upload error occurred.";
                break;
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
  $current_password = $_POST['current_password'] ?? '';
  $new_password = $_POST['new_password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';

  // Verify current password
  if (!password_verify($current_password, $partner['password'])) {
    $password_error = "Current password is incorrect.";
  }
  // Validate new password
  elseif (strlen($new_password) < 8) {
    $password_error = "New password must be at least 8 characters long.";
  } elseif ($new_password !== $confirm_password) {
    $password_error = "New passwords do not match.";
  } else {
    // Hash and update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $update = $pdo->prepare("UPDATE partners SET password = ? WHERE id = ?");
    $update->execute([$hashed_password, $partner_id]);

    $password_success = "Password changed successfully.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>Profile - Partners Market</title>
  <meta name="description" content="Manage your profile in Partners Market." />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="./assets/css/profile.css" />
  <link rel="icon" type="image/x-icon" href="./assets/img/favicon.ico">
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
  <!-- Include the header -->
  <?php include 'includes/header.php'; ?>

  <!-- Main Content -->
  <main class="container">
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
            <img src="<?= !empty($partner['profile_photo']) ? htmlspecialchars($partner['profile_photo']) : './assets/img/default_profile.jpg' ?>"
              alt="Profile Photo" id="profile-photo-preview" />
          </div>

          <div class="photo-upload-form">
            <h3>Update Profile Photo</h3>
            <?php if ($photo_error): ?>
              <div class="error-message"><?= htmlspecialchars($photo_error) ?></div>
            <?php endif; ?>
            <?php if ($photo_success): ?>
              <div class="success-message"><?= htmlspecialchars($photo_success) ?></div>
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
          <div class="error-message">
            <ul class="error-list">
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="success-message">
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
              value="<?= htmlspecialchars($partner['name']) ?>" readonly />
          </div>

          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required
              value="<?= htmlspecialchars($partner['email']) ?>" readonly />
          </div>

          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone"
              value="<?= htmlspecialchars($partner['phone'] ?? '') ?>" readonly />
          </div>

          <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" readonly><?= htmlspecialchars($partner['address'] ?? '') ?></textarea>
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
            <div class="error-message"><?= htmlspecialchars($password_error) ?></div>
          <?php endif; ?>

          <?php if ($password_success): ?>
            <div class="success-message"><?= htmlspecialchars($password_success) ?></div>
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
              <p>Receive email notifications for leads and orders</p>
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
  </main>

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

  <!-- Include the footer -->
  <?php include 'includes/footer.php'; ?>

  <!-- Inline JS for profile page functionality -->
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
      const successAlert = document.getElementById('successAlert');
      if (successAlert) {
        setTimeout(function() {
          // Fade out the alert
          successAlert.style.opacity = '0';

          // Remove the alert from DOM after fade out completes
          setTimeout(function() {
            successAlert.remove();
          }, 500); // Wait for the fade transition to complete
        }, 5000); // 5 seconds
      }
    });
  </script>

</body>

</html>