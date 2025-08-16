const { ethers } = require("hardhat");

async function main() {
    console.log("Deploying TenderSystem contract...");
    
    // Get the contract factory
    const TenderSystem = await ethers.getContractFactory("TenderSystem");
    
    // Deploy the contract
    const tenderSystem = await TenderSystem.deploy();
    
    // Wait for deployment to finish
    await tenderSystem.deployed();
    
    console.log("TenderSystem deployed to:", tenderSystem.address);
    
    // Get deployer address
    const [deployer] = await ethers.getSigners();
    console.log("Deployed by:", deployer.address);
    
    // Test the verifyLogin method
    try {
        const result = await tenderSystem.verifyLogin();
        console.log("verifyLogin test result:", result);
    } catch (error) {
        console.error("Error testing verifyLogin:", error);
    }
    
    // Save deployment info
    const deploymentInfo = {
        network: "localhost",
        contractAddress: tenderSystem.address,
        deployer: deployer.address,
        timestamp: new Date().toISOString()
    };
    
    const fs = require('fs');
    fs.writeFileSync('deployment-info.json', JSON.stringify(deploymentInfo, null, 2));
    console.log("Deployment info saved to deployment-info.json");
    
    console.log("Deployment completed successfully!");
}

main()
    .then(() => process.exit(0))
    .catch((error) => {
        console.error("Deployment failed:", error);
        process.exit(1);
    });




