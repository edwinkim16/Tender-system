# 🚀 Blockchain Setup Guide for Tender Management System

## **Prerequisites**
- Node.js (v16 or higher) installed
- MetaMask browser extension installed
- Git installed

## **Step 1: Install Dependencies**
```bash
npm install
```

## **Step 2: Start Hardhat Local Network**
Open a terminal and run:
```bash
npm run node
```

This will start a local Ethereum network with:
- **19 accounts** with **1000 ETH each**
- Network running on `localhost:8545`
- Chain ID: `31337`

**Keep this terminal running!**

## **Step 3: Deploy Smart Contracts**
Open a **new terminal** and run:
```bash
npm run deploy
```

This will:
- Compile the smart contracts
- Deploy them to your local network
- Save deployment info to `deployment-info.json`

## **Step 4: Configure MetaMask**
1. **Open MetaMask** in your browser
2. **Add Network** with these settings:
   - Network Name: `Hardhat Local`
   - RPC URL: `http://127.0.0.1:8545`
   - Chain ID: `31337`
   - Currency Symbol: `ETH`
3. **Import Account**: Copy one of the private keys from the Hardhat terminal output

## **Step 5: Access the System**
1. Open `frontend/metamask-connect.html` in your browser
2. **Connect MetaMask** to the local network
3. Click **"Continue to System"**

## **Step 6: Test the Integration**
- **Login/Register**: Users must connect MetaMask first
- **Create Tenders**: Admins can create tenders on blockchain
- **Submit Bids**: Vendors can submit bids on blockchain
- **Evaluate Bids**: Admins can approve/reject bids

## **Available Commands**
```bash
npm run compile    # Compile smart contracts
npm run test       # Run tests
npm run node       # Start local network
npm run deploy     # Deploy contracts
```

## **Troubleshooting**

### **MetaMask Connection Issues**
- Ensure you're on the correct network (Hardhat Local)
- Check if the account has sufficient ETH
- Verify the RPC URL is correct

### **Contract Deployment Issues**
- Make sure Hardhat node is running
- Check if you have the correct network configuration
- Verify all dependencies are installed

### **Transaction Failures**
- Check gas limits in contract calls
- Ensure user has correct permissions
- Verify contract state and tender status

## **Network Information**
- **Local Network**: `http://127.0.0.1:8545`
- **Chain ID**: `31337`
- **Currency**: ETH
- **Accounts**: 19 pre-funded accounts
- **Balance**: 1000 ETH per account

## **Smart Contract Features**
- ✅ User registration and approval
- ✅ Tender creation and management
- ✅ Bid submission and evaluation
- ✅ Automated scoring system
- ✅ Role-based access control
- ✅ Event logging for all activities

## **Next Steps**
1. Test user registration and login
2. Create test tenders as admin
3. Submit test bids as vendor
4. Evaluate bids and test scoring
5. Explore the recommendation algorithm

## **Support**
If you encounter issues:
1. Check the console for error messages
2. Verify MetaMask network settings
3. Ensure Hardhat node is running
4. Check contract deployment status

---

**🎉 You're now ready to use the blockchain-powered Tender Management System!**
