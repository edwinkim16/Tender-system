class TenderSystemWeb3 {
    constructor() {
        this.contract = null;
        this.account = null;
        this.contractAddress = null;
        this.isConnected = false;
    }

    // Connect to MetaMask
    async connectWallet() {
        try {
            // Check if MetaMask is installed
            if (typeof window.ethereum === 'undefined') {
                throw new Error('MetaMask is not installed. Please install MetaMask to continue.');
            }

            // Request account access
            const accounts = await window.ethereum.request({ 
                method: 'eth_requestAccounts' 
            });

            if (accounts.length === 0) {
                throw new Error('No accounts found. Please connect your MetaMask wallet.');
            }

            this.account = accounts[0];
            this.isConnected = true;

            // Listen for account changes
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    this.disconnect();
                } else {
                    this.account = accounts[0];
                }
            });

            // Listen for network changes
            window.ethereum.on('chainChanged', () => {
                window.location.reload();
            });

            console.log('Connected to MetaMask:', this.account);
            return this.account;

        } catch (error) {
            console.error('Error connecting to MetaMask:', error);
            throw error;
        }
    }

    // Disconnect from MetaMask
    disconnect() {
        this.account = null;
        this.isConnected = false;
        this.contract = null;
        console.log('Disconnected from MetaMask');
    }

    // Get current account
    getCurrentAccount() {
        return this.account;
    }

    // Check if wallet is connected
    isWalletConnected() {
        return this.isConnected && this.account !== null;
    }

    // Initialize contract
    async initializeContract(contractAddress, contractABI) {
        try {
            if (!this.isConnected) {
                throw new Error('Wallet not connected. Please connect MetaMask first.');
            }

            this.contractAddress = contractAddress;
            
            // Create Web3 instance
            const web3 = new Web3(window.ethereum);
            
            // Create contract instance
            this.contract = new web3.eth.Contract(contractABI, contractAddress);
            
            console.log('Contract initialized:', contractAddress);
            return true;

        } catch (error) {
            console.error('Error initializing contract:', error);
            throw error;
        }
    }

    // Register user on blockchain
    async registerUser(name, email, role) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const result = await this.contract.methods.registerUser(name, email, role).send({
                from: this.account,
                gas: 300000
            });

            console.log('User registered:', result);
            return result;

        } catch (error) {
            console.error('Error registering user:', error);
            throw error;
        }
    }

    // Create tender on blockchain
    async createTender(title, description, budget, deadline, category) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const result = await this.contract.methods.createTender(
                title, 
                description, 
                budget, 
                deadline, 
                category
            ).send({
                from: this.account,
                gas: 500000
            });

            console.log('Tender created:', result);
            return result;

        } catch (error) {
            console.error('Error creating tender:', error);
            throw error;
        }
    }

    // Submit bid on blockchain
    async submitBid(tenderId, bidAmount, proposalHash) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const result = await this.contract.methods.submitBid(
                tenderId, 
                bidAmount, 
                proposalHash
            ).send({
                from: this.account,
                gas: 400000
            });

            console.log('Bid submitted:', result);
            return result;

        } catch (error) {
            console.error('Error submitting bid:', error);
            throw error;
        }
    }

    // Evaluate bid on blockchain
    async evaluateBid(bidId, status) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const result = await this.contract.methods.evaluateBid(bidId, status).send({
                from: this.account,
                gas: 200000
            });

            console.log('Bid evaluated:', result);
            return result;

        } catch (error) {
            console.error('Error evaluating bid:', error);
            throw error;
        }
    }

    // Get user info from blockchain
    async getUserInfo(address) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const userInfo = await this.contract.methods.getUser(address).call({
                from: this.account
            });

            return userInfo;

        } catch (error) {
            console.error('Error getting user info:', error);
            throw error;
        }
    }

    // Get tender info from blockchain
    async getTenderInfo(tenderId) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const tenderInfo = await this.contract.methods.getTender(tenderId).call({
                from: this.account
            });

            return tenderInfo;

        } catch (error) {
            console.error('Error getting tender info:', error);
            throw error;
        }
    }

    // Get bid info from blockchain
    async getBidInfo(bidId) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const bidInfo = await this.contract.methods.getBid(bidId).call({
                from: this.account
            });

            return bidInfo;

        } catch (error) {
            console.error('Error getting bid info:', error);
            throw error;
        }
    }

    // Get vendor score from blockchain
    async getVendorScore(vendorAddress) {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const score = await this.contract.methods.getVendorScore(vendorAddress).call({
                from: this.account
            });

            return score;

        } catch (error) {
            console.error('Error getting vendor score:', error);
            throw error;
        }
    }

    // Get tender count from blockchain
    async getTenderCount() {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const count = await this.contract.methods.getTenderCount().call({
                from: this.account
            });

            return count;

        } catch (error) {
            console.error('Error getting tender count:', error);
            throw error;
        }
    }

    // Get bid count from blockchain
    async getBidCount() {
        try {
            if (!this.contract) {
                throw new Error('Contract not initialized');
            }

            const count = await this.contract.methods.getBidCount().call({
                from: this.account
            });

            return count;

        } catch (error) {
            console.error('Error getting bid count:', error);
            throw error;
        }
    }
}

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = TenderSystemWeb3;
} else {
    window.TenderSystemWeb3 = TenderSystemWeb3;
}
