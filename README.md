# 🏛️ Himpun — Student Union & Campus Organisation ERP

[![Laravel Version](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.5-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![License](https://img.shields.io/badge/License-MIT-blue?style=for-the-badge)](LICENSE)
[![GitHub Repo](https://img.shields.io/badge/GitHub-Sean--230%2FHimpun--Cloudcom-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/Sean-230/Himpun-Cloudcom)

**Himpun** (derived from *Himpunan* / *menghimpun*) is a specialized ERP platform purpose-built for university student unions (*Himpunan Mahasiswa*), student councils, mentoring boards, and student activity units (UKMs). 

It bridges the gap between chaotic spreadsheets and rigid corporate ERPs by modeling how student-led committees actually operate: faculty advisory guidance, executive leadership (HOD), standing operational divisions, dynamic work programs (Proker), event-specific leadership (PJ), open recruitment drives, and talent incubation pipelines.

> [!NOTE]
> **Status:** a working Laravel app with real login, database persistence and role-based screens (Dosen Pembina, HOD, Koordinator, Anggota, Magang). Open items: SSH key deploy, and setting up AI and realtime on the server (see [Feature Status](#-feature-status--roadmap)).

---

## 👥 How the Organization Works

Student organizations operate with faculty mentorship, top executive leadership (HOD), and specialized operational divisions.

### 1. Hierarchy & Standing Leadership Tiers

```mermaid
flowchart TD
    DOSEN["🎓 Dosen Pembina (Faculty Advisor)<br/>Advisory guidance, mentoring & problem resolution"]
    HOD["🏛️ HOD (Head of Department / Executive Board)<br/>President, Vice President, Secretary, Treasurer"]
    KOOR["🎯 Koordinator (Division Leads)<br/>Leads Tech, PDD, Event, Properties, Social Relation"]
    STAFF["⚡ Anggota<br/>Members of a division"]
    PULSE["🌱 Magang<br/>Interns, e.g. the Pulse program"]

    DOSEN -. Advisory & Dispute Resolution .-> HOD
    DOSEN -. Mentorship & Guidance .-> STAFF
    HOD --> KOOR
    KOOR --> STAFF
    STAFF -. Mentorship & Onboarding .-> PULSE
```

- **Dosen Pembina (Faculty Advisor)**: The supervising faculty lecturer with persistent oversight across **all periods** (`25/26`, `26/27`, `27/28`, ...). Has a dedicated **2-Tab Dashboard**:
  - **Tab 1 — Periode:** Create/manage periods, customize divisions & HOD slots per period (add/rename/remove divisions freely), add or remove students per division, and carry over returning members across periods.
  - **Tab 2 — Daftar Mahasiswa:** Master student directory across periods to view each student's full summary (memberships, jobdescs, active/past prokers & roles, workload), **reset password** (resets activation so the student sets a new password via `/register`), and **smart delete** (hard delete if no proker history; soft delete if they have historical proker records).
- **First-Time Student Activation (`/register`)**: When Dosen Pembina adds a new student (`Nama`, `NIM`, `Email`), the account starts unactivated (`password = null`). On first login, the student clicks **Register**, enters `Nama`, `NIM`, `Email`, `Password`, and `Confirm Password` to claim their account. Returning members from an earlier period reuse their existing account automatically.
- **HOD (Head of Department / Executive Board)**: The standing executive board steering overall union governance — defaults to **6 flexible slots** per period (customizable by Dosen Pembina):
  - 👑 **President** (Ketua Himpunan)
  - 🤝 **Vice President** (Wakil Ketua)
  - 💰 **Bendahara** (Treasurer) & **Asisten Bendahara** (Assistant Treasurer)
  - 📝 **Secretary** (Sekretaris) & **Asisten Secretary** (Assistant Secretary)
- **Koordinator**: Divisional coordinators leading standing operational teams (default baseline: Tech, PDD Design, PDD Dokum, Event, Social Relation, Properties — fully customizable per period by Dosen Pembina).
- **Anggota (Members)**: Members executing operational job descriptions (jobdescs) and daily responsibilities (headcount per division is flexible).
- **Magang (Interns)**: The internship program, called Pulse at SU IMT (each cabinet can rename it). HOD adds interns, gives each a mentor and a score, and an intern who passes becomes an Anggota.

---

### 2. Standing Divisions (SU IMT Baseline)

Himpun's initial phase models the standing structure of **Student Union IMT** (Informatika & Information Technology):

| Division | Function & Core Responsibilities |
|---|---|
| 💻 **Tech** | Internal tooling, web development, digital platforms, IT infrastructure, and technical execution. |
| 🎨 **PDD Design** | Visual branding, social media assets, graphic design guidelines, UI/UX, and creative assets. |
| 📸 **PDD Dokum** | Photography, aftermovie videography, media documentation, and archive management. |
| 🎪 **Event** | Concept ideation, rundowns, talent management, guest speakers, and on-the-ground event operations. |
| 🤝 **Social Relation** | External partnerships, public relations, university communications, sponsorship liaisons, and community outreach. |
| 📦 **Properties** | Logistics, equipment procurement, venue bookings, stage setup, and physical inventory management. |

---

## 🎯 How Work Programs (Proker) Work

> [!NOTE]
> Not in the app yet: disbanding a proker, approval by the Dosen Pembina, Oprec for students outside the union, and task sign-offs. Only the Student Union HOD changes a proker's status.

Beyond standing daily operations, the lifeblood of a student union lies in **Work Programs (Program Kerja / Proker)** — large events, workshops, hackathons, and campaigns. Each Proker operates with its own lifecycle, project-based committee structure, and staffing pipeline.

### 1. Proker Lifecycle

Every proker moves through five statuses. Only the Student Union HOD changes the status.

```mermaid
stateDiagram-v2
    [*] --> Usulan: HOD creates the proker (new, or a repeat of an earlier one)
    Usulan --> PembentukanPanitia: Committee is formed
    PembentukanPanitia --> Berjalan: Work starts
    Berjalan --> LPJ: Event is over, report (LPJ) is written
    LPJ --> Selesai: Proker is closed
    Selesai --> [*]: Kept as an archive
```

| Status | What it means in the app |
|---|---|
| **Usulan** | Proposed. Once a proker leaves this status, it cannot go back. |
| **Pembentukan panitia** | The committee is being formed. |
| **Berjalan** | Running. To-dos, timeline, budget and AI advice are used most here. |
| **LPJ** | The event is over and the report is being made. |
| **Selesai** | Finished. The proker becomes an archive (see [Finished prokers](#finished-prokers)). |

- **New (`new`)**: a proker that is new this period.
- **Repeat (`repeat`)**: a proker that runs again. It links to the same proker from an earlier period.

---

### 2. Proker Committee Structure (Panitia Proker)

Every Proker is led by a **PJ (Penanggung Jawab)**, stored as `ketupel` in the database. Under the PJ is one **HOD Proker**. This is a role inside that proker only, not the Student Union HOD. The Student Union HOD oversees every proker.

| Proker Leadership / Division | Role in the Project |
|---|---|
| 🎓 **Dosen Pembina** | Faculty advisory oversight, institutional validation, and ultimate escalation resolver. |
| 🏛️ **Student Union HOD** | Executive oversight body (President, VP, Secretary, Treasurer). Not part of the committee. |
| 👑 **PJ (Penanggung Jawab)** | Head of the project: overall planning, execution and coordination. |
| 🧭 **HOD Proker** | One per proker, under the PJ. Manages its meetings, timeline, to-dos and Oprec. |
| 🎯 **Divisional Koordinators** | Field leaders heading each event division (Event, Inventory, People Relation, Marketing, PDD Dokum, PDD Design, Tech). |
| ⚡ **Committee Members** | Active staff executing divisional work packages and tasks. |

#### Typical Proker Divisions:
- 🎪 **Event**: Master rundown, concept design, speaker/performer briefs, stage management.
- 📦 **Inventory (Properties)**: Venue booking, logistics, sound & lighting gear, stage construction, procurement.
- 🤝 **People Relation**: Public relations, official university approvals, stakeholder coordination, guest welcoming.
- 📢 **Marketing**: Promotion campaigns, ticket sales, media partners, and commercial sponsorships.
- 📸 **PDD Dokum**: Live photo/video coverage, aftermovie production, and press archiving.
- 🎨 **PDD Design**: Event logo, posters, social media banners, tickets, name tags, and stage backdrop.
- 💻 **Tech**: Event landing page, attendee check-in/ticketing QR scanner, online registration forms.

---

### 3. Staffing & Recruitment Workflow

Proker committee staffing follows a defined delegation funnel:

```mermaid
flowchart TD
    K["1. HOD creates the proker<br/>and picks the PJ & HOD Proker"] --> H["2. HOD picks the divisions"]
    H --> M["3. HOD picks a Koordinator and members per division<br/>(from this period's union members)"]
    M --> CHECK{"Enough people?"}
    CHECK -- Yes --> READY["🎉 Committee complete"]
    CHECK -- No --> OPREC["4. Oprec<br/>HOD or HOD Proker opens a vacancy"]
    OPREC --> SCREEN["Members apply;<br/>HOD or HOD Proker accepts or rejects"]
    SCREEN --> READY
```

1. **PJ & HOD Proker**: The Student Union HOD picks them when creating or editing the proker.
2. **Koordinators & members**: The Student Union HOD picks them per division on the proker page. One person has one role per proker.
3. **Oprec**: If a division needs more people, the HOD or that proker's HOD Proker opens a vacancy. Members of this period apply. An accepted applicant joins the division as a member.

---

### 4. Multi-Role & Cross-Proker Assignments (Workload Matrix)

In a student union, members are rarely confined to a single static responsibility:

> [!TIP]
> **Flexible Many-to-Many Assignments**: A single committee member can simultaneously hold **multiple job roles across multiple Prokers** (e.g. serving as *Tech Koordinator* in an Annual Hackathon, *PDD Design Staff* in Orientation Camp, while maintaining their standing role in the union).

What the app does with this today:
- **One role per proker**: a person has one role in each proker, but can be in many prokers at once.
- **Rights per proker**: what you can do depends on your role in that proker. For example, a Koordinator in Proker A can edit its to-dos, while being a normal member in Proker B.
- **My account (`/akun`)**: everyone sees all their prokers and roles in one place.
- **Dosen Pembina**: sees every student's prokers and roles across periods.

---

### 5. Strict Communication Line (Alur Komunikasi)

To prevent confusion and operational bottlenecks, every Proker enforces a strictly disciplined communication and reporting chain:

$$\mathbf{PJ \longleftarrow HOD\ Proker \longleftarrow Koordinator \longleftarrow Anggota}$$

```mermaid
flowchart RL
    MEMBER["⚡ Member / Staff<br/>(Executes daily tasks & raises blockers)"]
    KOOR["🎯 Koordinator<br/>(Reviews work, consolidates sub-team)"]
    HOD["🧭 HOD Proker<br/>(One per proker)"]
    KETUPEL["👑 PJ<br/>(Project Head & Master Director)"]
    DOSEN["🎓 Dosen Pembina<br/>(Advisory Guidance & Blocker Resolution)"]

    MEMBER -->|"1. Reports to"| KOOR
    KOOR -->|"2. Escalates to"| HOD
    HOD -->|"3. Reports & aligns with"| KETUPEL
    KETUPEL -. "Consults on critical blockers" .-> DOSEN
```

- **Strict Hierarchical Escalation**: Members communicate exclusively with their **Koordinator**. Coordinators consolidate updates and consult the **HOD Proker**. The HOD Proker reports to the **PJ**.
- **Role of Dosen Pembina**: If unresolvable obstacles or organizational deadlock arise, the PJ and HOD Proker consult the **Dosen Pembina** for guidance and resolution.
- **No Bypassing**: Team members do not skip levels directly to the PJ or Dosen Pembina, keeping operational focus clear and structured.
- **In the app**: to-dos belong to a division, and division requests go from one Koordinator to another. Task sign-offs along this chain are not built yet.

---

## 👨‍💻 Team & Work Split

Himpun is built by three people. After BB's first milestone merged (`7ed1137`), the **remaining work** was rebalanced to **18 points each** so everyone works in parallel with zero file conflicts. Full contracts, migration ranges, and the file-ownership map are in [`docs/pembagian-tugas.md`](docs/pembagian-tugas.md).

### 1. BB — Access, Dosen Pembina Dashboard, `/register` & Dashboards *(0 pts remaining)*
- **Already merged on `main`:**
  - [x] Organisation, Term, Division, Membership & Jobdesc models + `OrganisationSeeder` (42 members)
  - [x] Login & Logout (`/login`, `/logout`)
  - [x] Members Directory (`/anggota`) and Divisions & Jobdesc CRUD (`/divisi`, `/jobdesc`)
  - [x] Admin Console moved into `layouts.app` with `role:hod`
- **Remaining features:**
  - [x] **Auth, `/register` Activation & Roles (4 pts):** Protect routes with `auth`, build `/register` (`Nama`, `NIM`, `Email`, `Password`, `Confirm Password`) to claim pre-registered accounts, separate `role = 'dosen'` (via `organisations.advisor_user_id`), resolve per-proker roles (`koor`, `ketupel`) from `proker_assignments`
  - [x] **Account Menu, Local Switcher & Security (3 pts):** Sign In / Sign Out in header, 404 on `/peran` outside `local`, `throttle:5,1` on `/login`, `SESSION_SECURE_COOKIE`, HSTS/CSP headers, Postgres case-insensitive `/anggota` search, org-scoped edits, delete `adminView.blade.php`
  - [x] **Auth & Master-Data Tests (3 pts):** `ActsAsRole` helper, fix the 17 failing PHPUnit tests on `main`, add tests for `/login`, `/register`, `/anggota`, `/divisi`, `/jobdesc`, and Dosen Pembina guards
  - [x] **Dosen Pembina 2-Tab Dashboard (6 pts):**
    - *Tab 1 (Periode):* List/create periods (`25/26`, `26/27`, `27/28`), flexible default 6 HOD slots + custom divisions per period, add/remove students (new pre-register or carry-over from past term)
    - *Tab 2 (Daftar Mahasiswa):* Master directory across periods with student detail summary (jobdescs + active/past prokers via `ProkerAccess::summaryForUser()`), **Reset Password** (clears `password` & `activated_at` so student re-registers), and **Smart Delete** (hard delete if no proker history; soft delete if has history)
  - [x] **Live HOD Dashboard (4 pts):** Move `/dashboard` off `DummyData`, fix empty-DB divide-by-zero & past Hari-H labels, fold/retire duplicate static `/admin`, add dashboard tests

### 2. Sean — Database Overhaul, Proker Creation, Supabase, AI & Delivery *(3 pts remaining)*
- **Done on `Sean` branch (verified live on Supabase `himpun` schema):**
  - [x] **Proker & Dosen Pembina Database Overhaul (6 pts):**
    - Migrations `2026_12_01_200000`–`200200` (`proker_division_jobdescs`, `proker_meetings`, `prokers.location`, `UNIQUE(proker_id, membership_id)`, `UNIQUE(proker_id, name)`, `users.password` nullable + `activated_at` + `deleted_at`, `organisations.advisor_user_id`, term-scoped `divisions.term_id` & `jobdescs.term_id`, Postgres FK indexes)
    - Models (`Proker`, `ProkerDivision`, `ProkerAssignment`, `ProkerDivisionJobdesc`, `ProkerMeeting`) + `ProkerStatus` enum + updated `User`/`Organisation`/`Term`/`Division`/`Jobdesc` + `ProkerSchemaTest` (6/6 passing)
    - Supabase PostgreSQL (`lhnoaslcoadicdgrmesd`, private schema `himpun`) live and migrated up to `2026_12_01_200900` (29 tables: 21 for the app, 8 for Laravel), seeded with members and demo data
  - [x] **Create Proker Routes, Backend & Form Wiring (6 pts):** `routes/proker_write.php`, `routes/ai.php`, `ProkerWriteController`, `StoreProkerRequest` (DB transaction, 1 person 1 role, PJ and HOD Proker, unique divisions, valid jobdescs, Hari-H ≥ today, repeat link), wired `/proker/baru` to live DB members/past prokers + server error banner
  - [x] **Create-Flow Tests & WIB Timezone (2 pts):** `config/app.php` set to `Asia/Jakarta`, `ProkerCreateTest` (incl. `Carbon::setTestNow` WIB check), JS tests passing, Vite build & Pint clean
- **Remaining features:**
  - [x] **`ProkerSeeder` (1 pt):** Seeds the 7 baseline prokers (with divisions, assignments, jobdescs, meetings); tested on SQLite, not yet run on Supabase
  - [ ] **CI/CD Overhaul for Supabase/Postgres (3 pts):** Fix `deploy.yaml` (`postgres:16`, `pgsql` ext, `npm ci`, JS tests + Pint, `contents: read`, SSH key, zero-downtime swap)
  - [x] **AI Integration (3 pts):** Build and integrate Himpun's AI feature(s) (scope & provider to be finalized)
  - [x] **Docs & Final Cleanup (1 pt):** `docs/DEPLOY.md`, keep `README.md` current, delete `welcome.blade.php`, and closing PR deleting `DummyData.php`

### 3. Dzacky — Division Requests, Proker List & Proker Detail *(0 pts remaining)*
- **Drafted on `dzaky` branch:**
  - [x] `division_requests` migration, `DivisionRequest` model, policy & Form Requests
- **Remaining features:**
  - [x] **Division Requests Backend (3 pts):** Wire controller & routes to DB, enforce sender/receiver rules & valid status order, add `DivisionRequest::pendingCountFor()`
  - [x] **Division Requests UI Fixes (2 pts):** Fix XSS by replacing `'{{ old(...) }}'` with `@js(...)` in `request/index.blade.php`, drop unused variables, keyboard-friendly tabs
  - [x] **Division Requests Tests & Seeder (2 pts):** Feature tests for every rule + `RequestSeeder`
  - [x] **Live Proker List & `ProkerAccess` (5 pts):** Move proker visibility logic to DB (`App\Support\ProkerAccess`), add `ProkerAccess::summaryForUser(User $user)` (for Dosen Pembina's Tab 2 student detail), and wire `/proker` using `ProkerStatus` enum
  - [x] **Live Proker Detail (5 pts):** Move `/proker/{id}` off `DummyData` and save ticked/added/removed jobdescs & weekly meetings (HOD only, 403 for others)
  - [x] **Proker List & Detail Tests (3 pts):** PHP feature tests for `/proker`, `/proker/{id}`, `summaryForUser()` & write guards + keep `proker-detail.test.mjs` green

**Route jobdesc:**
- **BB:** `routes/auth.php`, `routes/dosen.php`, `routes/dashboard.php` (`/`, `/login`, `/logout`, `/register`, `/admin`, `/anggota`, `/divisi`, `/jobdesc`, `/dosen/*`, `/dashboard`)
- **Sean:** `routes/proker_write.php`, `routes/ai.php` (`/proker/baru`, `POST /proker`, `POST /proker/{proker}/ringkasan`)
- **Dzacky:** `routes/proker_read.php`, `routes/request.php` (`/proker`, `/proker/{id}`, jobdesc & meeting endpoints, `/request-divisi*`)

**Working agreement (details in the doc):**

1. Edit only the files you own. Need a change elsewhere? Open a tiny PR to `main` first.
2. Never edit an old migration; add new ones (timestamp ranges: BB `2026_12_01_1*`, Sean `2026_12_01_2*`, Dzacky `2026_12_01_3*`).
3. No repo-wide formatting or dependency updates. Only BB changes `composer.*` and `package*.json`.
4. `DummyData.php` has been removed; seed data lives in `database/seeders/data/`, the division catalogue in `config/proker.php`.
5. Rebase on `main` daily, keep PRs small, and make `php artisan test`, `node --test "tests/js/*.test.mjs"`, and `vendor/bin/pint --test <your files>` pass before opening one.

> [!IMPORTANT]
> **For AI coding agents (Claude, Cursor, Codex, Antigravity, etc.):** Whenever you finish and verify a feature for **BB**, **Sean**, or **Dzacky**, **automatically update both `README.md` and `docs/pembagian-tugas.md`** before finishing:
> - Check off `[ ]` → `[x]` **only under your owner's section** and update their remaining points.
> - Update **only your owner's row(s)** in `Feature Status & Roadmap` and `Database Structure` (if a table/model was added).
> - Never edit another teammate's section or mark anything `[x]` before tests + `vendor/bin/pint --test <your files>` pass.

---

## ✨ Features

This is everything the app does today. In this section **HOD** means the Student Union HOD.

| Page | What it does | Who can use it |
|---|---|---|
| **Login & register** (`/login`, `/register`) | Sign in. A student added by the Dosen Pembina or HOD sets a password on `/register`. | Everyone |
| **Dashboard** (`/dashboard`) | HOD sees the whole union. Members see their division requests, meetings, to-dos, prokers and coming agenda. | HOD, Koordinator, Anggota, Magang |
| **My account** (`/akun`) | Your own details, memberships and prokers. | Everyone |
| **Members & divisions** (`/anggota`, `/divisi`, `/jobdesc`) | The people, divisions and jobdescs of the active period. | HOD manages |
| **Dosen Pembina** (`/dosen`) | Periods, divisions, titles, students, password reset, and each student's history. | Dosen Pembina |
| **Proker** (`/proker`) | Committee, divisions, jobdescs with deadlines, and weekly meetings. | HOD sees all; others see prokers they are in |
| **Create & edit proker** (`/proker/baru`) | Create a proker, change its name, date and place, and choose the PJ and HOD Proker. | HOD |
| **Committee members** (on the proker page) | Choose the Koordinator and members of each division. | HOD |
| **Division requests** (`/request-divisi`) | One division asks another for help and follows the status. | Koordinators send and answer |
| **To-do** (`/todo`) | A to-do list per proker division, with due dates. | Koordinator, HOD Proker and HOD write; members read |
| **Timeline** (`/timeline`) | Agenda of every proker. Details are only for its committee, HOD and Dosen. | Everyone reads; HOD and HOD Proker write |
| **Budget** (`/anggaran`) | Plan, real spending and a budget limit per proker. | See [Budget](#budget) |
| **Oprec** (`/oprec`) | Open committee vacancies, review applicants and add members. | HOD and HOD Proker manage; members apply |
| **Internship** (`/internship`) | Interns, mentors, scores and status. A passed intern becomes a member. The program name can be changed. | HOD |
| **Berkas** (`/berkas`) | Results of the current and earlier periods, and files per proker. | HOD |
| **AI** (proker page and Berkas) | Advice, evaluation and period summary. | HOD, see [AI](#ai) |
| **Realtime** (`realtime/`) | Open pages reload when data changes, or ask first if a reload could lose something. | Everyone, when the relay runs |

### Budget

1. A Koordinator of the proker records a plan (*rencana*) or real spending (*realisasi*).
2. HOD approves or rejects it. Only approved entries count. An approved entry is locked.
3. HOD can set a **budget limit** per proker. The page shows the limit, the spending and what is left.
4. The page warns from 80% and when spending is over the limit. It never blocks an entry.

PJ, HOD Proker and Koordinators can read the budget of their running proker.

### AI

Only HOD can create and read AI text. It needs `GEMINI_API_KEY`; without it the AI buttons are hidden.

| Where | What the AI writes |
|---|---|
| Running proker | Advice: is Hari-H close (14 days or less), which divisions to remind, is the budget nearly or fully used |
| Finished proker | Summary and evaluation |
| Berkas, per period | Summary of the whole period |

Sent to Google Gemini: proker and division names, jobdesc titles, dates, counts and budget figures. **Not sent:** people's names, NIM, email, phone, to-do titles and descriptions. The answer is shown once and not kept.

### Finished prokers

A proker with status *Selesai* becomes an archive:

- **HOD** sees the full page, the budget and the AI evaluation.
- **Its former committee** sees a short read-only page: the proker's basic details and their own division's jobdescs and counts.
- Its to-dos and budget are closed to its former committee, and it takes no new Oprec applications.

---

## 📊 Feature Status & Roadmap

| Module / Feature Area | Status | Owner |
|---|---|:-:|
| **Foundation, Supabase Postgres & CI/CD** (Laravel 13, GitHub Actions to CloudPanel) | 🟡 CI tests on Postgres and deploys from `main`; still uses an SSH password (task 2.5) | Sean |
| **Authentication & RBAC** (`/login`, `/register`, `/logout`, `Access::me()`) | 🟢 Auth guards, activation, roles, login throttle & security headers, with tests | BB |
| **Organisation, members & divisions** (`/anggota`, `/divisi`, `/jobdesc`, `OrganisationSeeder`) | 🟢 Scoped to the active period, with tests | BB |
| **Admin console** (`/admin`) | ⚪ Retired; redirects to the dashboard | BB |
| **Dashboards** (HOD) | 🟢 Reads the database; PJ is the same role as Ketupel, so there is no separate PJ view | BB |
| **Dosen Pembina** (`/dosen` periods, divisions, titles & levels, student directory & per-period proker detail) | 🟢 Database-backed, with feature tests | BB |
| **Proker models, migrations & `ProkerStatus`** | 🟢 Merged | Sean |
| **Proker create** (`POST /proker`, form wiring, `ProkerSeeder`) | 🟢 Saved to the database with server rules; `ProkerSeeder` not yet run on Supabase | Sean |
| **Jobdesc targets & weekly meetings** | 🟢 Saved to the database from the proker detail page | Sean (tables), Dzacky (screens) |
| **Proker list & detail** (`/proker`, `/proker/{id}`) | 🟢 Database-backed, with feature tests | Dzacky |
| **Division requests** (koordinator to koordinator) | 🟢 Database-backed, with feature tests | Dzacky |
| **AI integration** (proker advice and evaluation) | 🟡 HOD only: running prokers get advice on Hari-H, divisions to remind and budget; finished ones an evaluation. Tried locally with a real Gemini key; set `GEMINI_API_KEY` on the server and check it there | Sean |
| **Budget** (`/anggaran`) | 🟢 Rencana & realisasi per proker; the proker's Koordinators submit, HOD approves or rejects and sets a budget limit per proker (warning only), PJ and HOD Proker read. A finished proker's budget is HOD only. No receipt uploads yet | Sean |
| **My account** (`/akun`) | 🟢 Everyone previews their own details, memberships and prokers | Sean |
| **Oprec** (`/oprec`) | 🟢 HOD (and a proker's HOD Proker) opens vacancies, reviews applicants and adds members; members apply. No public page for non-members yet | Sean |
| **Timeline** (`/timeline`) | 🟢 Everyone sees agenda names and dates; detail and to-dos only for the proker's committee, HOD and Dosen. HOD and HOD Proker write | Sean |
| **To-do** (`/todo`) | 🟢 Per proker division, with a due date; Koordinator keeps the list, HOD and HOD Proker add to it, members read | Sean |
| **Member dashboard** (`/dashboard`, Koordinator & Anggota) | 🟢 Division request tickets, meetings, to-dos, prokers and upcoming timeline | Sean |
| **HOD Proker** (committee role) | 🟢 One per proker; manages its meetings, timeline, to-dos and Oprec, reads its budget | Sean |
| **Berkas** (`/berkas`) | 🟢 HOD: figures and AI summary per period, proker files (stored on the server that received them) | Sean |
| **Edit proker** (PJ, HOD Proker, name, date, place) | 🟢 HOD; finished prokers are an archive: full page for HOD, a short read-only page for their committee | Sean |
| **Realtime updates** (`realtime/server.js`) | 🟡 Supabase Realtime to the browser over SSE; every signed-in page except the create-proker form reloads on changes, or asks first if a reload could lose something. The relay connects to Supabase; a live change between two accounts and the server are not tested yet | Sean |
| **Internship** (`/internship`, name can be changed, e.g. Pulse) | 🟢 HOD manages interns, mentors, score and status. No attendance yet | Sean |
| **Approvals & task assignees** | ⚪ Tables exist, features not assigned yet | – |

---

## 🗄️ Database Structure

Himpun has **21 domain tables** (+ Laravel system tables).

```mermaid
erDiagram
    organisations ||--o{ terms : has
    organisations ||--o{ divisions : has
    organisations ||--o{ jobdescs : defines
    organisations ||--o{ memberships : has
    organisations ||--o{ prokers : runs

    users ||--o{ memberships : holds
    terms ||--o{ memberships : scopes
    divisions ||--o{ jobdescs : owns
    divisions ||--o{ memberships : places
    jobdescs ||--o{ memberships : assigns
    memberships ||--o| interns : "Pulse intern"

    terms ||--o{ prokers : contains
    prokers ||--o| prokers : "previous_proker_id"
    prokers ||--o{ proker_divisions : configures
    prokers ||--o{ proker_assignments : staffs
    proker_divisions ||--o{ proker_assignments : groups
    memberships ||--o{ proker_assignments : "multi-proker"
    proker_assignments ||--o{ proker_assignments : "reports_to_id"
    proker_divisions ||--o{ proker_division_jobdescs : tracks
    prokers ||--o{ proker_meetings : schedules

    prokers ||--o{ budget_entries : tracks
    prokers ||--o{ documents : stores
    prokers ||--o{ tasks : has
    prokers ||--o{ timeline_items : plans
    memberships ||--o{ interns : mentors
    tasks ||--o{ task_assignees : assigned
    proker_assignments ||--o{ task_assignees : works_on
    prokers ||--o{ oprec_vacancies : opens
    oprec_vacancies ||--o{ oprec_applicants : receives

    prokers ||--o{ division_requests : "koor to koor"
```

### ✅ Already Added (Migrated)

| Table | Key Columns & Constraints | Model Status | Owner (Jobdesc) |
|---|---|---|---|
| **`users`** | `id`, `name`, `email` (unique), `nim` (unique, nullable), `phone` (nullable), `password` (nullable until `/register`), `activated_at`?, `deleted_at`? (soft delete) | ✅ `User` | **BB** *(auth & `/register` 1.1–1.4)* |
| **`organisations`** | `id`, `name`, `slug` (unique), `type` (`himpunan`/`bem`/`mentoring`/`bpm`/`ukm`), `faculty`, `advisor_user_id`? (FK → `users`, Dosen Pembina), `internship_name`? | ✅ `Organisation` | **BB** *(Dosen Pembina 1.1 / 1.4)* |
| **`terms`** | `id`, `organisation_id` (FK), `name` (`25/26`, `26/27`, ...), `starts_on`, `ends_on`, `is_active` | ✅ `Term` | **BB** *(Tab 1 Periode 1.4)* |
| **`divisions`** | `id`, `organisation_id` (FK), `term_id` (FK), `name` · `UNIQUE(organisation_id, term_id, name)` | ✅ `Division` | **BB** *(per-term divisions 1.4)* |
| **`jobdescs`** | `id`, `organisation_id` (FK), `term_id` (FK), `division_id`? (null for HOD; default 6 HOD titles), `title`, `description`, `level` | ✅ `Jobdesc` | **BB** *(per-term HOD/divisi 1.4)* |
| **`memberships`** | `id`, `user_id`, `organisation_id`, `term_id`, `division_id`?, `jobdesc_id`?, `status` · `UNIQUE(user_id, organisation_id, term_id)` | ✅ `Membership` | **BB** *(Tab 1 & Tab 2 1.4)* |
| **`interns`** | `id`, `membership_id` (unique FK), `mentor_membership_id` (FK), `cohort`, `score`, `status` | ✅ `Intern` | **Sean** *(Internship)* |
| **`prokers`** | `id`, `organisation_id`, `term_id`, `previous_proker_id` (self-FK), `name`, `type` (`repeat`/`new`), `status` (`ProkerStatus`), `description`, `starts_on`, `ends_on`, `location`, `budget_limit` (nullable rupiah cap set by HOD) | ✅ `Proker` *(on `Sean`)* | **Sean** (2.1–2.4) |
| **`proker_divisions`** | `id`, `proker_id` (FK), `division_id` (nullable FK), `name` · `UNIQUE(proker_id, name)` | ✅ `ProkerDivision` *(on `Sean`)* | **Sean** (2.1–2.4) |
| **`proker_assignments`** | `id`, `proker_id` (FK), `membership_id` (FK), `proker_division_id` (nullable FK), `role`, `reports_to_id` (self-FK) · `UNIQUE(proker_id, membership_id)` | ✅ `ProkerAssignment` *(on `Sean`)* | **Sean** (2.1–2.4) |
| **`proker_division_jobdescs`** | `id`, `proker_division_id` (FK cascade), `title` (120), `days_before` (int, negative = after Hari-H), `done` (bool) | ✅ `ProkerDivisionJobdesc` *(on `Sean`)* | **Sean** (2.1) · *UI by Dzacky (3.5)* |
| **`proker_meetings`** | `id`, `proker_id` (FK cascade), `scope` (`pleno`/`koor`/`division`), `proker_division_id` (nullable FK), `weekday` (0–6), `starts_at` (time), `place` | ✅ `ProkerMeeting` *(on `Sean`)* | **Sean** (2.1) · *UI by Dzacky (3.5)* |
| **`budget_entries`** | `id`, `proker_id`, `proker_division_id`?, `kind` (`planned`/`actual`), `type` (`income`/`expense`), `category`, `description`, `amount`, `entry_date`, `receipt_path`, `recorded_by`, `status` (`pending`/`approved`/`rejected`), `decided_by`? | ✅ `BudgetEntry` | **Sean** *(Anggaran)* |
| **`oprec_vacancies`** | `id`, `proker_id`, `proker_division_id`?, `title`, `quota`, `requirements`, `opens_at`, `closes_at`, `status` | ✅ `OprecVacancy` | **Sean** *(Oprec)* |
| **`oprec_applicants`** | `id`, `oprec_vacancy_id`, `user_id`, `status`, `notes`, `proker_assignment_id`? · `UNIQUE(oprec_vacancy_id, user_id)` | ✅ `OprecApplicant` | **Sean** *(Oprec)* |
| **`tasks`** | `id`, `proker_id`, `proker_division_id`?, `created_by`?, `title`, `description`, `due_on`, `priority`, `status`, `from_hod` | ✅ `Task` | **Sean** *(To-do)* |
| **`timeline_items`** | `id`, `proker_id`, `title`, `starts_on`, `ends_on`?, `detail`? | ✅ `TimelineItem` | **Sean** *(Timeline)* |
| **`task_assignees`** | `task_id` (FK), `proker_assignment_id` (FK) · `PRIMARY(task_id, proker_assignment_id)` | ⚪ Pivot table | Unassigned *(Tasks)* |
| **`approvals`** | `id`, `approvable` (morphs), `step`, `required_role`, `status`, `acted_by`?, `acted_at`, `note` | ⚪ No model yet | Unassigned *(Approvals)* |
| **`documents`** | `id`, `proker_id`, `type` (`proposal`/`lpj`/`other`), `title`, `path`, `status`, `uploaded_by` | 🟢 `Document` | Sean |
| **`division_requests`** | `id`, `proker_id`, `from_proker_division_id`, `to_proker_division_id`, `from_user_id`, `to_user_id`, `title` (150), `note`, `due_on`, `status` (`Menunggu`/`Diproses`/`Selesai`/`Ditolak`) | ✅ `DivisionRequest` | **Dzacky** (3.1–3.3) |

> **Laravel system tables (already migrated):** `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

---

## 🛠️ Stack & Tooling

- **Backend**: [Laravel 13.x](https://laravel.com)
- **Runtime**: PHP 8.5 (via [Laravel Herd](https://herd.laravel.com))
- **Database**: SQLite (local dev & unit tests) / **Supabase (PostgreSQL)** (production)
- **Frontend**: Blade, [Tailwind CSS v4](https://tailwindcss.com), [Alpine.js](https://alpinejs.dev), Vite, IBM Plex Sans
- **Tests**: PHPUnit (PHP) and `node --test` (JavaScript logic)
- **AI**: Google Gemini (`gemini-3.5-flash-lite`), called from `app/Services/Ai/ProkerSummary.php`
- **Realtime**: Supabase Realtime and a small Node server (`realtime/`)
- **Deployment**: GitHub Actions builds and tests on every push to `main`, then ships to CloudPanel over SSH

---

## 🚀 Local Development Setup

### 1. Prerequisites
Ensure PHP 8.5 and Composer are available in your shell environment:

```bash
# Add Laravel Herd binaries to PATH (macOS)
export PATH="/Users/seantandjaja/Library/Application Support/Herd/bin:$PATH"

php -v
composer -V
```

### 2. Installation & Run

You also need Node.js (version 22 or newer for realtime).

```bash
# 1. Clone repository
git clone https://github.com/Sean-230/Himpun-Cloudcom.git
cd Himpun-Cloudcom

# 2. Install dependencies
composer install
npm install

# 3. Setup environment & database (SQLite by default)
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# 4. Start the app: PHP server, queue, logs and Vite together
composer run dev
```

Open http://localhost:8000.

### 3. Fill in demo data

Run this on a local database only, never on Supabase by accident:

```bash
php artisan db:seed --class=OrganisationSeeder   # members, divisions and jobdescs
php artisan db:seed --class=ProkerSeeder         # baseline prokers
php artisan db:seed --class=DemoSeeder           # demo prokers, to-dos, budgets and an earlier period
```

Sign in with a seeded member's email and the password `password`. Roles come from the member's jobdesc and proker roles: see `app/Support/Access.php` and `app/Support/ProkerAccess.php`.

### 4. Optional: AI and realtime

- **AI**: put a Google Gemini key in `GEMINI_API_KEY` in `.env`. Without it, the AI buttons are hidden.
- **Realtime**: needs Supabase. Put `SUPABASE_URL` and `SUPABASE_SECRET_KEY` in `.env`, keep `composer run dev` running, then in a second terminal:

```bash
cd realtime
npm ci
npm start
```

Open http://localhost:3000 instead of port 8000. More in [`docs/DEPLOY.md`](docs/DEPLOY.md).

### 5. Run the tests

```bash
php artisan test
node --test "tests/js/*.test.mjs"
vendor/bin/pint --test   # code style
```

> Never commit `.env` (it is git-ignored). It holds your keys and database password.

---

## 📄 License
This project is open-source under the [MIT License](LICENSE).
