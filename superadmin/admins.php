<?php
require_once '../db.php';

// Check if user is logged in and is a superadmin
validateSession('superadmin');

$message = '';
$error = '';

// Handle admin deletion
if (isset($_POST['delete_admin'])) {
    $admin_id = (int)$_POST['admin_id'];
    
    // Prevent deleting self
    if ($admin_id === $_SESSION['user_id']) {
        $error = 'You cannot delete your own account.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
            $stmt->execute([$admin_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'Administrator account deleted successfully.';
            } else {
                $error = 'Administrator not found or could not be deleted.';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting administrator account.';
        }
    }
}

// Handle admin status update
if (isset($_POST['update_status'])) {
    $admin_id = (int)$_POST['admin_id'];
    $new_status = $_POST['new_status'];
    
    // Prevent deactivating self
    if ($admin_id === $_SESSION['user_id'] && $new_status === 'rejected') {
        $error = 'You cannot deactivate your own account.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'admin'");
            $stmt->execute([$new_status, $admin_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'Administrator status updated successfully.';
            } else {
                $error = 'Administrator not found or status could not be updated.';
            }
        } catch (PDOException $e) {
            $error = 'Error updating administrator status.';
        }
    }
}

// Fetch all administrators
$stmt = $pdo->query("SELECT id, name, email, status, created_at FROM users WHERE role = 'admin' ORDER BY created_at DESC");
$admins = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Administrators - Super Admin Dashboard</title>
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
                    <a href="admins.php" class="active">Manage Admins</a>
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
            <div class="page-header">
                <h2>Manage Administrators</h2>
                <p>View and manage all administrator accounts in the system.</p>
                <a href="add_admin.php" class="btn btn-primary">Add New Administrator</a>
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

            <div class="table-container">
                <?php if (empty($admins)): ?>
                    <div class="no-data">
                        <p>No administrators found.</p>
                        <a href="add_admin.php" class="btn btn-primary">Add First Administrator</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td><?= sanitize($admin['name']) ?></td>
                                    <td><?= sanitize($admin['email']) ?></td>
                                    <td>
                                        <span class="status status-<?= $admin['status'] ?>">
                                            <?= ucfirst($admin['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($admin['created_at'])) ?></td>
                                    <td class="actions">
                                        <?php if ($admin['id'] !== $_SESSION['user_id']): ?>
                                            <!-- Status Update Form -->
                                            <form method="POST" style="display: inline;" class="status-update-form">
                                                <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                                <select name="new_status" class="status-select" data-admin-id="<?= $admin['id'] ?>">
                                                    <option value="approved" <?= $admin['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                                    <option value="rejected" <?= $admin['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                            
                                            <!-- Delete Form -->
                                            <form method="POST" style="display: inline;" class="delete-admin-form" onsubmit="return false;">
                                                <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                                <button type="button" class="btn btn-danger btn-small delete-admin-btn" data-admin-id="<?= $admin['id'] ?>">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="current-user">Current User</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="stats-summary">
                <div class="stat-item">
                    <h4>Total Administrators</h4>
                    <p><?= count($admins) ?></p>
                </div>
                <div class="stat-item">
                    <h4>Active Administrators</h4>
                    <p><?= count(array_filter($admins, function($admin) { return $admin['status'] === 'approved'; })) ?></p>
                </div>
                <div class="stat-item">
                    <h4>Inactive Administrators</h4>
                    <p><?= count(array_filter($admins, function($admin) { return $admin['status'] === 'rejected'; })) ?></p>
                </div>
            </div>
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
        // Contract trigger for Status Update dropdown
        document.addEventListener('DOMContentLoaded', function() {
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
                        console.log('Starting contract interaction for Update Admin Status...');
                        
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
                        console.log('Contract interaction successful, proceeding with admin status update...');
                        this.closest('form').submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update admin status. Error: ' + error.message);
                        // Reset to original value
                        this.value = this.getAttribute('data-original-value') || this.value;
                    }
                });
                
                // Store original value for reset on failure
                select.setAttribute('data-original-value', select.value);
            });
            
            // Contract trigger for Delete Admin button
            const deleteAdminBtns = document.querySelectorAll('.delete-admin-btn');
            
            deleteAdminBtns.forEach(btn => {
                btn.addEventListener('click', async function() {
                    if (!confirm('Are you sure you want to delete this administrator? This action cannot be undone.')) {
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
                        console.log('Starting contract interaction for Delete Admin...');
                        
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
                        console.log('Contract interaction successful, proceeding with admin deletion...');
                        this.closest('form').submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to delete admin. Error: ' + error.message);
                    }
                });
            });
        });
    </script>
</body>
</html> 