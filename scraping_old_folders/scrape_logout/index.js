const fs = require('fs');
const puppeteer = require('puppeteer');

(async () => {
  const jsonContent = fs.readFileSync('browserWSEndpoint.json');
  const jsonData = JSON.parse(jsonContent);
  const endpoint = jsonData.browserWSEndpoint;
  // const browser = await puppeteer.launch({headless:false,executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
  // const browser = await puppeteer.launch({headless:false});
  const browser = await puppeteer.connect({ browserWSEndpoint:endpoint });
  const page = await browser.newPage();
  // Navigate to Google.com
  await page.goto('https://www.google.com');

  console.log(page.url());
  
  // Disconnect from the browser without closing it
  // await browser.disconnect();
  await browser.close();
})();
