const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(id,name,nurse,date,diag,consu,conso,lab,med,amb){
    // console.log(typeof(lab))
    // console.log(lab.length)
    console.info(id,name,nurse,date,diag,consu,conso,lab,med,amb)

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
    
    await page.waitForTimeout(4000);
        
    console.log('New Page URL:', page.url());    
   
    const my_data = await page.$$eval('table tbody tr', (elements) => elements.map(e => ({
      his_name:e.querySelector('td:nth-child(1)').innerText,
      igitsina:e.querySelector('td:nth-child(2) span').innerText,
      button:e.querySelector('td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]').innerText,
      
  })))
   
   for(let i = 0; i < my_data.length; i++){

    if (my_data[i].his_name == 'Devothe Ingabire'){
    let tr_nbr = i+1;
    // await page.waitForSelector('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');      
    await page.waitForSelector('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');      
    await page.click('table tbody tr:nth-child('+tr_nbr+')'+' td:nth-child(7) button[data-tip="OPEN_PATIENT_VISIT"]');   
      
    await page.waitForTimeout(5000);
    
  
  
    break;
    

    }

   }
 
    
    // await browser.close();
    await browser.disconnect();
}
const myId = process.env.ID;
const nurse = process.env.NURSE;
const date = process.env.DATE;
const diag = process.env.DIAG;
const consu = JSON.parse(process.env.CONSU);
const conso = JSON.parse(process.env.CONSO);
const med = JSON.parse(process.env.MED);
const amb = JSON.parse(process.env.AMB);
const lab = JSON.parse(process.env.LAB);
run(myId,nurse,date,diag,consu,conso,lab,med,amb);