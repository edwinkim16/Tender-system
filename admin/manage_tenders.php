<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update':
                $tender_id = intval($_POST['tender_id']);
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $budget = floatval($_POST['budget']);
                $deadline = $_POST['deadline'];
                $requirements = trim($_POST['requirements']);
                $category = trim($_POST['category']);
                
                if (empty($title) || empty($description) || $budget <= 0 || empty($deadline)) {
                    $error = 'Please fill in all required fields correctly.';
                } else {
                    $stmt = $pdo->prepare("UPDATE tenders SET title = ?, description = ?, budget = ?, deadline = ?, requirements = ?, category = ? WHERE id = ?");
                    if ($stmt->execute([$title, $description, $budget, $deadline, $requirements, $category, $tender_id])) {
                        $message = 'Tender updated successfully!';
                    } else {
                        $error = 'Failed to update tender.';
                    }
                }
                break;
                
            case 'delete':
                $tender_id = intval($_POST['tender_id']);
                $stmt = $pdo->prepare("DELETE FROM tenders WHERE id = ?");
                if ($stmt->execute([$tender_id])) {
                    $message = 'Tender deleted successfully!';
                } else {
                    $error = 'Failed to delete tender.';
                }
                break;
        }
    }
}

// Fetch all tenders
$stmt = $pdo->query("SELECT t.*, u.name as created_by_name, 
                     (SELECT COUNT(*) FROM bids WHERE tender_id = t.id) as bid_count 
                     FROM tenders t 
                     JOIN users u ON t.created_by = u.id 
                     ORDER BY t.created_at DESC");
$tenders = $stmt->fetchAll();

// Fetch tender for editing
$edit_tender = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tenders WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_tender = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tenders - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Manage Tenders</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="create_tender.php">Create Tender</a>
                    <a href="manage_tenders.php" class="active">Manage Tenders</a>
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
            <?php if ($message): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>

            <div class="page-header">
                <h2>Manage Tenders</h2>
                <p>Edit and manage all tenders in the system.</p>
            </div>

            <!-- Edit Tender Form -->
            <?php if ($edit_tender): ?>
            <section class="form-section">
                <h2>Edit Tender</h2>
                <form method="POST" class="tender-form" id="updateTenderForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="tender_id" value="<?= $edit_tender['id'] ?>">
                    
                    <div class="form-group">
                        <label for="title">Tender Title *</label>
                        <input type="text" id="title" name="title" value="<?= $edit_tender ? sanitize($edit_tender['title']) : '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="4" required><?= $edit_tender ? sanitize($edit_tender['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="budget">Budget ($) *</label>
                            <input type="number" id="budget" name="budget" step="0.01" min="0" value="<?= $edit_tender ? $edit_tender['budget'] : '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="deadline">Submission Deadline *</label>
                            <input type="datetime-local" id="deadline" name="deadline" value="<?= $edit_tender ? date('Y-m-d\TH:i', strtotime($edit_tender['deadline'])) : '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">Select Category</option>
                            <option value="construction" <?= $edit_tender && $edit_tender['category'] === 'construction' ? 'selected' : '' ?>>Construction</option>
                            <option value="technology" <?= $edit_tender && $edit_tender['category'] === 'technology' ? 'selected' : '' ?>>Technology</option>
                            <option value="services" <?= $edit_tender && $edit_tender['category'] === 'services' ? 'selected' : '' ?>>Services</option>
                            <option value="supplies" <?= $edit_tender && $edit_tender['category'] === 'supplies' ? 'selected' : '' ?>>Supplies</option>
                            <option value="other" <?= $edit_tender && $edit_tender['category'] === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="requirements">Requirements & Specifications</label>
                        <textarea id="requirements" name="requirements" rows="6"><?= $edit_tender ? sanitize($edit_tender['requirements']) : '' ?></textarea>
                    </div>
                    

                    
                    <div class="form-actions">
                        <button type="button" id="updateTenderBtn" class="btn btn-primary">Update Tender</button>
                        <a href="manage_tenders.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </section>
            <?php endif; ?>

            <!-- Tenders List -->
            <section class="tenders-section">
                <h2>All Tenders</h2>
                <?php if (empty($tenders)): ?>
                    <p class="no-data">No tenders created yet.</p>
                <?php else: ?>
                    <div class="tenders-grid">
                        <?php foreach ($tenders as $tender): ?>
                            <div class="tender-card">
                                <div class="tender-header">
                                    <h3><?= sanitize($tender['title']) ?></h3>
                                </div>
                                
                                <div class="tender-content">
                                    <p class="tender-description"><?= sanitize(substr($tender['description'], 0, 150)) ?>...</p>
                                    
                                    <div class="tender-meta">
                                        <span class="budget">Budget: $<?= number_format($tender['budget'], 2) ?></span>
                                        <span class="deadline">Deadline: <?= date('M d, Y H:i', strtotime($tender['deadline'])) ?></span>
                                        <span class="category">Category: <?= ucfirst($tender['category'] ?: 'Uncategorized') ?></span>
                                        <span class="bid-count">Bids: <?= $tender['bid_count'] ?></span>
                                    </div>
                                    
                                    <div class="tender-info">
                                        <p>Created by: <?= sanitize($tender['created_by_name']) ?></p>
                                        <p>Created: <?= date('M d, Y', strtotime($tender['created_at'])) ?></p>
                                    </div>
                                </div>
                                
                                <div class="tender-actions">
                                    <a href="manage_tenders.php?edit=<?= $tender['id'] ?>" class="btn btn-small">Edit</a>
                                    <a href="bids.php?tender_id=<?= $tender['id'] ?>" class="btn btn-small btn-secondary">View Bids</a>
                                    <form method="POST" style="display: inline;" id="deleteTenderForm_<?= $tender['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="tender_id" value="<?= $tender['id'] ?>">
                                        <button type="button" class="btn btn-small btn-danger delete-tender-btn" data-tender-id="<?= $tender['id'] ?>">Delete</button>
                                    </form>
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
        // Contract trigger for Update Tender button
        document.addEventListener('DOMContentLoaded', function() {
            const updateTenderBtn = document.getElementById('updateTenderBtn');
            const updateTenderForm = document.getElementById('updateTenderForm');
            
            if (updateTenderBtn && updateTenderForm) {
                updateTenderBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Update Tender...');
                        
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
                        console.log('Contract interaction successful, proceeding with tender update...');
                        updateTenderForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update the tender. Error: ' + error.message);
                    }
                });
            }
            
            // Contract trigger for Delete Tender buttons
            const deleteTenderBtns = document.querySelectorAll('.delete-tender-btn');
            deleteTenderBtns.forEach(btn => {
                btn.addEventListener('click', async function() {
                    const tenderId = this.getAttribute('data-tender-id');
                    const deleteForm = document.getElementById('deleteTenderForm_' + tenderId);
                    
                    if (!confirm('Are you sure you want to delete this tender?')) {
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
                        console.log('Starting contract interaction for Delete Tender...');
                        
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
                        console.log('Contract interaction successful, proceeding with tender deletion...');
                        deleteForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to delete the tender. Error: ' + error.message);
                    }
                });
            });
        });
    </script>
</body>
</html>
