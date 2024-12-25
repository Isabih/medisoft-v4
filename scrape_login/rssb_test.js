const fs = require('fs');
const puppeteer = require('puppeteer');
const fetch = require('node-fetch');
require('dotenv').config({path:'.env_rssb_test'});

// async function run(clients){
//       // console.log('Type: '+typeof(clients))
//       console.log(clients[0]["ID"])
async function run(cid,id,age,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,act,amb,act){         
    // console.log(typeof(lab))
    // console.log(lab.length)
    // console.info(hosp);
    // console.info(hosp[0].act);
    // console.info(hosp[0].quantity);
    // console.info(hosp[1][0]);
    // console.info(hosp[1][1]);
    console.info(id,age,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,amb,act)

    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;    
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
	try{
    await page.setViewport({ width: 1400, height: 980 });
    // await page.goto('https://kwivuza.rssb.rw/rw/auth/login');
    // await page.waitForTimeout(2000); 
    // await page.waitForNavigation({ waitUntil: 'networkidle2' });
    await page.goto('https://kwivuza.rssb.rw/rw/households/search?query=' + id);    
    await page.waitForTimeout(3000);        
    console.log('New Page URL:', page.url());        
    const my_data = await page.$$eval('table tbody tr', (elements) => elements.map(e => ({
      his_name:e.querySelector('td:nth-child(1)').innerText,
      igitsina:e.querySelector('td:nth-child(2) span').innerText,
      //button:e.querySelector('td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]').innerText,      
  })))

  for(let i = 0; i < my_data.length; i++){    
      if (my_data[i].his_name === name[0]){
        let tr_nbr = i+1;
        await page.waitForSelector('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');      
        await page.click('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');         
        await page.waitForTimeout(1000);
      }    
   }
      
//   try {
    if(hosp.length > 0){
        await page.waitForSelector('label[for="in-patient"]');
        await page.click('label[for="in-patient"]');      
        await page.waitForTimeout(2000);
    }else{
        await page.waitForSelector('label[for="out-patient"]');
        await page.click('label[for="out-patient"]');
        await page.waitForTimeout(2000);
    }
//     console.log('Element loaded successfully!');
//   } catch (error) {
//     console.log(`Element label[for="out-patient"] not found. Reloading page...`);
//     await page.reload();
//     await page.waitForSelector('label[for="out-patient"]');
//     await page.click('label[for="out-patient"]');      
//     console.log('Element loaded successfully after reload!');
//   }

    const selectElement = await page.$('select[name="healthPractitionerId"]'); // replace with your select element selector
    const optionElements = await selectElement.$$('option');
    for (const option of optionElements) {
      const text = await option.evaluate((node) => node.innerText);
      if (text.split(' (').includes(nurse[0])) { 
        const value = await option.evaluate((node) => node.value);
        await page.select('select[name="healthPractitionerId"]', value);
        break;
      }
    }

    // await page.waitForSelector('select[name="healthPractitionerId"]');    
    // await page.type('select[name="healthPractitionerId"]', nurse);    
    // await page.waitForTimeout(1000);    
    
    if(hosp.length > 0){
      await page.waitForSelector('#headlessui-menu-button-11');    
      await page.click('#headlessui-menu-button-11');    
      await page.waitForSelector('#headlessui-menu-items-20'); 
      await page.waitForSelector('#headlessui-menu-items-20 .rdp-table');           
      const [years, months, days] = hosp[1][0].split('-').map(Number);
      console.log(`Parsed date: Day=${days}, Month=${months}, Year=${years}`);

      await page.$$eval('#headlessui-menu-items-20 .rdp-table .rdp-tbody', (elements, days) =>
        elements.flatMap((e) =>
          Array.from(e.querySelectorAll('.rdp-cell .rdp-day')).map((dayButtons) => {              
            if (dayButtons.innerText === days.toString()) {
              dayButtons.click(); 
            }
          })
        ),
        days
      );     
       
      await page.waitForSelector('#headlessui-menu-button-10');    
      await page.click('#headlessui-menu-button-10');    
      await page.waitForSelector('#headlessui-menu-items-14'); 
      await page.waitForSelector('.rdp-table');           
      const [yearz, monthz, dayz] = hosp[1][1].split('-').map(Number);
      console.log(`Parsed date: Day=${dayz}, Month=${monthz}, Year=${yearz}`);

      await page.$$eval('#headlessui-menu-items-14 .rdp-table .rdp-tbody', (elements, dayz) =>
        elements.flatMap((e) =>
          Array.from(e.querySelectorAll('.rdp-cell .rdp-day')).map((dayButtonz) => {              
            if (dayButtonz.innerText === dayz.toString()) {
              dayButtonz.click(); 
            }
          })
        ),
        dayz
      );   
    }else{
        await page.waitForSelector('#headlessui-menu-button-7');    
        await page.click('#headlessui-menu-button-7');    
        await page.waitForSelector('#headlessui-menu-items-10'); 
        await page.waitForSelector('.rdp-table');           
        const [year, month, day] = date.split('-').map(Number);
        // console.log(`Parsed date: Day=${day}, Month=${month}, Year=${year}`);

        await page.$$eval('.rdp-tbody', (elements, day) =>
          elements.flatMap((e) =>
            Array.from(e.querySelectorAll('.rdp-cell .rdp-day')).map((dayButton) => {              
              if (dayButton.innerText === day.toString()) {
                dayButton.click(); 
              }
            })
          ),
          day
        ); 
    }   
    
      // // Listen for the dialog event
      // page.on('dialog', async dialog => {
      //   console.log(dialog.message());
      //   await dialog.dismiss();
      // });    

    await page.waitForSelector('.flex.items-center.w-full.justify-end .flex button');      
    await page.click('.flex.items-center.w-full.justify-end .flex button');      
    // await page.waitForTimeout(5000);  
    
    if(diag.length > 0){
    //   await page.waitForSelector('input[placeholder="Shakisha izina ry\'uburwayi"]');        
    //   await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', diag[0]);    
    //   await page.waitForTimeout(1000);   
    //   await page.evaluate(() => {
    //     const ulElement = document.querySelector('ul[role="listbox"]');
    //     const li = ulElement.querySelector('li:nth-child(1)');
    //     if (li) {
    //       li.click();
    //     }
    //   });    
    //   await page.waitForTimeout(1000);    
    // }
    // else{
        for (let i = 0; i < diag.length; i++) {
          await page.waitForSelector('input[placeholder="Shakisha izina ry\'uburwayi"]');        
          await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', diag[i]);    
          await page.waitForTimeout(2000);   
          await page.evaluate(() => {
            const ulElement = document.querySelector('ul[role="listbox"]');
            const li = ulElement.querySelector('li:nth-child(1)');
            if (li) {
              li.click();
            }
          });    
          await page.waitForTimeout(2000);
          await page.waitForSelector('div.w-full.flex.items-center.py-4.cursor-pointer');
          await page.click('div.w-full.flex.items-center.py-4.cursor-pointer');
          await page.waitForTimeout(2000);                 
      }          
    }
    
      if(ref.length > 0){
        await page.waitForSelector('#referral-1');
        await page.click('#referral-1');
        await page.waitForTimeout(1000);    

        await page.waitForSelector('input[placeholder="Injiza izina ry\'ivuriro"]');    
        await page.type('input[placeholder="Injiza izina ry\'ivuriro"]', ref[0]);    
        await page.waitForTimeout(1000);   
      }
      
      // if (name[0].toUpperCase().indexOf('BEBE ') !== -1) {
      //   await page.waitForSelector('#referral-3');
      //   await page.click('#referral-3');
      //   await page.waitForTimeout(1000);
      // }

      if(age <= 3){
        await page.waitForSelector('#referral-3');
        await page.click('#referral-3');
        await page.waitForTimeout(1000);    
      } 

    const btn = await page.$('.flex.items-center.w-full.justify-end .flex');  
    await btn.$eval('button:nth-child(2)', bn => bn.click());  
    await page.waitForTimeout(1000);    
    
    if(med.length > 0){     
        for (let i = 0; i < med.length; i++) {
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', med[i].description);    
        await page.waitForTimeout(2000);  
        
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.focus('input[placeholder="Umubare"]'); 
        await page.keyboard.press('Backspace'); 
        await page.type('input[placeholder="Umubare"]', ""+med[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000);    
      };      
    }  

    if(consu.length > 0){     
        for (let i = 0; i < consu.length; i++) {
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', consu[i]);    
        await page.waitForTimeout(2000);      
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000);    
      };      
    }

    if(lab.length > 0){     
        for (let i = 0; i < lab.length; i++) {
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', lab[i]);    
        await page.waitForTimeout(2000);      
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000);    
      };      
    }

    if(hosp.length > 0){             
      for (let i = 0; i < hosp.length; i++) {        
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', hosp[0].act);    
        await page.waitForTimeout(2000);      
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
              console.log('ok now:'+i);      
          // await page.type('input[placeholder="Umubare"]', hosp[0].quantity);         
            await page.focus('.text-segoe-regular.outline-none.flex-1');
            for (let j = 0; j < 10; j++) {
              await page.keyboard.press('Backspace');
            }
            await page.type('.text-segoe-regular.outline-none.flex-1', hosp[1][i]);  
          
          await page.waitForTimeout(1000);
          await page.click('.sc-gKAaxO.fYMyWj.button-text.mt-3.btn.btn--primary.btn--sm');          
        }  
      // await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
      // await page.waitForTimeout(1000);        
    }

    if(conso.length > 0){     
      for (let i = 0; i < conso.length; i++) {        
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', conso[i].name_consommable);    
        await page.waitForTimeout(2000);      
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.focus('input[placeholder="Umubare"]'); 
        await page.keyboard.press('Backspace');               
        await page.type('input[placeholder="Umubare"]', ""+conso[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000);       
      }
    }

    if(amb.length > 0){     
        for (let i = 0; i < amb.length; i++) {
        await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', amb[i].act);    
        await page.waitForTimeout(2000);      
              await page.waitForSelector('.results-container.pt-6');
              await page.evaluate(() => {
                const ulE = document.querySelector('.results-container.pt-6');
                const lis = ulE.querySelector('div:nth-child(1)');
                if (lis) {
                  lis.click();
                }
              });
        await page.focus('input[placeholder="Umubare"]'); 
        await page.keyboard.press('Backspace');       
        await page.type('input[placeholder="Umubare"]', ""+amb[i].quantity+"");  
        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(1000);    
      };      
    }

    if(act.length > 0){     
      for (let i = 0; i < act.length; i++) {
      await page.type('input[placeholder="Imiti, ibikoresho na serivise"]', act[i]);    
      await page.waitForTimeout(2000);      
            await page.waitForSelector('.results-container.pt-6');
            await page.evaluate(() => {
              const ulE = document.querySelector('.results-container.pt-6');
              const lis = ulE.querySelector('div:nth-child(1)');
              if (lis) {
                lis.click();
              }
            });
      await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
      await page.waitForTimeout(1000);    
    };      
  }
  
    await page.waitForSelector('.flex.items-center.w-full.justify-end');
    const div1 = await page.$('.flex.items-center.w-full.justify-end');    
    await div1.$eval('button:nth-child(2)', p => p.click());
    await page.waitForTimeout(1000);         
     
    await page.waitForSelector('.sc-gKAaxO.fYMyWj.ml-3.btn.btn--primary');
    await page.click('.sc-gKAaxO.fYMyWj.ml-3.btn.btn--primary');
    await page.waitForTimeout(1000);   
     
    let voucher=0;
    const voucher1 =  await page.$eval('.mt-1.text-2xl.text-document-dark.font-segoe-semibold', el => el.innerText);
    console.log(voucher1); // test
    // if(voucher1=='_'){}
    // console.log(voucher2); // test    
    if(voucher1=='_'){
      const voucher2 =  await page.$eval('.mt-1.text-sm.text-gray-500', el => el.innerText);
      const regex = /#\d+/; // Regular expression to match the '#' followed by one or more digits
      const match = voucher2.match(regex);
      if (match) {
        voucher = match[0].substring(1); // Extract the number by removing the '#'
        console.log('Reference Number:', voucher); // Output: Reference Number:
      }
    }else{
      voucher=voucher1;
    }    
    
    fs.writeFile('voucher.txt', voucher, (err) => {
      if (err) throw err;
      console.log('Voucher saved !');
    });
        ///       
        const url = `http://localhost/medisoft/scrape_login/sendingtest.php?client_id=${cid}&id=${id}&age=${age}&name=${encodeURIComponent(name)}&date=${date}&nurse=${encodeURIComponent(JSON.stringify(nurse))}&med=${encodeURIComponent(JSON.stringify(med))}&diag=${encodeURIComponent(JSON.stringify(diag))}&consu=${encodeURIComponent(JSON.stringify(consu))}&lab=${encodeURIComponent(JSON.stringify(lab))}&act=${encodeURIComponent(JSON.stringify(act))}&conso=${encodeURIComponent(JSON.stringify(conso))}&ref=${encodeURIComponent(JSON.stringify(ref))}&hosp=${encodeURIComponent(JSON.stringify(hosp))}&amb=${encodeURIComponent(JSON.stringify(amb))}&voucher=${voucher}`;      

        try {
          const response = await fetch(url);
          const data = await response.text();
          console.log(data);
        } catch (error) {
          console.error(error);
        }
        ///
    await page.waitForTimeout(1000);  
	await page.close();
    //console.log('here we are !');
 
  }catch(error){    
    const errorMessage = error.stack.split('\n')[0] + error.stack.split('\n')[4];    
    console.log(errorMessage); 
    fs.writeFile('error.txt', errorMessage, (err) => {
      if (err) throw err;
      // console.log('Voucher saved !');
      // break;
    });   
	await page.close();
	//console.log('here we go !');
  }  
}

async function runInLoop() {    
    const url = `http://localhost/medisoft/scrape_login/getnumber.php`;      
        try {
          const response = await fetch(url);
          const data = await response.text();
          console.log(data);
          for(let i=1;i<=data;i++){      
            const clients = process.env[`client${i}`];            
            const cId = JSON.parse(clients)[0]['CLIENT_ID'];
            const myId = JSON.parse(clients)[0]['ID'];
            const age = JSON.parse(clients)[0]['AGE'];
            const date = JSON.parse(clients)[0]['DATE'];
            const nurse = JSON.parse(clients)[0]['NURSE'];
            const ref = JSON.parse(clients)[0]['REF'];
            const diag = JSON.parse(clients)[0]['DIAG'];
            const name = JSON.parse(clients)[0]['CNAME'];
            const consu = JSON.parse(clients)[0]['CONSU'];
            const conso = JSON.parse(clients)[0]['CONSO'];
            const med = JSON.parse(clients)[0]['MED'];
            const hosp = JSON.parse(clients)[0]['HOSP'];
            const act = JSON.parse(clients)[0]['ACT'];
            const amb = JSON.parse(clients)[0]['AMB'];
            const lab = JSON.parse(clients)[0]['LAB'];  
            // const act = JSON.parse(process.env.ACT);          
            if(diag!=''){
              await run(cId,myId,age,name,nurse,date,diag,consu,conso,lab,med,ref,hosp,act,amb,act);
            }
      }
        } catch (error) {
          console.error(error);
        }      
}

runInLoop();