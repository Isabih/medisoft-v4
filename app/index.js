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

  return { browser, page };
}

async function main() {
  try {
    const { browser, page } = await loginAndGetPage();

    await scraperController.startScraper(page);

    await browser.close();
    console.log("✅ Scraper finished and browser closed.");
  } catch (error) {
    console.error("❌ Scraper crashed:", error);
  }
}

main();
