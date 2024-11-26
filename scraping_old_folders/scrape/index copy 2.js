// const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(){
    // console.log(id);    
    // const browser = await puppeteer.launch({headless:false,executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
    const browser = await puppeteer.launch({headless:false});
    const page = await browser.newPage();
    await page.goto('http://localhost/registers/homex.php');
    await page.waitForTimeout(5000); // wait for 5 seconds
    // await page.waitForNavigation();
    await browser.close();

        // console.log('New Page URL:', page.url()); 
        return page.url();   
    
}


// async function running(id){
//     // console.log(id);    
//     const browser = await puppeteer.launch();
//     const page = await browser.newPage();
//     await page.goto('https://kwivuza.rssb.rw/rw/households/search');
//     await page.waitForNavigation();
    
//     const formIndex = 1; // Index starts at 0
//     const forms = await page.$$('form');
//     const form = forms[formIndex];
  
//     // Find the submit button or input field within the form
//     const submitButton = await form.$('input[type="submit"]');
//     await page.type('input[name=phoneNumber]', '0788825827');
//     await page.type('input[placeholder="Kodi ubonye kuri telephone"]', '77830');    
  
//     // Focus on the submit button and press the "Enter" key to submit the form
//   //   await submitButton.focus();
//     await page.keyboard.press('Enter');  
//     await page.waitForNavigation();
// console.log(page.url());
//     await page.goto(page.url()+'?query=' + id);    
    // await page.waitForTimeout(5000);               
   
    // const familyMembers = await page.$$eval('tbody .table-row', (elements) => 
    // elements.map((e) => ({        
    //     names: e.querySelector('.table-row .table-data.add-border p').innerText,
    //     sex: e.querySelector('.table-row .table-data.add-border span.capitalize').innerText,
    //     insu_code: e.querySelectorAll('.table-row td')[2].innerText.replace(/\s/g, ""),
    //     Y_O_B: e.querySelectorAll('.table-row td')[3].innerText,
    //     consultation_date: e.querySelectorAll('.table-row td')[4].innerText,
    //     eligibility: e.querySelector('.table-row .table-data.add-border span.pill').innerText,       
    // }))    
    // );    

    // const familyInfo = await page.$$eval('.details-list.mt-4', (elements) => 
    // elements.map((e) => ({        
    //     id: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[0].innerText.replace(/\s/g, ""),       
    //     category: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[1].innerText,       
    //     eligibility: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[2].innerText,       
    //     amount_to_pay: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[3].innerText,       
    //     number_of_members: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[4].innerText,       
    //     paid: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[5].innerText,       
    //     paid_percent: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[6].innerText,       
    //     fam_reg_date: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText,
    //     address: { 
    //         province : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[0],
    //         district : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[1],
    //         sector : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[2],
    //         cell : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[3],
    //         village : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[4],
    //     },       
    // }))    
    // );

    // // console.log(familyInfo);
    
    // // Save data to json file
    // fs.writeFile('assets/familyMembers.json', JSON.stringify(familyMembers,null,1), (err) => {
    //     if (err) throw err;
    //     console.log('familyMembers File saved');
    // });

    // fs.writeFile('assets/familyInfo.json', JSON.stringify(familyInfo,null,4), (err) => {
    //     if (err) throw err;
    //     console.log('familyInfo File saved');
    // });
    
    // await browser.close();
// }
// const myId = process.env.MY_ENV_VARIABLE;
// run(myId);
run();


run().then(result => {
    if(result == 'http://localhost/registers/login.php'){
        console.log('b'); // Output
    }else{
        console.log(result)
    }
  });