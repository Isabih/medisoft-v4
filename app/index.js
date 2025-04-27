const scraperController = require("./controllers/scraperController");

async function main() {
  try {
    console.log("🚀 Starting Scraper...");
    await scraperController.startScraper();
  } catch (err) {
    console.error("❌ Scraper crashed:", err);
  }
}

main();
