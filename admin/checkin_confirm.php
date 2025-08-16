<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle check-in confirmations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'confirm_checkin') {
        $checkin_id = intval($_POST['checkin_id']);
        $confirmation_status = $_POST['confirmation_status'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        $stmt = $pdo->prepare("UPDATE checkins SET 
                               confirmation_status = ?, 
                               confirmed_by = ?, 
                               confirmed_at = NOW(), 
                               admin_notes = ? 
                               WHERE id = ?");
        if ($stmt->execute([$confirmation_status, $_SESSION['user_id'], $admin_notes, $checkin_id])) {
            $message = 'Check-in confirmation updated successfully!';
        } else {
            $error = 'Failed to update check-in confirmation.';
        }
    }
}

// Fetch check-ins with filters
$where_conditions = [];
$params = [];

if (!empty($_GET['tender_id'])) {
    $where_conditions[] = "c.tender_id = ?";
    $params[] = $_GET['tender_id'];
}

if (!empty($_GET['status'])) {
    $where_conditions[] = "c.status = ?";
    $params[] = $_GET['status'];
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("SELECT c.*, t.title as tender_title, t.budget, t.deadline,
                       u.name as vendor_name, u.email as vendor_email
                       FROM vendor_checkin c 
                       JOIN tenders t ON c.tender_id = t.id 
                       JOIN users u ON c.vendor_id = u.id 
                       $where_clause
                       ORDER BY c.date_checked_in DESC");
$stmt->execute($params);
$checkins = $stmt->fetchAll();

// Fetch tenders for filter dropdown
$stmt = $pdo->query("SELECT id, title FROM tenders ORDER BY title");
$tenders = $stmt->fetchAll();

// Get check-in statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_checkins,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_checkins,
    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_checkins,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_checkins
    FROM vendor_checkin");
$checkin_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in Confirmations - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Check-in Confirmations</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php">View Bids</a>
                    <a href="approve_vendors.php">Approve Vendors</a>
                    <a href="vendors.php">Vendors</a>
                    <a href="alerts.php">Send Alerts</a>
                    <a href="checkin_confirm.php" class="active">Check-ins</a>
                    <a href="profile.php">Profile</a>
                    <a href="../index.php">Home</a>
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

            <!-- Check-in Statistics -->
            <section class="stats-section">
                <h2>Check-in Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Check-ins</h3>
                        <p class="stat-number"><?= $checkin_stats['total_checkins'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Pending Confirmation</h3>
                        <p class="stat-number"><?= $checkin_stats['pending_checkins'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Confirmed</h3>
                        <p class="stat-number"><?= $checkin_stats['confirmed_checkins'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <p class="stat-number"><?= $checkin_stats['rejected_checkins'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Filters -->
            <section class="filters-section">
                <h3>Filter Check-ins</h3>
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
                            <label for="confirmation_status">Filter by Status</label>
                            <select id="confirmation_status" name="confirmation_status">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= isset($_GET['confirmation_status']) && $_GET['confirmation_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= isset($_GET['confirmation_status']) && $_GET['confirmation_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="rejected" <?= isset($_GET['confirmation_status']) && $_GET['confirmation_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="button" id="applyFiltersBtn" class="btn btn-secondary">Apply Filters</button>
                            <a href="checkin_confirm.php" class="btn btn-outline">Clear Filters</a>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Check-ins List -->
            <section class="checkins-section">
                <h2>All Check-ins</h2>
                <?php if (empty($checkins)): ?>
                    <p class="no-data">No check-ins found matching the criteria.</p>
                <?php else: ?>
                    <div class="checkins-grid">
                        <?php foreach ($checkins as $checkin): ?>
                            <div class="checkin-card">
                                <div class="checkin-header">
                                    <h3><?= sanitize($checkin['tender_title']) ?></h3>
                                    <span class="status status-<?= $checkin['status'] ?>">
                                        <?= ucfirst($checkin['status']) ?>
                                    </span>
                                </div>
                                
                                <div class="checkin-content">
                                    <div class="vendor-details">
                                        <h4>Vendor Information</h4>
                                        <p><strong>Name:</strong> <?= sanitize($checkin['vendor_name']) ?></p>
                                        <p><strong>Email:</strong> <?= sanitize($checkin['vendor_email']) ?></p>
                                    </div>
                                    
                                    <div class="checkin-details">
                                        <h4>Check-in Details</h4>
                                        <p><strong>Check-in Time:</strong> <?= date('M d, Y H:i', strtotime($checkin['date_checked_in'])) ?></p>
                                        <p><strong>Tender Deadline:</strong> <?= date('M d, Y H:i', strtotime($checkin['deadline'])) ?></p>
                                    </div>
                                </div>
                                
                                <div class="checkin-actions">
                                    <?php if ($checkin['status'] === 'pending'): ?>
                                        <button class="btn btn-success" onclick="openConfirmationModal(<?= $checkin['id'] ?>, 'confirmed')">
                                            Confirm Check-in
                                        </button>
                                        <button class="btn btn-danger" onclick="openConfirmationModal(<?= $checkin['id'] ?>, 'rejected')">
                                            Reject Check-in
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-small" onclick="openConfirmationModal(<?= $checkin['id'] ?>, '<?= $checkin['status'] ?>')">
                                            Update Confirmation
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeConfirmationModal()">&times;</span>
            <h2 id="modal-title">Confirm Check-in</h2>
            <form method="POST" class="confirmation-form">
                <input type="hidden" name="action" value="confirm_checkin">
                <input type="hidden" name="checkin_id" id="modal_checkin_id">
                
                <div class="form-group">
                    <label for="modal_confirmation_status">Confirmation Status</label>
                    <select id="modal_confirmation_status" name="confirmation_status" required>
                        <option value="confirmed">Confirmed</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="updateConfirmationBtn" class="btn btn-primary">Update Confirmation</button>
                    <button type="button" class="btn btn-secondary" onclick="closeConfirmationModal()">Cancel</button>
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
        // Contract trigger for Apply Filters button
        document.addEventListener('DOMContentLoaded', function() {
            const applyFiltersBtn = document.getElementById('applyFiltersBtn');
            const filtersForm = applyFiltersBtn.closest('form');
            
            if (applyFiltersBtn && filtersForm) {
                applyFiltersBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Apply Filters...');
                        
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
                        console.log('Contract interaction successful, proceeding with filters application...');
                        filtersForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to apply filters. Error: ' + error.message);
                    }
                });
            }
            
            // Contract trigger for Update Confirmation button
            const updateConfirmationBtn = document.getElementById('updateConfirmationBtn');
            const confirmationForm = document.querySelector('.confirmation-form');
            
            if (updateConfirmationBtn && confirmationForm) {
                updateConfirmationBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Update Confirmation...');
                        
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
                        console.log('Contract interaction successful, proceeding with confirmation update...');
                        confirmationForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to update confirmation. Error: ' + error.message);
                    }
                });
            }
        });
        
        function openConfirmationModal(checkinId, status) {
            document.getElementById('confirmationModal').style.display = 'block';
            document.getElementById('modal_checkin_id').value = checkinId;
            document.getElementById('modal_confirmation_status').value = status;
            
            const modalTitle = document.getElementById('modal-title');
            if (status === 'confirmed') {
                modalTitle.textContent = 'Confirm Check-in';
            } else if (status === 'rejected') {
                modalTitle.textContent = 'Reject Check-in';
            } else {
                modalTitle.textContent = 'Update Confirmation';
            }
        }
        
        function closeConfirmationModal() {
            document.getElementById('confirmationModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('confirmationModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
