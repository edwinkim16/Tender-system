// SPDX-License-Identifier: MIT
pragma solidity ^0.8.19;

contract TenderSystem {
    uint256 private _tenderIds = 0;
    uint256 private _bidIds = 0;
    
    enum UserRole { VENDOR, ADMIN, SUPER_ADMIN }
    enum TenderStatus { OPEN, CLOSED, AWARDED }
    enum BidStatus { PENDING, APPROVED, REJECTED }
    
    struct User {
        string name;
        string email;
        UserRole role;
        bool isApproved;
        bool exists;
        uint256 score;
        uint256 createdAt;
    }
    
    struct Tender {
        uint256 id;
        string title;
        string description;
        uint256 budget;
        uint256 deadline;
        string category;
        address createdBy;
        TenderStatus status;
        uint256 createdAt;
        uint256 totalBids;
    }
    
    struct Bid {
        uint256 id;
        uint256 tenderId;
        address vendorId;
        uint256 bidAmount;
        string proposalHash;
        BidStatus status;
        uint256 submittedAt;
    }
    
    mapping(address => User) public users;
    mapping(uint256 => Tender) public tenders;
    mapping(uint256 => Bid) public bids;
    mapping(uint256 => mapping(address => bool)) public hasBidOnTender;
    mapping(uint256 => address[]) public tenderBidders;
    
    event UserRegistered(address indexed userAddress, string name, string email, UserRole role);
    event UserApproved(address indexed userAddress, UserRole role);
    event TenderCreated(uint256 indexed tenderId, string title, uint256 budget, address indexed creator);
    event BidSubmitted(uint256 indexed bidId, uint256 indexed tenderId, address indexed vendor, uint256 amount);
    event BidEvaluated(uint256 indexed bidId, BidStatus status);
    event TenderAwarded(uint256 indexed tenderId, address indexed winner);
    
    modifier onlyRegistered() {
        require(users[msg.sender].exists, "User not registered");
        _;
    }
    
    modifier onlyApproved() {
        require(users[msg.sender].isApproved, "User not approved");
        _;
    }
    
    modifier onlyRole(UserRole role) {
        require(users[msg.sender].role == role, "Insufficient role");
        _;
    }
    
    modifier onlyTenderExists(uint256 tenderId) {
        require(tenders[tenderId].id != 0, "Tender does not exist");
        _;
    }
    
    modifier onlyTenderOpen(uint256 tenderId) {
        require(tenders[tenderId].status == TenderStatus.OPEN, "Tender not open");
        _;
    }
    
    modifier onlyTenderCreator(uint256 tenderId) {
        require(tenders[tenderId].createdBy == msg.sender, "Not tender creator");
        _;
    }
    
    constructor() {
        // Register deployer as super admin
        users[msg.sender] = User({
            name: "Super Admin",
            email: "admin@tender.com",
            role: UserRole.SUPER_ADMIN,
            isApproved: true,
            exists: true,
            score: 0,
            createdAt: block.timestamp
        });
    }
    
    function registerUser(string memory name, string memory email, UserRole role) external {
        require(!users[msg.sender].exists, "User already registered");
        require(role != UserRole.SUPER_ADMIN, "Cannot register as super admin");
        
        users[msg.sender] = User({
            name: name,
            email: email,
            role: role,
            isApproved: false,
            exists: true,
            score: 0,
            createdAt: block.timestamp
        });
        
        emit UserRegistered(msg.sender, name, email, role);
    }
    
    function approveUser(address userAddress) external onlyRole(UserRole.SUPER_ADMIN) {
        require(users[userAddress].exists, "User not found");
        require(!users[userAddress].isApproved, "User already approved");
        
        users[userAddress].isApproved = true;
        emit UserApproved(userAddress, users[userAddress].role);
    }
    
    function createTender(
        string memory title,
        string memory description,
        uint256 budget,
        uint256 deadline,
        string memory category
    ) external onlyApproved onlyRole(UserRole.ADMIN) {
        require(deadline > block.timestamp, "Deadline must be in the future");
        require(budget > 0, "Budget must be greater than 0");
        
        _tenderIds++;
        uint256 tenderId = _tenderIds;
        
        tenders[tenderId] = Tender({
            id: tenderId,
            title: title,
            description: description,
            budget: budget,
            deadline: deadline,
            category: category,
            createdBy: msg.sender,
            status: TenderStatus.OPEN,
            createdAt: block.timestamp,
            totalBids: 0
        });
        
        emit TenderCreated(tenderId, title, budget, msg.sender);
    }
    
    function submitBid(
        uint256 tenderId,
        uint256 bidAmount,
        string memory proposalHash
    ) external onlyApproved onlyRole(UserRole.VENDOR) onlyTenderExists(tenderId) onlyTenderOpen(tenderId) {
        require(bidAmount > 0, "Bid amount must be greater than 0");
        require(!hasBidOnTender[tenderId][msg.sender], "Already bid on this tender");
        require(block.timestamp < tenders[tenderId].deadline, "Tender deadline passed");
        
        _bidIds++;
        uint256 bidId = _bidIds;
        
        bids[bidId] = Bid({
            id: bidId,
            tenderId: tenderId,
            vendorId: msg.sender,
            bidAmount: bidAmount,
            proposalHash: proposalHash,
            status: BidStatus.PENDING,
            submittedAt: block.timestamp
        });
        
        hasBidOnTender[tenderId][msg.sender] = true;
        tenderBidders[tenderId].push(msg.sender);
        tenders[tenderId].totalBids++;
        
        emit BidSubmitted(bidId, tenderId, msg.sender, bidAmount);
    }
    
    function evaluateBid(uint256 bidId, BidStatus status) external onlyApproved onlyRole(UserRole.ADMIN) {
        require(bids[bidId].id != 0, "Bid does not exist");
        require(bids[bidId].status == BidStatus.PENDING, "Bid already evaluated");
        
        bids[bidId].status = status;
        
        // Update vendor score
        address vendor = bids[bidId].vendorId;
        if (status == BidStatus.APPROVED) {
            users[vendor].score++;
        } else if (status == BidStatus.REJECTED) {
            if (users[vendor].score > 0) {
                users[vendor].score--;
            }
        }
        
        emit BidEvaluated(bidId, status);
    }
    
    function awardTender(uint256 tenderId, address winner) external onlyApproved onlyRole(UserRole.ADMIN) onlyTenderCreator(tenderId) {
        require(tenders[tenderId].status == TenderStatus.OPEN, "Tender not open");
        require(hasBidOnTender[tenderId][winner], "Winner has not bid on this tender");
        
        tenders[tenderId].status = TenderStatus.AWARDED;
        emit TenderAwarded(tenderId, winner);
    }
    
    function closeTender(uint256 tenderId) external onlyApproved onlyRole(UserRole.ADMIN) onlyTenderCreator(tenderId) {
        require(tenders[tenderId].status == TenderStatus.OPEN, "Tender not open");
        tenders[tenderId].status = TenderStatus.CLOSED;
    }
    
    // View functions
    function getUser(address userAddress) external view returns (User memory) {
        return users[userAddress];
    }
    
    function getTender(uint256 tenderId) external view returns (Tender memory) {
        return tenders[tenderId];
    }
    
    function getBid(uint256 bidId) external view returns (Bid memory) {
        return bids[bidId];
    }
    
    function getTenderBidders(uint256 tenderId) external view returns (address[] memory) {
        return tenderBidders[tenderId];
    }
    
    function getTenderCount() external view returns (uint256) {
        return _tenderIds;
    }
    
    function getBidCount() external view returns (uint256) {
        return _bidIds;
    }
    
    function getVendorScore(address vendor) external view returns (uint256) {
        return users[vendor].score;
    }
    
    // Simple method for login verification - ANY address can call, NO restrictions
    function verifyLogin() external pure returns (string memory) {
        return "Login verified successfully";
    }
}
