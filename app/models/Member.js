const db = require('../config/db');

const Member = {
  async insertMembers(chef_id, members) {
    for (const m of members) {
      await db.query(`
        INSERT INTO eligible_members (chef_id, member_id, names, sex, Y_O_B, eligibility)
        VALUES (?, ?, ?, ?, ?, ?)
      `, [chef_id, m.insu_code, m.names, m.sex, parseInt(m.Y_O_B), m.eligibility]);
    }
  }
};

module.exports = Member;
