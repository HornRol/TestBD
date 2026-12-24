CREATE USER IF NOT EXISTS 'app_sec'@'%'
IDENTIFIED BY 'AppSec#Pass2026';

GRANT SELECT ON secdemo.users TO 'app_sec'@'%';

GRANT UPDATE (balance) ON secdemo.users TO 'app_sec'@'%';

GRANT SELECT ON secdemo.students TO 'app_sec'@'%';

GRANT SELECT, INSERT ON secdemo.messages TO 'app_sec'@'%';

FLUSH PRIVILEGES;
