const { ethers } = require("hardhat");

async function main() {
    console.log("Mining blocks on Hardhat network...");
    
    // Mine empty blocks to get the network ready
    for (let i = 0; i < 10; i++) {
        try {
            // Mine a block
            await ethers.provider.send("evm_mine");
            console.log(`Block ${i + 1} mined`);
        } catch (error) {
            console.error(`Error mining block ${i + 1}:`, error.message);
        }
    }
    
    // Get current block number
    const blockNumber = await ethers.provider.getBlockNumber();
    console.log(`\nCurrent block number: ${blockNumber}`);
    
    if (blockNumber > 0) {
        console.log("✅ Network is ready for transactions!");
        console.log("You can now try the login process.");
    } else {
        console.log("❌ Network still not ready.");
    }
}

main()
    .then(() => process.exit(0))
    .catch((error) => {
        console.error("Script failed:", error);
        process.exit(1);
    });




