const fs = require('fs');
const puppeteer = require('puppeteer');
require('dotenv').config({path:'.env_data'});

async function run(id){
    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
    await page.setViewport({ width: 1600, height: 1080 });
    await page.goto('https://kwivuza.rssb.rw/rw/auth/login');
    await page.waitForTimeout(2000); 

    await page.goto(page.url()+'?query=' + id);
    
    await page.waitForTimeout(2000);
    
    //     //     // await page.goto(page.url()+'?query=1196080003198045');
    //     //     // await page.goto(page.url()+'?query=1196080003298034');
    //     //     // await page.goto(page.url()+'?query=1195780024928082');   
    console.log('New Page URL:', page.url());    
    
    const familyMembers = await page.$$eval('table tbody tr', (elements) => 
    elements.map((e) => ({        
        names: e.querySelector('td:nth-child(1)').innerText,
        sex: e.querySelector('td:nth-child(2) span').innerText,
        insu_code: e.querySelector('td:nth-child(3)').innerText.replace(/\s/g, ""),
        Y_O_B: e.querySelector('td:nth-child(4)').innerText,
        consultation_date: e.querySelectorAll('td:nth-child(5)').innerText,
        eligibility: e.querySelector('td:nth-child(6) span.pill').innerText,       
    }))    
    );            

    // console.log(familyMembers);
     // Save data to json file
     fs.writeFile('assets/familyMembers.json', JSON.stringify(familyMembers,null,1), (err) => {
        if (err) throw err;
        console.log('familyMembers File saved');
    });

    const familyInfo = await page.$$eval('.details-list.mt-4', (elements) => 
    elements.map((e) => ({                
        id: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[0].innerText.replace(/\s/g, ""),       
        // category: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[1].innerText,       
        eligibility: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[1].innerText,       
        amount_to_pay: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[2].innerText,       
        number_of_members: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[3].innerText,       
        paid: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[4].innerText,       
        paid_percent: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[5].innerText,       
        fam_reg_date: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[6].innerText,
        address: { 
            province : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText.split(',')[0],
            district : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText.split(',')[1],
            sector : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText.split(',')[2],
            cell : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText.split(',')[3],
            village : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText.split(',')[4],
        },       
    }))    
    );    
    
   

    fs.writeFile('assets/familyInfo.json', JSON.stringify(familyInfo,null,4), (err) => {
        if (err) throw err;
        console.log('familyInfo File saved');
    });
    
    // await browser.close();
    await browser.disconnect();
    // await page.disconnect();
}
const myId = process.env.ID;
// const myId = 1196080003298034;
run(myId);
