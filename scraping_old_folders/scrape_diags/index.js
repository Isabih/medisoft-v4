const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(id,nurse,date,diag){
    // console.log(typeof(lab))
    // console.log(lab.length)
    console.info(id,nurse,date,diag)

<<<<<<< HEAD
    const jsonContent = fs.readFileSync('../../scrape_login/browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent)
    const endpoint = jsonData.browserWSEndpoint;
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
    await page.setViewport({ width: 1400, height: 580 });
    await page.goto('https://kwivuza.rssb.rw/rw/auth/login');
=======
    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
    await page.setViewport({ width: 1600, height: 1080 });
    await page.goto('https://gerageza.rssb.rw/rw/auth/login');
>>>>>>> 7829558a5cc7486a37ac66c0fda19518da1a44c2
    await page.waitForTimeout(4000); 

    await page.goto(page.url()+'?query=' + id);
    // await page.goto('https://gerageza.rssb.rw/rw/patient-visits/new/508a83a1-aef0-481b-843d-55b06a679cc9?query=1196080003298034');
    // await page.waitForNavigation({ waitUntil: 'networkidle0' });
    
    await page.waitForTimeout(4000);
        
    console.log('New Page URL:', page.url());    

    await page.waitForSelector('button[data-tip="OPEN_PATIENT_VISIT"]');      
    await page.click('button[data-tip="OPEN_PATIENT_VISIT"]');      
    // await page.waitForTimeout(5000); // wait for 5 seconds   
<<<<<<< HEAD
  // try {
    await page.waitForSelector('label[for="out-patient"]');
    await page.click('label[for="out-patient"]');      
    console.log('Element loaded successfully!');
  // } catch (error) {
  //   console.log(`Element label[for="out-patient"] not found. Reloading page...`);
  //   await page.reload();
  //   await page.waitForSelector('label[for="out-patient"]');
  //   await page.click('label[for="out-patient"]');      
  //   console.log('Element loaded successfully after reload!');
  // }

    // await page.waitForSelector('select[name="healthPractitionerId"]'); 
    // await page.click('select[name="healthPractitionerId"]');    
    // await page.type('select[name="healthPractitionerId"]', 'F');    
    await page.waitForTimeout(2000); // wait for 5 seconds   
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
=======
  try {
    await page.waitForSelector('label[for="out-patient"]');
    await page.click('label[for="out-patient"]');      
    console.log('Element loaded successfully!');
  } catch (error) {
    console.log(`Element label[for="out-patient"] not found. Reloading page...`);
    await page.reload();
    await page.waitForSelector('label[for="out-patient"]');
    await page.click('label[for="out-patient"]');      
    console.log('Element loaded successfully after reload!');
  }

    await page.waitForSelector('select[name="healthPractitionerId"]');    
    await page.type('select[name="healthPractitionerId"]', nurse);    
    await page.waitForTimeout(5000); // wait for 5 seconds   
>>>>>>> 7829558a5cc7486a37ac66c0fda19518da1a44c2
    
    await page.waitForSelector('input[placeholder="Itariki yavuriweho"]');    
    await page.type('input[placeholder="Itariki yavuriweho"]', date);    
    // await page.waitForTimeout(5000); // wait for 5 seconds       
    
      // // Listen for the dialog event
      // page.on('dialog', async dialog => {
      //   console.log(dialog.message());
      //   await dialog.dismiss();
      // });    

      await page.waitForSelector('.flex.items-center.w-full.justify-end .flex button');      
      await page.click('.flex.items-center.w-full.justify-end .flex button');      
      // await page.waitForTimeout(5000); // wait for 5 seconds 

      const combi = fs.readFileSync('combination.json');
      const combo = JSON.parse(combi);
      // console.log(combo[0]);

      for(let i = 0; i < combo.length; i++){    
    
    await page.waitForSelector('input[placeholder="Shakisha izina ry\'uburwayi"]');    
    await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', combo[i]);    
<<<<<<< HEAD
    await page.waitForTimeout(1000); // wait for 5 seconds          
=======
    await page.waitForTimeout(500); // wait for 5 seconds          
>>>>>>> 7829558a5cc7486a37ac66c0fda19518da1a44c2

  const diags = await page.$$eval('ul[role="listbox"]', (elements) => 
    elements.map((e) => ({        
      // diag:e.querySelectorAll('li')
      diag: Array.from(e.querySelectorAll('li'), (li) => li.textContent)       
    }))    
    );

    console.log(diags[0]['diag'],combo[i]);

    // Save data to json file
    // fs.writeFile('diags.json', JSON.stringify(diags,null,1), (err) => {
      if(diags[0]['diag'].length===0){}else{
    fs.appendFile('diags.json', JSON.stringify(diags[0]['diag'],null,1), (err) => {
        if (err) throw err;
        console.log('diags File saved !');
    });
  }
    
    await page.mouse.move(10, 10);    
    await page.mouse.click(10, 10);
  }
   
    // console.log('The End !');
    // await browser.close();
    await browser.disconnect();
}
const myId = process.env.ID;
<<<<<<< HEAD
// const nurse = process.env.NURSE;
const nurse = JSON.parse(process.env.NURSE);
=======
const nurse = process.env.NURSE;
>>>>>>> 7829558a5cc7486a37ac66c0fda19518da1a44c2
const date = process.env.DATE;
const diag = process.env.DIAG;
// const consu = JSON.parse(process.env.CONSU);
// const conso = JSON.parse(process.env.CONSO);
// const med = JSON.parse(process.env.MED);
// const amb = JSON.parse(process.env.AMB);
// const lab = JSON.parse(process.env.LAB);
run(myId,nurse,date,diag);