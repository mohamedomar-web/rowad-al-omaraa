<div align="center">

<img src="rowad-alomaraa/assets/brand/logo-national.webp" alt="Rowad Al-Omaraa National Schools Logo" height="84" />
&nbsp;&nbsp;&nbsp;&nbsp;
<img src="rowad-alomaraa/assets/brand/logo-international.jpeg" alt="Rowad Al-Omaraa International Schools Logo" height="84" />

# Rowad Al-Omaraa Schools — مدارس رواد الأمراء

**Standalone Dual-Track WordPress Theme & School Operations Platform**  
*Zero Third-Party Plugins · 21 Custom Relational MySQL Tables · 7 Role-Based Portals · Bilingual AR (RTL) / EN (LTR)*

[![Live Demo](https://img.shields.io/badge/Live%20Demo-rowadalomaraa.site.je-146C43?style=flat-square&logo=googlechrome&logoColor=white)](https://rowadalomaraa.site.je/)
[![WordPress](https://img.shields.io/badge/WordPress-Custom%20Theme-21759B?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![Zero Plugins](https://img.shields.io/badge/Dependencies-Zero%20Plugins-0C7177?style=flat-square)](#)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)](#)
[![MySQL](https://img.shields.io/badge/MySQL-21%20wp__rao__*%20Tables-4479A1?style=flat-square&logo=mysql&logoColor=white)](#database-schema)
[![Bilingual](https://img.shields.io/badge/Tracks-AR%20RTL%20%7C%20EN%20LTR-74256D?style=flat-square)](#dual-track-architecture)

**[🌐 Live Demo — rowadalomaraa.site.je](https://rowadalomaraa.site.je/)**

</div>

---

## Campus & Track Showcase

| National Track — Smart Classroom | Campus Exterior | International Track — Classroom |
| :---: | :---: | :---: |
| <img src="rowad-alomaraa/assets/media/classroom-smart.jpg" alt="Smart Classroom" width="280" /> | <img src="rowad-alomaraa/assets/media/campus-exterior.jpeg" alt="Campus Exterior" width="280" /> | <img src="rowad-alomaraa/assets/media/intl-classroom.jpeg" alt="International Classroom" width="280" /> |
| **Science & STEM Lab** | **Live GPS Bus Fleet** | **Sports & Campus Facilities** |
| <img src="rowad-alomaraa/assets/media/science-lab.jpeg" alt="Science Lab" width="280" /> | <img src="rowad-alomaraa/assets/media/bus-fleet.jpeg" alt="Bus Fleet" width="280" /> | <img src="rowad-alomaraa/assets/media/football-pitch.jpeg" alt="Football Pitch" width="280" /> |

---

## Dual-Track Architecture

Root `/` serves a **Dual-Track Entry Gateway** (`templates/page-gateway.php`). Selecting a track sets the language, reading direction (`rtl` / `ltr`), branch logo, and color palette across both public pages and internal portals (`inc/class-i18n.php`, `inc/class-router.php`).

| Feature | National Track (`national`) | International Track (`international`) |
| :--- | :--- | :--- |
| **Language & Direction** | Arabic (`ar`, `dir="rtl"`) | English (`en`, `dir="ltr"`) |
| **Primary Brand Color** | Royal Teal `#0C7177` | Royal Plum `#74256D` |
| **Shared Accent** | Olive Gold `#B3B97D` | Olive Gold `#B3B97D` |
| **Typography** | `Readex Pro` | `Nunito` + `Onest` |
| **Route Prefix** | `/national/*` | `/international/*` |

---

## System Architecture

```mermaid
flowchart LR
    U["Browser / Dual-Track Gateway (/)"] --> R["Rowad_Router + Rowad_I18n + Rowad_Roles"]
    R --> P["7 Role Portals (/portal/*)\nVanilla ES6 + Leaflet + Chart.js"]
    P <-->|"fetch() + X-WP-Nonce\n/wp-json/rowad/v1/*"| API["9 WP REST API Controllers\n(inc/api/class-rest-*.php)"]
    API <--> DB[("21 Custom MySQL Tables\nwp_rao_* (DB_VERSION 1.5.0)")]
    API <--> WP[("WP Posts\nSchool News")]
```

---

## 7 Role-Based Portals

Defined in `inc/class-roles.php` and guarded by `Rowad_Router::guard_portals()` + REST `permission_callback`:

| Role Slug | Portal Route | Primary Responsibilities |
| :--- | :--- | :--- |
| `school_admin` | `/portal/admin/` | Academic catalog explorer, classes, subjects, users, parent links, master timetable, fleet, school news |
| `school_scheduler` | `/portal/scheduler/` | Subject-to-teacher assignments, conflict-free class timetables, workload & coverage tracking |
| `school_student_affairs` | `/portal/student-affairs/` | Student enrollment, 360° lazy dossier, auto fee tariffs, invoicing, receipts, admissions queue |
| `school_teacher` | `/portal/teacher/` | Read-only timetable, daily attendance, online exams & grading (strictly for assigned class-subjects) |
| `school_student` | `/portal/student/` | Tiered overview dashboard, subject cards, color-coded timetable, timed online exams, grades, attendance |
| `school_parent` | `/portal/parent/` | Child switcher, daily snapshot, live bus GPS map, grades, attendance, localized tuition ledger |
| `school_bus_driver` | `/portal/bus/` | State-aware morning/afternoon trip controls, live GPS broadcast, trip-filtered boarding checklist |

---

## Key Engineering Highlights

- **Custom Relational Schema (`inc/class-database.php`):** 21 `wp_rao_*` tables (`DB_VERSION = '1.5.0'`) provisioned automatically via `dbDelta()` on theme activation or version bump.
- **Financial & Audit Invariants (`inc/api/class-rest-student-affairs.php`):** `START TRANSACTION` with `SELECT ... FOR UPDATE` row-level locking on payments and invoice voiding, soft-voided invoices (never hard-deleted), append-only payment receipts, and an immutable `wp_rao_audit_log`.
- **Online Exam Engine (`inc/api/class-rest-exams.php`):** Auto-graded MCQ/True-False + manual essay grading, server-side timer enforcement, and zero `correct_answer` leakage prior to submission.
- **Live GPS Bus Tracking (`inc/api/class-rest-bus.php`, `assets/js/bus-map.js`):** Real-time bus telemetry and route waypoints rendered on Leaflet + OpenStreetMap with morning/afternoon trip-filtered boarding logs.
- **Built-in Bilingual SEO (`inc/class-seo.php`):** Meta tags, `canonical`, `hreflang`, Open Graph, Twitter Cards, JSON-LD structured data, custom `/sitemap-rowad.xml`, and `robots.txt` rules.
- **Security Hardening (`functions.php`, `assets/js/api.js`):** Dual-layer login lockout (per IP+account & per IP burst), HTTP security headers, `rowad_kses_svg()` sanitizer, `$wpdb->prepare()` queries, `RowadAPI.esc()` XSS escaping, and CSV formula-injection neutralization.

---

## Repository Structure

```text
royal_schools/
├── rowad-alomaraa/              # Standalone WordPress Theme
│   ├── functions.php            # Theme bootstrap, security headers, auth, asset enqueues
│   ├── inc/
│   │   ├── class-database.php   # 21 wp_rao_* tables via dbDelta()
│   │   ├── class-router.php     # Custom rewrite rules & role-guarded portal routing
│   │   ├── class-i18n.php       # Dual-track (national/international) & RTL/LTR resolution
│   │   ├── class-roles.php      # 7 custom roles, capabilities & /wp-admin guards
│   │   ├── class-seo.php        # Bilingual SEO, JSON-LD, hreflang & XML sitemap
│   │   ├── class-seeder.php     # Synthetic demo data seeder
│   │   └── api/                 # 9 modular REST API controllers (/wp-json/rowad/v1/*)
│   ├── templates/               # Public pages, track gateways, 7 portals & partials
│   └── assets/                  # Design tokens, CSS, ES6 modules, brand & campus media
├── tests/                       # PHP & Node.js unit/integration test suites
├── design-system/               # Design system reference
├── AGENTS.md                    # Engineering guidelines & architecture reference
├── DESIGN.md                    # Visual design system documentation
└── PRODUCT.md                   # Product positioning & institutional commitments
```

---

## Installation & Local Setup

1. Copy or symlink `rowad-alomaraa/` into your WordPress `wp-content/themes/` directory.
2. Activate **Rowad Al-Omaraa** from **Appearance → Themes** in WordPress Admin.
   - Theme activation automatically creates all 21 `wp_rao_*` tables, registers the 7 custom roles, and flushes rewrite rules.
3. Ensure **Settings → Permalinks** is set to **Post name** (or click **Save Changes** to flush rewrite rules if any route returns 404).

### Demo Accounts

> **Note:** Demo login hints on `/login/` only display when `WP_DEBUG` is enabled and the environment type is `local` or `development`.  
> Default demo password (`Rowad_Seeder::DEMO_PASS`): `Rowad@2026`

| Username | Role | Portal |
| :--- | :--- | :--- |
| `admin_rowad` | School Admin | `/portal/admin/` |
| `scheduler_rowad` | Schedule Supervisor | `/portal/scheduler/` |
| `affairs_rowad` | Student Affairs | `/portal/student-affairs/` |
| `teacher_rowad` | School Teacher | `/portal/teacher/` |
| `student_rowad` | Student (National) | `/portal/student/` |
| `student_intl` | Student (International) | `/portal/student/` |
| `parent_rowad` | Parent | `/portal/parent/` |
| `driver_rowad` | Bus Driver / Supervisor | `/portal/bus/` |

---

## Testing & Verification

Run the full PHP & JavaScript test suite (Windows PowerShell):

```powershell
.\tests\run-tests.ps1
```

Or run individual checks:

```powershell
# JavaScript unit tests
node --test tests/js/api.test.mjs

# PHP syntax check
C:\xampp\php\php.exe -l rowad-alomaraa\functions.php
```
