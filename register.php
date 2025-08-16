<?php
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Email address already registered.';
            } else {
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'vendor', 'pending')");
                $stmt->execute([$name, $email, $hashed_password]);
                
                $success = 'Registration successful! Your account is pending approval by an administrator. You will be notified via email once approved.';
                echo "<script>window._justRegistered = true; window._regName = " . json_encode($name) . "; window._regEmail = " . json_encode($email) . ";</script>";
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tender Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .metamask-required {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .metamask-status {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 20px 0;
        }
        
        .metamask-btn {
            background: #f6851b;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        
        .metamask-btn:hover {
            background: #e2761b;
        }
        
        .metamask-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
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
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Tender Management System</h1>
                <div class="nav-links">
                    <a href="index.php">Home</a>
                    <a href="login.php">Login</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <!-- MetaMask Connection Required -->
            <div class="metamask-required">
                <h3>🔒 MetaMask Wallet Required</h3>
                <p>You must connect your MetaMask wallet before registering for an account.</p>
                
                <div class="metamask-status">
                    <span class="status-indicator" id="statusIndicator"></span>
                    <span id="statusText">Wallet not connected</span>
                </div>
                
                <button id="connectMetamask" class="metamask-btn" onclick="connectWallet()">
                    Connect MetaMask
                </button>
                
                <div id="walletInfo" class="wallet-info" style="display: none;">
                    <strong>Connected Wallet:</strong> <span id="walletAddress"></span><br>
                    <strong>Network:</strong> <span id="networkName"></span>
                </div>
            </div>
            
            <!-- Registration Form (hidden until MetaMask is connected) -->
            <div id="registerForm" class="auth-form" style="display: none;">
                <h2>Register as Vendor</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Company/Organization Name:</label>
                        <input type="text" id="name" name="name" value="<?= isset($_POST['name']) ? sanitize($_POST['name']) : '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input type="email" id="email" name="email" value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                        <small>Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="button" id="registerBtn" class="btn btn-primary">Register</button>
                </form>
                
                <div class="auth-links">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                    <p><a href="index.php">Back to Home</a></p>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Tender Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // Check if Web3 loaded successfully
        if (typeof Web3 === 'undefined') {
            console.error('Web3.js failed to load from CDN');
        } else {
            console.log('Web3.js loaded successfully');
        }
    </script>
    <script>
        let isWalletConnected = false;
        let currentAccount = null;
        let contractInitialized = false;
        
        // Check MetaMask status on page load
        window.addEventListener('load', function() {
            console.log('Page loaded, checking MetaMask status...');
            checkMetaMaskStatus();
        });
        
        function checkMetaMaskStatus() {
            console.log('Checking MetaMask status...');
            if (typeof window.ethereum !== 'undefined') {
                console.log('MetaMask is installed');
                // MetaMask is installed
                updateStatus('MetaMask detected', 'disconnected');
                document.getElementById('connectMetamask').disabled = false;
                
                // Check if already connected
                checkConnection();
            } else {
                console.log('MetaMask not installed');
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
                console.log('Checking if already connected...');
                const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                console.log('Accounts found:', accounts);
                if (accounts.length > 0) {
                    currentAccount = accounts[0];
                    isWalletConnected = true;
                    console.log('Already connected with account:', currentAccount);
                    updateStatus('Wallet connected', 'connected');
                    showRegisterForm();
                    showWalletInfo();
                } else {
                    console.log('No accounts found, wallet not connected');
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
                    console.log('MetaMask connected successfully with account:', currentAccount);
                    updateStatus('Wallet connected', 'connected');
                    showRegisterForm();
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
        
        function showRegisterForm() {
            console.log('Showing register form...');
            const form = document.getElementById('registerForm');
            if (form) {
                form.style.display = 'block';
                console.log('Register form is now visible');
            } else {
                console.error('Register form element not found');
            }
        }
        
        function showWalletInfo() {
            const walletInfo = document.getElementById('walletInfo');
            const walletAddress = document.getElementById('walletAddress');
            const networkName = document.getElementById('networkName');
            
            walletAddress.textContent = currentAccount;
            networkName.textContent = 'Hardhat Local Network';
            walletInfo.style.display = 'block';
        }
        
        // Handle registration with contract trigger
        document.addEventListener('DOMContentLoaded', function() {
            const registerBtn = document.getElementById('registerBtn');
            if (registerBtn) {
                registerBtn.addEventListener('click', async function() {
                    const name = document.getElementById('name').value;
                    const email = document.getElementById('email').value;
                    const password = document.getElementById('password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (!name || !email || !password || !confirmPassword) {
                        alert('Please fill in all fields');
                        return;
                    }
                    
                    if (password !== confirmPassword) {
                        alert('Passwords do not match');
                        return;
                    }
                    
                    if (password.length < 6) {
                        alert('Password must be at least 6 characters long');
                        return;
                    }
                    
                    if (!isWalletConnected) {
                        alert('Please connect your MetaMask wallet first');
                        return;
                    }
                    
                    try {
                        // Load contract
                        const abi = (await fetch('./artifacts/contracts/TenderSystem.sol/TenderSystem.json').then(r => r.json())).abi;
                        const { contractAddress } = await fetch('./deployment-info.json').then(r => r.json());
                        const web3 = new Web3(window.ethereum);
                        const contract = new web3.eth.Contract(abi, contractAddress);
                        
                        // Trigger contract call before registration
                        await contract.methods.getTenderCount().call({}, 'latest');
                        
                        // If contract call succeeds, submit the form
                        this.closest('form').submit();
                        
                    } catch (error) {
                        console.error('Contract call failed:', error);
                        alert('Contract interaction required. Please try again.');
                    }
                });
            }
        });
        
        // Listen for account changes
        if (typeof window.ethereum !== 'undefined') {
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    // User disconnected
                    isWalletConnected = false;
                    currentAccount = null;
                    updateStatus('Wallet disconnected', 'disconnected');
                    document.getElementById('registerForm').style.display = 'none';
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
                showRegisterForm();
                showWalletInfo();
                if (window._justRegistered) {
                    initializeContractIfNeeded().then(registerOnChainIfNeeded);
                }
            }
        });

        async function initializeContractIfNeeded() {
            if (!window.ethereum) return;
            if (contractInitialized) return;
            try {
                const abi = (await fetch('artifacts/contracts/TenderSystem.sol/TenderSystem.json').then(r => r.json())).abi;
                const { contractAddress } = await fetch('deployment-info.json').then(r => r.json());
                const web3 = new Web3(window.ethereum);
                window.tmsContract = new web3.eth.Contract(abi, contractAddress);
                contractInitialized = true;
            } catch (e) {
                console.warn('Contract init failed:', e);
            }
        }

        async function registerOnChainIfNeeded() {
            if (!window._justRegistered || !window.tmsContract || !currentAccount) return;
            try {
                const user = await window.tmsContract.methods.getUser(currentAccount).call({ from: currentAccount });
                if (!user.exists) {
                    const roleVendor = 0;
                    await window.tmsContract.methods.registerUser(window._regName || currentAccount, window._regEmail || '', roleVendor).send({ from: currentAccount, gas: 300000 });
                }
            } catch (e) {
                console.warn('On-chain register skipped:', e);
            }
        }
    </script>
</body>
</html>
