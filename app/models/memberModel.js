const db = require('../database');

async function insertMember(memberData) {
    const sql = `INSERT INTO eligible_members 
    (chef_id, member_id, names, sex, Y_O_B, eligibility) 
    VALUES (?, ?, ?, ?, ?, ?)`;

    const params = [
        memberData.chef_id,
        memberData.member_id,
        memberData.names,
        memberData.sex,
        memberData.Y_O_B,
        memberData.eligibility
    ];

    await db.query(sql, params);
}

module.exports = { insertMember };
