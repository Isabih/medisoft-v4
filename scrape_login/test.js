const puppeteer = require('puppeteer');

(async () => {
  const browser = await puppeteer.launch();
  const page1 = await browser.newPage();
  const page2 = await browser.newPage();

  // Do something with page1 and page2

  // Close page1
  await page1.close();

  // Close page2
  await page2.close();

  // Close the browser when you're done
  await browser.close();
})();
