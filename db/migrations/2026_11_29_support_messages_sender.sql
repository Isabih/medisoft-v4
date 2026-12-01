-- Online support chat (29 Nov 2026): the sender's e-mail (users.email) and the facility FOSA ID (address.fosaid)
-- are kept with each message and sent to the support e-mail. Each column is added only when it is missing (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'support_messages' AND column_name = 'sender_email');
SET @s = IF(@c = 0, 'ALTER TABLE support_messages ADD COLUMN sender_email VARCHAR(150) NOT NULL DEFAULT '''' AFTER fullname', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'support_messages' AND column_name = 'fosaid');
SET @s = IF(@c = 0, 'ALTER TABLE support_messages ADD COLUMN fosaid VARCHAR(20) NOT NULL DEFAULT '''' AFTER facility', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
