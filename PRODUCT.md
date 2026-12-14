# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Standalone dual-track WordPress theme (`rowad-alomaraa`) with zero external plugin dependencies: 14 custom relational MySQL tables (`wp_rao_*`) provisioned via `dbDelta()`, custom WP REST API (`/wp-json/rowad/v1/*`), vanilla ES6 modules, Leaflet + OpenStreetMap for live bus tracking, and Chart.js for academic analytics.

## Users

- **Prospective Riyadh Families (Persuade):** Parents choosing between the National Arabic track and the International English track, reviewing curriculum, tuition fees, facilities, and admissions.
- **School Admins (Operate):** Managing academic stages, classes, subjects, teacher assignments, parent-student links, buses, and admissions.
- **Teachers (Operate):** Managing class timetables, daily batch attendance, creating/publishing online exams (MCQ, true/false, short answer, essay), manually grading essays, and recording term grades.
- **Students (Operate):** Viewing personal dashboards, weekly timetables, upcoming exam countdowns, taking timed online exams, and checking grades and attendance.
- **Parents (Operate):** Switching between multiple enrolled children to monitor grades, attendance, schedules, and live school bus GPS location plus boarding/drop-off status.
- **Bus Supervisors / Drivers (Operate, Mobile-First):** Starting/ending morning and afternoon trips, broadcasting live GPS coordinates (or demo simulation), and marking student boarding/drop-off status.

## Product Purpose

Unify Rowad Al-Omaraa Schools' public brand presence and daily academic/transport operations into a single bespoke dual-track WordPress theme, replacing fragmented Woodmart/Elementor pages and dead `/wp-admin/` login links with a unified educational platform.

## Positioning

A single royal-patronage Riyadh educational institution operating two full linguistic and visual tracks—National (Arabic RTL) and International (English LTR)—under one unified academic and transport platform, where prospective families experience the institutional stature upfront and enrolled families operate all school workflows in one coherent system.

## Operating Context

- Location: Riyadh, Saudi Arabia (Exit 9, Ishbiliyah District, Abdullah Bin Qais Street).
- Entry Flow: Root `/` serves a Dual-Track Entry Gateway where visitors choose between National Schools (Arabic RTL) and International Schools (English LTR); the choice sets language, reading direction (`rtl`/`ltr`), branch royal-crown logo, and track palette across both public pages and internal portals.
- Five dedicated role-based portals (`/portal/admin/`, `/portal/teacher/`, `/portal/student/`, `/portal/parent/`, `/portal/bus/`) accessed from a unified `/login/` gateway.

## Capabilities and Constraints

- Zero third-party WordPress plugin dependency; all database schema, roles, routing, REST endpoints, exam engine, and bus tracking live inside the theme.
- Online exam engine supports automatic grading (MCQ/true-false) and manual essay grading, with server-side timer enforcement and zero answer leakage prior to submission.
- Strict data ownership checks: parents access only their linked children and assigned bus coordinates.
- Bilingual dual-track parity: National track runs Arabic RTL; International track runs English LTR, sharing unified structural logic.

## Brand Commitments

- **Official Names:**
  - National: مدارس رواد الأمراء الأهلية (Rowad Al-Omaraa National Schools) — established 1429 AH.
  - International: Rowad Al-Omaraa International Schools (مدارس رواد الأمراء العالمية) — International Department opened 1445 AH.
  - Parent Company: شركة رواد الأمراء للتدريب والتعليم.
- **Patronage & Accreditation:** Founded on the initiative of HRH Prince Dr. Abdulaziz bin Abdulrahman bin Abdulaziz Al Saud (Chairman of the Board); accredited by the Saudi Ministry of Education and Cognia.
- **Binding Palette Commitments:**
  - National Track (`[data-track="national"]`): Deep Royal Teal `#0C7177` + Olive Gold `#B3B97D`.
  - International Track (`[data-track="international"]`): Royal Plum `#74256D` + Olive Gold `#B3B97D`.
- **Binding Logos:** Both tracks share the geometric royal crown emblem over a horizontal `#B3B97D` olive-gold bar (`assets/brand/logo-national.webp` in teal, `assets/brand/logo-international.jpeg` in plum).
- **Retire:** Legacy Woodmart/Elementor cartoon clipart (kids with pencils, grass strips, suns, rainbows, cloud dividers) and heavy 2015 drop shadows.

## Evidence on Hand

- **Verified National Tuition Fees (SAR/year):** Kindergarten (KG1–KG3): 9,500; Primary (Grades 1–6): 10,000; Intermediate (Grades 7–9): 10,500; Secondary (Grades 10–12): 15,500; Bus Transport: 3,000 (one-way) / 4,500 (two-way). Three term installments; includes textbooks; +15% VAT for non-Saudis.
- **Verified International Stages:** KG1, KG2, KG3, Grade 1, Grade 2, Grade 3 (Boys & Girls sections), combining MOE requirements with international standards.
- **Verified Contacts:**
  - National Unified Number: `920000703` | Landline: `0112402994` | Admissions: `0555833592`, `0555637335` | Girls Section: `0555983352`.
  - International Call Center: `0555132486` | Admissions: `0555917886`, `0555132486` | WhatsApp: `+966 555 772 361`.
  - Shared Email: `info@rowadalomaraa.edu.sa`.
- **Downloaded Brand Logos:** `assets/brand/logo-national.webp`, `assets/brand/logo-national.jpeg`, `assets/brand/logo-international.jpeg`.
- **Absences (Do Not Fabricate):** Live student records, teacher rosters, exam questions, grades, and bus GPS telemetry will be clearly labeled as synthetic demo/seed data during design-system prototyping.

## Product Principles

1. **Dignity Over Clipart:** Every public and portal surface reflects a royal-patronage Riyadh academic institution, replacing generic clipart and SaaS clichés with disciplined editorial and institutional craft.
2. **One Institution, Two Authentic Voices:** National Arabic RTL and International English LTR share structural unity while honoring their distinct linguistic rhythms and signature jewel colors.
3. **Persuade Inspires, Operate Executes:** Public entry and marketing surfaces carry strong architectural presence; internal portals prioritize speed, scanability, clear states, and zero decorative friction.
4. **Honesty in Data and States:** Real school figures stand unadorned; all prototype student, exam, and bus telemetry is plainly labeled synthetic.

## Accessibility & Inclusion

- Full bidirectional parity (`dir="rtl"` for National Arabic, `dir="ltr"` for International English) using logical CSS properties (`inline-start`, `inline-end`, `margin-inline`, `padding-inline`).
- WCAG AA color contrast across teal, plum, olive-gold, and neutral surfaces.
- Mobile-first touch targets (minimum 44x44px) for the Bus Driver/Supervisor portal and responsive viewports across desktop and mobile.
