const hre = require("hardhat");

async function main() {
  console.log("Deploying TenderSystem contract...");

  // Get the contract factory
  const TenderSystem = await hre.ethers.getContractFactory("TenderSystem");
  
  // Deploy the contract
  const tenderSystem = await TenderSystem.deploy();
  
  // Wait for deployment to finish
  await tenderSystem.deployed();

  console.log("TenderSystem deployed to:", tenderSystem.address);
  
  // Get deployment info
  const [deployer] = await hre.ethers.getSigners();
  console.log("Deployed by:", deployer.address);
  
  // Verify the contract is working
  const tenderCount = await tenderSystem.getTenderCount();
  console.log("Initial tender count:", tenderCount.toString());
  
  // Get deployer info
  const deployerInfo = await tenderSystem.getUser(deployer.address);
  console.log("Deployer role:", deployerInfo.role);
  console.log("Deployer approved:", deployerInfo.isApproved);
  
  console.log("Deployment completed successfully!");
  console.log("Contract address:", tenderSystem.address);
  console.log("Network:", hre.network.name);
  
  // Save deployment info for frontend
  const deploymentInfo = {
    network: hre.network.name,
    contractAddress: tenderSystem.address,
    deployer: deployer.address,
    timestamp: new Date().toISOString()
  };
  
  // Write to file
  const fs = require('fs');
  fs.writeFileSync(
    'deployment-info.json', 
    JSON.stringify(deploymentInfo, null, 2)
  );
  
  console.log("Deployment info saved to deployment-info.json");
}

// Handle errors
main()
  .then(() => process.exit(0))
  .catch((error) => {
    console.error(error);
    process.exit(1);
  });
