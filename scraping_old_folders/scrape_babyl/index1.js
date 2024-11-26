const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(){
    const browser = await puppeteer.launch();
    const page = await browser.newPage();
    await page.goto('https://app.babyl.rw/admin/sign_in');
  
    await page.type('#portal_login_email', 'ckinyinyahealthcenter@yahoo.fr');
    await page.type('#portal_login_password', 'Babyl2038');    
    await page.click('input[type=submit]');    
  
    await page.waitForTimeout(5000);
    console.log('New Page URL:', page.url());   
    
    await browser.close();
}

run();
