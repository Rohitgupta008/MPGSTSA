# MPGSTSA Website Plan

**Madhya Pradesh GST and State Taxation Service Association (MPGSTSA)**
Motto: *I You We For Us*

Draft 2, 19 Dec 2026. Adds the members' requirements (shared by Varsha Panwar Ji, from the Chetak Chambers, Indore meeting).

---

## 1. Purpose

A website for the association of MP GST and State Taxation Service officers. It should:

1. Present the association: name, logo, vision, mission, constitution, leadership.
2. Be a **working tool for officers**: service rules, pay scales, seniority lists, acts, and a grievance and suggestion portal.
3. Show **what the association is achieving**: activities, meetings and a public status board of the key issues (cadre restructuring, pay scale, promotion…).
4. Let officers **join** and **log in** as members.

From the ICAI reference we take the structure: a clear audience-based menu, announcements, quick-access tiles, a President's message and a full footer. We do not copy its scale.

## 2. Members' requirements → where each one goes

| # | Members asked for | Section in the site | Public / Members only |
|---|---|---|---|
| 1 | Home: संघ का नाम, लोगो, विज़न, मिशन + **Join the Association** and **Member Login** buttons | Home page hero | Public |
| 2 | About us: संगठन / संविधान | About Us | Public |
| 3 | Leadership / Contact: office bearers | Leadership & Contact | Public |
| 4 | Officers' Corner: वेतनमान, समयमान, अवकाश नियम, कैडर संबंधी जानकारी, वरिष्ठता सूची | Members' Corner | Rules public; seniority lists **members only** (personal data) |
| 5 | Knowledge Centre: all Acts, bye-laws, constitution | Knowledge Centre | Public |
| 6 | Grievance & suggestion portal | Grievance Portal | **Members only** (login, tracked by ticket number) |
| 7 | संघ activities, meetings, photos | Activities | Public. Minutes are members only |
| 8 | Sangh performance dashboard | Performance Dashboard | Public summary |
| 9 | "हमारे प्रमुख मुद्दे एवं संकल्प": status of Cadre Restructuring, Pay Scale Upgradation, Promotion, Housing, Infrastructure, Training, Deputation | Key Issues & Resolutions tracker (feeds the dashboard) | Public status; internal notes members only |

> **Decided (19 Dec 2026):** all State GST / State Tax **gazetted officers** of MP are eligible to join. Membership fee: **₹2,000**, plus an annual subscription of **₹5,000** (updated 25 Dec 2026; was ₹800). "karishni" in point 7 is set aside for now.

## 3. Sitemap

```
Home (मुखपृष्ठ)
About Us (हमारे बारे में)
  ├─ About the Association, Vision, Mission
  ├─ Constitution / Bye-laws (संविधान)
  └─ History & Achievements
Leadership & Contact (नेतृत्व एवं संपर्क)
  ├─ State Office Bearers
  ├─ Divisional / District Representatives
  └─ Contact Us (address, map, phone, email)
Members' Corner (सदस्य कोना)
  ├─ Pay Scales (वेतनमान)
  ├─ Time-scale Pay (समयमान वेतनमान)
  ├─ Leave Rules (अवकाश नियम)
  ├─ Cadre Information (कैडर संबंधी जानकारी)
  ├─ Seniority Lists (वरिष्ठता सूची)   [members only]
  └─ Government Orders & Circulars
Knowledge Centre (ज्ञान केंद्र)
  ├─ Acts (CGST/MPGST, IGST, VAT, Entry Tax, Professional Tax, …)
  ├─ Rules & Notifications
  ├─ Service Rules (MP Civil Services rules)
  └─ Bye-laws & Constitution
Key Issues & Resolutions (प्रमुख मुद्दे एवं संकल्प)
  └─ One card per issue: status, timeline, memoranda, next step
Activities (गतिविधियाँ)
  ├─ Meetings & Proceedings (कार्यवाही)   [minutes members only]
  ├─ Events
  └─ Photo / Video Gallery
Souvenir (स्मारिका)
  ├─ Latest Edition
  └─ Past Editions
Dashboard (प्रदर्शन डैशबोर्ड)
Grievance & Suggestions (शिकायत एवं सुझाव)   [members only]
Join the Association (सदस्यता) · Member Login (सदस्य लॉगिन)
Footer: Disclaimer, Privacy Policy, Sitemap, Useful Links, social media
```

## 4. Home page layout (top to bottom)

1. **Top bar**: हिंदी / English toggle, A- A A+, phone, email, social icons, **Member Login**.
2. **Header**: logo, full name in Hindi and English, main menu.
3. **Latest Updates ticker**: new orders, notices and meetings.
4. **Hero**: association name, logo, **Vision** and **Mission**, with two large buttons: **Join the Association** and **Member Login** (members' point 1).
5. **Quick-access tiles**: Members' Corner · Knowledge Centre · Seniority List · Grievance Portal · Key Issues · Gallery · Office Bearers · Contact.
6. **Key Issues snapshot**: 6–7 issue cards with coloured status chips (e.g. Cadre Restructuring: *Proposal with Govt*).
7. **Dashboard counters**: members, meetings held, memoranda submitted, grievances resolved.
8. **President's message**: photo, excerpt, "Read more".
9. **Three columns**: Latest Orders · Upcoming Meetings/Events · Recent Activities.
10. **Gallery strip**: latest photos.
11. **Useful links**: MP Commercial Tax Dept, GST portal, GST Council, CBIC, MP govt employee portals.
12. **Footer**.

## 5. Key features, in detail

### 5.1 Join the Association
- Eligibility: all State GST / State Tax gazetted officers. Fee: **₹2,000** membership + **₹5,000** a year.
- Online form: name, designation, posting, employee code, mobile, email, date of joining service.
- The application goes to an admin queue. An office bearer approves it, and approval creates the member's login.
- Fee payment (UPI/Razorpay) is optional, in phase 3. Until then, show the bank/UPI details and let applicants upload a receipt.

### 5.2 Member Login
- Login by mobile OTP or email (no passwords to forget).
- Members can see: seniority lists, meeting minutes, internal circulars, their own grievances, and the member directory (opt-in).
- Roles: **Member**, **Editor** (posts notices and content), **Admin** (approves members, handles grievances).

### 5.3 Grievance & Suggestion Portal
- A member submits a grievance with category (transfer, promotion, pay, leave, harassment, infrastructure, other), description and attachments.
- The member receives a ticket number (e.g. `GRV-2026-0042`).
- Status flow: **Submitted → Under Review → Taken up with Department → Resolved / Closed**.
- Only the member and assigned office bearers can see it. An **anonymous suggestion** option is also offered.
- Email/WhatsApp notification on status change (phase 2).

### 5.4 Key Issues & Resolutions tracker (हमारे प्रमुख मुद्दे एवं संकल्प)
One page per issue: Cadre Restructuring, Pay Scale Upgradation, Promotion, Housing Facilities, Infrastructure, Training, Deputation, and more as needed. Each page shows:
- **Status**: Raised · Memorandum Submitted · Under Govt Consideration · Partially Achieved · Achieved
- **Timeline**: dated entries (meeting with the Commissioner, letter submitted, order issued), with PDF attachments
- **Next step** and the responsible office bearer

Editors update these entries from the admin panel.

### 5.5 Performance Dashboard (संघ प्रदर्शन डैशबोर्ड)
Built automatically from the data above, so nobody keeps a separate tally:
- Issues by status (bar or donut chart)
- Grievances received vs resolved, and average resolution time
- Meetings held, memoranda submitted, orders achieved (this year / all time)
- Membership growth

### 5.6 Members' Corner & Knowledge Centre
- A document library with categories, search, and a Hindi/English title for each item. Each item has a date, issuing authority, order number and PDF.
- "New" badge for the last 30 days. Most recent items appear on the home page.

## 6. Visual design

The palette comes from the logo:

| Role | Colour | Use |
|---|---|---|
| Base | Logo light blue `#35D3FC` | Main screen background |
| Primary | Deep blue `#075A7D` (darker `#05405B`) | Side panel, menu, headings |
| Accent | Saffron `#F26A1B` | Buttons (Join / Login), ticker |
| Gold | `#E8B23A` | Thin borders, icons (sparingly) |
| Green | `#138808` | "Achieved / Resolved" status |
| Background | `#FAF8F3` | Page body |

- Fonts: **Noto Sans** + **Noto Sans Devanagari**. Hindi is first-class: menu labels are bilingual (as in the sitemap).
- Mobile-first: most officers will open links shared on WhatsApp.
- Accessibility: WCAG 2.1 AA, text resize, alt text (GIGW-style practices).

## 7. Logo: issues to settle first

1. **The State Emblem of India (Ashoka lions + सत्यमेव जयते) is in the logo.** The *State Emblem of India (Prohibition of Improper Use) Act, 2005* and its 2007 Rules restrict who may use it. Service associations are generally **not** permitted to, even when their members are government officers. The association should confirm it has permission, or approve an emblem-free version, before launch.
2. The current logo is a 1280×1280 JPEG on a blue background. We need a **transparent PNG / SVG** and a **simplified small version** for the header and favicon.
3. **Confirm the exact registered name** in Hindi and English. The logo says "…GST and State Taxation Service Association", while the README says "GST & STA welfare Association".

## 8. Technology (revised)

Member login, grievances and the dashboard need a **database and authentication**, so a purely static site is no longer enough. Recommended:

| Layer | Choice | Why |
|---|---|---|
| Website | **Astro** (static pages + a few dynamic ones), bilingual routes `/hi/`, `/en/` | Fast and cheap; public pages are plain static HTML |
| Login, database, file storage | **Supabase** (free tier: Postgres + auth + storage) | OTP login, role-based access, row-level security so members see only their own grievances |
| Admin panel | Simple built-in admin pages (approve members, update issues, handle grievances, upload documents) | Office bearers need no technical skill |
| Hosting | **Cloudflare Pages** or **Netlify** (free), auto-deploy from this GitHub repo | Every merge to `main` goes live; full history in git |
| Domain | e.g. `mpgstsa.org` / `mpgstsa.in` (~₹800–1,200 a year) | Bought and owned by the association |
| Analytics | Cloudflare Web Analytics (free, no cookies) | Privacy-friendly |

**Running cost:** roughly the domain fee only, while within the free tiers (comfortably enough for a few thousand members).

**Alternative:** WordPress with membership and helpdesk plugins. It is quicker to set up, but needs paid hosting, regular security updates and plugin licences, and it is harder to keep data private.

**Data protection:** member and grievance data is personal. We keep it out of git, restrict access by role, follow the DPDP Act 2023 basics (consent and a privacy notice), and back up the database.

## 9. Repository layout (proposed)

```
MPGSTSA/
├─ docs/PLAN.md
├─ public/ (logo/, files/)
├─ src/
│  ├─ components/   (Header, Footer, Ticker, Tiles, IssueCard, StatusChip, Charts…)
│  ├─ layouts/
│  ├─ pages/
│  │  ├─ en/ … hi/ …          (public pages)
│  │  ├─ member/              (login, dashboard, grievances)
│  │  └─ admin/               (approvals, issues, documents)
│  ├─ content/                (about, vision, mission, office bearers – Markdown)
│  └─ lib/supabase.ts
├─ supabase/migrations/       (database schema, versioned)
├─ .github/workflows/
└─ README.md
```

Git workflow: `main` is always live. Work happens on feature branches with pull requests. Releases are tagged (`v1.0`, `v1.1`…).

## 10. Phases

**Phase 0: Inputs from the association** (about 1 week)
- Logo decision, exact name, registration number
- Vision and Mission text (Hindi + English)
- Constitution PDF, office bearers with photos, President's message
- Starting documents: pay scale, समयमान, leave rules, cadre info, latest seniority list, Acts
- Current status of each key issue (Cadre Restructuring, Pay Scale, Promotion, Housing, Infrastructure, Training, Deputation)
- Grievance categories, and who handles them
- Photos of recent meetings and events; domain decision

**Phase 1: Public site** (about 2–3 weeks)
- Home (name, logo, vision, mission, Join/Login buttons), About, Leadership & Contact
- Members' Corner + Knowledge Centre document library (public items)
- Key Issues & Resolutions pages (content managed in files at first)
- Activities + Gallery
- Hindi + English, and go live on the domain

**Phase 2: Members & portal** (about 3–4 weeks)
- Supabase setup, Join form + admin approval, Member Login (OTP)
- Members-only documents (seniority lists, minutes)
- Grievance & Suggestion portal with ticket tracking
- Admin panel for issues, documents and notices
- Performance Dashboard built from live data

**Phase 3: Optional**
- Online membership fee (UPI/Razorpay)
- Email/WhatsApp notifications
- Member directory (opt-in), polls/surveys on key issues

## 11. Open questions for the association

1. Can the logo keep the State Emblem, or should we design an emblem-free version?
2. What is the exact registered name, in Hindi and English, and the registration number?
3. ~~Is the fee one-time or annual?~~ (decided: ₹2,000 once + ₹5,000 a year). Can retired officers join?
4. ~~Eligibility and fee~~ (decided: gazetted officers, ₹2,000 + ₹5,000 a year)
5. Should seniority lists and meeting minutes be **members only** or public?
6. Who will handle grievances, and what response time should we promise?
7. Who will be the editors/admins who keep content current?
8. Domain name preference, and who will own it?
