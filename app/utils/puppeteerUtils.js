const puppeteer = require('puppeteer');
const fs = require('fs');
require('dotenv').config({ path: '.env_login' });

async function connectToBrowser() {
    let browser;
    let page;

    const browserWSEndpointFile = 'browserWSEndpoint.json';

    if (fs.existsSync(browserWSEndpointFile)) {
        const browserWSEndpoint = JSON.parse(fs.readFileSync(browserWSEndpointFile)).browserWSEndpoint;
        try {
            browser = await puppeteer.connect({ browserWSEndpoint });
            page = await browser.newPage();
            await page.setViewport({ width: 1600, height: 1080 });
        } catch (error) {
            console.log('🔌 Connection failed. Launching new browser...');
            browser = await puppeteer.launch({
                headless: false,
                executablePath: 'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe'
            });
            page = await browser.newPage();
            await page.setViewport({ width: 1600, height: 1080 });
        }
    } else {
        console.log('🔌 No session file found. Launching new browser...');
        browser = await puppeteer.launch({
            headless: false,
            executablePath: 'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe'
        });
        page = await browser.newPage();
        await page.setViewport({ width: 1600, height: 1080 });
    }

    return { browser, page };
}

async function scrapeFamilyInfo(page, id) {
    try {
        await page.goto('https://kwivuza.rssb.rw/rw/auth/login', { waitUntil: 'networkidle2' });
        await page.waitForTimeout(2000);

        await page.goto(page.url() + '?query=' + id);
        await page.waitForTimeout(2000);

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
                checked_at: new Date()
            }))
        );

        const familyInfo = familyInfoList.length > 0 ? familyInfoList[0] : null;

        return { familyInfo, familyMembers };

    } catch (error) {
        console.error('⚠️ Error scraping family info:', error);
        return { familyInfo: null, familyMembers: [] };
    }
}

module.exports = {
    connectToBrowser,
    scrapeFamilyInfo
};
