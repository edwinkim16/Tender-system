<?php
require_once '../db.php';

// Check if user is logged in and is a vendor
validateSession('vendor');

// Fetch open tenders
$stmt = $pdo->query("SELECT t.*, u.name as created_by_name FROM tenders t 
                     JOIN users u ON t.created_by = u.id 
                     WHERE t.deadline >= CURDATE() 
                     ORDER BY t.created_at DESC");
$tenders = $stmt->fetchAll();

// Fetch user's bid history
$stmt = $pdo->prepare("SELECT b.*, t.title as tender_title, t.deadline 
                       FROM bids b 
                       JOIN tenders t ON b.tender_id = t.id 
                       WHERE b.vendor_id = ? 
                       ORDER BY b.submitted_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$bids = $stmt->fetchAll();

// Calculate vendor score
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as accepted,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM bids WHERE vendor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$row = $stmt->fetch();
$vendor_score = (int)$row['accepted'] - (int)$row['rejected'];

// Recommend tenders based on score
if ($vendor_score >= 3) {
    // High-score: recommend high-value tenders
    $rec_stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t JOIN users u ON t.created_by = u.id WHERE t.deadline >= CURDATE() AND t.budget >= 100000 ORDER BY t.budget DESC, t.created_at DESC");
    $rec_stmt->execute();
    $recommended_tenders = $rec_stmt->fetchAll();
} elseif ($vendor_score <= 0) {
    // Low-score: recommend low-value tenders
    $rec_stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t JOIN users u ON t.created_by = u.id WHERE t.deadline >= CURDATE() AND t.budget < 100000 ORDER BY t.budget DESC, t.created_at DESC");
    $rec_stmt->execute();
    $recommended_tenders = $rec_stmt->fetchAll();
} else {
    // Neutral: recommend a mix
    $rec_stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t JOIN users u ON t.created_by = u.id WHERE t.deadline >= CURDATE() ORDER BY t.budget DESC, t.created_at DESC LIMIT 5");
    $rec_stmt->execute();
    $recommended_tenders = $rec_stmt->fetchAll();
}

// Fetch all tender IDs the vendor has already bid on
$bid_tender_ids = array_column($bids, 'tender_id');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard - Tender Management System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Vendor Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php" class="active">Dashboard</a>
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
            <div class="dashboard-header">
                <h2>Welcome, <?= sanitize($_SESSION['user_name']) ?>!</h2>
                <p>Manage your bids and view available tenders</p>
                <p>Your Vendor Score: <strong><?= $vendor_score ?></strong></p>
            </div>
            <!-- Recommendation Section -->
            <section class="dashboard-section">
                <h3>Recommended Tenders for You</h3>
                <?php if (empty($recommended_tenders)): ?>
                    <p class="no-data">No recommended tenders at the moment.</p>
                <?php else: ?>
                    <div class="tender-list">
                        <?php foreach ($recommended_tenders as $tender): ?>
                            <div class="tender-item">
                                <h4><?= sanitize($tender['title']) ?></h4>
                                <p><?= sanitize(substr($tender['description'], 0, 150)) ?>...</p>
                                <div class="tender-meta">
                                    <span class="budget">Budget: $<?= number_format($tender['budget'], 2) ?></span>
                                    <span class="deadline">Deadline: <?= date('M d, Y', strtotime($tender['deadline'])) ?></span>
                                </div>
                                <?php if (in_array($tender['id'], $bid_tender_ids)): ?>
                                    <button class="btn btn-disabled" disabled>Bid Submitted</button>
                                <?php else: ?>
                                    <a href="submit_bid.php?tender_id=<?= $tender['id'] ?>" class="btn btn-primary">Submit Bid</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <div class="dashboard-grid">
                <!-- Open Tenders Section -->
                <section class="dashboard-section">
                    <h3>Open Tenders</h3>
                    <?php if (empty($tenders)): ?>
                        <p class="no-data">No open tenders at the moment.</p>
                    <?php else: ?>
                        <div class="tender-list">
                            <?php foreach ($tenders as $tender): ?>
                                <div class="tender-item">
                                    <h4><?= sanitize($tender['title']) ?></h4>
                                    <p><?= sanitize(substr($tender['description'], 0, 150)) ?>...</p>
                                    <div class="tender-meta">
                                        <span class="budget">Budget: $<?= number_format($tender['budget'], 2) ?></span>
                                        <span class="deadline">Deadline: <?= date('M d, Y', strtotime($tender['deadline'])) ?></span>
                                    </div>
                                    <?php if (in_array($tender['id'], $bid_tender_ids)): ?>
                                        <button class="btn btn-disabled" disabled>Bid Submitted</button>
                                    <?php elseif (!in_array($tender['id'], array_column($recommended_tenders, 'id'))): ?>
                                        <button class="btn btn-disabled" disabled>Not Recommended</button>
                                    <?php else: ?>
                                        <a href="submit_bid.php?tender_id=<?= $tender['id'] ?>" class="btn btn-primary">Submit Bid</a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Recent Bids Section -->
                <section class="dashboard-section">
                    <h3>Recent Bids</h3>
                    <?php if (empty($bids)): ?>
                        <p class="no-data">No bids submitted yet.</p>
                    <?php else: ?>
                        <div class="bid-list">
                            <?php foreach (array_slice($bids, 0, 5) as $bid): ?>
                                <div class="bid-item">
                                    <h4><?= sanitize($bid['tender_title']) ?></h4>
                                    <p>Amount: $<?= number_format($bid['bid_amount'], 2) ?></p>
                                    <p>Status: <span class="status status-<?= $bid['status'] ?>"><?= ucfirst($bid['status']) ?></span></p>
                                    <p>Submitted: <?= date('M d, Y', strtotime($bid['submitted_at'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="bids.php" class="btn btn-secondary">View All Bids</a>
                    <?php endif; ?>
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
