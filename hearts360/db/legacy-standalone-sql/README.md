# Database Setup

1. Start MySQL from XAMPP.
2. Open phpMyAdmin or the MySQL CLI.
3. Run `sql/schema.sql`.
4. Update `config/database.php` if your credentials differ from XAMPP defaults.

Important clinical rules:

- Dropped out means no completed visit in 12 months.
- Lost to follow-up means overdue by more than 90 days.
- Controlled/uncontrolled should be calculated from the latest valid clinical review per active condition.
- Missed appointments should create or update follow-up events.
