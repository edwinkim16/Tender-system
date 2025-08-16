# Troubleshooting Guide - Contract Connection & Redirection Issues

## Quick Fix Steps

### 1. Start Hardhat Network
```bash
npx hardhat node
```
**Keep this terminal running!** The network must be active for contract interactions.

### 2. Verify Network Configuration
- **MetaMask Network**: Localhost 8545
- **Chain ID**: 31337 (0x7a69 in hex)
- **RPC URL**: http://127.0.0.1:8545

### 3. Test Contract Connection
Visit `test_contract_connection.php` to verify:
- Hardhat network is running
- Contract is deployed
- Contract is accessible via RPC

## Common Error Messages & Solutions

### Error: "Internal JSON-RPC error" (Code: -32603)

**Cause**: Hardhat network not running or contract not accessible

**Solutions**:
1. **Start Hardhat network**: `npx hardhat node`
2. **Check port 8545**: Ensure no other service is using this port
3. **Verify contract deployment**: Check `deployment-info.json`
4. **Restart MetaMask**: Sometimes MetaMask needs a refresh

### Error: "Method not found" (Code: -32601)

**Cause**: Contract not deployed or wrong address

**Solutions**:
1. **Redeploy contract**: `npx hardhat run deploy_contract.js --network localhost`
2. **Check artifacts**: Ensure `./artifacts/contracts/TenderSystem.sol/TenderSystem.json` exists
3. **Verify deployment info**: Check `deployment-info.json` has correct address

### Error: "Invalid request" (Code: -32000)

**Cause**: MetaMask configuration issue

**Solutions**:
1. **Check network**: Ensure connected to Localhost 8545
2. **Reset MetaMask**: Clear cache and reconnect
3. **Check account**: Ensure account is unlocked and has ETH

## Step-by-Step Resolution

### Step 1: Verify Hardhat Network
```bash
# Check if port 8545 is listening
netstat -an | findstr :8545

# Should show: TCP    127.0.0.1:8545         0.0.0.0:0              LISTENING
```

### Step 2: Check Contract Deployment
```bash
# Deploy contract if needed
npx hardhat run deploy_contract.js --network localhost
```

### Step 3: Verify MetaMask Configuration
1. Open MetaMask
2. Click network dropdown
3. Select "Localhost 8545" or add custom network:
   - **Network Name**: Localhost 8545
   - **New RPC URL**: http://127.0.0.1:8545
   - **Chain ID**: 31337
   - **Currency Symbol**: ETH

### Step 4: Test Contract Connection
1. Visit `test_contract_connection.php`
2. Verify all checks pass
3. Check console for any errors

### Step 5: Try Login Again
1. Connect MetaMask
2. Complete contract transaction
3. Check for proper redirection

## Debug Tools

### 1. Contract Connection Test
- **File**: `test_contract_connection.php`
- **Purpose**: Verify network, deployment, and RPC access

### 2. Session Test
- **File**: `test_session.php`
- **Purpose**: Verify session variables and role checking

### 3. Debug Viewer
- **File**: `debug-viewer.php`
- **Purpose**: Real-time debug log monitoring

### 4. Browser Console
- Check for JavaScript errors
- Look for contract interaction logs
- Verify network requests

## Network Configuration

### Hardhat Default Network
```javascript
// hardhat.config.js
networks: {
  localhost: {
    url: "http://127.0.0.1:8545",
    chainId: 31337
  }
}
```

### MetaMask Network Settings
- **Network Name**: Localhost 8545
- **RPC URL**: http://127.0.0.1:8545
- **Chain ID**: 31337
- **Currency Symbol**: ETH
- **Block Explorer**: (leave empty)

## Contract Verification

### 1. Check Contract Code
```bash
# Verify contract compiles
npx hardhat compile

# Check artifacts exist
ls -la artifacts/contracts/TenderSystem.sol/
```

### 2. Test Contract Methods
```bash
# Test verifyLogin method
npx hardhat console --network localhost
> const TenderSystem = await ethers.getContractFactory("TenderSystem")
> const contract = await TenderSystem.attach("CONTRACT_ADDRESS")
> await contract.verifyLogin()
```

### 3. Verify Deployment
```bash
# Check deployment info
cat deployment-info.json

# Should contain valid contract address and network info
```

## Common Issues & Solutions

### Issue: "Contract not found"
**Solution**: Redeploy contract using `deploy_contract.js`

### Issue: "Network not accessible"
**Solution**: Start Hardhat network with `npx hardhat node`

### Issue: "MetaMask not connecting"
**Solution**: Check network configuration and restart MetaMask

### Issue: "Transaction fails"
**Solution**: Ensure account has sufficient ETH and network is correct

### Issue: "Redirection not working"
**Solution**: Check session variables and role validation in `test_session.php`

## Testing Checklist

- [ ] Hardhat network running on port 8545
- [ ] Contract deployed and accessible
- [ ] MetaMask connected to Localhost 8545
- [ ] Account unlocked and has ETH
- [ ] Contract artifacts loaded successfully
- [ ] verifyLogin method executes without errors
- [ ] Session variables set correctly
- [ ] Role validation working
- [ ] Redirection to correct dashboard

## Getting Help

1. **Check debug logs**: `debug.log` file
2. **Use test scripts**: `test_contract_connection.php` and `test_session.php`
3. **Monitor console**: Browser developer tools
4. **Verify network**: Ensure Hardhat is running
5. **Check deployment**: Verify contract is deployed correctly

## Quick Commands

```bash
# Start network
npx hardhat node

# Deploy contract
npx hardhat run deploy_contract.js --network localhost

# Test contract
npx hardhat console --network localhost

# Check network status
netstat -an | findstr :8545
```




