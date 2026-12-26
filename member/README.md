# MPGSTSA member area

Members log in with a one-time code sent by email. There are no passwords. PHP and MySQL, to suit the MilesWeb hosting.

## Try it on your computer

Docker Desktop must be running. From this folder:

    docker compose up -d --build

- Login page: http://localhost:8090
- Test inbox, where the codes appear: http://localhost:8090/test-inbox

To start from the home page, also run the website from the `site` folder (first time only: `npm install`) and open http://localhost:4322. Its login buttons lead to the login page:

    npm run dev:login

Made-up members: `member@example.com`, `treasurer@example.com`, `gs@example.com`, `president@example.com`, `executive@example.com` and `cadre@example.com` (council members), `other@example.com`, and `former@example.com`, whose access was removed. No email leaves your computer.

    python dev/test_login.py          check the login
    python dev/test_apply.py          check the membership application
    python dev/test_grievance.py      check grievances and suggestions
    python dev/test_document.py       check seniority lists and meeting minutes
    python dev/test_member.py         check managing members
    python dev/test_hosting.py        check the package for the hosting
    docker compose down               stop
    docker compose down -v            stop and erase the test database

## Membership application

1. The officer opens http://localhost:8090/apply.php (or "Apply online" on the Join page), checks an email address with a code, and sends the form with an identity card, photograph and payment reference. Any made-up `...@example.com` address works.
2. The Treasurer confirms the payment. The Treasurer sees only the name, designation, posting and payment.
3. The General Secretary sees everything, and enters a member number to approve.

Either can return the application with a reason; the applicant corrects it on the same page. The General Secretary can also reject it with a reason, and can open a rejected one again by returning it. Applicants follow their progress under "Check application status" on the Join and login pages. A confirmed payment stays confirmed unless its details change. Every step is kept in the history.

After `schema.sql` changes, recreate the test database: `docker compose down -v`, then start again.

## Grievances and suggestions

Any member can send one and gets a number such as `GRV-2026-0001`. Only the sender and the core members can open it: office bearers, Executive Council and Cadre Council (the `council` column of `members`, or an office bearer's role). The General Secretary or the President replies, and marks it in progress or closed; closing needs a reply. The sender can write again, which opens a closed one. The General Secretary is emailed about new ones (the President, when the General Secretary is the sender). Emails carry only the number, never the contents. Topics are in `app/grievance.php`.

## Seniority lists and meeting minutes

Every logged-in member can open them. Only the President and the General Secretary (`DOCUMENT_MANAGERS` in `app/document.php`) add, correct and remove them. PDF only, at most 10 MB. Removing deletes the file; the title and who removed it stay in the database.

## Managing members

The President and the General Secretary (`ADMINISTRATORS` in `app/member.php`) open "Manage members" to add members one by one or paste many from Excel, correct details, set the position (council or office), and remove or restore access. Every change is kept in the history.

- Treasurer, General Secretary and President have one holder each. Giving the office to someone else asks first, then makes the earlier holder an ordinary member.
- Nobody can change their own email, position or access, so an administrator always remains. After an election, one administrator appoints the other's successor, who then appoints the first one's.
- Changing an email address logs that member out and tells both addresses.


## What is where

| Folder | Contents |
|---|---|
| `public/` | The only folder visitors can reach. On the hosting, the web address must point here |
| `app/` | Login rules, page frame, settings |
| `schema.sql` | Database tables |
| `storage/` | Uploaded identity cards, photographs and members' documents. Created by itself, never on GitHub. On the hosting it is in `members/`, outside the updated folders |
| `dev/` | Local testing only. Do not upload |

This repository is public. Never commit real members, uploaded documents, passwords or `app/config.local.php`.

## On the hosting

[HOSTING.md](HOSTING.md) has every step. `public/setup.php` creates the tables and the first administrator there, once. Updates go through GitHub, together with the public website.

Emails are sent through a mailbox of the association (`app/mail.php`), after the page has been answered. A failed email is written in the PHP error log.

After changes, `python dev/test_hosting.py` runs the login as the hosting would: MilesWeb's folders, an update, https, an empty database and a pretend mail server. It cannot check MilesWeb's own settings.
