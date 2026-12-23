# Лабораторна № 6 — заготовка для студента
Навчальний ВРАЗЛИВИЙ застосунок (PHP + MySQL). Лише для локального запуску.

    cp .env.example .env
    docker compose up -d --build        # http://localhost:8081
    bash tests/attack_tests.sh http://localhost:8081

Облікові записи: admin/admin123, anna/qwerty, petro/123456.
Завдання — у Moodle. Код змінюйте в `app/`. Файл `.env` та `reports/` у git не комітьте.
