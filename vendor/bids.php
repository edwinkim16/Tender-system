<?php
require_once '../db.php';

// Check if user is logged in and is a vendor
if (!isLoggedIn() || !hasRole('vendor')) {
    redirect('../login.php');
}

// Fetch user's bid history
$stmt = $pdo->prepare("SELECT b.*, t.title as tender_title, t.deadline, t.budget, t.category 
                       FROM bids b 
                       JOIN tenders t ON b.tender_id = t.id 
                       WHERE b.vendor_id = ? 
                       ORDER BY b.submitted_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$bids = $stmt->fetchAll();

// Get bid statistics
$total_bids = count($bids);
$accepted_bids = count(array_filter($bids, function($bid) { return $bid['status'] === 'accepted'; }));
$pending_bids = count(array_filter($bids, function($bid) { return $bid['status'] === 'submitted'; }));
$rejected_bids = count(array_filter($bids, function($bid) { return $bid['status'] === 'rejected'; }));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bids - Vendor Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>My Bids</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="submit_bid.php">Submit Bid</a>
                    <a href="bids.php" class="active">My Bids</a>
                    <a href="profile.php">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h2>My Bid History</h2>
                <p>Track all your submitted bids and their current status</p>
            </div>

            <!-- Bid Statistics -->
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
                    <p>Accepted</p>
                </div>
                <div class="stat-card">
                    <h3><?= $rejected_bids ?></h3>
                    <p>Rejected</p>
                </div>
            </div>

            <!-- Bids List -->
            <section class="bids-section">
                <h3>All Bids</h3>
                
                <?php if (empty($bids)): ?>
                    <div class="no-data">
                        <p>You haven't submitted any bids yet.</p>
                        <a href="submit_bid.php" class="btn btn-primary">Submit Your First Bid</a>
                    </div>
                <?php else: ?>
                    <div class="bids-list">
                        <?php foreach ($bids as $bid): ?>
                            <div class="bid-card">
                                <div class="bid-header">
                                    <h4><?= sanitize($bid['tender_title']) ?></h4>
                                    <span class="status status-<?= $bid['status'] ?>"><?= ucfirst($bid['status']) ?></span>
                                </div>
                                
                                <div class="bid-details">
                                    <div class="bid-info">
                                        <p><strong>Bid Amount:</strong> $<?= number_format($bid['bid_amount'], 2) ?></p>
                                        <p><strong>Tender Budget:</strong> $<?= number_format($bid['budget'], 2) ?></p>
                                        <p><strong>Category:</strong> <?= sanitize($bid['category']) ?></p>
                                        <p><strong>Deadline:</strong> <?= date('M d, Y', strtotime($bid['deadline'])) ?></p>
                                        <p><strong>Submitted:</strong> <?= date('M d, Y H:i', strtotime($bid['submitted_at'])) ?></p>
                                    </div>
                                    
                                    <?php if ($bid['proposal_file']): ?>
                                        <div class="proposal-file">
                                            <p><strong>Proposal:</strong> <a href="../uploads/<?= $bid['proposal_file'] ?>" target="_blank">View File</a></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="bid-actions">
                                    <a href="view_tender.php?id=<?= $bid['tender_id'] ?>" class="btn btn-secondary">View Tender</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
