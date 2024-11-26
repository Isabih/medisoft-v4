const fs = require('fs');
const puppeteer = require('puppeteer');

async function run(id,nurse,date,diag,consu,conso,lab,med,amb){
    // console.log(typeof(lab))
    console.log(lab.length)
    console.log(id,nurse,date,diag,consu,conso,lab,med,amb)
    const browser = await puppeteer.launch();
    const page = await browser.newPage();
    await page.goto('https://gerageza.rssb.rw/rw/auth/login');
  
  //   await page.waitForNavigation();
  //   console.log('New Page URL:', page.url());
  
    // Select the second form on the page
    const formIndex = 1; // Index starts at 0
    const forms = await page.$$('form');
    const form = forms[formIndex];
  
    // Find the submit button or input field within the form
    const submitButton = await form.$('input[type="submit"]');
    await page.type('input[name=phoneNumber]', '0791234567');
    await page.type('input[placeholder="Kodi ubonye kuri telephone"]', '12345');    
  
    // Focus on the submit button and press the "Enter" key to submit the form
  //   await submitButton.focus();
    await page.keyboard.press('Enter');
  
    // await page.waitForNavigation();
    await page.waitForTimeout(5000);

    await page.goto(page.url()+'?query=' + id);
    
    await page.waitForTimeout(5000);
    
    //     //     // await page.goto(page.url()+'?query=1196080003198045');
    //     //     // await page.goto(page.url()+'?query=1196080003298034');
    //     //     // await page.goto(page.url()+'?query=1195780024928082');
    // await page.goto(page.url()+'?query=' + id);
    console.log('New Page URL:', page.url());
    // await page.waitForNavigation();

    await page.click('button[data-tip="OPEN_PATIENT_VISIT"]');      
    await page.waitForTimeout(5000); // wait for 5 seconds   
        
    await page.click('label[for="out-patient"]');      
    await page.waitForTimeout(5000); // wait for 5 seconds      
  
  // // Use evaluate() to modify the DOM and remove the disabled attribute
  // await page.evaluate((input) => {
  //   input.removeAttribute('disabled');
  // }, inputElement);


    await page.type('select[name="healthPractitionerId"]', 'Clarisse Mwitende (Nurse a2)');    
    await page.waitForTimeout(5000); // wait for 5 seconds   
    
    await page.type('input[placeholder="Itariki yavuriweho"]', date);    
    await page.waitForTimeout(5000); // wait for 5 seconds       

    await page.click('.flex.items-center.w-full.justify-end .flex button');      
    await page.waitForTimeout(5000); // wait for 5 seconds 
    
    await page.type('input[placeholder="Shakisha izina ry\'uburwayi"]', diag);    
    await page.waitForTimeout(5000); // wait for 5 seconds       
        
    const ulElement = await page.$('ul[role="listbox"]');    
    await ulElement.$eval('li:nth-child(1)', li => li.click());
    await page.waitForTimeout(5000); // wait for 5 seconds   
    
    //  await page.$eval('input[type="checkbox"]', radio => { radio.checked = true; });      
    // await page.waitForTimeout(5000); // wait for 5 seconds   
    
    const btn = await page.$('.flex.items-center.w-full.justify-end .flex');  
    await btn.$eval('button:nth-child(2)', bn => bn.click());  
    await page.waitForTimeout(5000); // wait for 5 seconds 

    // for (let i = 0; i < med.length; i++) {
    //   await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', med[i]); 
    // }
       
    // await page.waitForTimeout(5000); // wait for 5 seconds   

    if(med.length>1){     
      med.forEach(async element => {
        await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', element);    
        await page.waitForTimeout(5000); // wait for 5 seconds   

        const div = await page.$('.results-container.pt-6');    
        await div.$eval('div:nth-child(1)', element => element.click());
        await page.waitForTimeout(5000); // wait for 5 seconds   

        await page.click('.w-full.flex.product-details-footer.items-center.justify-end.mt-2 button');
        await page.waitForTimeout(5000); // wait for 5 seconds   
      });
      
    }else{
      console.log('first')
    }
     
            

    // // await page.type('input[placeholder="Shakisha imiti n\'ibikoresho"]', 'Asp');    
    // // await page.waitForTimeout(5000); // wait for 5 seconds   

    const div1 = await page.$('.flex.items-center.w-full.justify-end');    
    await div1.$eval('button:nth-child(2)', p => p.click());
    await page.waitForTimeout(5000); // wait for 5 seconds    

    const next = await page.$('.flex.items-center.w-full.justify-end .flex');  
    await next.$eval('button:nth-child(2)', bn => bn.click());  
    await page.waitForTimeout(5000); // wait for 5 seconds  
    
    const next1 = await page.$('.mt-4.flex.flex-col.items-center.justify-center');  
    await next1.$eval('p:nth-child(2)', bn => console.log(bn.innerText));
    await page.waitForTimeout(5000); // wait for 5 seconds  
    
    // // Ese wohereje uyu murwayi kurindi vuriro?
    await page.screenshot({path: 'assets/abc.png', fullPage: true})
   
//     const familyMembers = await page.$$eval('tbody .table-row', (elements) => 
//     elements.map((e) => ({        
//         names: e.querySelector('.table-row .table-data.add-border p').innerText,
//         sex: e.querySelector('.table-row .table-data.add-border span.capitalize').innerText,
//         insu_code: e.querySelectorAll('.table-row td')[2].innerText.replace(/\s/g, ""),
//         Y_O_B: e.querySelectorAll('.table-row td')[3].innerText,
//         consultation_date: e.querySelectorAll('.table-row td')[4].innerText,
//         eligibility: e.querySelector('.table-row .table-data.add-border span.pill').innerText,       
//     }))    
//     );        

//     const familyInfo = await page.$$eval('.details-list.mt-4', (elements) => 
//     elements.map((e) => ({        
//         id: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[0].innerText.replace(/\s/g, ""),       
//         category: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[1].innerText,       
//         eligibility: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[2].innerText,       
//         amount_to_pay: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[3].innerText,       
//         number_of_members: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[4].innerText,       
//         paid: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[5].innerText,       
//         paid_percent: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[6].innerText,       
//         fam_reg_date: e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[7].innerText,
//         address: { 
//             province : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[0],
//             district : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[1],
//             sector : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[2],
//             cell : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[3],
//             village : e.querySelectorAll('.details-list.mt-4 .details-list__item p.details-list__item__value')[8].innerText.split(',')[4],
//         },       
//     }))    
//     );

// //     // // console.log(familyInfo);
    
//     // Save data to json file
//     fs.writeFile('assets/familyMembers.json', JSON.stringify(familyMembers,null,1), (err) => {
//         if (err) throw err;
//         console.log('familyMembers File saved');
//     });

//     fs.writeFile('assets/familyInfo.json', JSON.stringify(familyInfo,null,4), (err) => {
//         if (err) throw err;
//         console.log('familyInfo File saved');
//     });
    
    await browser.close();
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
// const lab = process.env.LAB.split(',');
// run(myId);
// const myId = 1196080003298034;
