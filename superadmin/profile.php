<?php
require_once '../db.php';

// Check if user is logged in and is a superadmin
validateSession('superadmin');

$message = '';
$error = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validation
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email already exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $_SESSION['user_id']]);
                
                // Update session data
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                $message = 'Profile updated successfully!';
                
                // Refresh user data
                $user['name'] = $name;
                $user['email'] = $email;
            } catch (PDOException $e) {
                $error = 'Error updating profile. Please try again.';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $current_hash = $stmt->fetch()['password'];
        
        if (!password_verify($current_password, $current_hash)) {
            $error = 'Current password is incorrect.';
        } else {
            try {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$new_hash, $_SESSION['user_id']]);
                
                $message = 'Password changed successfully!';
            } catch (PDOException $e) {
                $error = 'Error changing password. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Super Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Super Admin Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="add_admin.php">Add Admin</a>
                    <a href="admins.php">Manage Admins</a>
                    <a href="vendors.php">Manage Vendors</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="review_bids.php">Review Bids</a>
                    <a href="profile.php" class="active">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h2>My Profile</h2>
                <p>Manage your account information and security settings.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?= sanitize($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <div class="profile-grid">
                <!-- Profile Information -->
                <section class="profile-section">
                    <h3>Profile Information</h3>
                    <form method="POST" class="form">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" value="<?= sanitize($user['name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" value="<?= sanitize($user['email']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <input type="text" id="role" value="Super Administrator" readonly>
                        </div>

                        <div class="form-group">
                            <label for="created_at">Account Created</label>
                            <input type="text" id="created_at" value="<?= date('M d, Y H:i', strtotime($user['created_at'])) ?>" readonly>
                        </div>

                        <div class="form-actions">
                            <button type="button" id="updateProfileBtn" class="btn btn-primary">Update Profile</button>
                        </div>
                    </form>
                </section>

                <!-- Change Password -->
                <section class="profile-section">
                    <h3>Change Password</h3>
                    <form method="POST" class="form">
                        <div class="form-group">
                            <label for="current_password">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <small>Password must be at least 6 characters long.</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>

                        <div class="form-actions">
                            <button type="button" id="changePasswordBtn" class="btn btn-secondary">Change Password</button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- Account Security -->
            <section class="profile-section">
                <h3>Account Security</h3>
                <div class="security-info">
                    <div class="security-item">
                        <h4>Last Login</h4>
                        <p><?= date('M d, Y H:i') ?></p>
                    </div>
                    <div class="security-item">
                        <h4>Account Status</h4>
                        <p><span class="status status-approved">Active</span></p>
                    </div>
                    <div class="security-item">
                        <h4>Permissions</h4>
                        <p>Full system access and administration</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Tender Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../assets/script.js"></script>
</body>
</html> 