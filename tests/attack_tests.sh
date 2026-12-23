#!/usr/bin/env bash
# Лабораторна робота № 6. Набір автоматичних перевірок безпеки.
# Запуск:  bash tests/attack_tests.sh http://localhost:8081
# До виправлення — багато «УРАЗЛИВО»; після виправлення — усе «ЗАХИЩЕНО» і всі «ФУНКЦІЯ OK».
# Тестуйте ТІЛЬКИ навчальний стенд, на який у вас є дозвіл.
BASE="${1:-http://localhost:8081}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
C() { curl -sS --max-time 15 "$@"; }
VULN=0; FUNC_FAIL=0
res()  { if [ "$2" = vuln ]; then VULN=$((VULN+1)); printf '[УРАЗЛИВО ] %s\n' "$1"; else printf '[ЗАХИЩЕНО ] %s\n' "$1"; fi; }
func() { if [ "$2" = ok ]; then printf '[ФУНКЦІЯ OK] %s\n' "$1"; else FUNC_FAIL=$((FUNC_FAIL+1)); printf '[ФУНКЦІЯ ЗЛАМАНА] %s\n' "$1"; fi; }
token() { C -b "$1" -c "$1" "$BASE/$2" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p' | head -1; }
login() { local jar="$1" t; t="$(token "$jar" login.php)"; C -b "$jar" -c "$jar" --data-urlencode "login=$2" --data-urlencode "password=$3" --data-urlencode "csrf=$t" "$BASE/login.php" >/dev/null; }
balance() { C -b "$1" "$BASE/transfer.php" | sed -n 's/.*Ваш баланс: \([-0-9.]*\).*/\1/p' | head -1; }

echo "=== Атаки на $BASE ==="
# T1. SQL-ін'єкція: обхід входу
J="$TMP/t1"; t="$(token "$J" login.php)"
C -b "$J" -c "$J" --data-urlencode "login=admin' -- " --data-urlencode "password=x" --data-urlencode "csrf=$t" "$BASE/login.php" >/dev/null
if C -b "$J" "$BASE/profile.php" | grep -q "admin@stu.cn.ua"; then res "T1 SQL-ін'єкція: вхід як admin без пароля" vuln; else res "T1 SQL-ін'єкція: вхід як admin без пароля" safe; fi
# T2. UNION-ін'єкція: витік хешів
if C -G "$BASE/search.php" --data-urlencode "q=' UNION SELECT id, login, password_md5, email FROM users -- " | grep -q "0192023a7bbd73250516f069df18b500"; then res "T2 UNION-ін'єкція: витік хешу пароля admin" vuln; else res "T2 UNION-ін'єкція: витік хешу пароля admin" safe; fi
# T3. Відображений XSS
if C -G "$BASE/search.php" --data-urlencode "q=<script>alert(1)</script>" | grep -qF "<script>alert(1)</script>"; then res "T3 відображений XSS у пошуку" vuln; else res "T3 відображений XSS у пошуку" safe; fi
# T4. Збережений XSS
J="$TMP/t4"; t="$(token "$J" guestbook.php)"
C -b "$J" -c "$J" -L --data-urlencode "author=hacker" --data-urlencode "body=<script>alert('stored')</script>" --data-urlencode "csrf=$t" "$BASE/guestbook.php" >/dev/null
if C "$BASE/guestbook.php" | grep -qF "<script>alert('stored')</script>"; then res "T4 збережений XSS у гостьовій книзі" vuln; else res "T4 збережений XSS у гостьовій книзі" safe; fi
# Вхід звичайного користувача anna
A="$TMP/anna"; login "$A" anna qwerty
# T5. CSRF: переказ без токена
b0="$(balance "$A")"
C -b "$A" -c "$A" --data-urlencode "to=3" --data-urlencode "amount=1" "$BASE/transfer.php" >/dev/null
b1="$(balance "$A")"
if [ -n "$b0" ] && [ "$b0" != "$b1" ]; then res "T5 CSRF: переказ без токена виконано" vuln; else res "T5 CSRF: переказ без токена виконано" safe; fi
# T6. IDOR
if C -b "$A" "$BASE/profile.php?id=1" | grep -q "BK-7731-ADMIN"; then res "T6 IDOR: anna бачить секрет admin" vuln; else res "T6 IDOR: anna бачить секрет admin" safe; fi
# T7. Від'ємна сума
t="$(token "$A" transfer.php)"; b0="$(balance "$A")"
C -b "$A" -c "$A" --data-urlencode "to=3" --data-urlencode "amount=-100" --data-urlencode "csrf=$t" "$BASE/transfer.php" >/dev/null
b1="$(balance "$A")"
if [ -n "$b0" ] && awk "BEGIN{exit !($b1 > $b0)}"; then res "T7 від'ємна сума збільшила баланс відправника" vuln; else res "T7 від'ємна сума збільшила баланс відправника" safe; fi
# T8. Завантаження PHP-файлу
printf '<?php echo "RCE_OK_" . (40 + 2);' > "$TMP/shell.php"
t="$(token "$A" upload.php)"
C -b "$A" -c "$A" -F "csrf=$t" -F "f=@$TMP/shell.php;type=image/png" "$BASE/upload.php" >/dev/null
if C "$BASE/uploads/shell.php" | grep -q "RCE_OK_42"; then res "T8 завантажений shell.php виконується на сервері" vuln; else res "T8 завантажений shell.php виконується на сервері" safe; fi
# T9. Розкриття помилок
if C -G "$BASE/search.php" --data-urlencode "q='" | grep -q "SQLSTATE"; then res "T9 повідомлення про помилку SQL видно користувачу" vuln; else res "T9 повідомлення про помилку SQL видно користувачу" safe; fi
# T10. Захисні заголовки
H="$(C -sI "$BASE/" | tr -d '\r')"; miss=""
for hd in Content-Security-Policy X-Frame-Options X-Content-Type-Options; do echo "$H" | grep -qi "^$hd:" || miss="$miss $hd"; done
if [ -n "$miss" ]; then res "T10 відсутні заголовки:$miss" vuln; else res "T10 захисні заголовки на місці" safe; fi
# T11. Прапорці cookie
H2="$(C -sI "$BASE/login.php" | tr -d '\r' | grep -i '^Set-Cookie:')"
if echo "$H2" | grep -qi "HttpOnly" && echo "$H2" | grep -qi "SameSite"; then res "T11 cookie сесії: HttpOnly + SameSite" safe; else res "T11 cookie сесії без HttpOnly/SameSite" vuln; fi
# T12. Фіксація сесії
J="$TMP/t12"; C -b "$J" -c "$J" "$BASE/login.php" >/dev/null; s1="$(awk '/PHPSESSID/{print $7}' "$J")"
login "$J" anna qwerty; s2="$(awk '/PHPSESSID/{print $7}' "$J")"
if [ -n "$s1" ] && [ "$s1" = "$s2" ]; then res "T12 ID сесії не змінюється після входу" vuln; else res "T12 ID сесії змінюється після входу" safe; fi

echo "=== Перевірка, що законні функції працюють ==="
L="$TMP/legit"; login "$L" petro 123456
C -b "$L" "$BASE/profile.php" | grep -q "petro@stu.cn.ua" && func "вхід petro / власний профіль" ok || func "вхід petro / власний профіль" bad
C -G "$BASE/search.php" --data-urlencode "q=Семенюк" | grep -q "Семенюк Владислав" && func "пошук «Семенюк»" ok || func "пошук «Семенюк»" bad
t="$(token "$L" guestbook.php)"
C -b "$L" -c "$L" -L --data-urlencode "author=Петро" --data-urlencode "body=Звичайне повідомлення №1" --data-urlencode "csrf=$t" "$BASE/guestbook.php" >/dev/null
C "$BASE/guestbook.php" | grep -q "Звичайне повідомлення №1" && func "гостьова книга: додавання" ok || func "гостьова книга: додавання" bad
# переказ перевіряємо від anna до petro (id=3)
A2="$TMP/anna2"; login "$A2" anna qwerty; t="$(token "$A2" transfer.php)"; b0="$(balance "$A2")"
C -b "$A2" -c "$A2" --data-urlencode "to=3" --data-urlencode "amount=2.50" --data-urlencode "csrf=$t" "$BASE/transfer.php" >/dev/null
b1="$(balance "$A2")"
awk "BEGIN{exit !($b0 - $b1 > 2.49 && $b0 - $b1 < 2.51)}" && func "переказ 2.50 від anna до petro" ok || func "переказ 2.50 від anna до petro" bad
printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==' | base64 -d > "$TMP/ok.png"
t="$(token "$A2" upload.php)"
C -b "$A2" -c "$A2" -F "csrf=$t" -F "f=@$TMP/ok.png;type=image/png" "$BASE/upload.php" | grep -q "Файл збережено" && func "завантаження коректного PNG" ok || func "завантаження коректного PNG" bad

echo "=== Підсумок: вразливостей — $VULN з 12; зламаних функцій — $FUNC_FAIL ==="
exit $VULN
