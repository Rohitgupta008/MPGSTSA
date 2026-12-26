# MPGSTSA member area

Members log in with a one-time code sent by email. There are no passwords. PHP and MySQL, to suit the MilesWeb hosting.

## Try it on your computer

Docker Desktop must be running. From this folder:

    docker compose up -d --build

- Login page: http://localhost:8090
- Test inbox, where the codes appear: http://localhost:8090/test-inbox

To start from the home page, also run the website from the `site` folder (first time only: `npm install`) and open http://localhost:4322. Its login buttons lead to the login page:

    npm run dev:login

Made-up members: `member@example.com`, `treasurer@example.com`, `gs@example.com`, `president@example.com`, and `former@example.com`, whose access was removed. No email leaves your computer.

    python dev/test_login.py          check that everything works
    docker compose down               stop
    docker compose down -v            stop and erase the test database

## What is where

| Folder | Contents |
|---|---|
| `public/` | The only folder visitors can reach. On the hosting, the web address must point here |
| `app/` | Login rules, page frame, settings |
| `schema.sql` | Database tables |
| `dev/` | Local testing only. Do not upload |

This repository is public. Never commit real members, passwords or `app/config.local.php`.

## Before it goes on the hosting

- Send real emails (`send_code` in `app/auth.php`), without the wait revealing who is a member.
- Create `app/config.local.php` there, returning an array with `APP_ENV`, a long random `APP_KEY`, `DB_DSN`, `DB_USER` and `DB_PASS`.
- Put the address in `memberArea` in `site/src/data/site.ts`. Until then the published website shows "coming soon".
