<?php
echo "<h2>Contract Connection Test</h2>";

// Check if Hardhat network is running
$hardhatUrl = 'http://127.0.0.1:8545';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $hardhatUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h3>Hardhat Network Status</h3>";
if ($httpCode == 200) {
    echo "✅ Hardhat network is running on port 8545<br>";
} else {
    echo "❌ Hardhat network is not accessible (HTTP Code: $httpCode)<br>";
}

// Check deployment info
echo "<h3>Deployment Information</h3>";
if (file_exists('deployment-info.json')) {
    $deploymentInfo = json_decode(file_get_contents('deployment-info.json'), true);
    echo "Network: " . ($deploymentInfo['network'] ?? 'Unknown') . "<br>";
    echo "Contract Address: " . ($deploymentInfo['contractAddress'] ?? 'Unknown') . "<br>";
    echo "Deployer: " . ($deploymentInfo['deployer'] ?? 'Unknown') . "<br>";
    echo "Timestamp: " . ($deploymentInfo['timestamp'] ?? 'Unknown') . "<br>";
} else {
    echo "❌ deployment-info.json not found<br>";
}

// Check contract artifacts
echo "<h3>Contract Artifacts</h3>";
$artifactsPath = './artifacts/contracts/TenderSystem.sol/TenderSystem.json';
if (file_exists($artifactsPath)) {
    echo "✅ Contract artifacts found<br>";
    $artifacts = json_decode(file_get_contents($artifactsPath), true);
    echo "Contract Name: " . ($artifacts['contractName'] ?? 'Unknown') . "<br>";
    echo "ABI Length: " . (isset($artifacts['abi']) ? count($artifacts['abi']) : '0') . " methods<br>";
} else {
    echo "❌ Contract artifacts not found at: $artifactsPath<br>";
}

// Check if contract is accessible via RPC
echo "<h3>Contract RPC Test</h3>";
if ($httpCode == 200) {
    $rpcData = [
        'jsonrpc' => '2.0',
        'method' => 'eth_getCode',
        'params' => [$deploymentInfo['contractAddress'] ?? '0x0', 'latest'],
        'id' => 1
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $hardhatUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($rpcData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $rpcResponse = curl_exec($ch);
    curl_close($ch);
    
    if ($rpcResponse) {
        $rpcResult = json_decode($rpcResponse, true);
        if (isset($rpcResult['result']) && $rpcResult['result'] !== '0x') {
            echo "✅ Contract is deployed and accessible via RPC<br>";
            echo "Contract Code: " . substr($rpcResult['result'], 0, 66) . "...<br>";
        } else {
            echo "❌ Contract is not deployed or not accessible<br>";
        }
    } else {
        echo "❌ Failed to get RPC response<br>";
    }
}

echo "<h3>Next Steps</h3>";
echo "1. Ensure MetaMask is connected to Localhost 8545 network<br>";
echo "2. Check that the network Chain ID is 31337 (Hardhat default)<br>";
echo "3. Try the login process again<br>";

echo "<p><a href='login.php'>Back to Login</a></p>";
?>




