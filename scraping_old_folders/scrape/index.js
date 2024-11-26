const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(){
    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;
    // const browser = await puppeteer.launch({headless:false,executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
    // const browser = await puppeteer.launch({headless:false});
    const browser = await puppeteer.connect({ browserWSEndpoint:endpoint });
    const page = await browser.newPage();
    await page.goto('https://gerageza.rssb.rw/rw/households/search');
    await page.waitForTimeout(5000); // wait for 5 seconds
    // await page.waitForNavigation();
    // await browser.close();
    await browser.disconnect();

        // console.log('New Page URL:', page.url()); 
        return page.url();       
}

run();


run().then(result => {
    if(result == 'https://gerageza.rssb.rw/rw/auth/login'){
        console.log('b'); // Output
    }else{
        console.log(result)
    }
  });