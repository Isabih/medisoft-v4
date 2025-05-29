const fs = require('fs');
const puppeteer = require('puppeteer');
require('dotenv').config({path:'.env_login'});

async function run(username, password){    
    const browser = await puppeteer.launch({headless:false, executablePath: 'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe'});
    //const browser = await puppeteer.launch({headless:false});
    const browserWSEndpoint = { browserWSEndpoint : await browser.wsEndpoint()};
    const page = await browser.newPage();
    await page.setViewport({ width: 1600, height: 1080 });
    await page.goto('https://kwivuza.rssb.rw/rw/auth/login');
  
    // await page.waitForNavigation();
  //   console.log('New Page URL:', page.url());
  
    // Select the second form on the page
    const formIndex = 1; // Index starts at 0
    const forms = await page.$$('form');
    const form = forms[formIndex];
  
    // Find the submit button or input field within the form
    // const submitButton = await form.$('input[type="submit"]');
    console.log(username,password);
    await page.type('input[name=phoneNumber]', username);
    await page.type('input[placeholder="Kodi ubonye kuri terephone"]', password);    
      
  //   await submitButton.focus();
    await page.keyboard.press('Enter');
  
    await page.waitForTimeout(5000);
    // await page.waitForNavigation();
        
    // await page.goto(page.url()+'?query=1196080003298034');
    // await page.waitForTimeout(5000);
    console.log('New Page URL:', page.url());
    // await page.waitForNavigation();      

    console.log(browserWSEndpoint)

    fs.writeFile('browserWSEndpoint.json', JSON.stringify(browserWSEndpoint,null,4), (err) => {
        if (err) throw err;
        console.log('browserWSEndpoint File saved');
    });

    // fs.writeFile('../scraping_clients/browserWSEndpoint.json', JSON.stringify(browserWSEndpoint,null,4), (err) => {
    //     if (err) throw err;
    //     console.log('browserWSEndpoint File saved');
    // });

    // fs.writeFile('../scrape/browserWSEndpoint.json', JSON.stringify(browserWSEndpoint,null,4), (err) => {
    //     if (err) throw err;
    //     console.log('browserWSEndpoint 1 File saved');
    // });
    
    // fs.writeFile('../scrape_data/browserWSEndpoint.json', JSON.stringify(browserWSEndpoint,null,4), (err) => {
    //     if (err) throw err;
    //     console.log('browserWSEndpoint 2 File saved');
    // });
    
    // fs.writeFile('../scrape_logout/browserWSEndpoint.json', JSON.stringify(browserWSEndpoint,null,4), (err) => {
    //     if (err) throw err;
    //     console.log('browserWSEndpoint 3 File saved');
    // });

    // await browser.close();
    await browser.disconnect();
}

const username = process.env.PHONE;
const password = process.env.PASSWORD;

run(username,password);
