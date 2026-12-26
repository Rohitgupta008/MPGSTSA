# Putting the member area on MilesWeb

Address: `https://members.mpgstsa.org`. Do every step yourself in the control panel, and type every password yourself. Never put passwords in chat or on GitHub. Names of buttons may differ a little; stop and send a screenshot (without passwords) if something does not match.

The files go in a folder of their own, beside `deploys`, so updating the public website never touches them:

    deploys/          the public website (leave it alone)
    members/
      app/            code and the settings file: private
      public/         the only folder visitors reach
      storage/        identity cards and documents: private, made by itself
      schema.sql

## Part 1: possible while the domain is still pending

1. **PHP version.** Websites > Manage (mpgstsa.org) > PHP: choose **8.3**. The public website does not use PHP, so nothing changes there.
2. **Database.** Databases: first add a user, with a long password of letters and digits only. Then add a database and give that user access to it. Keep the full names shown (they may start with extra letters) and the password for step 4.
3. **Files.** In the File Manager, open the main folder, the one where you see `deploys`. Create a folder `members`. Open it, upload `members-first-upload.zip`, extract it there, then delete the zip from the hosting. You should now see `members/app` and `members/public`, not `members/members`. Hidden files must stay.
4. **Settings.** Edit `members/app/config.local.php`. Fill in `DB_NAME`, `DB_USER` and `DB_PASS` between the quotes. Change `DB_HOST` only if the Databases page shows another host. Copy `SETUP_CODE` somewhere safe on your own computer; it is needed once.

## Part 2: after mpgstsa.org is active

5. **Subdomain.** Add the domain `members.mpgstsa.org` to the same website, and set its document root to `members/public`. Never `members`: that would open the private folders.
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

`python dev/package.py` makes `release/members-update-….zip`. Extract it in `members/` and let it replace files. It contains no settings and no members' files, so those stay. If `schema.sql` changed, the database needs the same change first. Going back means extracting the previous update zip again.
