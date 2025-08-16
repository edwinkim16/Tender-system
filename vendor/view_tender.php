<?php
require_once '../db.php';

// Check if user is logged in and is a vendor
if (!isLoggedIn() || !hasRole('vendor')) {
    redirect('../login.php');
}

// Check if vendor is approved
$stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? AND role = 'vendor'");
$stmt->execute([$_SESSION['user_id']]);
$vendor_status = $stmt->fetch()['status'];

$tender_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$tender_id) {
    redirect('dashboard.php');
}

// Fetch tender details
$stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t 
                       JOIN users u ON t.created_by = u.id 
                       WHERE t.id = ?");
$stmt->execute([$tender_id]);
$tender = $stmt->fetch();

if (!$tender) {
    $error = 'Tender not found.';
} else {
    // Check if vendor already submitted a bid for this tender
    $stmt = $pdo->prepare("SELECT id, bid_amount, status, submitted_at FROM bids WHERE tender_id = ? AND vendor_id = ?");
    $stmt->execute([$tender_id, $_SESSION['user_id']]);
    $existing_bid = $stmt->fetch();
    
    // Check if tender deadline has passed
    $deadline_passed = strtotime($tender['deadline']) < time();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Tender - Vendor Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Vendor Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="submit_bid.php">Submit Bid</a>
                    <a href="bids.php">My Bids</a>
                    <a href="profile.php">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?= sanitize($error) ?>
                </div>
                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="page-header">
                    <h2><?= sanitize($tender['title']) ?></h2>
                    <p>View tender details and submit your bid</p>
                </div>

                <div class="tender-details-container">
                    <!-- Tender Header -->
                    <div class="tender-header">
                        <div class="tender-meta">
                            <span class="category-tag"><?= sanitize($tender['category']) ?></span>
                            <span class="deadline <?= $deadline_passed ? 'expired' : '' ?>">
                                Deadline: <?= date('M d, Y H:i', strtotime($tender['deadline'])) ?>
                                <?= $deadline_passed ? ' (Expired)' : '' ?>
                            </span>
                        </div>
                    </div>

                    <!-- Tender Content -->
                    <div class="tender-content">
                        <div class="tender-info-grid">
                            <div class="info-card">
                                <h3>Description</h3>
                                <p><?= nl2br(sanitize($tender['description'])) ?></p>
                            </div>

                            <div class="info-card">
                                <h3>Budget</h3>
                                <div class="budget-display">
                                    <span class="amount">$<?= number_format($tender['budget'], 2) ?></span>
                                    <span class="label">Maximum Budget</span>
                                </div>
                            </div>

                            <div class="info-card">
                                <h3>Posted By</h3>
                                <div class="poster-info">
                                    <span class="name"><?= sanitize($tender['created_by_name']) ?></span>
                                    <span class="date"><?= date('M d, Y', strtotime($tender['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if ($tender['requirements']): ?>
                            <div class="tender-requirements">
                                <h3>Requirements & Specifications</h3>
                                <div class="requirements-content">
                                    <?= nl2br(sanitize($tender['requirements'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Bid Section -->
                    <div class="bid-section">
                        <?php if ($vendor_status !== 'approved'): ?>
                            <div class="alert alert-error">
                                <h3>Account Not Approved</h3>
                                <p>Your vendor account is not yet approved. Please contact the administrator to get your account approved before submitting bids.</p>
                            </div>
                        <?php elseif ($deadline_passed): ?>
                            <div class="alert alert-error">
                                <h3>Tender Deadline Passed</h3>
                                <p>This tender is no longer accepting bids as the deadline has passed.</p>
                            </div>
                        <?php elseif ($existing_bid): ?>
                            <div class="existing-bid-alert">
                                <h3>Bid Already Submitted</h3>
                                <div class="bid-status">
                                    <p><strong>Your Bid Amount:</strong> $<?= number_format($existing_bid['bid_amount'], 2) ?></p>
                                    <p><strong>Status:</strong> <span class="status-badge <?= $existing_bid['status'] ?>"><?= ucfirst($existing_bid['status']) ?></span></p>
                                    <p><strong>Submitted:</strong> <?= date('M d, Y H:i', strtotime($existing_bid['submitted_at'])) ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="bid-actions">
                                <h3>Submit Your Bid</h3>
                                <p>Ready to submit your bid for this tender?</p>
                                <a href="submit_bid.php?tender_id=<?= $tender['id'] ?>" class="btn btn-primary">Submit Bid</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                    <a href="bids.php" class="btn btn-secondary">View My Bids</a>
                </div>
            <?php endif; ?>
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
