const fs = require("fs");
const puppeteer = require("puppeteer");
const scraperController = require("./controllers/scraperController");
require("dotenv").config({ path: ".env_login" });

async function loginAndGetPage() {
  const username = process.env.PHONE;
  const password = process.env.PASSWORD;

  const browser = await puppeteer.launch({
    headless: false,
    executablePath: "C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe",
  });

  const page = await browser.newPage();
  await page.setViewport({ width: 1600, height: 1080 });
  await page.goto("https://kwivuza.rssb.rw/rw/auth/login");

  await page.type("input[name=phoneNumber]", username);
  await page.type('input[placeholder="Kodi ubonye kuri terephone"]', password);

  await page.keyboard.press("Enter");
  await new Promise(resolve => setTimeout(resolve, 5000));

  console.log("✅ Logged in!");

  // Save WebSocket endpoint
  const browserWSEndpoint = { browserWSEndpoint: await browser.wsEndpoint() };
  fs.writeFileSync('browserWSEndpoint.json', JSON.stringify(browserWSEndpoint, null, 4));
  console.log("✅ browserWSEndpoint saved!");

  // Update LOGGED=1 inside .env_login
  let envContent = fs.readFileSync('.env_login', 'utf-8');
  envContent = envContent.replace(/LOGGED\s*=\s*0/, 'LOGGED=1');
  fs.writeFileSync('.env_login', envContent);
  console.log("✅ LOGGED updated to 1 in .env_login");

  return { browser, page };
}


async function connectToExistingBrowser() {
  const jsonContent = fs.readFileSync('browserWSEndpoint.json');
  const jsonData = JSON.parse(jsonContent);
  const endpoint = jsonData.browserWSEndpoint;

  const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
  const page = await browser.newPage();
  await page.setViewport({ width: 1600, height: 1080 });

  console.log("✅ Connected to existing browser!");

  return { browser, page };
}

async function main() {
  try {
    let browser, page;

    if (process.env.LOGGED === '1') {
      console.log("🔵 Skipping login, connecting to existing browser...");
      ({ browser, page } = await connectToExistingBrowser());
    } else {
      console.log("🟠 Logging in...");
      ({ browser, page } = await loginAndGetPage());
    }

    await scraperController.startScraper(page);

    console.log("✅ Scraper finished!");
  } catch (error) {
    console.error("❌ Scraper crashed:", error);
  }
}

main();
