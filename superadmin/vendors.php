<?php
require_once '../db.php';

// Check if user is logged in and is a superadmin
validateSession('superadmin');

$message = '';
$error = '';

// Handle vendor status update
if (isset($_POST['update_status'])) {
    $vendor_id = (int)$_POST['vendor_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'vendor'");
        $stmt->execute([$new_status, $vendor_id]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'Vendor status updated successfully.';
        } else {
            $error = 'Vendor not found or status could not be updated.';
        }
    } catch (PDOException $e) {
        $error = 'Error updating vendor status.';
    }
}

// Handle vendor deletion
if (isset($_POST['delete_vendor'])) {
    $vendor_id = (int)$_POST['vendor_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'vendor'");
        $stmt->execute([$vendor_id]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'Vendor account deleted successfully.';
        } else {
            $error = 'Vendor not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $error = 'Error deleting vendor account.';
    }
}

// Filter options
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = ["role = 'vendor'"];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = implode(' AND ', $where_conditions);

// Fetch vendors with filters
$stmt = $pdo->prepare("SELECT id, name, email, status, created_at FROM users WHERE $where_clause ORDER BY created_at DESC");
$stmt->execute($params);
$vendors = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'vendor'");
$total_vendors = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as pending FROM users WHERE role = 'vendor' AND status = 'pending'");
$pending_vendors = $stmt->fetch()['pending'];

$stmt = $pdo->query("SELECT COUNT(*) as approved FROM users WHERE role = 'vendor' AND status = 'approved'");
$approved_vendors = $stmt->fetch()['approved'];

$stmt = $pdo->query("SELECT COUNT(*) as rejected FROM users WHERE role = 'vendor' AND status = 'rejected'");
$rejected_vendors = $stmt->fetch()['rejected'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vendors - Super Admin Dashboard</title>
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
                    <a href="vendors.php" class="active">Manage Vendors</a>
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
            <div class="page-header">
                <h2>Manage Vendors</h2>
                <p>View and manage all vendor accounts in the system.</p>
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

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Vendors</h3>
                    <p class="stat-number"><?= $total_vendors ?></p>
                </div>
                <div class="stat-card">
                    <h3>Pending Approval</h3>
                    <p class="stat-number"><?= $pending_vendors ?></p>
                </div>
                <div class="stat-card">
                    <h3>Approved Vendors</h3>
                    <p class="stat-number"><?= $approved_vendors ?></p>
                </div>
                <div class="stat-card">
                    <h3>Rejected Vendors</h3>
                    <p class="stat-number"><?= $rejected_vendors ?></p>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select name="status" id="status">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="search">Search:</label>
                        <input type="text" name="search" id="search" value="<?= sanitize($search) ?>" placeholder="Search by name or email">
                    </div>
                    <button type="button" id="filterVendorsBtn" class="btn btn-secondary">Filter</button>
                    <a href="vendors.php" class="btn btn-outline">Clear Filters</a>
                </form>
            </div>

            <div class="table-container">
                <?php if (empty($vendors)): ?>
                    <div class="no-data">
                        <p>No vendors found matching your criteria.</p>
                        <?php if (!empty($search) || $status_filter !== 'all'): ?>
                            <a href="vendors.php" class="btn btn-primary">View All Vendors</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Registration Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendors as $vendor): ?>
                                <tr>
                                    <td><?= sanitize($vendor['name']) ?></td>
                                    <td><?= sanitize($vendor['email']) ?></td>
                                    <td>
                                        <span class="status status-<?= $vendor['status'] ?>">
                                            <?= ucfirst($vendor['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($vendor['created_at'])) ?></td>
                                    <td class="actions">
                                        <!-- Status Update Form -->
                                        <form method="POST" style="display: inline;" class="status-update-form">
                                            <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                            <select name="new_status" class="status-select" data-vendor-id="<?= $vendor['id'] ?>">
                                                <option value="pending" <?= $vendor['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="approved" <?= $vendor['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                                <option value="rejected" <?= $vendor['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        
                                        <!-- Delete Form -->
                                        <form method="POST" style="display: inline;" class="delete-vendor-form" onsubmit="return false;">
                                            <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                            <button type="button" class="btn btn-danger btn-small delete-vendor-btn" data-vendor-id="<?= $vendor['id'] ?>">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Bulk Actions -->
            <?php if (!empty($vendors)): ?>
                <div class="bulk-actions">
                    <h3>Bulk Actions</h3>
                    <form method="POST" class="bulk-actions-form" onsubmit="return false;">
                        <button type="button" id="bulkApproveBtn" class="btn btn-success">Approve All Filtered</button>
                        <button type="button" id="bulkRejectBtn" class="btn btn-warning">Reject All Filtered</button>
                    </form>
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
    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // Contract trigger for Filter Vendors button
        document.addEventListener('DOMContentLoaded', function() {
            const filterVendorsBtn = document.getElementById('filterVendorsBtn');
            const filtersForm = filterVendorsBtn.closest('form');
            
            if (filterVendorsBtn && filtersForm) {
                filterVendorsBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Filter Vendors...');
                        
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
                        console.log('Contract interaction successful, proceeding with vendor filtering...');
                        filtersForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to filter vendors. Error: ' + error.message);
                    }
                });
            }
            
            // Contract trigger for Status Update dropdown
            const statusSelects = document.querySelectorAll('.status-select');
            
            statusSelects.forEach(select => {
                select.addEventListener('change', async function() {
                    try {
                        // Check if MetaMask is connected
                        if (typeof window.ethereum === 'undefined') {
                            alert('Please install MetaMask to continue.');
                            this.value = this.getAttribute('data-original-value') || this.value;
                            return;
                        }
                        
                        // Get current account
                        const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                        if (accounts.length === 0) {
                            alert('Please connect your MetaMask wallet.');
                            this.value = this.getAttribute('data-original-value') || this.value;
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
                        this.closest('form').submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update vendor status. Error: ' + error.message);
                        // Reset to original value
                        this.value = this.getAttribute('data-original-value') || this.value;
                    }
                });
                
                // Store original value for reset on failure
                select.setAttribute('data-original-value', select.value);
            });
            
            // Contract trigger for Delete Vendor button
            const deleteVendorBtns = document.querySelectorAll('.delete-vendor-btn');
            
            deleteVendorBtns.forEach(btn => {
                btn.addEventListener('click', async function() {
                    if (!confirm('Are you sure you want to delete this vendor? This action cannot be undone.')) {
                        return;
                    }
                    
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
                        console.log('Starting contract interaction for Delete Vendor...');
                        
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
                        console.log('Contract interaction successful, proceeding with vendor deletion...');
                        this.closest('form').submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to delete vendor. Error: ' + error.message);
                    }
                });
            });
            
            // Contract trigger for Bulk Approve button
            const bulkApproveBtn = document.getElementById('bulkApproveBtn');
            const bulkActionsForm = document.querySelector('.bulk-actions-form');
            
            if (bulkApproveBtn && bulkActionsForm) {
                bulkApproveBtn.addEventListener('click', async function() {
                    if (!confirm('Are you sure you want to approve all filtered vendors?')) {
                        return;
                    }
                    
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
                        console.log('Starting contract interaction for Bulk Approve Vendors...');
                        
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
                        
                        // If contract transaction succeeds, submit the form with bulk_approve action
                        console.log('Contract interaction successful, proceeding with bulk vendor approval...');
                        const form = bulkActionsForm.cloneNode(true);
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'bulk_approve';
                        input.value = '1';
                        form.appendChild(input);
                        document.body.appendChild(form);
                        form.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to bulk approve vendors. Error: ' + error.message);
                    }
                });
            }
            
            // Contract trigger for Bulk Reject button
            const bulkRejectBtn = document.getElementById('bulkRejectBtn');
            
            if (bulkRejectBtn && bulkActionsForm) {
                bulkRejectBtn.addEventListener('click', async function() {
                    if (!confirm('Are you sure you want to reject all filtered vendors?')) {
                        return;
                    }
                    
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
                        console.log('Starting contract interaction for Bulk Reject Vendors...');
                        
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
                        
                        // If contract transaction succeeds, submit the form with bulk_reject action
                        console.log('Contract interaction successful, proceeding with bulk vendor rejection...');
                        const form = bulkActionsForm.cloneNode(true);
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'bulk_reject';
                        input.value = '1';
                        form.appendChild(input);
                        document.body.appendChild(form);
                        form.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to bulk reject vendors. Error: ' + error.message);
                    }
                });
            }
        });
    </script>
</body>
</html> 