<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle vendor status changes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_status') {
        $vendor_id = intval($_POST['vendor_id']);
        $new_status = $_POST['status'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        $stmt = $pdo->prepare("UPDATE users SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ? AND role = 'vendor'");
        if ($stmt->execute([$new_status, $admin_notes, $vendor_id])) {
            $message = 'Vendor status updated successfully!';
        } else {
            $error = 'Failed to update vendor status.';
        }
    }
}

// Fetch vendors with filtering
$where_conditions = [];
$params = [];

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $where_conditions[] = "u.status = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = '%' . $_GET['search'] . '%';
    $where_conditions[] = "(u.name LIKE ? OR u.email LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_conditions[] = "u.role = 'vendor'";
$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("SELECT u.*, 
                       (SELECT COUNT(*) FROM bids WHERE vendor_id = u.id) as total_bids,
                       (SELECT COUNT(*) FROM bids WHERE vendor_id = u.id AND status = 'accepted') as accepted_bids
                       FROM users u 
                       $where_clause
                       ORDER BY u.created_at DESC");
$stmt->execute($params);
$vendors = $stmt->fetchAll();

// Get vendor statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_vendors,
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as active_vendors,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_vendors,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_vendors
    FROM users WHERE role = 'vendor'");
$vendor_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vendors - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Manage Vendors</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="create_tender.php">Create Tender</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php">View Bids</a>
                    <a href="approve_vendors.php">Approve Vendors</a>
                    <a href="vendors.php" class="active">Vendors</a>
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

            <!-- Vendor Statistics -->
            <section class="stats-section">
                <h2>Vendor Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Vendors</h3>
                        <p class="stat-number"><?= $vendor_stats['total_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Active Vendors</h3>
                        <p class="stat-number"><?= $vendor_stats['active_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Pending</h3>
                        <p class="stat-number"><?= $vendor_stats['pending_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <p class="stat-number"><?= $vendor_stats['rejected_vendors'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Search and Filters -->
            <section class="filters-section">
                <h3>Search & Filter Vendors</h3>
                <form method="GET" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="search">Search Vendors</label>
                            <input type="text" id="search" name="search" value="<?= $_GET['search'] ?? '' ?>" placeholder="Search by name, company, or email...">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Filter by Status</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="approved" <?= isset($_GET['status']) && $_GET['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="suspended" <?= isset($_GET['status']) && $_GET['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                <option value="rejected" <?= isset($_GET['status']) && $_GET['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="button" id="searchVendorsBtn" class="btn btn-secondary">Search</button>
                            <a href="vendors.php" class="btn btn-outline">Clear Filters</a>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Vendors List -->
            <section class="vendors-section">
                <h2>All Vendors</h2>
                <?php if (empty($vendors)): ?>
                    <p class="no-data">No vendors found matching the criteria.</p>
                <?php else: ?>
                    <div class="vendors-grid">
                        <?php foreach ($vendors as $vendor): ?>
                            <div class="vendor-card <?= $vendor['status'] ?>">
                                <div class="vendor-header">
                                    <h3><?= sanitize($vendor['name']) ?></h3>
                                    <span class="status status-<?= $vendor['status'] ?>"><?= ucfirst($vendor['status']) ?></span>
                                </div>
                                
                                <div class="vendor-content">
                                    <div class="vendor-details">
                                        <p><strong>Email:</strong> <?= sanitize($vendor['email']) ?></p>
                                        <p><strong>Registered:</strong> <?= date('M d, Y', strtotime($vendor['created_at'])) ?></p>
                                    </div>
                                    
                                    <div class="vendor-stats">
                                        <h4>Bid Statistics</h4>
                                        <p><strong>Total Bids:</strong> <?= $vendor['total_bids'] ?></p>
                                        <p><strong>Accepted Bids:</strong> <?= $vendor['accepted_bids'] ?></p>
                                    </div>
                                </div>
                                
                                <div class="vendor-actions">
                                    <button class="btn btn-small" onclick="openStatusModal(<?= $vendor['id'] ?>, '<?= $vendor['status'] ?>')">
                                        Change Status
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Status Change Modal -->
    <div id="statusModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h2>Change Vendor Status</h2>
            <form method="POST" class="status-form">
                <input type="hidden" name="action" value="change_status">
                <input type="hidden" name="vendor_id" id="modal_vendor_id">
                
                <div class="form-group">
                    <label for="modal_status">New Status</label>
                    <select id="modal_status" name="status" required>
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="updateVendorStatusBtn" class="btn btn-primary">Update Status</button>
                    <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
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
        // Contract trigger for Search Vendors button
        document.addEventListener('DOMContentLoaded', function() {
            const searchVendorsBtn = document.getElementById('searchVendorsBtn');
            const searchForm = searchVendorsBtn.closest('form');
            
            if (searchVendorsBtn && searchForm) {
                searchVendorsBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Search Vendors...');
                        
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
                        console.log('Contract interaction successful, proceeding with vendor search...');
                        searchForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to search vendors. Error: ' + error.message);
                    }
                });
            }
            
            // Contract trigger for Update Vendor Status button
            const updateVendorStatusBtn = document.getElementById('updateVendorStatusBtn');
            const statusForm = document.querySelector('.status-form');
            
            if (updateVendorStatusBtn && statusForm) {
                updateVendorStatusBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Update Vendor Status...');
                        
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
                        console.log('Contract interaction successful, proceeding with vendor status update...');
                        statusForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update vendor status. Error: ' + error.message);
                    }
                });
            }
        });
        
        function openStatusModal(vendorId, currentStatus) {
            document.getElementById('statusModal').style.display = 'block';
            document.getElementById('modal_vendor_id').value = vendorId;
            document.getElementById('modal_status').value = currentStatus;
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
