# Putting the member area on MilesWeb

Address: `https://members.mpgstsa.org`. Do every step yourself in the control panel, and type every password yourself. Never put passwords in chat or on GitHub. Names of buttons may differ a little; stop and send a screenshot (without passwords) if something does not match.

MilesWeb takes the public website and the login code from the `milesweb-live` branch on GitHub. Settings and members' files are in a folder of their own, which updates never touch:

    deploys/current/        the newest update (leave it alone)
      website/              document root of mpgstsa.org
      login/public/         document root of members.mpgstsa.org
      login/app/            login code: not reachable from the internet
    members/
      app/config.local.php  the settings file: private, never replaced
      storage/              identity cards and documents: private, made by itself

## Part 1: possible while the domain is still pending

1. **PHP version.** Websites > Manage (mpgstsa.org) > PHP: choose **8.3**. The public website does not use PHP, so nothing changes there.
2. **Database.** Databases: first add a user, with a long password of letters and digits only. Then add a database and give that user access to it. Keep the full names shown (they may start with extra letters) and the password for step 4.
3. **Settings file.** `python dev/package.py --settings` makes it, with new secret keys. In the File Manager, open the main folder, the one where you see `deploys`. Create a folder `members`, in it a folder `app`, and upload `config.local.php` there. On the present hosting this is already done: keep that file, never replace it.
4. **Settings.** Edit `members/app/config.local.php`. Fill in `DB_NAME`, `DB_USER` and `DB_PASS` between the quotes. Change `DB_HOST` only if the Databases page shows another host. Copy `SETUP_CODE` somewhere safe on your own computer; it is needed once.

## Part 2: after mpgstsa.org is active

5. **Subdomain.** Add the domain `members.mpgstsa.org` to the same website, and set its document root to `deploys/current/login/public`. Never `deploys/current` or `members`: that would open private folders.
6. **Certificate.** Turn on SSL (Let's Encrypt) for `members.mpgstsa.org`.
7. **Mailbox.** Emails: create `noreply@mpgstsa.org`, with a long password of letters and digits only. Open its email client settings and note the outgoing (SMTP) server and port. Turn on DKIM and SPF for the domain if they are not on already; without them codes land in spam.
8. **Mail settings.** In `members/app/config.local.php`, fill in `SMTP_HOST` and `SMTP_PASS`. Keep `SMTP_PORT` at 465, or use 587 if the page shows only that.
9. **Stop here and have Claude check** that the private files cannot be opened from the internet.
10. **First administrator.** Open `https://members.mpgstsa.org/setup.php`, enter the `SETUP_CODE` and the details of the President or the General Secretary. It checks everything and says what to put right. It works once, then closes itself.
11. **Try it.** Log in with that address, to a Gmail address if possible, and see whether the code arrives within a minute and not in spam.

## Before members are told

- The association decides how long identity cards are kept, and a privacy notice goes on the application form.
- Look at the Backups page of the control panel: it must include the files (`members/storage`) and the database. Try restoring once.
- Ask MilesWeb how many emails an hour a mailbox may send. Every login needs one.
- Then the public website's login buttons are pointed here: `memberArea` in `site/src/data/site.ts`.

## Later updates

Merging `member-login` into the branch that `.github/workflows/milesweb.yml` publishes from starts an update. GitHub runs every test, and only then puts the new version on `milesweb-live`, which MilesWeb deploys. Settings and members' files stay.

If `schema.sql` changed, GitHub stops: the database on the hosting needs the same change first. When that is done, put `[database updated]` in the message of a new commit. Going back means choosing an earlier deployment in MilesWeb.
