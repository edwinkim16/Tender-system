<?php
require_once '../db.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle alert submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'send_alert') {
        $alert_type = $_POST['alert_type'];
        $subject = trim($_POST['subject']);
        $message_content = trim($_POST['message']);
        $target_vendors = $_POST['target_vendors'] ?? [];
        $tender_id = !empty($_POST['tender_id']) ? intval($_POST['tender_id']) : null;
        
        if (empty($subject) || empty($message_content)) {
            $error = 'Please fill in all required fields.';
        } else {
            // Insert alert into database
            $stmt = $pdo->prepare("INSERT INTO alerts (type, subject, message, tender_id, sent_by, sent_at) VALUES (?, ?, ?, ?, ?, NOW())");
            if ($stmt->execute([$alert_type, $subject, $message_content, $tender_id, $_SESSION['user_id']])) {
                $alert_id = $pdo->lastInsertId();
                
                // Send to selected vendors
                if (!empty($target_vendors)) {
                    foreach ($target_vendors as $vendor_id) {
                        $stmt = $pdo->prepare("INSERT INTO alert_recipients (alert_id, user_id, sent_at) VALUES (?, ?, NOW())");
                        $stmt->execute([$alert_id, $vendor_id]);
                    }
                }
                
                $message = 'Alert sent successfully!';
            } else {
                $error = 'Failed to send alert.';
            }
        }
    }
}

// Fetch tenders for alert selection
$stmt = $pdo->query("SELECT id, title FROM tenders ORDER BY created_at DESC");
$open_tenders = $stmt->fetchAll();

// Fetch vendors for targeting
$stmt = $pdo->query("SELECT id, name, email FROM users WHERE role = 'vendor' AND status = 'approved' ORDER BY name");
$approved_vendors = $stmt->fetchAll();

// Fetch recent alerts
$stmt = $pdo->query("SELECT ta.*, u.name as sent_by_name
                     FROM tender_alerts ta 
                     LEFT JOIN users u ON ta.sender_id = u.id 
                     ORDER BY ta.date_sent DESC 
                     LIMIT 10");
$recent_alerts = $stmt->fetchAll();

// Get alert statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_alerts
    FROM tender_alerts");
$alert_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Alerts - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Send Alerts</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="manage_tenders.php">Manage Tenders</a>
                    <a href="bids.php">View Bids</a>
                    <a href="approve_vendors.php">Approve Vendors</a>
                    <a href="vendors.php">Vendors</a>
                    <a href="alerts.php" class="active">Send Alerts</a>
                    <a href="checkin_confirm.php">Check-ins</a>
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

            <!-- Alert Statistics -->
            <section class="stats-section">
                <h2>Alert Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Alerts</h3>
                        <p class="stat-number"><?= $alert_stats['total_alerts'] ?></p>
                    </div>
                </div>
            </section>

            <!-- Send Alert Form -->
            <section class="send-alert-section">
                <h2>Send New Alert</h2>
                <form method="POST" class="alert-form">
                    <input type="hidden" name="action" value="send_alert">
                    
                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" required placeholder="Enter alert subject...">
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="6" required placeholder="Enter alert message..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Target Vendors</label>
                        <div class="vendor-selection">
                            <label class="checkbox-label">
                                <input type="checkbox" id="select_all" onchange="toggleAllVendors()">
                                <span>Select All Vendors</span>
                            </label>
                            <div class="vendor-list">
                                <?php foreach ($approved_vendors as $vendor): ?>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="target_vendors[]" value="<?= $vendor['id'] ?>" class="vendor-checkbox">
                                        <span><?= sanitize($vendor['name']) ?> - <?= sanitize($vendor['email']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" id="sendAlertBtn" class="btn btn-primary">Send Alert</button>
                        <button type="reset" class="btn btn-secondary">Reset Form</button>
                    </div>
                </form>
            </section>

            <!-- Recent Alerts -->
            <section class="recent-alerts-section">
                <h2>Recent Alerts</h2>
                <?php if (empty($recent_alerts)): ?>
                    <p class="no-data">No alerts sent yet.</p>
                <?php else: ?>
                    <div class="alerts-list">
                        <?php foreach ($recent_alerts as $alert): ?>
                            <div class="alert-item">
                                <div class="alert-header">
                                    <h4><?= sanitize($alert['message']) ?></h4>
                                </div>
                                
                                <div class="alert-content">
                                    <p class="alert-message"><?= sanitize(substr($alert['message'], 0, 200)) ?>...</p>
                                    
                                    <div class="alert-meta">
                                        <p><strong>Sent by:</strong> <?= sanitize($alert['sent_by_name']) ?></p>
                                        <p><strong>Sent at:</strong> <?= date('M d, Y H:i', strtotime($alert['date_sent'])) ?></p>
                                    </div>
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
        // Contract trigger for Send Alert button
        document.addEventListener('DOMContentLoaded', function() {
            const sendAlertBtn = document.getElementById('sendAlertBtn');
            const alertForm = document.querySelector('.alert-form');
            
            if (sendAlertBtn && alertForm) {
                sendAlertBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Send Alert...');
                        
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
                        console.log('Contract interaction successful, proceeding with alert sending...');
                        alertForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to send the alert. Error: ' + error.message);
                    }
                });
            }
        });
        
        function toggleAllVendors() {
            const selectAll = document.getElementById('select_all');
            const vendorCheckboxes = document.querySelectorAll('.vendor-checkbox');
            
            vendorCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }
        
        // Update select all checkbox when individual checkboxes change
        document.querySelectorAll('.vendor-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allChecked = Array.from(document.querySelectorAll('.vendor-checkbox')).every(cb => cb.checked);
                const someChecked = Array.from(document.querySelectorAll('.vendor-checkbox')).some(cb => cb.checked);
                
                const selectAll = document.getElementById('select_all');
                selectAll.checked = allChecked;
                selectAll.indeterminate = someChecked && !allChecked;
            });
        });
    </script>
</body>
</html>
