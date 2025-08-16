const { ethers } = require("hardhat");

async function main() {
    console.log("Generating blocks on Hardhat network...");
    
    // Get signers
    const [signer1, signer2] = await ethers.getSigners();
    
    console.log("Signer 1:", signer1.address);
    console.log("Signer 2:", signer2.address);
    
    // Generate blocks by sending transactions
    console.log("\nGenerating blocks...");
    
    for (let i = 0; i < 5; i++) {
        try {
            // Send a small amount of ETH to create a block
            const tx = await signer1.sendTransaction({
                to: signer2.address,
                value: ethers.utils.parseEther("0.001")
            });
            
            console.log(`Block ${i + 1} created: ${tx.hash}`);
            
            // Wait for transaction to be mined
            await tx.wait();
            console.log(`Block ${i + 1} mined`);
            
        } catch (error) {
            console.error(`Error creating block ${i + 1}:`, error.message);
        }
    }
    
    // Get current block number
    const blockNumber = await ethers.provider.getBlockNumber();
    console.log(`\nCurrent block number: ${blockNumber}`);
    
    if (blockNumber > 0) {
        console.log("✅ Network is ready for transactions!");
        console.log("You can now try the login process.");
    } else {
        console.log("❌ Network still not ready. Try running this script again.");
    }
}

main()
    .then(() => process.exit(0))
    .catch((error) => {
        console.error("Script failed:", error);
        process.exit(1);
    });




