# Tender Management System with Blockchain Integration

A decentralized tender management system built with PHP, MySQL, and Ethereum smart contracts. Users must connect their MetaMask wallet before accessing the system.

## Features

- **Blockchain Integration**: All user activities are recorded on the Ethereum blockchain
- **MetaMask Authentication**: Users must connect MetaMask before creating accounts or logging in
- **Smart Contracts**: Automated tender creation, bid submission, and evaluation
- **User Roles**: Vendor, Admin, and Super Admin with different permissions
- **Recommendation Algorithm**: AI-powered tender recommendations based on vendor performance
- **Secure**: Built with OpenZeppelin contracts and best practices

## Prerequisites

- Node.js (v16 or higher)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- MetaMask browser extension
- Git

## Installation

### 1. Clone the Repository
```bash
git clone <repository-url>
cd tender-system-blockchain
```

### 2. Install Dependencies
```bash
npm install
```

### 3. Set Up Hardhat Development Environment
```bash
# Start local Ethereum network (19 accounts with 1000 ETH each)
yarn hardhat node
# or
npm run node
```

### 4. Deploy Smart Contracts
```bash
# In a new terminal
yarn hardhat run scripts/deploy.js --network localhost
# or
npm run deploy
```

### 5. Configure Database
- Create a MySQL database named `tender_system`
- Update `db.php` with your database credentials
- Import the database schema from `database.sql`

### 6. Configure MetaMask
- Open MetaMask
- Add network: `localhost:8545`
- Chain ID: `31337`
- Import one of the 19 accounts from the Hardhat output

## Usage

### Starting the System

1. **Start Hardhat Node** (Terminal 1):
```bash
npm run node
```

2. **Deploy Contracts** (Terminal 2):
```bash
npm run deploy
```

3. **Access the System**:
   - Open `frontend/metamask-connect.html` in your browser
   - Connect MetaMask
   - Continue to the main system

### Smart Contract Functions

#### User Management
- `registerUser(name, email, role)`: Register new user
- `approveUser(address)`: Approve user registration (Super Admin only)

#### Tender Management
- `createTender(title, description, budget, deadline, category)`: Create new tender (Admin only)
- `closeTender(tenderId)`: Close tender (Admin only)
- `awardTender(tenderId, winner)`: Award tender to winner (Admin only)

#### Bid Management
- `submitBid(tenderId, bidAmount, proposalHash)`: Submit bid (Vendor only)
- `evaluateBid(bidId, status)`: Evaluate bid (Admin only)

#### View Functions
- `getUser(address)`: Get user information
- `getTender(tenderId)`: Get tender details
- `getBid(bidId)`: Get bid information
- `getVendorScore(address)`: Get vendor performance score

## Project Structure

```
├── contracts/              # Smart contracts
│   └── TenderSystem.sol   # Main contract
├── scripts/               # Deployment scripts
│   └── deploy.js         # Contract deployment
├── frontend/             # Web3 integration
│   ├── web3.js          # Web3 class
│   └── metamask-connect.html # MetaMask connection page
├── admin/                # Admin panel
├── vendor/               # Vendor panel
├── superadmin/           # Super admin panel
├── assets/               # CSS and JavaScript
├── config/               # Configuration files
├── hardhat.config.js     # Hardhat configuration
└── package.json          # Dependencies
```

## Smart Contract Architecture

### User Roles
- **VENDOR (0)**: Can submit bids on tenders
- **ADMIN (1)**: Can create tenders and evaluate bids
- **SUPER_ADMIN (2)**: Can approve users and manage the system

### Tender Status
- **OPEN (0)**: Accepting bids
- **CLOSED (1)**: No longer accepting bids
- **AWARDED (2)**: Winner selected

### Bid Status
- **PENDING (0)**: Awaiting evaluation
- **APPROVED (1)**: Bid accepted
- **REJECTED (2)**: Bid rejected

## Recommendation Algorithm

The system automatically recommends tenders based on vendor performance:

- **High Score (≥3)**: Recommended high-value tenders (≥$100,000)
- **Low Score (≤0)**: Recommended low-value tenders (<$100,000)
- **Neutral Score (1-2)**: Recommended mix of tenders

## Security Features

- **Access Control**: Role-based permissions using modifiers
- **Reentrancy Protection**: Prevents reentrancy attacks
- **Input Validation**: Comprehensive parameter validation
- **Event Logging**: All actions logged as blockchain events

## Development

### Compile Contracts
```bash
npm run compile
```

### Run Tests
```bash
npm test
```

### Deploy to Testnet
```bash
npm run deploy:testnet
```

## Troubleshooting

### Common Issues

1. **MetaMask Connection Failed**
   - Ensure MetaMask is installed and unlocked
   - Check if you're connected to the correct network (localhost:8545)
   - Verify the account has sufficient ETH

2. **Contract Deployment Failed**
   - Check if Hardhat node is running
   - Verify network configuration in hardhat.config.js
   - Ensure account has sufficient ETH for gas

3. **Transaction Failed**
   - Check gas limits in the contract calls
   - Verify user permissions and role requirements
   - Check contract state and tender status

### Network Configuration

For local development, use these MetaMask settings:
- Network Name: `Hardhat Local`
- RPC URL: `http://127.0.0.1:8545`
- Chain ID: `31337`
- Currency Symbol: `ETH`

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For support and questions:
- Create an issue in the repository
- Check the documentation
- Review the smart contract code

## Roadmap

- [ ] Multi-chain support
- [ ] Advanced recommendation algorithms
- [ ] Mobile app integration
- [ ] API endpoints for external integrations
- [ ] Advanced analytics dashboard
