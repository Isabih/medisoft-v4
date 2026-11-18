// app/models/familyModel.js

const db = require('../database');

// Fetch eligible families from the database
async function getFamiliesToCheck() {
    const [rows] = await db.query('SELECT id FROM eligible_families WHERE checked_at = "0000-00-00"');
    return rows;
}

// Update family info into the database
async function updateFamily(id, familyData) {
    const sql = `
        UPDATE eligible_families SET 
            eligibility = ?, 
            amount_to_pay = ?, 
            number_of_members = ?, 
            paid = ?, 
            paid_percent = ?, 
            fam_reg_date = ?, 
            checked_at = CURRENT_DATE 
        WHERE id = ?
    `;

    const params = [
        familyData.eligibility,
        familyData.amount_to_pay,
        familyData.number_of_members,
        familyData.paid,
        familyData.paid_percent,
        familyData.fam_reg_date,
        id
    ];

    await db.query(sql, params);
}

module.exports = { 
  getFamiliesToCheck, 
  updateFamily 
};
