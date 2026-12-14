# AGENTS.md — Rowad Al-Omaraa Schools (`rowad-alomaraa`)

Engineering guidelines and architecture reference for coding agents working in `d:\royal_schools`.

---

## 1. Project Overview & Dual-Track Architecture

- **Theme Location:** `d:\royal_schools\rowad-alomaraa\` (standalone custom WordPress theme with zero third-party plugin dependencies).
- **Dual-Track Entry & Localization (`inc/class-i18n.php`, `inc/class-router.php`):**
  - Root `/` serves the Track Gateway (`templates/page-gateway.php`).
  - **National Track (`national`):** Arabic RTL (`dir="rtl"`), Royal Teal primary (`#0C7177`), Gold accent (`#B3B97D`), `Readex Pro` font.
  - **International Track (`international`):** English LTR (`dir="ltr"`), Royal Plum primary (`#74256D`), Gold accent (`#B3B97D`), `Nunito` + `Onest` fonts.
  - Active track is determined by route prefix (`/national/*` vs `/international/*`), query param (`?track=`), or `rowad_track` HTTP cookie (`httponly`, `samesite=Lax`, `secure=is_ssl()`).
- **Cache Busting (`functions.php`):** Every CSS/JS enqueue uses `rowad_asset_ver()`, which hashes `filemtime()`. Always preserve this when adding scripts/styles.

---

## 2. Database Schema (21 `wp_rao_*` Tables — `DB_VERSION = '1.5.0'`)

Provisioned automatically via `Rowad_Database::install()` in `rowad-alomaraa/inc/class-database.php` using `dbDelta()`. Whenever `DB_VERSION` is bumped, `functions.php` (`init` priority 5) runs `install()` automatically.

- **Academic Hierarchy (`Track → Stage → Grade → Classes & Subjects`):**
  - `wp_rao_grade_catalog`: 30 canonical grades (15 `national` `NAT-KG1..NAT-G12` + 15 `international` `INT-KG1..INT-G12`) mapped to `stage_key` (`kg`, `primary`, `intermediate`, `secondary`). Seeded/backfilled by `Rowad_REST_Admin::ensure_default_grades_catalog()`.
  - `wp_rao_classes`: Class sections tied to `track`, `stage_key`, and `grade_code`.
  - `wp_rao_subjects`: Subjects tied to `track`, `grade_code`, `weekly_periods`, and distinct `color_hex` for timetable color coding.
  - `wp_rao_class_subjects`: Strict teacher-to-(class, subject) assignments. Enforces same `track` and matching `grade_code`.
  - `wp_rao_timetable`: Conflict-checked weekly periods (`day_of_week` 0–4, `period_number` 1–8).
- **Students, Parents, Attendance, Exams & Grades:**
  - `wp_rao_student_profiles`: Extended profile (academic code, ID/Iqama, medical notes, `bus_id`, `bus_plan` in `none|one_way_morning|one_way_afternoon|round_trip`, materialized `total_billed`, `total_paid`, `balance_due`, `fee_status`).
  - `wp_rao_parent_students`: Parent-to-student relationships (`parent_user_id`, `student_user_id`).
  - `wp_rao_attendance`: Daily batch attendance (`present`, `absent`, `late`, `excused`).
  - `wp_rao_exams`, `wp_rao_exam_questions`, `wp_rao_exam_attempts`, `wp_rao_exam_answers`: Online exam system (MCQ/True-False auto-graded + Essay manual grading). Must NEVER leak `correct_answer` to students, enforces full-answer completion (unless timer expires), time window, and submission deadline.
  - `wp_rao_grades`: Term & exam grades synced cleanly on final grading.
- **Transport & Submissions:**
  - `wp_rao_buses`, `wp_rao_bus_student_logs`: Live GPS telemetry, waypoints, and per-trip (`morning`/`afternoon`) boarding logs filtered by student `bus_plan`.
  - `wp_rao_submissions`: Public Admissions, Contact, and Careers forms with spam honeypot, rate limiting, and 16KB payload cap.
- **Tuition Finance & Audit Trail:**
  - `wp_rao_fee_tariffs`: Stage/track pricing matrix (`tuition_fee`, `bus_one_way_fee`, `bus_round_trip_fee`, `books_fee`, `uniform_fee`, `sibling_discount_pct`).
  - `wp_rao_student_invoices`: Invoices (`gross_amount`, `discount_amount`, `net_amount`, `paid_amount`, `status`). Soft-voided (`status = 'void'`), never hard-deleted.
  - `wp_rao_fee_payments`: Append-only payment/adjustment receipts (`receipt_no`, `payment_method`, `amount`).
  - `wp_rao_student_notes`: Behavioral, medical, commendation, and administrative notes.
  - `wp_rao_audit_log`: Immutable audit trail for invoice creation/voiding, payment receipts, tariff changes, and quick parent creation.

---

## 3. Roles, Portals & Ownership Rules

Defined in `inc/class-roles.php` and guarded in `inc/class-router.php` + REST `permission_callback`:

| Role Slug | Portal Route | Primary Responsibilities |
|---|---|---|
| `school_admin` | `/portal/admin/` | Academic catalog explorer, classes, subjects, users, parent links, master timetable, fleet |
| `school_scheduler` | `/portal/scheduler/` | Subject-to-teacher assignments, conflict-free class timetables, workload & coverage tracking |
| `school_student_affairs` | `/portal/student-affairs/` | Student enrollment, 360° lazy dossier, auto fee tariffs, invoicing, receipts, admissions queue |
| `school_teacher` | `/portal/teacher/` | Read-only timetable, daily attendance, online exams & grading ONLY for assigned class-subjects |
| `school_student` | `/portal/student/` | Tiered overview dashboard, subject cards, colored timetable, timed online exams, grades, attendance |
| `school_parent` | `/portal/parent/` | Child switcher, daily snapshot, live bus GPS map, grades, attendance, localized tuition ledger |
| `school_bus_driver` | `/portal/bus/` | State-aware morning/afternoon trip controls, real GPS broadcast, trip-filtered boarding checklist |

- Demo password in `Rowad_Seeder::DEMO_PASS` is `Rowad@2026` (accounts: `admin_rowad`, `affairs_rowad`, `scheduler_rowad`, `teacher_rowad`, `teacher_science`, `student_rowad`, `student_intl`, `parent_rowad`, `driver_rowad`). Demo hints on `/login/` only display when `WP_DEBUG` AND `local`/`development` environment type.

---

## 4. Financial & Payment Rules (Critical Invariants)

1. **Row-Level Locking & Transactions:** `record_payment()` and `void_invoice()` in `inc/api/class-rest-student-affairs.php` MUST execute inside `START TRANSACTION` with `SELECT ... FROM wp_rao_student_invoices WHERE id = %d FOR UPDATE` and call `ROLLBACK` on every error return.
2. **Audit Safety & Paid Invoices:**
   - Never hard-delete invoices or payments; voiding only changes `status` to `'void'` when zero payments exist.
   - `sync_student_auto_fees()` NEVER mutates or voids an invoice with `paid_amount > 0` or existing `fee_payments` rows — return a notice instead.
   - Negative `adjustment` payments require `ROLE_ADMIN`, and every `adjustment` requires non-empty `notes` within `[0, net_amount]`.
   - `recompute_student_financials()` caps effective paid per invoice (`min($net, $paid)`) when summing student totals.
3. **Unique Codes & DB Error Checks:** Use `Rowad_REST_Student_Affairs::generate_unique_code()` (cryptographically random with collision retry) and always verify `false !== $wpdb->insert(...)` / `$wpdb->update(...)`.

---

## 5. WordPress Security & Escaping Standards

- **SQL:** Always use `$wpdb->prepare()` with typed placeholders (`%d`, `%s`, `%f`). Use `$wpdb->esc_like()` for `LIKE` queries.
- **Output Escaping (PHP):** Always use `esc_html()`, `esc_attr()`, `esc_url()`, or `rowad_kses_svg()` (defined in `functions.php` for inline SVG icons). Never echo raw globals or unescaped HTML.
- **Input Sanitization & Nonces:** Always pass `$_GET`/`$_POST` through `wp_unslash()` before `sanitize_text_field()`, `sanitize_key()`, `sanitize_user()`, or `wp_signon()` (`$_POST['pwd']` must be `wp_unslash`-ed without stripping password characters).
- **Frontend Safety (`assets/js/`):**
  - Escape all interpolated values with `window.RowadAPI.esc()`.
  - Export CSV through `window.RowadAPI.exportCsv()` (includes `=`, `+`, `-`, `@`, `\t`, `\r` formula-injection neutralization).
  - Sever `opener` immediately (`w.opener = null;`) on print popups and disable submit buttons while API calls are in-flight (`setSubmitting`).
- **Headers & Auth:** `functions.php` enforces security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`), dual-layer login lockout (per IP+account and per IP burst), and `crossorigin="anonymous"` on CDN tags.
- **School News & Articles (`inc/api/class-rest-news.php`):** Portal-managed news uses standard WP `post` records (`_rowad_is_school_news = '1'`, `_rowad_track`, `_rowad_news_category`) gated by `ROLE_ADMIN` on `/admin/news` (`GET`, `POST`, `POST /id`, `DELETE /id`), queried publicly via `rowad_get_news_items()`. Featured images enforce a 3 MB limit, strict `jpg/jpeg/png/webp` allowlist (`wp_check_filetype_and_ext` + `getimagesize`, no SVG), `wp_slash()` before `wp_insert_post`/`wp_update_post`, soft-delete via `wp_trash_post()`, and `wp_rao_audit_log` entries.

---

## 6. Visual Design & UI Rules

- **No Generic AI Styling:** Keep all portal cards, student heroes, fee previews, and subject cards on **solid editorial surfaces** (`--surface: #FFFFFF`, `--ground`, `--border`, structural 4px `--brand` accent bars, high-contrast `--ink-primary`). Do **NOT** add `linear-gradient`, `radial-gradient`, or `backdrop-filter: blur(...)` to `assets/css/portal.css`.
- **Subject Color Coding:** Every subject uses its `color_hex` (auto-assigned from `RowadAPI.SUBJECT_PALETTE` if unset) consistently across timetable slots, today's class strips, teacher lists, and student subject cards.
- **Sidebar Alert Badges:** Use `RowadAPI.setTabBadge(tabId, count, tone)` for actionable counts (e.g., pending grading, open exams, unpaid parent balance, pending admissions).

---

## 7. Local Verification Commands (Windows PowerShell)

Run syntax checks after every edit using XAMPP PHP and Node:

```powershell
C:\xampp\php\php.exe -l d:\royal_schools\rowad-alomaraa\inc\class-database.php
node --check d:\royal_schools\rowad-alomaraa\assets\js\portal-student-affairs.js
```
