# SmartEdge Tech Academy — Comprehensive System & Deployment Documentation

**Platform**: SmartEdge Institutional ERP, Admissions Engine, Bursary Ledger & Embedded LMS  
**Stack**: Laravel 13 (PHP 8.5) · Inertia.js · Vue 3 + TypeScript · Vite 8 · PostgreSQL 16  
**Institution**: SmartEdge Tech Academy — Paynesville Main Campus, Montserrado County, Liberia

---

## Table of Contents

1. [System Architecture Overview](#1-system-architecture-overview)
2. [Deploying to a Remote Test / Staging Environment (Do This First)](#2-deploying-to-a-remote-test--staging-environment-do-this-first)
   - [Option A: Fresh Ubuntu/Debian VPS (1-Command Automated Provisioning)](#option-a-fresh-ubuntudebian-vps-1-command-automated-provisioning)
   - [Option B: Existing cPanel / CyberPanel / Contabo Server](#option-b-existing-cpanel--cyberpanel--contabo-server)
3. [Promoting to Live Production](#3-promoting-to-live-production)
4. [Authentication, RBAC & Security Controls](#4-authentication-rbac--security-controls)
5. [Core Functional Subsystems](#5-core-functional-subsystems)
   - [5.1 Public Intake & Multi-Course Application Engine](#51-public-intake--multi-course-application-engine)
   - [5.2 Cohort Auto-Code Generation & Capacity Waitlisting](#52-cohort-auto-code-generation--capacity-waitlisting)
   - [5.3 Student Index Number Generator (5 Institutional Formats)](#53-student-index-number-generator-5-institutional-formats)
   - [5.4 Official Admission Letter Template & Merge Engine](#54-official-admission-letter-template--merge-engine)
   - [5.5 Automated Domain Email Generation & Mailbox Provisioning](#55-automated-domain-email-generation--mailbox-provisioning)
   - [5.6 Embedded LMS Studio, Multi-Attempt Timed Quizzes & Certificates](#56-embedded-lms-studio-multi-attempt-timed-quizzes--certificates)
   - [5.7 Tuition Billing, Receipts & MTN Mobile Money (MoMo)](#57-tuition-billing-receipts--mtn-mobile-money-momo)
6. [Database & Storage Directory Map](#6-database--storage-directory-map)
7. [Complete Environment Variables Reference](#7-complete-environment-variables-reference)
8. [Routine Operations, Backups & Troubleshooting](#8-routine-operations-backups--troubleshooting)

---

## 1. System Architecture Overview

```
┌────────────────────────────────────────────────────────────────────────────┐
│                        Browser / Mobile PWA Client                         │
│     Vue 3 + TypeScript Single-Page Experience via Inertia.js Protocol      │
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      │ HTTPS (TLS 1.2/1.3)
┌─────────────────────────────────────▼──────────────────────────────────────┐
│                   Nginx / Apache Reverse Proxy + TLS                       │
│   Static Cache (/build/assets immutable) · Security Headers · PHP-FPM 8.5  │
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      │
┌─────────────────────────────────────▼──────────────────────────────────────┐
│                     Laravel 13 Application Core (laravel/)                 │
│  ┌────────────────────┐ ┌────────────────────┐ ┌────────────────────────┐  │
│  │ Controllers &      │ │ Domain Actions     │ │ Services               │  │
│  │ FormRequests       │ │ (Admissions, LMS,  │ │ - AdmissionLetterSvc   │  │
│  │                    │ │  Staff, Workflow)  │ │ - IndexNumberGenerator │  │
│  │ Middleware:        │ │                    │ │ - InstitutionalEmail   │  │
│  │ - PortalRole (RBAC)│ │ Events/Listeners:  │ │ - MtnMomoGateway       │  │
│  │ - SecurityHeaders  │ │ - ApplicantAdmitted│ │ - SmsGateways          │  │
│  └────────────────────┘ └────────────────────┘ └────────────────────────┘  │
└───────────┬─────────────────────────┬──────────────────────────┬───────────┘
            │                         │                          │
┌───────────▼───────────┐ ┌───────────▼───────────┐ ┌────────────▼───────────┐
│   PostgreSQL 16 DB    │ │ Private Local Storage │ │ External Integrations  │
│ Users, RBAC, Cohorts, │ │ - Letter Templates    │ │ - SMTP (Port 465 TLS)  │
│ Applications, LMS,    │ │ - Applicant Dossiers  │ │ - cPanel / Cloudflare  │
│ Finance, Audit Logs   │ │ - LMS Deliverables    │ │ - MTN MoMo / SMS APIs  │
└───────────────────────┘ └───────────────────────┘ └────────────────────────┘
```

### Key Design Principles
- **Zero `env()` Leaks Outside `config/`**: All environment flags are normalized inside `laravel/config/smartedge.php` and `laravel/config/services.php`, making `php artisan config:cache` 100% deterministic.
- **Zero External Binary Dependencies for Document Merging**: `.docx` placeholder merging (`word/document.xml`) and native A4 `%PDF-1.4` generation run in pure PHP using `zlib` and `gd`.
- **PWA Cache Isolation (`service-worker.js` v3)**: Only public informational routes (`/`, `/programs`, `/courses`, `/policies`, `/contact`) are cached for offline reading; all portal, authentication, API, and document download routes strictly bypass Service Worker caching.

---

## 2. Deploying to a Remote Test / Staging Environment (Do This First)

Point a test subdomain (for example `staging.smartedgetech-academy.net` or `test.flexyridegh.com`) to your remote server's IP address before running the steps below.

### Option A: Fresh Ubuntu/Debian VPS (1-Command Automated Provisioning)

1. **Upload or clone the repository onto the remote server** (e.g. `/var/www/smartedge`):
   ```bash
   sudo mkdir -p /var/www/smartedge
   # Copy project via rsync or git clone:
   rsync -avz --exclude='laravel/node_modules' --exclude='laravel/vendor' \
     ./ user@YOUR_SERVER_IP:/var/www/smartedge/
   ```

2. **Run the automated server provisioner** (installs PHP 8.5-FPM, PostgreSQL 16, Nginx, Node 20, Composer 2, Supervisor, Cron, UFW, and Let's Encrypt HTTPS, and seeds the full staging demo dataset):
   ```bash
   cd /var/www/smartedge
   chmod +x deploy/*.sh

   sudo ./deploy/provision-server.sh \
     --env=staging \
     --domain=staging.smartedgetech-academy.net \
     --ssl-email=bright.agyemang@flexyridegh.com \
     --seed
   ```

3. **Set your live SMTP password in `laravel/.env` and refresh the config cache**:
   ```bash
   sudo nano /var/www/smartedge/laravel/.env
   # Update MAIL_HOST, MAIL_PORT=465, MAIL_SCHEME=smtps, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS
   cd /var/www/smartedge/laravel
   sudo -u www-data php artisan config:cache
   sudo -u www-data php artisan queue:restart
   ```

### Option B: Existing cPanel / CyberPanel / Contabo Server

If your remote test server already runs Apache/LiteSpeed + PostgreSQL (e.g., CyberPanel or cPanel with SSH):

1. **Build frontend assets locally (optional if Node 20+ is not installed on the shared host)**:
   ```bash
   cd laravel && npm ci && npm run build
   ```
2. **Upload project files** to `/home/<account>/smartedge` and set your subdomain's **Document Root** to:
   ```text
   /home/<account>/smartedge/laravel/public
   ```
3. **Create a PostgreSQL database & user** in your hosting panel, then configure `laravel/.env`:
   ```bash
   cd /home/<account>/smartedge
   cp laravel/.env.staging.example laravel/.env
   nano laravel/.env
   # Set APP_URL=https://your-test-subdomain.com, DB_*, and MAIL_* credentials
   ```
4. **Execute the deployment script**:
   ```bash
   chmod +x deploy/*.sh
   ./deploy/deploy.sh --env=staging --seed --skip-build
   ```

### Remote Test Environment Verification Checklist
- Visit `https://<your-test-domain>/api/health` $\rightarrow$ confirms `"ok": true, "database": "connected"`.
- Visit `https://<your-test-domain>/login` $\rightarrow$ because `APP_ENV=staging` and `SMARTEDGE_DEMO_ACCOUNTS_ENABLED=true`, the **1-Click Test Access** role pills (`Super Admin`, `Admissions Lead`, `Instructor`, `Finance Officer`, `Student`) are active for QA testing (default password: `SmartEdge@2026!`).
- Submit a test application at `/apply`, approve it in `/admissions-control`, confirm the **Official Admission Offer** email arrives with the attached PDF/DOCX letter, and click **Download Admission Letter** inside the email — because `APP_URL` now points to your live remote HTTPS domain, the Applicant Portal opens directly from any device!

---

## 3. Promoting to Live Production

When QA sign-off on the remote test server is complete:

1. **Prepare `laravel/.env` from `laravel/.env.example`**:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://portal.smartedgetech-academy.net`
   - `SMARTEDGE_DEMO_ACCOUNTS_ENABLED=false` *(enforced by `deploy.sh`!)*
   - `SMARTEDGE_FORCE_HTTPS=true`
   - `MOMO_MOCK_MODE=false` *(with live MTN MoMo production API credentials)*
   - `ADMIN_BOOTSTRAP_EMAIL=admin@smartedgetech-academy.net`
2. **Run Production Deployment & Clean Institutional Bootstrap**:
   ```bash
   ./deploy/deploy.sh --env=production --seed
   ```
   - Unlike `--env=staging`, `--env=production --seed` runs `ProductionBootstrapSeeder`, which creates **only** the 8 official roles, granular permissions, 22 departments, 9 programs, system settings, official courses, and **one** Super Administrator account with a randomly generated one-time password (`force_password_change = true`), leaving zero fake students or demo accounts in production.
3. **Subsequent Code Releases** (without re-seeding):
   ```bash
   git pull origin main
   ./deploy/deploy.sh --env=production
   ```

---

## 4. Authentication, RBAC & Security Controls

### 8 Institutional Roles (Priority Hierarchy)
| Role Slug | Title | Primary Portal | Key Capabilities |
|---|---|---|---|
| `super_admin` | Super Administrator | `/super-admin`, `/dashboard` | Global visibility across all 22 portals, staff account provisioning, department staffing, institutional settings, security audit trail |
| `academy_director` | Academy Director | `/academy-director`, `/workspace` | Executive authority across workflows, capacity overrides, staff provisioning, executive summary |
| `admissions_leadership` | Admissions Leadership | `/admissions-control` | Admit/deny applicants, promote waitlisted candidates, manage cohorts, upload official admission letter templates, configure index formats |
| `finance` | Finance & Student Accounts | `/finance` | Record manual payments, adjust invoices, issue multi-channel bursary receipts, export transaction ledgers |
| `department_lead` | Department Lead | `/department` | SLA case approvals/denials, staff assignment supervision within assigned department |
| `department_officer` | Department Officer | `/department` | Process assigned workflow cases, record case notes |
| `instructor` | Faculty Instructor | `/instructor`, `/instructor/courses/{code}` | LMS Studio (modules, Drive/video lessons, multi-attempt timed quizzes, dropboxes), attendance, gradebook |
| `student` | Enrolled Student | `/student`, `/student/courses/{code}` | Classroom modules, live countdown quizzes, capstone submissions, MoMo tuition checkout, admission letter, transcript & certificates |

### Built-In Security Hardening
- **Multi-Identifier Sign-In**: Students can authenticate with their generated domain email (`sea-26-swe-0096@smartedgetech-academy.net`), Student Index Number (`SEA-26-SWE-0096`), or personal email.
- **First-Login Password Enforcement**: Newly admitted students and provisioned staff start with `force_password_change = true` and must set a confidential permanent password before accessing workspaces.
- **TOTP Two-Factor Authentication (MFA)**: Configurable at `/workspace/security/mfa` with encrypted TOTP secrets and recovery backup codes.
- **Brute-Force & Session Timeouts**: Rate-limited login/MFA/tracker endpoints, automatic account lockout after configurable failed attempts, idle timeout, HSTS, CSP, `X-Frame-Options: SAMEORIGIN`, and CSV formula-injection neutralization.

---

## 5. Core Functional Subsystems

### 5.1 Public Intake & Multi-Course Application Engine
- Public multi-step intake at `/apply` (`IntakeController` $\rightarrow$ `SubmitApplicationAction`) supports multi-course selection, passport photo & academic document uploads, automatic reference code generation (`SEA-YYYY-XXXXXX`), and workflow case creation.

### 5.2 Cohort Auto-Code Generation & Capacity Waitlisting
- Formula: `{PROGRAM-CODE}-{YEAR}-{SCHEDULE}-{UNIQUE-SUFFIX}` (e.g., `SWE-2026-DAY-A1`, `SWE-2026-DAY-A2`).
- Strictly auto-generated in `Cohort::generateUniqueCode()` and reactive in `/workspace/cohorts`. When a cohort reaches `intake_capacity`, new applicants can be queued onto the Priority Waitlist and promoted in one click.

### 5.3 Student Index Number Generator (5 Institutional Formats)
Managed in `app/Services/Admissions/IndexNumberGenerator.php` and selectable in `/admissions-control` or `/workspace/settings`:
1. `program_hyphen` *(Default)*: `SEA-26-SWE-0096` (`SEA-{YY}-{PROG}-{SEQ4}`)
2. `numeric_polytechnic`: `2026010096` (`{YYYY}{DEPT_NO}{SEQ4}`)
3. `cohort_schedule`: `SEA-2026-DAY-0096` (`SEA-{YYYY}-{SHIFT}-{SEQ4}`)
4. `classic_serial`: `SEA-STU-2026-00096` (`SEA-STU-{YYYY}-{SEQ5}`)
5. `compact_check`: `SE26SWE096U` (`SE{YY}{PROG}{SEQ3}{CHK}` with Modulo-36 check digit)

### 5.4 Official Admission Letter Template & Merge Engine
Managed in `app/Services/Admissions/AdmissionLetterService.php`:
- Admins upload `.docx`, `.pdf`, `.html`, or `.txt` templates in `/admissions-control` (**Letter Template & Index Format**).
- Supported tokens: `{{student_name}}`, `{{first_name}}`, `{{last_name}}`, `{{index_number}}`, `{{student_email}}`, `{{application_reference}}`, `{{program_name}}`, `{{cohort}}`, `{{award_level}}`, `{{delivery_mode}}`, `{{study_schedule}}`, `{{admission_date}}`, `{{invoice_number}}`, `{{tuition_amount}}`, `{{currency}}`, `{{due_date}}`, `{{institution_name}}`, `{{campus_address}}`, `{{registrar_signatory}}`, `{{director_signatory}}`.
- Upon admission (`AdmitApplicantAction`), `SendAdmissionOfferEmail` dispatches the HTML offer email (with the personalized letter attached directly AND linked on `/admissions/status`) and stamps `admission_notified_at`, unlocking downloads on both `/admissions/status` and `/student`.

### 5.5 Automated Domain Email Generation & Mailbox Provisioning
Managed in `app/Services/Identity/InstitutionalEmailService.php`:
- **Student Format**: `{indexnumber}@{student_domain}` (e.g., `sea-26-swe-0096@smartedgetech-academy.net`), while preserving `personal_email` for initial credential delivery.
- **Staff Format**: `{firstname}.{lastname}@{staff_domain}` (e.g., `grace.weah@smartedgetech-academy.net`, stripping honorifics and auto-incrementing on collisions) via `/super-admin` $\rightarrow$ **Provision Staff Account**.
- **Pluggable Mailbox Host Drivers** (configurable in `/workspace/settings` $\rightarrow$ **Campus & Identity**):
  - `none`: Portal login & directory identity only.
  - `cpanel`: Calls cPanel UAPI (`Email/add_pop`) to create live IMAP/Webmail accounts.
  - `cloudflare`: Calls Cloudflare Email Routing API to forward institutional emails to `personal_email`.
  - `webhook`: Sends HMAC-SHA256 signed payloads to Google Workspace / Microsoft 365 / Mailcow automation endpoints.

### 5.6 Embedded LMS Studio, Multi-Attempt Timed Quizzes & Certificates
- **Instructor Studio** (`/instructor/courses/{code}`): Publish course modules, embed YouTube/Google Drive lab materials, create assignment dropboxes, and author multi-attempt timed quizzes (`available_from` $\rightarrow$ `due_at`, `time_limit_minutes` per try, `max_attempts` pool, score overrides, and attempt resets).
- **Student Classroom** (`/student/courses/{code}`): Features a live digital countdown banner (`MM:SS`) with 5-minute amber warnings, 60-second pulsing red alerts, auto-submission at `00:00`, highest-score gradebook synchronization, and SHA-256 verifiable completion certificates (`/verify-credential/{index}`).

### 5.7 Tuition Billing, Receipts & MTN Mobile Money (MoMo)
- Auto-generates itemized tuition invoices (`INV-YYYY-XXXXX`) on admission.
- Supports student self-service MTN MoMo USSD push (`/student/pay-momo` + `/api/momo/callback` webhook) and Finance Officer manual cash/bank/MoMo recording with printable treasury receipts (`/receipt/{reference}`).

---

## 6. Database & Storage Directory Map

- **Primary Database**: PostgreSQL (`users`, `roles`, `permissions`, `user_roles`, `departments`, `staff_profiles`, `department_assignments`, `programs`, `cohorts`, `applications`, `application_courses`, `application_documents`, `student_profiles`, `instructor_profiles`, `academic_years`, `academic_terms`, `classrooms`, `courses`, `course_sections`, `timetable_slots`, `course_enrollments`, `attendance_records`, `assessments`, `assessment_results`, `course_modules`, `lms_lessons`, `lms_lesson_completions`, `lms_assignments`, `lms_assignment_submissions`, `lms_quizzes`, `lms_quiz_questions`, `lms_quiz_attempts`, `lms_forum_threads`, `lms_forum_replies`, `finance_records`, `payment_transactions`, `workflow_cases`, `broadcast_announcements`, `notifications`, `system_settings`, `login_attempts`, `audit_log`).
- **Private Storage (`laravel/storage/app/private/`)** *(Never publicly web-accessible)*:
  - `templates/admission_letter/` — Admin-uploaded `.docx`/`.pdf`/`.html` admission letter templates.
  - `applications/` & `documents/` — Applicant transcripts and national IDs (served only via authorized `DocumentController`).
  - `lms/submissions/` & `lms/lessons/` — Student assignment uploads and lesson attachments.
- **Public Storage (`laravel/storage/app/public/` $\rightarrow$ `public/storage`)**:
  - Verified student portrait photos for portal ID cards.

---

## 7. Complete Environment Variables Reference

| Variable | Staging Example | Production Example | Purpose |
|---|---|---|---|
| `APP_ENV` | `staging` | `production` | Runtime environment mode |
| `APP_DEBUG` | `false` | `false` | Must ALWAYS be `false` on remote servers |
| `APP_URL` | `https://staging.smartedgetech-academy.net` | `https://portal.smartedgetech-academy.net` | Canonical base URL used in emails & signed links |
| `SMARTEDGE_FORCE_HTTPS` | `true` | `true` | Forces `https://` scheme behind reverse proxies |
| `SMARTEDGE_DEMO_ACCOUNTS_ENABLED` | `true` | `false` | Shows/hides 1-click demo role pills on `/login` |
| `ADMIN_BOOTSTRAP_EMAIL` | — | `admin@smartedgetech-academy.net` | Initial Super Admin created by `ProductionBootstrapSeeder` |
| `DB_CONNECTION` | `pgsql` | `pgsql` | PostgreSQL database driver |
| `DB_URL` / `DATABASE_URL` | Optional URI | `postgresql://user:pass@host:5432/smartedge_prod?sslmode=require` | Overrides `DB_HOST`/`DB_DATABASE` when using a managed PostgreSQL connection string (`smartedge_db` in Docker) |
| `DB_DATABASE` | `smartedge_staging` (`smartedge_db` in Docker) | `smartedge_prod` (`smartedge_db` in Docker) | Target PostgreSQL database name when `DB_URL` is blank |
| `MAIL_MAILER` | `smtp` | `smtp` | Outbound email transport |
| `MAIL_SCHEME` | `smtps` | `smtps` | Use `smtps` for Port `465` SSL/TLS (`smtp` for `587`) |
| `MAIL_HOST` / `MAIL_PORT` | `mail.flexyridegh.com` / `465` | `mail.smartedgetech-academy.net` / `465` | SMTP server & port |
| `MAIL_FROM_ADDRESS` | Must match `MAIL_USERNAME` domain | `admissions@smartedgetech-academy.net` | Authenticated sender address |
| `MAILBOX_PROVISION_DRIVER` | `none` | `none` / `cpanel` / `cloudflare` / `webhook` | Auto-provision domain mailboxes on admission/onboarding |
| `MOMO_MOCK_MODE` | `true` | `false` | Simulates instant MoMo approval in staging; live API in prod |
| `SMS_GATEWAY` | `log` | `africastalking` / `twilio` | Outbound SMS notifications driver |
| `AI_PROVIDER` | `gemini` | `gemini` | Active AI assessment provider (Google AI Studio / Gemini only; legacy value ignored) |
| `GEMINI_AI_ENABLED` | `true` | `true` | Enables Google Gemini AI quiz marking & tutor studio tools |
| `GEMINI_API_KEY` | `AIza...` | `AIza...` | Google AI Studio key (`https://aistudio.google.com/apikey`); can also be set in Admin Settings UI |
| `GEMINI_MODEL` | `gemini-3.5-flash-lite` | `gemini-3.5-flash-lite` | Primary Gemini model (falls back to `gemini-3.5-flash`) |
| `AI_QUIZ_DRAFT_MODE` | `true` | `true` | Holds AI-marked quiz scores as drafts requiring tutor approval before gradebook release |

---

## 8. Routine Operations, Backups & Troubleshooting

### Manual Backup & Restore
```bash
# Run an immediate database + private storage backup:
./deploy/backup-db.sh

# Restore a PostgreSQL .dump backup:
pg_restore -h 127.0.0.1 -U smartedge_user -d smartedge_prod --clean --if-exists backups/smartedge_db_YYYYMMDD_HHMMSS.dump
```

### Common Troubleshooting
1. **Email links open `localhost:8000` or show Offline screen**:
   - Ensure `APP_URL` in `laravel/.env` is set to your remote `https://...` domain (never `http://localhost:8000`), then run `php artisan config:cache`.
   - Ensure the remote web server (Nginx/Apache) is running; `service-worker.js` (`v3`) automatically clears older `v2` caches on next load.
2. **SMTP `550 Sender verify failed`**:
   - Ensure `MAIL_FROM_ADDRESS` uses the exact mailbox or verified domain authenticated by `MAIL_USERNAME`.
3. **Changes to `.env` not taking effect on remote server**:
   - Because `deploy.sh` enables `config:cache` for performance, always run `cd laravel && php artisan config:cache && php artisan queue:restart` after editing `.env`.
