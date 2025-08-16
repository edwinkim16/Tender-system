<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle bid status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Debug: log POST data
    file_put_contents('debug.log', date('Y-m-d H:i:s') . "\n" . print_r($_POST, true) . "\n", FILE_APPEND);
    if ($_POST['action'] === 'update_status') {
        $bid_id = intval($_POST['bid_id']);
        $new_status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE bids SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $bid_id])) {
            $message = 'Bid status updated successfully!';
        } else {
            $errorInfo = $stmt->errorInfo();
            file_put_contents('debug.log', date('Y-m-d H:i:s') . "\nSQL Error: " . print_r($errorInfo, true) . "\n", FILE_APPEND);
            $error = 'Failed to update bid status.';
        }
    }
}

// Fetch bids with filtering
$where_conditions = [];
$params = [];

if (isset($_GET['tender_id']) && is_numeric($_GET['tender_id'])) {
    $where_conditions[] = "b.tender_id = ?";
    $params[] = $_GET['tender_id'];
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $where_conditions[] = "b.status = ?";
    $params[] = $_GET['status'];
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("SELECT b.*, t.title as tender_title, t.budget as tender_budget, t.deadline as tender_deadline, t.category,
                       u.name as vendor_name, u.email as vendor_email
                       FROM bids b 
                       JOIN tenders t ON b.tender_id = t.id 
                       JOIN users u ON b.vendor_id = u.id 
                       $where_clause
                       ORDER BY b.submitted_at DESC");
$stmt->execute($params);
$bids = $stmt->fetchAll();

// Fetch tenders for filter dropdown
$stmt = $pdo->query("SELECT id, title FROM tenders ORDER BY title");
$tenders = $stmt->fetchAll();

// Get bid statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_bids,
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_bids,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_bids
    FROM bids");
$bid_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bids - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Manage Bids</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="create_tender.php">Create Tender</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php" class="active">View Bids</a>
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
            <?php if ($message): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>

            <!-- Bid Statistics -->
            <section class="stats-section">
                <h2>Bid Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Bids</h3>
                        <p class="stat-number"><?= $bid_stats['total_bids'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Approved</h3>
                        <p class="stat-number"><?= $bid_stats['approved_bids'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <p class="stat-number"><?= $bid_stats['rejected_bids'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Filters -->
            <section class="filters-section">
                <h3>Filter Bids</h3>
                <form method="GET" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tender_id">Filter by Tender</label>
                            <select id="tender_id" name="tender_id">
                                <option value="">All Tenders</option>
                                <?php foreach ($tenders as $tender): ?>
                                    <option value="<?= $tender['id'] ?>" <?= isset($_GET['tender_id']) && $_GET['tender_id'] == $tender['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($tender['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Filter by Status</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="approved" <?= isset($_GET['status']) && $_GET['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= isset($_GET['status']) && $_GET['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-secondary">Apply Filters</button>
                            <a href="bids.php" class="btn btn-outline">Clear Filters</a>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Bids List -->
            <section class="bids-section">
                <h2>All Bids</h2>
                <?php if (empty($bids)): ?>
                    <p class="no-data">No bids found matching the criteria.</p>
                <?php else: ?>
                    <div class="bids-grid">
                        <?php foreach ($bids as $bid): ?>
                            <div class="bid-card">
                                <div class="bid-header">
                                    <h3><?= sanitize($bid['tender_title']) ?></h3>
                                    <span class="status status-<?= $bid['status'] ?>"><?= ucfirst($bid['status']) ?></span>
                                </div>
                                
                                <div class="bid-content">
                                    <div class="bid-details">
                                        <h4>Bid Details</h4>
                                        <p><strong>Bid Amount:</strong> $<?= number_format($bid['bid_amount'], 2) ?></p>
                                        <p><strong>Tender Budget:</strong> $<?= number_format($bid['tender_budget'], 2) ?></p>
                                        <p><strong>Submitted:</strong> <?= date('M d, Y H:i', strtotime($bid['submitted_at'])) ?></p>
                                        <p><strong>Deadline:</strong> <?= date('M d, Y H:i', strtotime($bid['tender_deadline'])) ?></p>
                                    </div>
                                    
                                    <div class="vendor-details">
                                        <h4>Vendor Information</h4>
                                        <p><strong>Name:</strong> <?= sanitize($bid['vendor_name']) ?></p>
                                        <p><strong>Email:</strong> <?= sanitize($bid['vendor_email']) ?></p>
                                    </div>
                                    
                                    <?php if ($bid['proposal_file']): ?>
                                        <div class="proposal-details">
                                            <h4>Proposal File</h4>
                                            <p><a href="../uploads/<?= $bid['proposal_file'] ?>" target="_blank"><?= $bid['proposal_file'] ?></a></p>
                                        </div>
                                    <?php endif; ?>
                                    

                                </div>
                                
                                <div class="bid-actions">
                                    <button class="btn btn-small" onclick="openEvaluationModal(<?= $bid['id'] ?>, '<?= $bid['status'] ?>')">
                                        Evaluate Bid
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Evaluation Modal -->
    <div id="evaluationModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeEvaluationModal()">&times;</span>
            <h2>Evaluate Bid</h2>
            <form method="POST" class="evaluation-form">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="bid_id" id="modal_bid_id">
                
                <div class="form-group">
                    <label for="modal_status">Bid Status</label>
                    <select id="modal_status" name="status" required>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                

                
                <div class="form-actions">
                    <button type="button" id="updateBidStatusBtn" class="btn btn-primary">Update Status</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEvaluationModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2024 Tender Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../assets/script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // Contract trigger for Update Bid Status button
        document.addEventListener('DOMContentLoaded', function() {
            const updateBidStatusBtn = document.getElementById('updateBidStatusBtn');
            const evaluationForm = document.querySelector('.evaluation-form');
            
            if (updateBidStatusBtn && evaluationForm) {
                updateBidStatusBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Update Bid Status...');
                        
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
                        console.log('Contract interaction successful, proceeding with bid status update...');
                        evaluationForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update the bid status. Error: ' + error.message);
                    }
                });
            }
        });
        
        function openEvaluationModal(bidId, currentStatus) {
            document.getElementById('evaluationModal').style.display = 'block';
            document.getElementById('modal_bid_id').value = bidId;
            document.getElementById('modal_status').value = currentStatus;
        }
        
        function closeEvaluationModal() {
            document.getElementById('evaluationModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('evaluationModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
