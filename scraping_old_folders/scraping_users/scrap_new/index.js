 // intall npm i puppeteer
 
 const fs = require('fs');
 
 const puppeteer = require('puppeteer');
 
 async function run(med_date,med) {
     
     var tot=0;
     var tot_amont = 0;
 
 
     const browser = await puppeteer.launch({headless: false });
     const page = await browser.newPage();
     await page.goto('https://gerageza.rssb.rw/rw/auth/login');
 
     const formIndex = 1;
     const forms = await page.$$('form');
     const form = forms[formIndex];
 
     const submitButton = await form.$('input[type="submit"]');
     await page.type('input[name=phoneNumber]', '0791234567');
     await page.type('input[placeholder="Kodi ubonye kuri telephone"]', '12345'); 
 
     await page.keyboard.press('Enter');
     await page.waitForTimeout(5000);
     
     
     const selList = await page.$('.w-full ul[class="tab-list"]');    
     await selList.$eval('li:nth-child(4)', li => li.click());
     await page.waitForTimeout(5000);   
 
     await page.click('.flex.items-center.justify-between.mb-3 button');
     await page.waitForTimeout(5000);
 
     
  
     
     for(let i = 0; i < med.length; i++){
         await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', ""+med[i].description+"");    
         await page.waitForTimeout(5000); 
 
         const div = await page.$('.results-container.pt-6');
         if(med[i].description == 'paracetamol 500mg tablet'){
             await div.$eval('div:nth-child(2)', element => element.click()); 
         } 
         else{
             await div.$eval('div:nth-child(1)', element => element.click());
         }   
         
         await page.waitForTimeout(5000);
 
         await page.type('input[placeholder="Umubare"]', ""+med[i].received+"");  
         await page.type('input[placeholder="Igiciro (RWF)"]',""+med[i].unit_price+"");
 
         await page.click('.flex.w-full.mt-3 button');
         await page.waitForTimeout(5000);
 
         tot=med[i].received*med[i].unit_price
         tot_amont += tot;
 
 
     }
 
     
     await page.focus('[placeholder="Itariki byaguriweho"]');
     await page.keyboard.type(''+med_date+'');
     await page.waitForTimeout(5000);
   
    await page.click('input[placeholder="Igiciro cya byose"]');
    await page.waitForTimeout(5000);
     await page.type('input[placeholder="Igiciro cya byose"]',""+tot_amont+"");
     await page.waitForTimeout(5000);
 
     await page.click('.flex.items-center.w-full.justify-end button');

     const content ="successfully saved";
    fs.writeFile('content.json', JSON.stringify(content,null,4), (err) => {
        console.log('content File saved');
    });

    await page.waitForTimeout(5000);
     

    await page.screenshot({path: 'examples.png', fullPage: true})
    
 
 
     await browser.close();
 }
 
 
 const med_date = process.env.DATE;
 const med = JSON.parse(process.env.MED);
 
 run(med_date,med);