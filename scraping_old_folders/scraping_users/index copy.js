const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(name, password){
    const browser = await puppeteer.launch();
    const page = await browser.newPage();
    await page.goto('https://gerageza.rssb.rw/rw/auth/login');
    
    console.log("his_name: "+name+" his_pwd: "+password)
    
    await browser.close();
}
const name = process.env.NAME;
const password = process.env.PASSWORD;

run(name,password);
