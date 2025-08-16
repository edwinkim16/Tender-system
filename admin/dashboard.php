<?php
require_once '../db.php';

// Check if user is logged in and is an admin
validateSession('admin');

// Fetch statistics
$stmt = $pdo->query("SELECT COUNT(*) as total_tenders FROM tenders");
$total_tenders = $stmt->fetch()['total_tenders'];

$stmt = $pdo->query("SELECT COUNT(*) as total_bids FROM bids");
$total_bids = $stmt->fetch()['total_bids'];

$stmt = $pdo->query("SELECT COUNT(*) as pending_vendors FROM users WHERE role = 'vendor' AND status = 'pending'");
$pending_vendors = $stmt->fetch()['pending_vendors'];

$stmt = $pdo->query("SELECT COUNT(*) as total_vendors FROM users WHERE role = 'vendor' AND status = 'approved'");
$total_vendors = $stmt->fetch()['total_vendors'];

// Fetch recent bids
$stmt = $pdo->query("SELECT b.*, t.title as tender_title, u.name as vendor_name, u.email as vendor_email 
                     FROM bids b 
                     JOIN tenders t ON b.tender_id = t.id 
                     JOIN users u ON b.vendor_id = u.id 
                     ORDER BY b.submitted_at DESC 
                     LIMIT 10");
$recent_bids = $stmt->fetchAll();

// Fetch recent tenders
$stmt = $pdo->query("SELECT t.*, u.name as created_by_name, 
                     (SELECT COUNT(*) FROM bids WHERE tender_id = t.id) as bid_count 
                     FROM tenders t 
                     JOIN users u ON t.created_by = u.id 
                     ORDER BY t.created_at DESC 
                     LIMIT 5");
$recent_tenders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Tender Management System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Admin Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php" class="active">Dashboard</a>
                    <a href="create_tender.php">Create Tender</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php">View Bids</a>
                    <a href="approve_vendors.php">Approve Vendors</a>
                    <a href="vendors.php">Vendors</a>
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
                <p>Manage tenders, bids, and vendors</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Tenders</h3>
                    <p class="stat-number"><?= $total_tenders ?></p>
                    <a href="manage_tenders.php" class="stat-link">Manage Tenders</a>
                </div>
                
                <div class="stat-card">
                    <h3>Total Bids</h3>
                    <p class="stat-number"><?= $total_bids ?></p>
                    <a href="bids.php" class="stat-link">View Bids</a>
                </div>
                
                <div class="stat-card">
                    <h3>Pending Vendors</h3>
                    <p class="stat-number"><?= $pending_vendors ?></p>
                    <a href="approve_vendors.php" class="stat-link">Approve Vendors</a>
                </div>
                
                <div class="stat-card">
                    <h3>Approved Vendors</h3>
                    <p class="stat-number"><?= $total_vendors ?></p>
                    <a href="vendors.php" class="stat-link">View Vendors</a>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Recent Tenders Section -->
                <section class="dashboard-section">
                    <h3>Recent Tenders</h3>
                    <?php if (empty($recent_tenders)): ?>
                        <p class="no-data">No tenders created yet.</p>
                    <?php else: ?>
                        <div class="tender-list">
                            <?php foreach ($recent_tenders as $tender): ?>
                                <div class="tender-item">
                                    <h4><?= sanitize($tender['title']) ?></h4>
                                    <p class="tender-meta">
                                        <span class="budget">Budget: $<?= number_format($tender['budget'], 2) ?></span>
                                        <span class="deadline">Deadline: <?= date('M d, Y', strtotime($tender['deadline'])) ?></span>
                                        <span class="bid-count">Bids: <?= $tender['bid_count'] ?></span>
                                    </p>
                                    <div class="tender-actions">
                                        <a href="manage_tenders.php?edit=<?= $tender['id'] ?>" class="btn btn-small">Edit</a>
                                        <a href="bids.php?tender_id=<?= $tender['id'] ?>" class="btn btn-small btn-secondary">View Bids</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="manage_tenders.php" class="btn btn-secondary">View All Tenders</a>
                    <?php endif; ?>
                </section>

                <!-- Recent Bids Section -->
                <section class="dashboard-section">
                    <h3>Recent Bids</h3>
                    <?php if (empty($recent_bids)): ?>
                        <p class="no-data">No bids submitted yet.</p>
                    <?php else: ?>
                        <div class="bid-list">
                            <?php foreach ($recent_bids as $bid): ?>
                                <div class="bid-item">
                                    <h4><?= sanitize($bid['tender_title']) ?></h4>
                                    <p>Vendor: <?= sanitize($bid['vendor_name']) ?> (<?= sanitize($bid['vendor_email']) ?>)</p>
                                    <p>Amount: $<?= number_format($bid['bid_amount'], 2) ?></p>
                                    <p>Status: <span class="status status-<?= $bid['status'] ?>"><?= ucfirst($bid['status']) ?></span></p>
                                    <p>Submitted: <?= date('M d, Y H:i', strtotime($bid['submitted_at'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="bids.php" class="btn btn-secondary">View All Bids</a>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="action-buttons">
                    <a href="manage_tenders.php?action=new" class="btn btn-primary">Create New Tender</a>
                    <a href="approve_vendors.php" class="btn btn-secondary">Review Vendor Applications</a>
                    <a href="alerts.php" class="btn btn-secondary">Send Tender Alert</a>
                    <a href="checkin_confirm.php" class="btn btn-secondary">Confirm Check-ins</a>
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
