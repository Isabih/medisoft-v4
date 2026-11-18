import puppeteer from 'puppeteer';

(async () => {
  const browser = await puppeteer.launch({ headless: "new", args: ['--no-sandbox'] });
  const page = await browser.newPage();
  
  page.on('console', msg => console.log('BROWSER CONSOLE:', msg.text()));
  page.on('pageerror', error => console.log('BROWSER ERROR:', error.message, '\nSTACK:', error.stack));
  page.on('requestfailed', request => console.log('FAILED REQUEST:', request.url(), request.failure().errorText));

  await page.goto('http://localhost/hie/hivcare/index_app.html', { waitUntil: 'networkidle0' });
  
  console.log('Final URL:', page.url());
  
  await browser.close();
})();
