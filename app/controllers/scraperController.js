const puppeteerUtils = require('../utils/puppeteerUtils');
const FamilyModel = require('../models/familyModel');
const MemberModel = require('../models/memberModel');

async function startScraper() {
    try {
        const families = await FamilyModel.getFamiliesToCheck();

        for (const family of families) {
            const id = family.id;
            console.log(`🔎 Scraping family: ${id}`);

            const { browser, page } = await puppeteerUtils.connectToBrowser();
            const { familyInfo, familyMembers } = await puppeteerUtils.scrapeFamilyInfo(page, id);

            if (familyInfo) {
                await FamilyModel.updateFamily(id, familyInfo);
            }

            if (familyMembers.length > 0) {
                for (const member of familyMembers) {
                    await MemberModel.insertMember(id, member);
                }
            }

            await browser.disconnect();
            console.log(`✅ Finished family: ${id}`);
        }
    } catch (err) {
        console.error("❌ Error during scraping:", err);
        throw err;
    }
}

module.exports = { startScraper };
