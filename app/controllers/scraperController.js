const puppeteer = require('puppeteer');
const Family = require('../models/Family');
const Member = require('../models/Member');
const dayjs = require('dayjs');
const fs = require('fs');
require('dotenv').config({ path: '.env_data' });

async function scrapeFamily(id, browser, attempt = 1) {
  const page = await browser.newPage();
  try {
    await page.setViewport({ width: 1600, height: 1080 });
    await page.goto('https://kwivuza.rssb.rw/rw/auth/login', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    await page.goto(page.url() + '?query=' + id, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);

    const familyMembers = await page.$$eval('table tbody tr', (elements) =>
      elements.map((e) => ({
        names: e.querySelector('td:nth-child(1)')?.innerText || '',
        sex: e.querySelector('td:nth-child(2) span')?.innerText || '',
        insu_code: e.querySelector('td:nth-child(3)')?.innerText.replace(/\s/g, "") || '',
        Y_O_B: e.querySelector('td:nth-child(4)')?.innerText || '',
        eligibility: e.querySelector('td:nth-child(6) span.pill')?.innerText || '',
      }))
    );

    const familyInfo = await page.$$eval('.details-list.mt-4', (elements) =>
      elements.map((e) => ({
        id: e.querySelectorAll('.details-list__item p.details-list__item__value')[0]?.innerText.replace(/\s/g, "") || '',
        eligibility: e.querySelectorAll('.details-list__item p.details-list__item__value')[1]?.innerText || '',
        amount_to_pay: e.querySelectorAll('.details-list__item p.details-list__item__value')[2]?.innerText || '',
        number_of_members: e.querySelectorAll('.details-list__item p.details-list__item__value')[3]?.innerText || '',
        paid: e.querySelectorAll('.details-list__item p.details-list__item__value')[4]?.innerText || '',
        paid_percent: e.querySelectorAll('.details-list__item p.details-list__item__value')[5]?.innerText || '',
        fam_reg_date: e.querySelectorAll('.details-list__item p.details-list__item__value')[6]?.innerText || '',
        address: e.querySelectorAll('.details-list__item p.details-list__item__value')[7]?.innerText || '',
      }))
    );

    if (familyInfo.length === 0) {
      return null;
    }

    return {
      familyInfo: familyInfo[0],
      familyMembers
    };

  } catch (error) {
    console.error(`Error scraping family ${id} (attempt ${attempt}):`, error.message);

    if (attempt < 3) {
      console.log(`🔁 Retrying family ${id} (Attempt ${attempt + 1})...`);
      await page.close();
      return await scrapeFamily(id, browser, attempt + 1);
    }

    return null;
  } finally {
    await page.close();
  }
}

async function runScraper() {
  const endpoint = process.env.BROWSER_WSE;
  const browser = await puppeteer.connect({ browserWSEndpoint: endpoint });

  const families = await Family.getAllFamilies();
  const concurrency = 5;
  let processed = 0;
  const total = families.length;

  const chunks = [];
  for (let i = 0; i < families.length; i += concurrency) {
    chunks.push(families.slice(i, i + concurrency));
  }

  for (const chunk of chunks) {
    await Promise.all(chunk.map(async (family) => {
      console.log(`🔎 Scraping family ID: ${family.id}`);

      const data = await scrapeFamily(family.id, browser);
      if (!data) {
        console.log(`❌ No data found for ID: ${family.id}`);
        fs.appendFileSync('errors.log', `Failed to scrape ID: ${family.id}\n`);
        return;
      }

      const today = dayjs();
      const currentYear = today.year();
      const expireYear = today.month() >= 6 ? currentYear + 1 : currentYear;
      const expireDate = dayjs(`${expireYear}-06-30`).format('YYYY-MM-DD');
      const checkedAt = today.format('YYYY-MM-DD');

      await Family.updateFamilyInfo(family.id, {
        eligibility: data.familyInfo.eligibility,
        amount_to_pay: data.familyInfo.amount_to_pay,
        number_of_members: data.familyInfo.number_of_members,
        paid: data.familyInfo.paid,
        paid_percent: data.familyInfo.paid_percent,
        fam_reg_date: data.familyInfo.fam_reg_date,
        expire_reg_date: expireDate,
        checked_at: checkedAt
      });

      await Member.insertMembers(family.id, data.familyMembers);

      processed++;
      console.log(`✅ Updated family ${family.id} | Progress: ${processed}/${total}`);
    }));

    await new Promise(resolve => setTimeout(resolve, 1000));
  }

  await browser.disconnect();
  console.log('🎉 Scraping completed successfully!');
}

module.exports = { runScraper };
