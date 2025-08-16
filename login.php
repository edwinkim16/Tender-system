<?php
session_start();
require_once 'db.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Function to log debug information
function logDebug($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] DEBUG: $message" . PHP_EOL;
    
    // Log to file
    file_put_contents('debug.log', $logMessage, FILE_APPEND | LOCK_EX);
    
    // Also log to PHP error log
    error_log($message);
    
    // Output to terminal if running from command line
    if (php_sapi_name() === 'cli') {
        echo $logMessage;
    }
}

logDebug("Login page accessed - Session ID: " . session_id());
logDebug("Request method: " . $_SERVER['REQUEST_METHOD']);
logDebug("User agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'));

// Handle MetaMask interaction logging
if (isset($_POST['action']) && $_POST['action'] === 'log_metamask') {
    $event = $_POST['event'] ?? 'unknown';
    $details = $_POST['details'] ?? 'no details';
    logDebug("MetaMask Event: $event - Details: $details");
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Handle debug info display
if (isset($_GET['action']) && $_GET['action'] === 'debug') {
    echo "<h2>Debug Information</h2>";
    echo "<pre>";
    if (file_exists('debug.log')) {
        echo htmlspecialchars(file_get_contents('debug.log'));
    } else {
        echo "No debug log found yet.";
    }
    echo "</pre>";
    echo "<p><a href='login.php'>Back to Login</a></p>";
    exit;
}

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    logDebug("Login attempt received for email: " . ($_POST['email'] ?? 'Not provided'));
    
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
        logDebug("Login failed: Empty fields");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            logDebug("Login successful for user: " . $user['email'] . " with role: " . $user['role']);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            
            // Return JSON response for AJAX requests
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                logDebug("AJAX login request - returning JSON response");
                logDebug("User role: " . $user['role']);
                logDebug("User ID: " . $user['id']);
                logDebug("User name: " . $user['name']);
                logDebug("Raw role value: '" . $user['role'] . "'");
                logDebug("Role length: " . strlen($user['role']));
                
                $redirectUrl = $user['role'] === 'vendor' ? 'vendor/dashboard.php' : 
                              ($user['role'] === 'admin' ? 'admin/dashboard.php' : 
                              (($user['role'] === 'superadmin' || $user['role'] === 'super_admin') ? 'superadmin/dashboard.php' : 'index.php'));
                
                logDebug("Calculated redirect URL: " . $redirectUrl);
                logDebug("Role comparison - vendor: " . ($user['role'] === 'vendor' ? 'true' : 'false'));
                logDebug("Role comparison - admin: " . ($user['role'] === 'admin' ? 'true' : 'false'));
                logDebug("Role comparison - superadmin: " . (($user['role'] === 'superadmin' || $user['role'] === 'super_admin') ? 'true' : 'false'));
                logDebug("Role comparison - super_admin: " . ($user['role'] === 'super_admin' ? 'true' : 'false'));
                logDebug("Role comparison - exact match 'super_admin': " . ($user['role'] === 'super_admin' ? 'true' : 'false'));
                logDebug("Role comparison - exact match 'superadmin': " . ($user['role'] === 'superadmin' ? 'true' : 'false'));
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'role' => $user['role'],
                    'redirect' => $redirectUrl
                ]);
                exit;
            }
            
            // Normal redirect for non-AJAX requests
            logDebug("Normal login request - redirecting to dashboard");
            logDebug("User role for normal redirect: " . $user['role']);
            logDebug("User ID for normal redirect: " . $user['id']);
            
            if ($user['role'] == 'vendor') {
                logDebug("Redirecting to vendor dashboard");
                redirect('vendor/dashboard.php');
            } elseif ($user['role'] == 'admin') {
                logDebug("Redirecting to admin dashboard");
                redirect('admin/dashboard.php');
            } elseif ($user['role'] == 'superadmin' || $user['role'] == 'super_admin') {
                logDebug("Redirecting to superadmin dashboard");
                redirect('superadmin/dashboard.php');
            } else {
                logDebug("Unknown role, redirecting to index");
                redirect('index.php');
            }
        } else {
            $error = 'Invalid email or password.';
            logDebug("Login failed: Invalid credentials for email: " . $email);
            
            // Return JSON response for AJAX requests
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $error]);
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Login - Tender System</title>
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
        
        .login-form {
            display: none;
        }
        
        .login-form.show {
            display: block;
        }
        
        .wallet-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
            font-size: 14px;
        }

        .contract-status {
            background: #e9ecef;
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
            text-align: center;
        }

        .status-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .status-label {
            font-weight: bold;
            color: #343a40;
        }
        
        .contract-status {
            background: #e9ecef;
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
            text-align: center;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .status-item:last-child {
            border-bottom: none;
        }
        
        .status-processing {
            color: #856404;
            background: #fff3cd;
            padding: 2px 8px;
            border-radius: 4px;
        }
        
        .status-success {
            color: #155724;
            background: #d4edda;
            padding: 2px 8px;
            border-radius: 4px;
        }
        
        .status-error {
            color: #721c24;
            background: #f8d7da;
            padding: 2px 8px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <h1>Login to Tender Management System</h1>
            
            <!-- MetaMask Connection Required -->
            <div class="metamask-required">
                <h3>🔒 MetaMask Wallet Required</h3>
                <p>You must connect your MetaMask wallet before accessing the system.</p>
                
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
                
                <!-- Contract Status Display -->
                <div id="contractStatus" class="contract-status" style="display: none;">
                    <h4>Contract Interaction Status</h4>
                    <div class="status-item">
                        <span class="status-label">Wallet:</span>
                        <span id="walletStatus">Not connected</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Contract:</span>
                        <span id="contractStatusText">Not loaded</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Transaction:</span>
                        <span id="transactionStatus">Not started</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Login:</span>
                        <span id="loginStatus">Not attempted</span>
                    </div>
                </div>
            </div>
            
            <!-- Login Form (hidden until MetaMask is connected) -->
            <div id="loginForm" class="login-form">
                <h2>Enter Your Credentials</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <form id="loginFormElement">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="password">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="button" id="loginBtn" class="btn btn-primary">Login</button>
                </form>
                
                <div class="form-footer">
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                    <p><a href="login.php?action=debug" target="_blank" style="color: #666; font-size: 12px;">🔍 View Debug Log</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script>
        // CACHE BUSTER: Force reload of updated JavaScript - Updated at: <?php echo date('Y-m-d H:i:s'); ?>
        // VERSION: <?php echo time(); ?> - Force browser to reload this script
        
        // Force cache clear for this page
        if (performance.navigation.type === 1) {
            // Page was refreshed, clear any cached data
            localStorage.removeItem('contractCompleted');
            localStorage.removeItem('contractTxHash');
        }
        
        let isWalletConnected = false;
        let currentAccount = null;
        
        // Function to log events to server
        async function logToServer(event, details) {
            try {
                const formData = new FormData();
                formData.append('action', 'log_metamask');
                formData.append('event', event);
                formData.append('details', details);
                
                await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });
            } catch (error) {
                console.error('Failed to log to server:', error);
            }
        }
        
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
        
        // Update status display
        function updateStatus(message, type) {
            const statusElement = document.getElementById('statusText'); // Changed from statusIndicator to statusText
            if (statusElement) {
                statusElement.textContent = message;
                statusElement.className = `status-${type}`;
            }
            
            // Also log to server
            if (typeof logToServer === 'function') {
                logToServer('status_update', `${type}: ${message}`);
            }
        }
        
        async function checkConnection() {
            try {
                const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                if (accounts.length > 0) {
                    currentAccount = accounts[0];
                    isWalletConnected = true;
                    updateStatus('Wallet connected', 'connected');
                    showLoginForm();
                    showWalletInfo();
                }
            } catch (error) {
                console.error('Error checking connection:', error);
            }
        }
        
        async function connectWallet() {
            try {
                logToServer('wallet_connect_start', 'User clicked connect wallet button');
                updateStatus('Connecting...', 'disconnected');
                
                // Request account access
                const accounts = await window.ethereum.request({ 
                    method: 'eth_requestAccounts' 
                });
                
                if (accounts.length > 0) {
                    currentAccount = accounts[0];
                    isWalletConnected = true;
                    updateStatus('Wallet connected', 'connected');
                    
                    // Check if we're on the correct network
                    const chainId = await window.ethereum.request({ method: 'eth_chainId' });
                    logToServer('network_check', 'Chain ID: ' + chainId);
                    
                    if (chainId !== '0x7a69') {
                        updateStatus('Please switch to Hardhat network (Chain ID: 0x7a69)', 'disconnected');
                        logToServer('wrong_network', 'User on wrong network: ' + chainId);
                        alert('Please connect to the Hardhat network (Chain ID: 0x7a69) before proceeding.');
                        return;
                    }
                    
                    updateStatus('Wallet connected to Hardhat network', 'connected');
                    logToServer('wallet_connected', 'Successfully connected to Hardhat network. Account: ' + currentAccount);
                    showLoginForm();
                    showWalletInfo();
                    
                    // Store connection state
                    localStorage.setItem('metamaskConnected', 'true');
                    localStorage.setItem('metamaskAccount', currentAccount);
                }
                
            } catch (error) {
                console.error('Connection error:', error);
                logToServer('wallet_connect_error', 'Error: ' + error.message);
                updateStatus('Connection failed: ' + error.message, 'disconnected');
            }
        }
        
        function showLoginForm() {
            document.getElementById('loginForm').classList.add('show');
        }
        
        function showWalletInfo() {
            document.getElementById('walletInfo').style.display = 'block';
            document.getElementById('walletAddress').textContent = currentAccount;
            document.getElementById('networkName').textContent = 'Hardhat Network (Chain ID: 0x7a69)';
            
            // Update wallet status in contract status display
            if (document.getElementById('walletStatus')) {
                document.getElementById('walletStatus').textContent = 'Connected ✓';
                document.getElementById('walletStatus').className = 'status-success';
            }
        }
        
        // Listen for account changes
        if (typeof window.ethereum !== 'undefined') {
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    // User disconnected
                    isWalletConnected = false;
                    currentAccount = null;
                    updateStatus('Wallet disconnected', 'disconnected');
                    document.getElementById('loginForm').classList.remove('show');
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
                showLoginForm();
                showWalletInfo();
            }
        });
        
        // Handle login with contract trigger
        document.addEventListener('DOMContentLoaded', function() {
            const loginBtn = document.getElementById('loginBtn');
            if (loginBtn) {
                loginBtn.addEventListener('click', async function() {
                    const email = document.getElementById('email').value;
                    const password = document.getElementById('password').value;
                    
                    if (!email || !password) {
                        alert('Please fill in all fields');
                        return;
                    }
                    
                    if (!isWalletConnected) {
                        alert('Please connect your MetaMask wallet first');
                        return;
                    }
                    
                    // Check if we're on the correct network
                    try {
                        const chainId = await window.ethereum.request({ method: 'eth_chainId' });
                        logToServer('network_check', 'Current chain ID: ' + chainId);
                        
                        if (chainId !== '0x7a69') {
                            const errorMsg = 'Please connect to the Hardhat network (Chain ID: 0x7a69) before proceeding. Current chain ID: ' + chainId;
                            logToServer('network_mismatch', errorMsg);
                            alert(errorMsg);
                            return;
                        }
                        
                        logToServer('network_correct', 'Connected to correct network: Hardhat (0x7a69)');
                    } catch (error) {
                        console.error('Network check failed:', error);
                        logToServer('network_check_failed', 'Network check failed: ' + error.message);
                        alert('Unable to verify network. Please ensure you are connected to Hardhat network.');
                        return;
                    }
                    
                    try {
                        logToServer('contract_interaction_start', 'Starting contract interaction for login');
                        console.log('Starting contract interaction...');
                        console.log('MetaMask connected:', isWalletConnected);
                        console.log('Current account:', currentAccount);
                        
                        // Load contract
                        let abi, contractAddress, contract;
                        let result; // Declare result in outer scope
                        try {
                            const abiResponse = await fetch('./artifacts/contracts/TenderSystem.sol/TenderSystem.json');
                            if (!abiResponse.ok) {
                                throw new Error('Failed to load contract ABI: ' + abiResponse.status);
                            }
                            abi = (await abiResponse.json()).abi;
                            
                            const deploymentResponse = await fetch('./deployment-info.json');
                            if (!deploymentResponse.ok) {
                                throw new Error('Failed to load deployment info: ' + deploymentResponse.status);
                            }
                            const deploymentInfo = await deploymentResponse.json();
                            contractAddress = deploymentInfo.contractAddress;
                            
                            if (!contractAddress) {
                                throw new Error('Contract address not found in deployment info');
                            }
                            
                        console.log('Contract address:', contractAddress);
                        logToServer('contract_loaded', 'Contract loaded. Address: ' + contractAddress);
                            
                            // DEBUG: Log the contract address being used
                            console.log('DEBUG: Using contract address from deployment-info.json:', contractAddress);
                            logToServer('contract_address_debug', 'Using contract address: ' + contractAddress);
                            
                            // Update contract status
                            const contractStatusTextEl = document.getElementById('contractStatusText');
                            if (contractStatusTextEl) {
                                contractStatusTextEl.textContent = 'Loaded ✓';
                                contractStatusTextEl.className = 'status-success';
                            }
                            
                            // Create contract instance
                            const web3 = new Web3(window.ethereum);
                            contract = new web3.eth.Contract(abi, contractAddress);
                        } catch (error) {
                            console.error('Contract loading failed:', error);
                            logToServer('contract_loading_failed', 'Contract loading failed: ' + error.message);
                            alert('Failed to load contract: ' + error.message + '\n\nPlease ensure the contract is deployed and artifacts are available.');
                            return;
                        }
                        
                        // Trigger contract call before login
                        console.log('Calling contract transaction...');
                        logToServer('contract_call_start', 'Initiating mandatory contract transaction for login');
                        
                        // Show status update
                        updateStatus('Processing contract transaction...', 'processing');
                        
                        // Update contract status display
                        const contractStatusEl = document.getElementById('contractStatus');
                        const transactionStatusEl = document.getElementById('transactionStatus');
                        
                        if (contractStatusEl) {
                            contractStatusEl.style.display = 'block';
                        }
                        
                        if (transactionStatusEl) {
                            transactionStatusEl.textContent = 'Processing...';
                            transactionStatusEl.className = 'status-processing';
                        }
                        
                        try {
                        // Use verifyLogin method - ANY address can call this, NO restrictions
                        const gasEstimate = await contract.methods.verifyLogin().estimateGas({ from: currentAccount });
                        
                        logToServer('gas_estimate', 'Gas estimate for verifyLogin: ' + gasEstimate.toString());
                        
                        // This WILL show MetaMask popup and require user approval
                            result = await contract.methods.verifyLogin().send({ 
                            from: currentAccount,
                            gas: Math.floor(gasEstimate * 1.2)
                        });
                        
                        console.log('Contract transaction successful! Transaction hash:', result.transactionHash);
                        logToServer('contract_call_success', 'Contract transaction successful. Transaction hash: ' + result.transactionHash);
                            
                            // DEBUG: Log that we're about to proceed
                            console.log('DEBUG: About to proceed with login process...');
                            console.log('DEBUG: result variable is defined:', typeof result !== 'undefined');
                            console.log('DEBUG: result.transactionHash:', result.transactionHash);
                            
                            // Show success status
                            updateStatus('Contract completed! Logging in...', 'success');
                            
                            // Update status elements if they exist
                            if (transactionStatusEl) {
                                transactionStatusEl.textContent = 'Completed ✓';
                                transactionStatusEl.className = 'status-success';
                            }
                            
                            const loginStatusEl = document.getElementById('loginStatus');
                            if (loginStatusEl) {
                                loginStatusEl.textContent = 'Processing...';
                                loginStatusEl.className = 'status-processing';
                            }
                            
                            // Store contract completion status
                            localStorage.setItem('contractCompleted', 'true');
                            localStorage.setItem('contractTxHash', result.transactionHash);
                        
                        // ONLY proceed with login if contract transaction succeeds
                        console.log('Contract interaction successful, proceeding with login...');
                        logToServer('login_proceeding', 'Contract interaction successful, proceeding with login');
                            
                            // Debug logging for login process
                            console.log('About to submit login form...');
                            console.log('Email:', email);
                            console.log('Password length:', password.length);
                            console.log('Form data prepared, submitting via AJAX...');
                        
                        // Create form data and submit via AJAX
                        const formData = new FormData();
                        formData.append('email', email);
                        formData.append('password', password);
                        
                            logToServer('submitting_login_form', 'Submitting login form after contract completion');
                            console.log('Sending AJAX request to login.php...');
                            
                            try {
                                console.log('Fetch request starting...');
                        const response = await fetch('login.php', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        
                                console.log('AJAX response received. Status:', response.status);
                                console.log('Response headers:', response.headers);
                                
                                if (response.ok) {
                                    console.log('Response is OK, trying to parse JSON...');
                                    try {
                                        const loginResult = await response.json();
                                        console.log('Login response parsed successfully:', loginResult);
                                        logToServer('login_response_received', 'Login response received: ' + JSON.stringify(loginResult));
                                        
                                        if (loginResult.success) {
                                            console.log('Login successful, redirecting to:', loginResult.redirect);
                                            logToServer('redirecting_after_login', 'Redirecting to: ' + loginResult.redirect);
                                            
                                            // Update login status if element exists
                                            if (loginStatusEl) {
                                                loginStatusEl.textContent = 'Successful ✓';
                                                loginStatusEl.className = 'status-success';
                                            }
                                            
                                            // Show redirect message
                                            updateStatus('Login successful! Redirecting...', 'success');
                                            
                                            // Small delay to show success message before redirect
                                            setTimeout(() => {
                                                console.log('Executing redirect to:', loginResult.redirect);
                                                window.location.href = loginResult.redirect;
                                            }, 1000);
                                } else {
                                            console.log('Login failed with error:', loginResult.error);
                                            if (loginStatusEl) {
                                                loginStatusEl.textContent = 'Failed ✗';
                                                loginStatusEl.className = 'status-error';
                                            }
                                            alert(loginResult.error || 'Login failed. Please try again.');
                                }
                            } catch (jsonError) {
                                console.error('Failed to parse JSON response:', jsonError);
                                        logToServer('json_parse_error', 'JSON parse error: ' + jsonError.message);
                                // Fallback to text response
                                const textResult = await response.text();
                                        console.log('Text response received:', textResult);
                                        logToServer('fallback_text_response', 'Fallback text response: ' + textResult);
                                if (textResult.includes('success') || textResult.includes('dashboard')) {
                                    window.location.href = 'index.php';
                                } else {
                                    alert('Login failed. Please try again.');
                                }
                            }
                        } else {
                                    console.log('Response not OK. Status:', response.status);
                                    logToServer('login_response_not_ok', 'Login response not OK: ' + response.status);
                            alert('Login failed. Please try again.');
                        }
                            } catch (ajaxError) {
                                console.error('AJAX request failed:', ajaxError);
                                logToServer('ajax_request_failed', 'AJAX request failed: ' + ajaxError.message);
                                alert('AJAX request failed: ' + ajaxError.message);
                                return;
                            }
                            
                            console.log('Login process completed successfully');
                        
                    } catch (error) {
                        console.error('Contract transaction failed:', error);
                        logToServer('contract_transaction_failed', 'Contract transaction failed: ' + error.message);
                        
                            // Update status display
                            if (transactionStatusEl) {
                                transactionStatusEl.textContent = 'Failed ✗';
                                transactionStatusEl.className = 'status-error';
                            }
                            
                            // Provide specific error messages
                            let errorMessage = 'Contract transaction failed: ';
                            if (error.code === -32603) {
                                errorMessage += 'Internal JSON-RPC error. This usually means:\n\n';
                                errorMessage += '1. Hardhat network is not running\n';
                                errorMessage += '2. Contract is not deployed\n';
                                errorMessage += '3. Network configuration issue\n\n';
                                errorMessage += 'Please check that Hardhat is running and try again.';
                            } else if (error.code === -32601) {
                                errorMessage += 'Method not found. Contract may not be deployed correctly.';
                            } else if (error.code === -32000) {
                                errorMessage += 'Invalid request. Please check your MetaMask connection.';
                            } else {
                                errorMessage += error.message;
                            }
                            
                            alert(errorMessage);
                            return;
                        }
                    } catch (error) {
                        console.error('Contract interaction failed:', error);
                        logToServer('contract_interaction_failed', 'Contract interaction failed: ' + error.message);
                        alert('Contract interaction failed: ' + error.message);
                        return;
                    }
                });
            }
        });
    </script>
</body>
</html>
