# INTRALink

**INTRALink** is an Industrial Training (INTRA) Management System built with **Laravel 13**, **Filament v5**, **Livewire 4**, and **MySQL 8**. It manages the end-to-end university internship lifecycle—from briefings, applications, and placements to logbooks, evaluations, grading, and appeals—with zero-trust external access, encrypted document storage, tamper-evident audit logging, local AI assistance, and explainable internship recommendations.

> Designed to run **100% free and locally** on Laragon (Windows) with MySQL 8, Mailpit, and Ollama—no Docker, Redis, PostgreSQL, or paid APIs required. Default branding uses a generic institution (`Universiti Teknologi Nusantara` / `UTN`), configurable via `.env`.

---

## Key Features

### Core Industrial Training Workflow
- **Briefings & Eligibility:** Pre-placement briefing attendance (`Time In` → `ATTEND`), configurable minimum CGPA (`2.50` default), student enrollment & CSV import, password-setup links, manual eligibility overrides, and student appeals (`INELIGIBILITY_OVERRIDE`, `LATE_APPLICATION`).
- **Companies & Applications:** Verified company directory, student requests for new companies/contacts requiring `[INTRA]` approval, PIC provisioning & notifications, max active applications limit (`3` default), DomPDF cover letter generation with PDPA-masked NRIC, and atomic sibling `LOCKED_OUT` when a student accepts an offer.
- **Placements & Report Duty:** Placement confirmation, University Supervisor (`[USV]`) assignment, dual-party Report Duty (Student + Company HR) activating `INTRA_ACTIVE`, and rolling 4-week E-Logbook periods.
- **Evaluations, Presentations & Final Grading:** Configurable weighted rubrics for Company Supervisor (`[CSV]`) Evaluations 1 & 2 (locked on submit, hidden from students until `GRADED`), `[INTRA]`-approved 24-hour evaluation amendment unlock windows with automatic scheduled relock, presentation scheduling, and weighted final mark calculation (default: CSV Eval 1 `20%`, CSV Eval 2 `30%`, USV Report `25%`, USV Logbook `15%`, USV Presentation `10%`).

### Core Architectural Enhancements
1. **AI Logbook Copilot, Monthly Summary & Policy RAG Chatbot**
   - Powered by `laravel/ai` with local **Ollama** (`qwen2.5:7b-instruct-q4_K_M` + `nomic-embed-text`) and explicit opt-in **Google Gemini** fallback (`gemini-2.5-flash` + `gemini-embedding-001`).
   - **Human-in-the-loop Copilot:** Refines daily logbook notes into structured fields without auto-saving.
   - **Grounded Monthly Summary:** Summarizes saved daily entries for a rolling month with zero-entry guards.
   - **Hybrid Policy RAG Chatbot:** Combines MySQL `FULLTEXT` search and L2-normalized JSON cosine similarity with weighted Reciprocal Rank Fusion (`semantic: 0.65`, `lexical: 0.35`, `k = 60`), dual confidence refusal thresholds, PII scrubbing, prompt-injection scanning, and 6 seeded UTN INTRA policy guides.
2. **Explainable Smart Internship Recommender & Fit Score**
   - Computes a `0–100%` Fit Score using configurable 6-factor weights (default: Programme `25%`, Exact Skills `20%`, CGPA `15%`, Semantic `15%`, Alumni `15%`, Location/Mode `10%`).
   - Supports **company-level fallback matching** for verified companies with no active openings, hard-constraint warnings (e.g., below minimum CGPA), and observer-invalidated recommendation caching.
3. **Zero-Trust External Access, Encrypted Files & Immutable Audit Log**
   - **Passwordless External Auth (`[CHR]` & `[CSV]`):** Signed, single-use, 15-minute magic links → 6-digit Email OTP (`5 min` TTL, max `5` attempts) → device-bound sessions (`30 min` idle, `4 hr` absolute timeout) + instant revocation.
   - **Step-Up OTP:** Fresh 6-digit Email OTP required for high-stakes actions (application responses, evaluations, amendment requests).
   - **Encrypted Private Storage:** Uploaded documents are validated by MIME/magic bytes and stored on the unlinked `private` disk (`storage/app/private`) using chunked **AES-256-GCM** envelope encryption, served only through policy-authorized, audit-logged streaming downloads.
   - **Immutable Hash-Chained Audit Log:** `audit_logs` is protected by MySQL `BEFORE UPDATE` / `BEFORE DELETE` triggers, Eloquent immutability guards, `AuditRedactor` PII scrubbing, and a `GET_LOCK`-serialized **SHA-256 hash chain** verifiable from `/admin` (`Verify Integrity`).

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel `^13.0` |
| **Admin & External UI** | Filament `^5.0` (4 isolated panels) |
| **Student & Public UI** | Blade, Livewire `^4.0`, Tailwind CSS `^4.0`, Vite `^7.0` |
| **Database / Runtime** | MySQL 8 (`database` driver for sessions, cache, and queues) |
| **AI / Embeddings** | `laravel/ai` — Ollama (primary local) / Google Gemini (opt-in fallback) |
| **Security & Auth** | `spatie/laravel-permission`, `spatie/laravel-activitylog`, dual guards (`web` & `external`), AES-256-GCM |
| **Documents** | `barryvdh/laravel-dompdf`, `smalot/pdfparser` |
| **Local Email** | Mailpit (`127.0.0.1:1025` SMTP, `http://127.0.0.1:8025` UI) |
| **Testing / Quality** | Pest PHP `^4.0`, PHPUnit `^12.5`, Laravel Pint |

---

## Roles & Portal Isolation

Five active roles are enforced via separate guards (`web` vs. `external`), Spatie roles, Policies, and Filament tenant query scoping (`[CIL]` is excluded):

| Role | Code | Guard | Route / Panel | Auth Method |
| :--- | :---: | :---: | :--- | :--- |
| **Student** | `[S]` | `web` | `/student/*` (Livewire 4) | Email & password (`/student/login`) or setup link (`/student/set-password/{token}`) |
| **Unit INTRA Admin** | `[INTRA]` | `web` | `/admin` (Filament v5) | Email & password (`/staff/login`) |
| **University Supervisor** | `[USV]` | `web` | `/usv` (Filament v5) | Email & password (`/staff/login`) |
| **Company HR** | `[CHR]` | `external` | `/hr` (Filament v5) | Passwordless Magic Link + Email OTP (`/visitor`) |
| **Company Supervisor** | `[CSV]` | `external` | `/supervisor` (Filament v5) | Passwordless Magic Link + Email OTP (`/visitor`) |

### Key Routes
- `/` — Public 3-card landing page (`VISITOR`, `STAFF`, `STUDENT`) + local-only Quick Demo Switcher
- `/visitor` & `/visitor/request-link` — Passwordless external access guide & self-service link recovery
- `/external/access/{uuid}`, `/external/otp/{challenge:uuid}`, `/external/step-up/{purpose}` — Zero-Trust magic link, login OTP, and step-up OTP flow
- `/applications/{application}/cover-letter` — Authorized DomPDF cover letter download
- `/documents/{document:uuid}/download` — Policy-authorized, audit-logged AES-256-GCM streaming download

---

## Local Setup (Laragon / Windows)

### 1. Prerequisites
- **Laragon** with **PHP 8.3+** (extensions: `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `intl`, `zip`, `gd`, `curl`, `sodium`) and **MySQL 8**
- **Composer** and **Node.js / npm**
- **Mailpit** for local email capture (`mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025`)
- **Ollama** (optional for AI/embedding features; recommender & policy search degrade gracefully when offline):
  ```powershell
  ollama pull qwen2.5:7b-instruct-q4_K_M
  ollama pull nomic-embed-text
  ```

### 2. Create Database
```sql
CREATE DATABASE IF NOT EXISTS intralink
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

### 3. Install & Configure
```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
npm run build
```

Review `.env` (key settings from `.env.example`):
- **Branding:** `APP_UNIVERSITY_NAME`, `APP_UNIVERSITY_SHORT_CODE`, `APP_UNIVERSITY_UNIT_NAME`
- **Database:** `DB_CONNECTION=mysql`, `DB_DATABASE=intralink`, `DB_USERNAME=root`, `DB_PASSWORD=`
- **Drivers:** `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=private`
- **Mail:** `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`
- **AI:** `AI_PROVIDER=ollama`, `AI_EMBEDDING_PROVIDER=ollama`, `OLLAMA_BASE_URL=http://127.0.0.1:11434` (set `AI_FALLBACK_ENABLED=true` and `GEMINI_API_KEY=...` only if you want opt-in cloud fallback)
- **Demo Switcher:** `DEMO_SWITCHER_ENABLED=true` (automatically blocked when `APP_ENV=production`)

### 4. Migrate, Seed & Index
```powershell
php artisan migrate:fresh --seed
php artisan intralink:embed-policies
php artisan intralink:embed-recommender
```

### 5. Run Local Services
Start these in separate terminals during development/demos (or use `composer dev` for server, queue, pail, and Vite together):
```powershell
mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025
php artisan queue:work database --tries=3 --timeout=120
php artisan schedule:work
```

Open `https://intralink.local.com` (Laragon virtual host) or run `php artisan serve` (`http://127.0.0.1:8000`). Mailpit UI is at `http://127.0.0.1:8025`.

---

## Custom Artisan Commands

| Command | Description |
| :--- | :--- |
| `php artisan intralink:embed-policies {--force}` | Chunks, scans, and embeds INTRA policy documents for hybrid RAG. |
| `php artisan intralink:embed-recommender {--force}` | Generates PII-free L2-normalized JSON embeddings for students, companies, and openings. |
| `php artisan intralink:relock-expired-evaluations` | Scheduled every 15 minutes; auto-relocks evaluations after their 24-hour amendment unlock expires. |
| `php artisan intralink:demo-tamper-audit --simulate` | Local-only demo helper (blocked in production) to simulate DB tampering on `audit_logs`. |
| `php artisan intralink:demo-tamper-audit --restore` | Restores the simulated tampered row and re-enables append-only MySQL triggers. |

---

## Seeded Demo Accounts

All seeded accounts use synthetic `.test` addresses routed to Mailpit. Password for internal (`web` guard) demo accounts: **`IntraLink#2026`**.

| Role | Name | Email | Auth / Panel |
| :--- | :--- | :--- | :--- |
| `[INTRA]` Admin | Dr. Farhana Zainal | `intra.admin@utn.test` | Password → `/admin` |
| `[USV]` Supervisor | Assoc. Prof. Ir. Razak Hamdan | `usv.razak@utn.test` | Password → `/usv` |
| `[USV]` Supervisor | Ts. Dr. Tan Mei Ling | `usv.meiling@utn.test` | Password → `/usv` |
| `[S]` Student (`BSE`, `3.58`) | Aiman Hakim bin Roslan | `aiman.hakim@student.utn.test` | Password → `/student/dashboard` |
| `[S]` Student (`BCY`, `3.42`) | Nurul Izzah binti Kamarudin | `nurul.izzah@student.utn.test` | Password → `/student/dashboard` |
| `[S]` Student (`BEE`, `2.38`) | Chong Wei Ming | `chong.weiming@student.utn.test` | Password → `/student/dashboard` |
| `[S]` Student (`BDA`, `3.65`) | Kavitha a/p Subramaniam | `kavitha.subra@student.utn.test` | Password → `/student/dashboard` |
| `[CHR]` Company HR | Puan Nadia Salleh *(Nusantara Cloud)* | `nadia.hr@nusantaracloud.test` | Passwordless Magic Link + OTP → `/hr` |
| `[CHR]` Company HR | Encik Hafizuddin Omar *(Sinar CyberDefense)* | `hafiz.hr@sinarcyber.test` | Passwordless Magic Link + OTP → `/hr` |
| `[CSV]` Company Supervisor | Daniel Tan Wei Jian *(Nusantara Cloud)* | `daniel.csv@nusantaracloud.test` | Passwordless Magic Link + OTP → `/supervisor` |
| `[CSV]` Unverified Contact | Siti Mariam Yusof *(Nusantara Cloud)* | `mariam.newcsv@nusantaracloud.test` | Blocked (`PENDING`) until `[INTRA]` verifies |

When `DEMO_SWITCHER_ENABLED=true` and `APP_ENV=local`, the landing page includes a **Quick Demo Switcher**: internal personas sign in directly, while external personas dispatch a real 15-minute signed magic link to Mailpit so Zero-Trust OTP verification is never bypassed.

The seeder populates 1 active semester (`2026-S2`), 20 synthetic students, 18 Malaysian companies (including 2 verified companies with zero openings for fallback matching and 1 pending company request), historical alumni placements, active showcase workflows, 6 Markdown policy docs, and a valid pre-seeded SHA-256 audit chain.

---

## Testing & Formatting

Run the automated Pest test suite (AI, embeddings, mail, and private storage use fakes):

```powershell
php artisan test
```

Format code with Laravel Pint:

```powershell
vendor\bin\pint --test
```

Key test suites cover Zero-Trust magic links & OTPs, evaluation lifecycles & step-up OTP, hash-chain tamper detection, AES-256-GCM document encryption, PIC workflows & NRIC handling, student enrollment & CSV import, AI Copilot & policy RAG, hybrid RRF scoring, and Fit Score math/caching.

---

## Project Structure

```text
app/
├── Actions/          # Domain use cases (Appeals, Applications, Audit, Companies, Evaluations, Logbook, Placements, Students, ZeroTrust)
├── Ai/Agents/        # LogbookCopilotAgent, MonthlySummaryAgent, PolicyChatbotAgent
├── Console/Commands/ # Embedding, evaluation auto-relock, and local audit-tamper demo commands
├── Enums/            # Domain & workflow state enums
├── Filament/         # 4 isolated panels: Admin, Usv, Hr, Supervisor
├── Http/             # Landing, auth, demo switcher, external Zero-Trust, document streaming controllers & middleware
├── Jobs/             # Async embedding jobs (database queue)
├── Livewire/Student/ # Bespoke Student portal components (incl. Copilot, Recommender, Policy Chatbot)
├── Models/           # Eloquent models
├── Observers/        # Recommendation cache invalidation observers
├── Policies/         # Role & object-ownership authorization policies
└── Services/         # AI/RAG, HashChainedAudit, EncryptedDocument/CoverLetter, Recommender, ZeroTrust/MFA
config/               # ai.php, auth.php, filesystems.php, intralink.php
database/
├── migrations/       # Ordered MySQL 8 migrations incl. FULLTEXT indexes & audit_logs triggers
└── seeders/          # Roles, settings, rubrics, demo users/companies/alumni, showcase workflows, 6 policy_docs/
docs/architecture/    # Complete architectural blueprint (schema, state machines, security, AI/RAG, roadmap, ASVS/PDPA)
routes/               # web.php, student.php, external.php, console.php
tests/                # Pest Feature & Unit test suites
```

---

## Architecture Documentation

Detailed design documentation is available in [`docs/architecture/`](docs/architecture/00-index.md):

- [00-index.md](docs/architecture/00-index.md) — Blueprint index & locked stack constraints
- [01-database-schema.md](docs/architecture/01-database-schema.md) — ERD, MySQL 8 schema, `FULLTEXT`, `JSON` embeddings & triggers
- [02-state-machines.md](docs/architecture/02-state-machines.md) — Lifecycle state diagrams & transition guards
- [03-zero-trust-security.md](docs/architecture/03-zero-trust-security.md) — STRIDE threat model, Zero-Trust sequences, RBAC, AES-256-GCM & hash chain
- [04-ai-rag-and-recommender.md](docs/architecture/04-ai-rag-and-recommender.md) — AI agents, hybrid RAG + RRF, Fit Score formula & caching
- [05-app-structure-and-setup.md](docs/architecture/05-app-structure-and-setup.md) — Application architecture & Laragon runbook
- [06-roadmap-tests-and-demo.md](docs/architecture/06-roadmap-tests-and-demo.md) — Roadmap, test matrix & live demo script
- [07-standards-mapping.md](docs/architecture/07-standards-mapping.md) — OWASP ASVS 5.0.0 & Malaysia PDPA mapping

---

## Security Notes

- Never deploy with `APP_DEBUG=true` or `DEMO_SWITCHER_ENABLED=true`.
- Keep `storage/app/private` unlinked from `public/`.
- Do not expose `APP_KEY` or `INTRALINK_BLIND_INDEX_KEY`; they protect encrypted documents, wrapped DEKs, NRIC blind indexes, and HMAC OTP hashes.
- Report security issues privately to the project maintainer rather than opening a public issue.
