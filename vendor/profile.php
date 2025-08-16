<?php
require_once '../db.php';

// Check if user is logged in and is a vendor
if (!isLoggedIn() || !hasRole('vendor')) {
    redirect('../login.php');
}

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is already taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            
            if ($stmt->fetch()) {
                $error = 'Email address is already taken by another user.';
            } else {
                // Update basic info
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $_SESSION['user_id']]);
                
                // Update session
                $_SESSION['user_name'] = $name;
                
                // Handle password change if requested
                if (!empty($current_password) && !empty($new_password)) {
                    if ($new_password !== $confirm_password) {
                        $error = 'New passwords do not match.';
                    } elseif (strlen($new_password) < 6) {
                        $error = 'New password must be at least 6 characters long.';
                    } else {
                        // Verify current password
                        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $user = $stmt->fetch();
                        
                        if (password_verify($current_password, $user['password'])) {
                            // Update password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                            $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                            
                            $success = 'Profile and password updated successfully!';
                        } else {
                            $error = 'Current password is incorrect.';
                        }
                    }
                } else {
                    $success = 'Profile updated successfully!';
                }
            }
        } catch (PDOException $e) {
            $error = 'Update failed. Please try again.';
        }
    }
}

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Fetch user statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_bids FROM bids WHERE vendor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_bids = $stmt->fetch()['total_bids'];

$stmt = $pdo->prepare("SELECT COUNT(*) as accepted_bids FROM bids WHERE vendor_id = ? AND status = 'accepted'");
$stmt->execute([$_SESSION['user_id']]);
$accepted_bids = $stmt->fetch()['accepted_bids'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending_bids FROM bids WHERE vendor_id = ? AND status = 'submitted'");
$stmt->execute([$_SESSION['user_id']]);
$pending_bids = $stmt->fetch()['pending_bids'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Vendor Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>My Profile</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="submit_bid.php">Submit Bid</a>
                    <a href="bids.php">My Bids</a>
                    <a href="profile.php" class="active">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h2>Profile Information</h2>
                <p>Manage your account details and preferences</p>
            </div>

            <!-- Profile Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $total_bids ?></h3>
                    <p>Total Bids</p>
                </div>
                <div class="stat-card">
                    <h3><?= $pending_bids ?></h3>
                    <p>Pending Review</p>
                </div>
                <div class="stat-card">
                    <h3><?= $accepted_bids ?></h3>
                    <p>Accepted Bids</p>
                </div>
                <div class="stat-card">
                    <h3><?= $user['status'] ?></h3>
                    <p>Account Status</p>
                </div>
            </div>

            <!-- Profile Form -->
            <section class="profile-section">
                <h3>Edit Profile</h3>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="role">Role:</label>
                        <input type="text" id="role" value="<?= ucfirst($user['role']) ?>" disabled>
                        <small>Role cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label for="status">Status:</label>
                        <input type="text" id="status" value="<?= ucfirst($user['status']) ?>" disabled>
                        <small>Status is managed by administrators</small>
                    </div>

                    <div class="form-group">
                        <label for="created_at">Member Since:</label>
                        <input type="text" id="created_at" value="<?= date('M d, Y', strtotime($user['created_at'])) ?>" disabled>
                    </div>

                    <hr>

                    <h4>Change Password (Optional)</h4>
                    <div class="form-group">
                        <label for="current_password">Current Password:</label>
                        <input type="password" id="current_password" name="current_password">
                        <small>Leave blank if you don't want to change password</small>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password:</label>
                        <input type="password" id="new_password" name="new_password">
                        <small>Minimum 6 characters</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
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
