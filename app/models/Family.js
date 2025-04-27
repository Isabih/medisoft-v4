const db = require('../config/db');

const Family = {
  async getAllFamilies() {
    const [rows] = await db.query('SELECT id FROM eligible_families WHERE eligibility IS NULL');
    return rows;
  },

  async updateFamilyInfo(id, info) {
    const {
      eligibility,
      amount_to_pay,
      number_of_members,
      paid,
      paid_percent,
      fam_reg_date,
      expire_reg_date
    } = info;
    
    const today = new Date().toISOString().split('T')[0];
    await db.query(`
      UPDATE eligible_families SET
        eligibility = ?,
        amount_to_pay = ?,
        number_of_members = ?,
        paid = ?,
        paid_percent = ?,
        fam_reg_date = ?,
        expire_reg_date = ?,
        checked_at = ?
      WHERE id = ?
    `, [eligibility, amount_to_pay, number_of_members, paid, paid_percent, fam_reg_date, expire_reg_date, today, id]);
  }
};

module.exports = Family;
