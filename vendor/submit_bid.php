<?php
require_once '../db.php';

// Check if user is logged in and is a vendor
if (!isLoggedIn() || !hasRole('vendor')) {
    redirect('../login.php');
}

// Check if vendor is approved
$stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? AND role = 'vendor'");
$stmt->execute([$_SESSION['user_id']]);
$vendor_status = $stmt->fetch()['status'];

if ($vendor_status !== 'approved') {
    $error = 'Your account is not yet approved. Please contact the administrator.';
}

$message = '';
$error = '';
$tender = null;

// Get tender ID from URL
$tender_id = isset($_GET['tender_id']) ? (int)$_GET['tender_id'] : 0;

// Fetch tender details
if ($tender_id > 0) {
    $stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t 
                           JOIN users u ON t.created_by = u.id 
                           WHERE t.id = ? AND t.deadline >= CURDATE()");
    $stmt->execute([$tender_id]);
    $tender = $stmt->fetch();
    
    if (!$tender) {
        $error = 'Tender not found or deadline has passed.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $vendor_status === 'approved') {
    $tender_id = (int)$_POST['tender_id'];
    $bid_amount = floatval($_POST['bid_amount']);
    $proposal_text = trim($_POST['proposal_text'] ?? '');
    
    // Validation
    if ($bid_amount <= 0) {
        $error = 'Bid amount must be greater than zero.';
    } elseif (empty($proposal_text)) {
        $error = 'Proposal text is required.';
    } else {
        // Check if vendor already submitted a bid for this tender
        $stmt = $pdo->prepare("SELECT id FROM bids WHERE tender_id = ? AND vendor_id = ?");
        $stmt->execute([$tender_id, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            $error = 'You have already submitted a bid for this tender.';
        } else {
            // Handle file upload
            $proposal_file = '';
            if (isset($_FILES['proposal_file']) && $_FILES['proposal_file']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/';
                $file_extension = strtolower(pathinfo($_FILES['proposal_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['pdf', 'doc', 'docx', 'txt'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $filename = 'proposal_' . time() . '_' . $_SESSION['user_id'] . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['proposal_file']['tmp_name'], $filepath)) {
                        $proposal_file = $filename;
                    } else {
                        $error = 'Failed to upload file. Please try again.';
                    }
                } else {
                    $error = 'Invalid file type. Only PDF, DOC, DOCX, and TXT files are allowed.';
                }
            }
            
            if (empty($error)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO bids (tender_id, vendor_id, bid_amount, proposal_file, status, submitted_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
                    $stmt->execute([$tender_id, $_SESSION['user_id'], $bid_amount, $proposal_file]);
                    
                    $message = 'Bid submitted successfully!';
                    
                    // Clear form data
                    $bid_amount = 0;
                    $proposal_text = '';
                } catch (PDOException $e) {
                    $error = 'Error submitting bid. Please try again.';
                }
            }
        }
    }
}

// Fetch available tenders for dropdown
$stmt = $pdo->query("SELECT t.*, u.name as created_by_name FROM tenders t 
                     JOIN users u ON t.created_by = u.id 
                     WHERE t.deadline >= CURDATE() 
                     ORDER BY t.created_at DESC");
$available_tenders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Bid - Vendor Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Vendor Dashboard</h1>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="submit_bid.php" class="active">Submit Bid</a>
                    <a href="bids.php">My Bids</a>
                    <a href="profile.php">Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h2>Submit Bid</h2>
                <p>Submit your bid for available tenders.</p>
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

            <?php if ($vendor_status !== 'approved'): ?>
                <div class="alert alert-error">
                    <h3>Account Not Approved</h3>
                    <p>Your vendor account is not yet approved. Please contact the administrator to get your account approved before submitting bids.</p>
                </div>
            <?php else: ?>
                <div class="form-container">
                    <form method="POST" enctype="multipart/form-data" class="form">
                        <div class="form-group">
                            <label for="tender_id">Select Tender *</label>
                            <select id="tender_id" name="tender_id" required>
                                <option value="">Choose a tender...</option>
                                <?php foreach ($available_tenders as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= $tender_id === $t['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($t['title']) ?> - Budget: $<?= number_format($t['budget'], 2) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($tender): ?>
                            <div class="tender-details-card" id="tender-details">
                                <h3>Tender Details</h3>
                                <div class="tender-info">
                                    <p><strong>Title:</strong> <?= sanitize($tender['title']) ?></p>
                                    <p><strong>Description:</strong> <?= sanitize($tender['description']) ?></p>
                                    <p><strong>Budget:</strong> $<?= number_format($tender['budget'], 2) ?></p>
                                    <p><strong>Deadline:</strong> <?= date('M d, Y H:i', strtotime($tender['deadline'])) ?></p>
                                    <p><strong>Category:</strong> <?= sanitize($tender['category']) ?></p>
                                    <p><strong>Posted by:</strong> <?= sanitize($tender['created_by_name']) ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="tender-details-card" id="tender-details" style="display:none;"></div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="bid_amount">Bid Amount (USD) *</label>
                            <input type="number" id="bid_amount" name="bid_amount" value="<?= $bid_amount ?? '' ?>" min="0" step="0.01" required>
                            <small>Enter your proposed bid amount for this tender.</small>
                        </div>

                        <div class="form-group">
                            <label for="proposal_text">Proposal Text *</label>
                            <textarea id="proposal_text" name="proposal_text" rows="8" required><?= sanitize($proposal_text ?? '') ?></textarea>
                            <small>Provide a detailed proposal explaining your approach, methodology, and why you should be selected.</small>
                        </div>

                        <div class="form-group">
                            <label for="proposal_file">Proposal File (Optional)</label>
                            <input type="file" id="proposal_file" name="proposal_file" accept=".pdf,.doc,.docx,.txt">
                            <small>Upload supporting documents (PDF, DOC, DOCX, TXT only, max 5MB)</small>
                        </div>

                        <div class="form-actions">
                            <button type="button" id="submitBidBtn" class="btn btn-primary">Submit Bid</button>
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

                <div class="info-box">
                    <h3>Bid Submission Guidelines</h3>
                    <ul>
                        <li>Ensure your bid amount is competitive and realistic</li>
                        <li>Provide detailed and professional proposal text</li>
                        <li>Include relevant experience and qualifications</li>
                        <li>Upload supporting documents if available</li>
                        <li>Review all information before submitting</li>
                        <li>You can only submit one bid per tender</li>
                    </ul>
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
        // Contract trigger for Submit Bid button
        document.addEventListener('DOMContentLoaded', function() {
            const submitBidBtn = document.getElementById('submitBidBtn');
            const submitBidForm = submitBidBtn.closest('form');
            
            if (submitBidBtn && submitBidForm) {
                submitBidBtn.addEventListener('click', async function() {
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
                        console.log('Starting contract interaction for Submit Bid...');
                        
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
                        console.log('Contract interaction successful, proceeding with bid submission...');
                        submitBidForm.submit();
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        alert('Contract interaction required. You must complete the MetaMask transaction to submit your bid. Error: ' + error.message);
                    }
                });
            }
        });
        
        // AJAX for tender details
        const tenderSelect = document.getElementById('tender_id');
        const tenderDetailsDiv = document.getElementById('tender-details');
        tenderSelect.addEventListener('change', function() {
            const tenderId = this.value;
            if (tenderId) {
                fetch('../vendor/get_tender_details.php?tender_id=' + tenderId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            tenderDetailsDiv.style.display = '';
                            tenderDetailsDiv.innerHTML = `
                                <h3>Tender Details</h3>
                                <div class="tender-info">
                                    <p><strong>Title:</strong> ${data.tender.title}</p>
                                    <p><strong>Description:</strong> ${data.tender.description}</p>
                                    <p><strong>Budget:</strong> $${parseFloat(data.tender.budget).toFixed(2)}</p>
                                    <p><strong>Deadline:</strong> ${data.tender.deadline}</p>
                                    <p><strong>Category:</strong> ${data.tender.category}</p>
                                    <p><strong>Posted by:</strong> ${data.tender.created_by_name}</p>
                                </div>
                            `;
                        } else {
                            tenderDetailsDiv.style.display = '';
                            tenderDetailsDiv.innerHTML = `<div class='alert alert-error'>${data.error}</div>`;
                        }
                    });
            } else {
                tenderDetailsDiv.style.display = 'none';
                tenderDetailsDiv.innerHTML = '';
            }
        });
        
        // Add event listener for form submission
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const tenderSelect = document.getElementById('tender_id');
                    if (!tenderSelect.value) {
                        e.preventDefault();
                        alert('Please select a tender before submitting your bid.');
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>
