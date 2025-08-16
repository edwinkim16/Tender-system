<?php
require_once 'db.php';
require_once 'configuration.php';

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$min_budget = isset($_GET['min_budget']) ? floatval($_GET['min_budget']) : 0;
$max_budget = isset($_GET['max_budget']) ? floatval($_GET['max_budget']) : 999999;

// Build the query with filters
$where_conditions = ["t.deadline >= CURDATE()"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(t.title LIKE ? OR t.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category)) {
    $where_conditions[] = "t.category = ?";
    $params[] = $category;
}

if ($min_budget > 0) {
    $where_conditions[] = "t.budget >= ?";
    $params[] = $min_budget;
}

if ($max_budget < 999999) {
    $where_conditions[] = "t.budget <= ?";
    $params[] = $max_budget;
}

$where_clause = implode(" AND ", $where_conditions);

// Get categories for filter dropdown
$cat_stmt = $pdo->query("SELECT DISTINCT category FROM tenders WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch filtered tenders
$stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t 
                       JOIN users u ON t.created_by = u.id 
                       WHERE $where_clause
                       ORDER BY t.created_at DESC");
$stmt->execute($params);
$tenders = $stmt->fetchAll();

// Get total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM tenders t WHERE $where_clause");
$count_stmt->execute($params);
$total_tenders = $count_stmt->fetchColumn();

// Get notification count for logged-in users
$notification_count = 0;
if (isLoggedIn()) {
    $notif_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $notif_stmt->execute([$_SESSION['user_id']]);
    $notification_count = $notif_stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tender Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .metamask-banner {
            background: linear-gradient(135deg, #f6851b, #e2761b);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(246, 133, 27, 0.3);
        }
        
        .metamask-content {
            display: flex;
            align-items: center;
            gap: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .metamask-icon {
            font-size: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .metamask-text {
            flex: 1;
        }
        
        .metamask-text h3 {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        
        .metamask-text p {
            margin: 0 0 20px 0;
            opacity: 0.9;
        }
        
        .metamask-status {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }
        
        .metamask-btn {
            background: white;
            color: #f6851b;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .metamask-btn:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        
        .metamask-btn:disabled {
            background: #ccc;
            color: #666;
            cursor: not-allowed;
            transform: none;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }
        
        .status-connected {
            background: #28a745;
        }
        
        .status-disconnected {
            background: #dc3545;
        }
        
        .wallet-info {
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 15px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .metamask-content {
                flex-direction: column;
                text-align: center;
            }
            
            .metamask-icon {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Tender Management System</h1>
                <div class="nav-links">
                    <?php if (isLoggedIn()): ?>
                        <?php if (hasRole('vendor')): ?>
                            <a href="vendor/dashboard.php">Dashboard</a>
                        <?php elseif (hasRole('admin')): ?>
                            <a href="admin/dashboard.php">Admin Dashboard</a>
                        <?php elseif (hasRole('superadmin')): ?>
                            <a href="superadmin/dashboard.php">Super Admin Dashboard</a>
                        <?php endif; ?>
                        <a href="notifications.php" class="notifications-link">
                            Notifications
                            <?php if ($notification_count > 0): ?>
                                <span class="notification-badge"><?= $notification_count ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="login.php">Login</a>
                        <a href="register.php">Register as Vendor</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <!-- MetaMask Connection Banner for Non-Logged Users -->
            <?php if (!isLoggedIn()): ?>
            <div class="metamask-banner">
                <div class="metamask-content">
                    <div class="metamask-icon">🦊</div>
                    <div class="metamask-text">
                        <h3>Connect Your MetaMask Wallet</h3>
                        <p>To access the full system features, you must connect your MetaMask wallet first.</p>
                        <div class="metamask-status">
                            <span class="status-indicator" id="statusIndicator"></span>
                            <span id="statusText">Wallet not connected</span>
                        </div>
                        <button id="connectMetamask" class="metamask-btn" onclick="connectWallet()">
                            Connect MetaMask
                        </button>
                        <div id="walletInfo" class="wallet-info" style="display: none;">
                            <strong>Connected:</strong> <span id="walletAddress"></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <section class="hero">
                <h2>Welcome to the Tender Management System</h2>
                <p>Browse available tenders and submit your bids. Join our network of qualified vendors.</p>
            </section>

            <!-- Tender listings and other content would go here -->
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Tender Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        let isWalletConnected = false;
        let currentAccount = null;
        
        // Check MetaMask status on page load
        window.addEventListener('load', function() {
            checkMetaMaskStatus();
        });
        
        function checkMetaMaskStatus() {
            if (typeof window.ethereum !== 'undefined') {
                // MetaMask is installed
                updateStatus('MetaMask detected', 'disconnected');
                document.getElementById('connectMetamask').disabled = false;
                
                // Check if already connected
                checkConnection();
            } else {
                // MetaMask not installed
                updateStatus('MetaMask not installed', 'disconnected');
                document.getElementById('connectMetamask').disabled = true;
                document.getElementById('connectMetamask').textContent = 'Install MetaMask First';
            }
        }
        
        function updateStatus(text, status) {
            document.getElementById('statusText').textContent = text;
            const indicator = document.getElementById('statusIndicator');
            indicator.className = 'status-indicator status-' + status;
        }
        
        async function checkConnection() {
            try {
                const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                if (accounts.length > 0) {
                    currentAccount = accounts[0];
                    isWalletConnected = true;
                    updateStatus('Wallet connected', 'connected');
                    showWalletInfo();
                }
            } catch (error) {
                console.error('Error checking connection:', error);
            }
        }
        
        async function connectWallet() {
            try {
                updateStatus('Connecting...', 'disconnected');
                
                // Request account access
                const accounts = await window.ethereum.request({ 
                    method: 'eth_requestAccounts' 
                });
                
                if (accounts.length > 0) {
                    currentAccount = accounts[0];
                    isWalletConnected = true;
                    updateStatus('Wallet connected', 'connected');
                    showWalletInfo();
                    
                    // Store connection state
                    localStorage.setItem('metamaskConnected', 'true');
                    localStorage.setItem('metamaskAccount', currentAccount);
                }
                
            } catch (error) {
                console.error('Connection error:', error);
                updateStatus('Connection failed: ' + error.message, 'disconnected');
            }
        }
        
        function showWalletInfo() {
            const walletInfo = document.getElementById('walletInfo');
            const walletAddress = document.getElementById('walletAddress');
            
            walletAddress.textContent = currentAccount;
            walletInfo.style.display = 'block';
        }
        
        // Listen for account changes
        if (typeof window.ethereum !== 'undefined') {
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    // User disconnected
                    isWalletConnected = false;
                    currentAccount = null;
                    updateStatus('Wallet disconnected', 'disconnected');
                    document.getElementById('walletInfo').style.display = 'none';
                } else {
                    // Account changed
                    currentAccount = accounts[0];
                    updateStatus('Wallet connected', 'connected');
                    showWalletInfo();
                }
            });
            
            window.ethereum.on('chainChanged', () => {
                window.location.reload();
            });
        }
        
        // Check if already connected from previous session
        window.addEventListener('load', function() {
            const isConnected = localStorage.getItem('metamaskConnected');
            const account = localStorage.getItem('metamaskAccount');
            
            if (isConnected === 'true' && account) {
                currentAccount = account;
                isWalletConnected = true;
                updateStatus('Wallet connected', 'connected');
                showWalletInfo();
            }
        });
    </script>
</body>
</html>
