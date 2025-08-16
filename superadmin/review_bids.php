<?php
require_once '../db.php';

// Check if user is logged in and is a superadmin
validateSession('superadmin');

$message = '';
$error = '';

// Note: Bid status management is handled by administrators
// Super admin can only view and monitor bids

// Get filters
$tender_filter = $_GET['tender_id'] ?? '';
$status_filter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if (!empty($tender_filter)) {
    $where_conditions[] = "b.tender_id = ?";
    $params[] = $tender_filter;
}

if ($status_filter !== 'all') {
    $where_conditions[] = "b.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(t.title LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Fetch bids with tender and vendor information
$stmt = $pdo->prepare("SELECT b.*, t.title as tender_title, t.budget as tender_budget, t.deadline as tender_deadline, t.category,
                       u.name as vendor_name, u.email as vendor_email
                       FROM bids b
                       JOIN tenders t ON b.tender_id = t.id
                       JOIN users u ON b.vendor_id = u.id
                       $where_clause
                       ORDER BY b.submitted_at DESC");
$stmt->execute($params);
$bids = $stmt->fetchAll();

// Fetch all tenders for filter dropdown
$stmt = $pdo->query("SELECT id, title FROM tenders ORDER BY title");
$tenders = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_bids,
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_bids,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_bids
 FROM bids");
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Bids - Super Admin Dashboard</title>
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
                    <a href="review_bids.php" class="active">Review Bids</a>
                    <a href="profile.php">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <?php if ($message): ?>
                <div class="alert alert-success"><?= sanitize($message) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= sanitize($error) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <h2>Review Bids</h2>
                <p>Monitor and review all vendor bids submitted for tenders. Status management is handled by administrators.</p>
            </div>

            <!-- Statistics -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Bids</h3>
                        <p class="stat-number"><?= $stats['total_bids'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Approved</h3>
                        <p class="stat-number"><?= $stats['approved_bids'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <p class="stat-number"><?= $stats['rejected_bids'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Filters -->
            <section class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="tender_id">Filter by Tender:</label>
                            <select id="tender_id" name="tender_id">
                                <option value="">All Tenders</option>
                                <?php foreach ($tenders as $tender): ?>
                                    <option value="<?= $tender['id'] ?>" <?= $tender_filter == $tender['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($tender['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="status">Filter by Status:</label>
                            <select id="status" name="status">
                                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                                <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="search">Search:</label>
                            <input type="text" id="search" name="search" value="<?= sanitize($search) ?>" placeholder="Search by tender title, vendor name, or email">
                        </div>
                        
                        <div class="filter-actions">
                            <button type="button" id="filterBidsBtn" class="btn btn-primary">Filter</button>
                            <a href="review_bids.php" class="btn btn-secondary">Clear</a>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Bids List -->
            <section class="bids-section">
                <h2>All Bids</h2>
                <?php if (empty($bids)): ?>
                    <p class="no-data">No bids found matching your criteria.</p>
                <?php else: ?>
                    <div class="bids-grid">
                        <?php foreach ($bids as $bid): ?>
                            <div class="bid-card">
                                <div class="bid-header">
                                    <h3><?= sanitize($bid['tender_title']) ?></h3>
                                    <span class="bid-status status-<?= $bid['status'] ?>"><?= ucfirst($bid['status']) ?></span>
                                </div>
                                
                                <div class="bid-content">
                                    <div class="bid-meta">
                                        <p><strong>Vendor:</strong> <?= sanitize($bid['vendor_name']) ?></p>
                                        <p><strong>Email:</strong> <?= sanitize($bid['vendor_email']) ?></p>
                                        <p><strong>Bid Amount:</strong> $<?= number_format($bid['bid_amount'], 2) ?></p>
                                        <p><strong>Tender Budget:</strong> $<?= number_format($bid['tender_budget'], 2) ?></p>
                                        <p><strong>Category:</strong> <?= ucfirst($bid['category'] ?: 'Uncategorized') ?></p>
                                        <p><strong>Deadline:</strong> <?= date('M d, Y H:i', strtotime($bid['tender_deadline'])) ?></p>
                                        <p><strong>Submitted:</strong> <?= date('M d, Y H:i', strtotime($bid['submitted_at'])) ?></p>
                                    </div>
                                    
                                    <?php if (!empty($bid['proposal_file'])): ?>
                                        <div class="bid-file">
                                            <p><strong>Proposal File:</strong> 
                                                <a href="../uploads/<?= $bid['proposal_file'] ?>" target="_blank" class="file-link">
                                                    View Proposal
                                                </a>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="bid-actions">
                                    <span class="bid-status-note">Status management handled by administrators</span>
                                    <a href="../admin/bids.php?tender_id=<?= $bid['tender_id'] ?>" class="btn btn-small btn-secondary">View in Admin Panel</a>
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
    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // Contract trigger for Filter Bids button
        document.addEventListener('DOMContentLoaded', function() {
            const filterBidsBtn = document.getElementById('filterBidsBtn');
            const filtersForm = filterBidsBtn.closest('form');
            
            if (filterBidsBtn && filtersForm) {
                filterBidsBtn.addEventListener('click', async function() {
                    try {
                        // Check if MetaMask is connected
                        if (typeof window.ethereum === 'undefined') {
                            alert('Please install MetaMask to continue.');
                            return;
                        }
                        
                        // Get current account
                        const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                        if (accounts.length === 0) {
                            alert('Please connect your MetaMask wallet.');
                            return;
                        }
                        
                        const currentAccount = accounts[0];
                        console.log('Starting contract interaction for Filter Bids...');
                        
                        // Load contract
                        const abi = (await fetch('../artifacts/contracts/TenderSystem.sol/TenderSystem.json').then(r => r.json())).abi;
                        const { contractAddress } = await fetch('../deployment-info.json').then(r => r.json());
                        console.log('Contract address:', contractAddress);
                        
                        const web3 = new Web3(window.ethereum);
                        const contract = new web3.eth.Contract(abi, contractAddress);
                        
                        // Call verifyLogin method to trigger MetaMask popup
                        const gasEstimate = await contract.methods.verifyLogin().estimateGas({ from: currentAccount });
                        console.log('Gas estimate:', gasEstimate.toString());
                        
                        // This will show MetaMask popup for user approval
                        const result = await contract.methods.verifyLogin().send({ 
                            from: currentAccount,
                            gas: Math.floor(gasEstimate * 1.2)
                        });
                        
                        console.log('Contract transaction successful! Transaction hash:', result.transactionHash);
                        
                        // If contract transaction succeeds, submit the form
                        console.log('Contract interaction successful, proceeding with bid filtering...');
                        filtersForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to filter bids. Error: ' + error.message);
                    }
                });
            }
        });
    </script>
</body>
</html> 