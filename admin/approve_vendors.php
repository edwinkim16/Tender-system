<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle vendor approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'approve') {
        $vendor_id = $_POST['vendor_id'];
        $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND role = 'vendor'");
        if ($stmt->execute([$vendor_id])) {
            $message = "Vendor approved successfully!";
            echo "<script>window._vendorApproved = true; window._approvedVendorEth = localStorage.getItem('metamaskAccount') || '';</script>";
        } else {
            $error = 'Failed to approve vendor.';
        }
    } elseif ($_POST['action'] === 'reject') {
        $vendor_id = $_POST['vendor_id'];
        $stmt = $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = ? AND role = 'vendor'");
        if ($stmt->execute([$vendor_id])) {
            $message = "Vendor rejected successfully!";
        } else {
            $error = 'Failed to reject vendor.';
        }
    }
}

// Fetch pending vendors
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'vendor' AND status = 'pending' ORDER BY created_at DESC");
$pending_vendors = $stmt->fetchAll();

// Fetch recently approved/rejected vendors
$stmt = $pdo->query("SELECT u.* 
                     FROM users u 
                     WHERE u.role = 'vendor' AND u.status IN ('approved', 'rejected') 
                     ORDER BY u.created_at DESC 
                     LIMIT 10");
$recent_decisions = $stmt->fetchAll();

// Get vendor statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_vendors,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_vendors,
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_vendors,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_vendors
    FROM users WHERE role = 'vendor'");
$vendor_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Vendors - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Approve Vendors</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="create_tender.php">Create Tender</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php">View Bids</a>
                    <a href="approve_vendors.php" class="active">Approve Vendors</a>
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

            <!-- Vendor Statistics -->
            <section class="stats-section">
                <h2>Vendor Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Vendors</h3>
                        <p class="stat-number"><?= $vendor_stats['total_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Pending Approval</h3>
                        <p class="stat-number"><?= $vendor_stats['pending_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Approved</h3>
                        <p class="stat-number"><?= $vendor_stats['approved_vendors'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <p class="stat-number"><?= $vendor_stats['rejected_vendors'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Pending Vendors -->
            <section class="pending-vendors-section">
                <h2>Pending Vendor Applications</h2>
                <?php if (empty($pending_vendors)): ?>
                    <p class="no-data">No pending vendor applications.</p>
                <?php else: ?>
                    <div class="vendors-grid">
                        <?php foreach ($pending_vendors as $vendor): ?>
                            <div class="vendor-card pending">
                                <div class="vendor-header">
                                    <h3><?= sanitize($vendor['name']) ?></h3>
                                    <span class="status status-pending">Pending</span>
                                </div>
                                
                                <div class="vendor-content">
                                    <div class="vendor-details">
                                        <p><strong>Email:</strong> <?= sanitize($vendor['email']) ?></p>
                                        <p><strong>Applied:</strong> <?= date('M d, Y H:i', strtotime($vendor['created_at'])) ?></p>
                                    </div>
                                </div>
                                
                                <div class="vendor-actions">
                                    <button class="btn btn-success" onclick="openApprovalModal(<?= $vendor['id'] ?>, 'approve')">
                                        Approve
                                    </button>
                                    <button class="btn btn-danger" onclick="openApprovalModal(<?= $vendor['id'] ?>, 'reject')">
                                        Reject
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Recent Decisions -->
            <section class="recent-decisions-section">
                <h2>Recent Approval Decisions</h2>
                <?php if (empty($recent_decisions)): ?>
                    <p class="no-data">No recent decisions.</p>
                <?php else: ?>
                    <div class="decisions-list">
                        <?php foreach ($recent_decisions as $vendor): ?>
                            <div class="decision-item">
                                <div class="decision-header">
                                    <h4><?= sanitize($vendor['name']) ?></h4>
                                    <span class="status status-<?= $vendor['status'] ?>"><?= ucfirst($vendor['status']) ?></span>
                                </div>
                                
                                <div class="decision-content">
                                    <p><strong>Decision:</strong> <?= ucfirst($vendor['status']) ?></p>
                                    <p><strong>Date:</strong> <?= date('M d, Y H:i', strtotime($vendor['created_at'])) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Approval Modal -->
    <div id="approvalModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeApprovalModal()">&times;</span>
            <h2 id="modal-title">Approve Vendor</h2>
            <form method="POST" class="approval-form">
                <input type="hidden" name="action" id="modal_action">
                <input type="hidden" name="vendor_id" id="modal_vendor_id">
                
                <div class="form-actions">
                    <button type="submit" class="btn" id="modal_submit_btn">Submit</button>
                    <button type="button" class="btn btn-secondary" onclick="closeApprovalModal()">Cancel</button>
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
        // If approving a vendor, try to call approveUser on-chain.
        (async function() {
            if (!window._vendorApproved) return;
            try {
                if (!window.ethereum) return;
                const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                const adminAccount = accounts[0];
                const abi = (await fetch('../artifacts/contracts/TenderSystem.sol/TenderSystem.json').then(r => r.json())).abi;
                const { contractAddress } = await fetch('../deployment-info.json').then(r => r.json());
                const web3 = new Web3(window.ethereum);
                const contract = new web3.eth.Contract(abi, contractAddress);
                const vendorEth = window._approvedVendorEth;
                if (vendorEth) {
                    await contract.methods.approveUser(vendorEth).send({ from: adminAccount, gas: 150000 });
                } else {
                    console.warn('No vendor wallet address available to approve on-chain');
                }
            } catch (e) {
                console.warn('Blockchain approveUser failed:', e);
            }
        })();
    </script>
    <script>
        function openApprovalModal(vendorId, action) {
            document.getElementById('approvalModal').style.display = 'block';
            document.getElementById('modal_vendor_id').value = vendorId;
            document.getElementById('modal_action').value = action;
            
            const modalTitle = document.getElementById('modal-title');
            const submitBtn = document.getElementById('modal_submit_btn');
            
            if (action === 'approve') {
                modalTitle.textContent = 'Approve Vendor';
                submitBtn.textContent = 'Approve Vendor';
                submitBtn.className = 'btn btn-success';
            } else {
                modalTitle.textContent = 'Reject Vendor';
                submitBtn.textContent = 'Reject Vendor';
                submitBtn.className = 'btn btn-danger';
            }
        }
        
        function closeApprovalModal() {
            document.getElementById('approvalModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('approvalModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
