const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(id,age,hisDate,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,amb){
    // console.log(typeof(lab))
    // console.log(lab.length)
    console.info(id,age,hisDate,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,amb)

    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
    await page.setViewport({ width: 1400, height: 1080 });
    await page.goto('https://gerageza.rssb.rw/rw/auth/login');
    await page.waitForTimeout(4000); 

    await page.goto(page.url()+'?query=' + id);
    // await page.goto('https://gerageza.rssb.rw/rw/patient-visits/new/508a83a1-aef0-481b-843d-55b06a679cc9?query=1196080003298034');
    // await page.waitForNavigation({ waitUntil: 'networkidle0' });
    
    await page.waitForTimeout(1000);
        
    console.log('New Page URL:', page.url());    
    
    const my_data = await page.$$eval('table tbody tr', (elements) => elements.map(e => ({
      his_name:e.querySelector('td:nth-child(1)').innerText,
      his_date:e.querySelector('td:nth-child(5)').innerText,
      igitsina:e.querySelector('td:nth-child(2) span').innerText,
      button:e.querySelector('td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]').innerText,      
  })))

  for(let i = 0; i < my_data.length; i++){
    
      if (my_data[i].his_date === hisDate){
      let tr_nbr = i+1;
      await page.waitForSelector('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');      
      await page.click('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');         
      await page.waitForTimeout(1000);        
    
      }
   
   }

   //checking the output
//    console.log(hisDate +"="+ my_data[0].his_date );
      
  await page.waitForTimeout(1000);
  await page.waitForSelector('label[for="out-patient"]');
  await page.click('label[for="out-patient"]');
  // try {
  //   await page.waitForSelector('label[for="out-patient"]');
  //   await page.click('label[for="out-patient"]');      
  //   console.log('Element loaded successfully!');
  // } catch (error) {
  //   console.log(`Element label[for="out-patient"] not found. Reloading page...`);
  //   await page.reload();
  //   await page.waitForSelector('label[for="out-patient"]');
  //   await page.click('label[for="out-patient"]');      
  //   console.log('Element loaded successfully after reload!');
  // }

    await page.waitForSelector('select[name="healthPractitionerId"]');    
    await page.type('select[name="healthPractitionerId"]', nurse);    
    await page.waitForTimeout(1000); // wait for 5 seconds   
    
    await page.waitForSelector('input[placeholder="Itariki yavuriweho"]');    
    await page.type('input[placeholder="Itariki yavuriweho"]', date);    
    await page.waitForTimeout(1000); // wait for 5 seconds       
    
      // // Listen for the dialog event
      // page.on('dialog', async dialog => {
      //   console.log(dialog.message());
      //   await dialog.dismiss();
      // });    

    await page.waitForSelector('.flex.items-center.w-full.justify-end .flex button');      
    await page.click('.flex.items-center.w-full.justify-end .flex button');      
    // await page.waitForTimeout(5000); // wait for 5 seconds 
    
        if(diag.length == 1){
          await page.waitForSelector('input[placeholder="Shakisha izina ry\'uburwayi"]');        
          await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', diag[0]);    
          await page.waitForTimeout(1000); // wait for 5 seconds       

          await page.evaluate(() => {
            const ulElement = document.querySelector('ul[role="listbox"]');
            const li = ulElement.querySelector('li:nth-child(1)');
            if (li) {
              li.click();
            }
          });    
          await page.waitForTimeout(1000); // wait for 5 seconds   
        }
        else{

            for (let i = 0; i < diag.length; i++) {

            await page.waitForSelector('input[placeholder="Shakisha izina ry\'uburwayi"]');        
            await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', diag[i]);    
            await page.waitForTimeout(1000); // wait for 5 seconds       

            await page.evaluate(() => {
              const ulElement = document.querySelector('ul[role="listbox"]');
              const li = ulElement.querySelector('li:nth-child(1)');
              if (li) {
                li.click();
              }
            });    
            await page.waitForTimeout(1000);

            await page.waitForSelector('div.w-full.flex.items-center.py-4.cursor-pointer');
            await page.click('div.w-full.flex.items-center.py-4.cursor-pointer');
            await page.waitForTimeout(1000);
            
             

          }
        
          
        }
      
    
    await page.waitForSelector('#referral-1');
    await page.click('#referral-1');
    await page.waitForTimeout(1000); // wait for 5 seconds   

    await page.waitForSelector('input[placeholder="Injiza izina ry\'ivuriro"]');    
    await page.type('input[placeholder="Injiza izina ry\'ivuriro"]', 'chk');    
    await page.waitForTimeout(1000); // wait for 5 seconds  
    
    await page.waitForSelector('#referral-3');
    await page.click('#referral-3');
    await page.waitForTimeout(1000); // wait for 5 seconds   
    // await page.screenshot({path: 'assets/1a.png', fullPage: true})    
    const btn = await page.$('.flex.items-center.w-full.justify-end .flex');  
    await btn.$eval('button:nth-child(2)', bn => bn.click());  
    await page.waitForTimeout(1000); // wait for 5 seconds   
    
    if(med.length > 0){     
        for (let i = 0; i < med.length; i++) {
        await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', med[i]);    
        await page.waitForTimeout(1000); // wait for 5 seconds 
        
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.type('input[placeholder="Umubare"]', ""+med[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000); // wait for 5 seconds   
      };      
    }  

    if(consu.length > 0){     
        for (let i = 0; i < consu.length; i++) {
        await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', consu[i]);    
        await page.waitForTimeout(1000); // wait for 5 seconds          
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000); // wait for 5 seconds   
      };      
    }

    if(conso.length > 0){     
        for (let i = 0; i < conso.length; i++) {
        await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', conso[i]);    
        await page.waitForTimeout(1000); // wait for 5 seconds          
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.type('input[placeholder="Umubare"]', ""+conso[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000); // wait for 5 seconds   
      };      
    }

    if(amb.length > 0){     
        for (let i = 0; i < amb.length; i++) {
        await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', amb[i]);    
        await page.waitForTimeout(1000); // wait for 5 seconds          
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.type('input[placeholder="Umubare"]', ""+amb[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000); // wait for 5 seconds   
      };      
    }
  
    await page.waitForSelector('.flex.items-center.w-full.justify-end');
    const div1 = await page.$('.flex.items-center.w-full.justify-end');    
    await div1.$eval('button:nth-child(2)', p => p.click());
    await page.waitForTimeout(1000); // wait for 5 seconds    
    // await page.screenshot({path: 'assets/abcd.png', fullPage: true})
     
    await page.waitForSelector('.sc-bczRLJ.crANko.ml-3.btn.btn--primary');
    await page.click('.sc-bczRLJ.crANko.ml-3.btn.btn--primary');
    await page.waitForTimeout(1000); // wait for 5 seconds  
     
    const voucher =  await page.$eval('.mt-1.text-2xl.text-document-dark.font-segoe-semibold', el => el.innerText);
    console.log(voucher); // test
    
    fs.writeFile('../scraping_clients/voucher.txt', voucher, (err) => {
      if (err) throw err;
      console.log('Voucher saved !');
  });
    await page.waitForTimeout(1000); // wait for 5 seconds          
    // await page.screenshot({path: 'assets/abc.png', fullPage: true})
   
            console.log('The End !');
    // await browser.close();
    await browser.disconnect();
}
const myId = process.env.ID;
const age = process.env.AGE;
const hisDate = process.env.hisDate;
const ref = process.env.REF;
const nurse = process.env.NURSE;
const date = process.env.DATE;
const diag = JSON.parse(process.env.DIAG);
const name = JSON.parse(process.env.NAME);
const consu = JSON.parse(process.env.CONSU);
const conso = JSON.parse(process.env.CONSO);
const med = JSON.parse(process.env.MED);
const hosp = JSON.parse(process.env.HOSP);
const amb = JSON.parse(process.env.AMB);
const lab = JSON.parse(process.env.LAB);
run(myId,age,hisDate,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,amb);
//jason
// {
//   "name": "scraping_clients",
//   "version": "1.0.0",
//   "description": "",
//   "main": "index.js",
//   "scripts": {
//       "start": "set ID=1196080003298034 && set AGE=29 && set NAME=[\"Jackson Niyibikora\"] && set DATE=2023-04-06 && set NURSE=Sebudandi Deogratias && set MED=[{\"description\":\"AAS 500MG CP\",\"quantity\":\"2\"}] && set DIAG=[\"Asthma\",\"Rheumatic heart disease\"] && set CONSU=[] && set LAB=[\"Albummune\",\"GS Rhesus\"] && set ACT=[\"\\tdepo provera Mussa\"] && set CONSO={\"name_consommable\":\"AMBALAGE\",\"quantity\":\"2\"} && set REF=[] && set HOSP=[] && set AMB=[] && node index.js"
//   },
//   "keywords": [],
//   "author": "",
//   "license": "ISC",
//   "dependencies": {
//       "puppeteer": "^19.8.3"
//   }
// }