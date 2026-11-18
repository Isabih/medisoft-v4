const fs = require('fs');
const puppeteer = require('puppeteer');

(async () => {
  const jsonContent = fs.readFileSync('browserWSEndpoint.json');
  const jsonData = JSON.parse(jsonContent);
  const endpoint = jsonData.browserWSEndpoint;
  const browser = await puppeteer.connect({ browserWSEndpoint:endpoint });
  // const page = await browser.newPage();  
  // await page.goto('https://www.google.com');
  // console.log(page.url());    
  await browser.close();
})();
