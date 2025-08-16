<?php
require_once '../db.php';

// Check if user is logged in and is a superadmin
validateSession('superadmin');

// Fetch system statistics
$stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->query("SELECT COUNT(*) as total_admins FROM users WHERE role = 'admin'");
$total_admins = $stmt->fetch()['total_admins'];

$stmt = $pdo->query("SELECT COUNT(*) as total_vendors FROM users WHERE role = 'vendor'");
$total_vendors = $stmt->fetch()['total_vendors'];

$stmt = $pdo->query("SELECT COUNT(*) as pending_vendors FROM users WHERE role = 'vendor' AND status = 'pending'");
$pending_vendors = $stmt->fetch()['pending_vendors'];

$stmt = $pdo->query("SELECT COUNT(*) as total_tenders FROM tenders");
$total_tenders = $stmt->fetch()['total_tenders'];

$stmt = $pdo->query("SELECT COUNT(*) as total_bids FROM bids");
$total_bids = $stmt->fetch()['total_bids'];

// Fetch recent system activities
$stmt = $pdo->query("SELECT 'user' as type, u.name, u.email, u.role, u.created_at, u.status 
                     FROM users u 
                     ORDER BY u.created_at DESC 
                     LIMIT 5");
$recent_users = $stmt->fetchAll();

$stmt = $pdo->query("SELECT 'tender' as type, t.title, t.created_at, u.name as created_by 
                     FROM tenders t 
                     JOIN users u ON t.created_by = u.id 
                     ORDER BY t.created_at DESC 
                     LIMIT 5");
$recent_tenders = $stmt->fetchAll();

$stmt = $pdo->query("SELECT 'bid' as type, b.bid_amount, b.submitted_at, t.title as tender_title, u.name as vendor_name 
                     FROM bids b 
                     JOIN tenders t ON b.tender_id = t.id 
                     JOIN users u ON b.vendor_id = u.id 
                     ORDER BY b.submitted_at DESC 
                     LIMIT 5");
$recent_bids = $stmt->fetchAll();

// Combine and sort all activities
$all_activities = array_merge($recent_users, $recent_tenders, $recent_bids);
usort($all_activities, function($a, $b) {
    return strtotime($b['created_at'] ?? $b['submitted_at']) - strtotime($a['created_at'] ?? $a['submitted_at']);
});
$recent_activities = array_slice($all_activities, 0, 10);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - Tender Management System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Super Admin Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php" class="active">Dashboard</a>
                    <a href="add_admin.php">Add Admin</a>
                    <a href="admins.php">Manage Admins</a>
                    <a href="vendors.php">Manage Vendors</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="review_bids.php">Review Bids</a>
                    <a href="profile.php">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h2>Welcome, <?= sanitize($_SESSION['user_name']) ?>!</h2>
                <p>System-wide administration and monitoring</p>
            </div>

            <!-- System Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <p class="stat-number"><?= $total_users ?></p>
                    <a href="vendors.php" class="stat-link">View All Users</a>
                </div>
                
                <div class="stat-card">
                    <h3>Administrators</h3>
                    <p class="stat-number"><?= $total_admins ?></p>
                    <a href="admins.php" class="stat-link">Manage Admins</a>
                </div>
                
                <div class="stat-card">
                    <h3>Total Vendors</h3>
                    <p class="stat-number"><?= $total_vendors ?></p>
                    <a href="vendors.php" class="stat-link">Manage Vendors</a>
                </div>
                
                <div class="stat-card">
                    <h3>Pending Approvals</h3>
                    <p class="stat-number"><?= $pending_vendors ?></p>
                    <a href="vendors.php" class="stat-link">Review Applications</a>
                </div>
                
                <div class="stat-card">
                    <h3>Total Tenders</h3>
                    <p class="stat-number"><?= $total_tenders ?></p>
                    <a href="manage_tenders.php" class="stat-link">View Tenders</a>
                </div>
                
                <div class="stat-card">
                    <h3>Total Bids</h3>
                    <p class="stat-number"><?= $total_bids ?></p>
                    <a href="review_bids.php" class="stat-link">View Bids</a>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Recent System Activities -->
                <section class="dashboard-section">
                    <h3>Recent System Activities</h3>
                    <?php if (empty($recent_activities)): ?>
                        <p class="no-data">No recent activities.</p>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="activity-item">
                                    <?php if ($activity['type'] === 'user'): ?>
                                        <div class="activity-icon user-icon">👤</div>
                                        <div class="activity-content">
                                            <h4>New <?= ucfirst($activity['role']) ?> Registration</h4>
                                            <p><?= sanitize($activity['name']) ?> (<?= sanitize($activity['email']) ?>)</p>
                                            <p class="activity-meta">
                                                Status: <span class="status status-<?= $activity['status'] ?>"><?= ucfirst($activity['status']) ?></span>
                                                • <?= date('M d, Y H:i', strtotime($activity['created_at'])) ?>
                                            </p>
                                        </div>
                                    <?php elseif ($activity['type'] === 'tender'): ?>
                                        <div class="activity-icon tender-icon">📋</div>
                                        <div class="activity-content">
                                            <h4>New Tender Created</h4>
                                            <p><?= sanitize($activity['title']) ?></p>
                                            <p class="activity-meta">
                                                By: <?= sanitize($activity['created_by']) ?>
                                                • <?= date('M d, Y H:i', strtotime($activity['created_at'])) ?>
                                            </p>
                                        </div>
                                    <?php elseif ($activity['type'] === 'bid'): ?>
                                        <div class="activity-icon bid-icon">💰</div>
                                        <div class="activity-content">
                                            <h4>New Bid Submitted</h4>
                                            <p><?= sanitize($activity['tender_title']) ?></p>
                                            <p class="activity-meta">
                                                Vendor: <?= sanitize($activity['vendor_name']) ?>
                                                • Amount: $<?= number_format($activity['bid_amount'], 2) ?>
                                                • <?= date('M d, Y H:i', strtotime($activity['submitted_at'])) ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Quick Actions -->
                <section class="dashboard-section">
                    <h3>Quick Actions</h3>
                    <div class="quick-actions-list">
                        <a href="add_admin.php" class="btn btn-primary">Add New Administrator</a>
                        <a href="vendors.php" class="btn btn-secondary">Review Vendor Applications</a>
                        <a href="manage_tenders.php" class="btn btn-secondary">Manage Tenders</a>
                        <a href="review_bids.php" class="btn btn-secondary">Review Bids</a>
                    </div>
                </section>
            </div>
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
