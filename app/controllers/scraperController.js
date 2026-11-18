const puppeteerUtils = require("../utils/puppeteerUtils");
const FamilyModel = require("../models/familyModel");
const MemberModel = require("../models/memberModel");

async function startScraper(page) {
  const families = await FamilyModel.getFamiliesToCheck();

  for (const family of families) {
    const id = family.id;
    console.log(`🔎 Scraping family: ${id}`);

    const { familyInfo, familyMembers } = await puppeteerUtils.scrapeFamilyInfo(page, id);

    if (familyInfo) {
      await FamilyModel.updateFamily(id, familyInfo);
      console.log(`✅ Family ${id} saved`);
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
      console.log(`✅ Members of family ${id} saved`);
    }
  }
}

module.exports = { startScraper };
