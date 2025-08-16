<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $budget = floatval($_POST['budget'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    
    // Validation
    if (empty($title) || empty($description) || empty($category) || empty($deadline)) {
        $error = 'All fields are required.';
    } elseif ($budget <= 0) {
        $error = 'Budget must be greater than zero.';
    } elseif (strtotime($deadline) <= time()) {
        $error = 'Deadline must be in the future.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tenders (title, description, category, budget, deadline, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $category, $budget, $deadline, $_SESSION['user_id']]);
            
            $message = 'Tender created successfully!';
            
            // Clear form data
            $title = $description = $category = '';
            $budget = 0;
            $deadline = '';
        } catch (PDOException $e) {
            $error = 'Error creating tender. Please try again.';
        }
    }
}

// Predefined categories
$categories = [
    'Information Technology',
    'Construction & Engineering',
    'Healthcare & Medical',
    'Education & Training',
    'Transportation & Logistics',
    'Food & Catering',
    'Cleaning & Maintenance',
    'Security Services',
    'Marketing & Advertising',
    'Legal Services',
    'Financial Services',
    'Other'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Tender - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Admin Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="create_tender.php" class="active">Create Tender</a>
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
            <div class="page-header">
                <h2>Create New Tender</h2>
                <p>Create a new tender for vendors to bid on.</p>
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

            <div class="form-container">
                <form method="POST" class="form" id="createTenderForm">
                    <div class="form-group">
                        <label for="title">Tender Title *</label>
                        <input type="text" id="title" name="title" value="<?= sanitize($title ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="6" required><?= sanitize($description ?? '') ?></textarea>
                        <small>Provide detailed information about the tender requirements, scope of work, and any specific criteria.</small>
                    </div>

                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="budget">Budget (USD) *</label>
                        <input type="number" id="budget" name="budget" value="<?= $budget ?? '' ?>" min="0" step="0.01" required>
                        <small>Enter the maximum budget for this tender.</small>
                    </div>

                    <div class="form-group">
                        <label for="deadline">Submission Deadline *</label>
                        <input type="datetime-local" id="deadline" name="deadline" value="<?= $deadline ?? '' ?>" required>
                        <small>Set the deadline for vendors to submit their bids.</small>
                    </div>

                    <div class="form-actions">
                        <button type="button" id="createTenderBtn" class="btn btn-primary">Create Tender</button>
                        <a href="manage_tenders.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>

            <div class="info-box">
                <h3>Tender Creation Guidelines</h3>
                <ul>
                    <li>Provide clear and detailed descriptions to help vendors understand requirements</li>
                    <li>Set realistic budgets that reflect the scope of work</li>
                    <li>Choose appropriate categories for better vendor matching</li>
                    <li>Set reasonable deadlines to allow vendors sufficient time to prepare bids</li>
                    <li>Ensure all information is accurate and complete before publishing</li>
                </ul>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // Contract trigger for Create Tender button
        document.addEventListener('DOMContentLoaded', function() {
            const createTenderBtn = document.getElementById('createTenderBtn');
            const createTenderForm = document.getElementById('createTenderForm');
            
            if (createTenderBtn && createTenderBtn) {
                createTenderBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Create Tender...');
                        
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
                        console.log('Contract interaction successful, proceeding with tender creation...');
                        createTenderForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to create a tender. Error: ' + error.message);
                    }
                });
            }
        });
    </script>
</body>
</html> 