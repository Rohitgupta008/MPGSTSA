# MPGSTSA website

Run on your computer (from this folder):

    npm install      (first time only)
    npm run dev      then open http://localhost:4321

Check before publishing:

    npm run build
    python scripts/check.py

| To change | Edit |
|---|---|
| Leaders, councils, profiles | `src/data/people.ts` |
| Issues, their text and status | `src/data/issues.ts` |
| Menu, fees, albums, useful links, "coming soon" pages | `src/data/site.ts` |
| Member directory | `src/data/members.json` |
| Documents section | put the PDF in a folder under `public/docs/library`, named like `2026-12-10 Transfer policy.pdf`; it appears by itself |
| UPI ID, who handles what | `upi` and `duties` in `src/data/site.ts` |
| Photos | `public/img` |

This repository is public. Apart from the official number and email, never add mobile numbers, personal emails or home addresses.
