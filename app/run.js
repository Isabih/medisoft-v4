const fs = require('fs');
const puppeteer = require('puppeteer');
require('dotenv').config({ path: '.env_data' });

const FamilyModel = require('./models/familyModel'); // Adjust the path if needed
const MemberModel = require('./models/memberModel'); // Adjust the path if needed

async function run(id) {
    const jsonContent = fs.readFileSync('browserWSEndpoint.json');
    const jsonData = JSON.parse(jsonContent);
    const endpoint = jsonData.browserWSEndpoint;
    const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });
    const page = await browser.newPage();
    await page.setViewport({ width: 1600, height: 1080 });

    await page.goto('https://kwivuza.rssb.rw/rw/auth/login');
    await new Promise(resolve => setTimeout(resolve, 2000));

    await page.goto(page.url() + '?query=' + id);
    await new Promise(resolve => setTimeout(resolve, 2000));

    console.log('New Page URL:', page.url());

    const familyMembers = await page.$$eval('table tbody tr', (elements) =>
        elements.map((e) => ({
            names: e.querySelector('td:nth-child(1)').innerText,
            sex: e.querySelector('td:nth-child(2) span').innerText,
            insu_code: e.querySelector('td:nth-child(3)').innerText.replace(/\s/g, ""),
            Y_O_B: e.querySelector('td:nth-child(4)').innerText,
            consultation_date: e.querySelector('td:nth-child(5)').innerText,
            eligibility: e.querySelector('td:nth-child(6) span.pill').innerText,
        }))
    );

    const familyInfoList = await page.$$eval('.details-list.mt-4', (elements) =>
        elements.map((e) => ({
            id: e.querySelectorAll('.details-list__item p.details-list__item__value')[0].innerText.replace(/\s/g, ""),
            eligibility: e.querySelectorAll('.details-list__item p.details-list__item__value')[1].innerText,
            amount_to_pay: e.querySelectorAll('.details-list__item p.details-list__item__value')[2].innerText,
            number_of_members: e.querySelectorAll('.details-list__item p.details-list__item__value')[3].innerText,
            paid: e.querySelectorAll('.details-list__item p.details-list__item__value')[4].innerText,
            paid_percent: e.querySelectorAll('.details-list__item p.details-list__item__value')[5].innerText,
            fam_reg_date: e.querySelectorAll('.details-list__item p.details-list__item__value')[6].innerText,
            address: {
                province: e.querySelectorAll('.details-list__item p.details-list__item__value')[7].innerText.split(',')[0],
                district: e.querySelectorAll('.details-list__item p.details-list__item__value')[7].innerText.split(',')[1],
                sector: e.querySelectorAll('.details-list__item p.details-list__item__value')[7].innerText.split(',')[2],
                cell: e.querySelectorAll('.details-list__item p.details-list__item__value')[7].innerText.split(',')[3],
                village: e.querySelectorAll('.details-list__item p.details-list__item__value')[7].innerText.split(',')[4],
            },
        }))
    );

    const familyInfo = familyInfoList.length > 0 ? familyInfoList[0] : null;

    if (familyInfo) {
        // Insert family information into MySQL
        await FamilyModel.updateFamily(id, familyInfo);
        console.log('✅ Family info saved to database.');
    }

    if (familyMembers.length > 0) {
        for (const member of familyMembers) {
            const memberData = {
                chef_id: id,
                member_id: member.insu_code,
                names: member.names,
                sex: member.sex,
                Y_O_B: member.Y_O_B,
                eligibility: member.eligibility
            };
            await MemberModel.insertMember(memberData);
        }
        console.log('✅ Family members saved to database.');
    }

    await browser.disconnect();
}

const myId = process.env.ID;
run(myId);
