-- Лабораторна робота № 6. Крок 5: аудит безпеки БД (виконується від root)
--   docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"' < sql/db_audit.sql

SELECT '1. Облікові записи, доступні з будь-якої адреси (host = %)' AS check_name;
SELECT user, host FROM mysql.user WHERE host = '%' AND account_locked = 'N';

SELECT '2. Облікові записи без пароля' AS check_name;
SELECT user, host FROM mysql.user WHERE authentication_string = '' AND account_locked = 'N';

SELECT '3. Небезпечні глобальні привілеї (FILE, SUPER, PROCESS, SHUTDOWN)' AS check_name;
SELECT grantee, GROUP_CONCAT(privilege_type) AS privileges
FROM information_schema.user_privileges
WHERE privilege_type IN ('FILE','SUPER','PROCESS','SHUTDOWN')
GROUP BY grantee;

SELECT '4. Параметри сервера' AS check_name;
SHOW VARIABLES WHERE Variable_name IN ('local_infile','secure_file_priv','require_secure_transport','skip_name_resolve','validate_password.policy');

SELECT '5. Права облікового запису застосунку' AS check_name;
SHOW GRANTS FOR 'app_sec'@'%';
