# Wuludebrihan Sunday School Management System — Complete System Manual & Actors Guide

> **To generate/download the formatted PDF directly inside the application:**  
> Log in as Administrator or HR Officer and open **System Manual (PDF)** in the sidebar (`system-manual.php`), then click **Download PDF** or **Print / Save PDF**.

---

## 1. System Overview

The **Wuludebrihan Sunday School Management System** is a bilingual (**Amharic / English**) PHP 8.2+ & MySQL/MariaDB web application designed for Ethiopian Orthodox Sunday School administration.

### Key Capabilities
- **Bilingual UI (አማርኛ / English):** Instant language switching in the top bar.
- **Light & Dark Theme:** Toggleable theme persisted per browser (`wb_theme`).
- **Ethiopian Calendar (E.C.) Integration:** Live Ethiopian date header, 13-month interactive E.C. date pickers (`assets/js/ec-datepicker.js`), and Dual E.C./G.C. attendance calendars.
- **Privacy & Integrity:** Encrypted/masked Fayda National ID, 1-Member-1-Registration deduplication, bcrypt password hashing, rate-limited login, and append-only `audit_logs`.
- **Official Exports:** Printable A4 dossiers, Attendance PDF/Excel reports (with Total summary rows), Deceased Memorial rosters, and full JSON system backups.

---

## 2. System Actors & Responsibilities

The system enforces strict Role-Based Access Control across **three actors**:

### 2.1 Administrator (`ADMIN`)
Root authority (created during one-time `setup.php` or stored in `admin_accounts`).
- **Account & Team Governance (`hr-staff.php`):**
  - Edits own Administrator profile and password.
  - Creates, edits, resets passwords, and deactivates **HR Officers**, and manages their 9 granular RBAC permissions (`hr_permissions`).
  - Creates, edits, sets **username & password**, resets passwords, activates/deactivates, and controls all activities (`can_view_attendance`, `can_download_report`) for **Visitors** (`visitors` table).
- **Member Lifecycle:** Registers members, bulk imports from Excel, edits all fields, cleans duplicate registrations, bulk deletes, archives, and records/restores Deceased members.
- **Approvals & Configuration:** Reviews/approves Leave Requests and Sensitive Change Requests (`approvals.php`), customizes form fields (`form-fields.php`), configures system branding/logo/stamp/theme/Fayda masking, and exports full JSON backups (`settings.php`).
- **Audit Oversight:** Reviews the immutable `audit_logs` across Admin, HR Officers, and Visitors.

### 2.2 HR Officer (`HR_OFFICER`)
Staff operator stored in `hr_officers`, governed by per-officer permission switches in `hr_permissions`:
- `members.view` — View Member Directory (`members-list.php`), Deceased Memorial (`deceased-members.php`), and Member Profiles (`member-profile.php`).
- `members.create` — Register new members (`register-member.php`).
- `members.edit` — Edit member details (changes to sensitive fields create approval requests in `sensitive_change_requests`).
- `members.export` — Export member records.
- `leaves.view` — Access Leave Requests (`leaves.php`).
- `leaves.approve` — Approve or reject Leave Requests (`leaves.php` / `approvals.php`).
- `documents.upload` / `documents.download` — Upload and download member documents.
- `reports.export` — Access & export from Reports Center (`reports.php`).
- Always has access to Dashboard (`dashboard.php`), Attendance System (`attendance.php` — marking & reports), System Manual (`system-manual.php`), and read-only view of `hr-staff.php`.
- Cannot access Form Builder (`form-fields.php`) or System Settings (`settings.php`).

### 2.3 Visitor (`VISITOR`)
Read-only & report-download observer stored in `visitors`, **fully controlled by the Administrator**.
- **Login (`login.php`):** Uses Admin-assigned **Username** and **Password** under the **Visitor** role pill. Automatically redirected to `attendance.php`.
- **Allowed Actions (when enabled by Admin):**
  - View Attendance Analytics Dashboard (`dashboard-tab`), Individual Member Attendance History/Profile (`single-history-tab`), Engagement Report (`engagement-report-tab`), Date Range Search (`range-search-tab`), Consecutive Absences (`alerts-tab`), and Program Repetition Report (`program-report-tab`) when `can_view_attendance = 1`.
  - Print/PDF and download Excel/CSV attendance reports when `can_download_report = 1`.
- **Restricted Actions:**
  - Cannot mark, save, modify, or delete attendance (`marking-tab` is hidden; write APIs return HTTP `403`).
  - Cannot access any non-attendance page (`dashboard.php`, `members-list.php`, `deceased-members.php`, `register-member.php`, `member-profile.php`, `reports.php`, `leaves.php`, `approvals.php`, `form-fields.php`, `hr-staff.php`, `settings.php`, `system-manual.php`) — all redirect back to `attendance.php`.
- **Activity Tracking:** All Visitor logins, logouts, attendance profile views, and report downloads/prints are logged to `audit_logs` with role `VISITOR`.

---

## 3. Permission Matrix

| Page / Feature | Administrator | HR Officer | Visitor |
| :--- | :---: | :---: | :---: |
| `dashboard.php` (Executive Dashboard) | Full | View | Redirected |
| `members-list.php` (Card & List Directory) | Full | If `members.view` | Blocked |
| `deceased-members.php` (Deceased Card & List) | Full | If `members.view` | Blocked |
| `register-member.php` (Registration & Excel Import) | Full | If `members.create` | Blocked |
| `member-profile.php` (Profile, ID Card, Dossier) | Full | Per RBAC | Blocked |
| `attendance.php` Tab 1 (Mark / Save Attendance) | Full | Full | Blocked |
| `attendance.php` Tabs 2–7 (View Profiles & Reports) | Full | Full | Admin Controlled |
| `attendance.php` Print / PDF / Excel Downloads | Full | Full | Admin Controlled |
| `leaves.php` & `approvals.php` | Full | Per `leaves.*` | Blocked |
| `reports.php` (Filtered Export Center) | Full | If `reports.export` | Blocked |
| `form-fields.php` & `settings.php` | Full | Blocked | Blocked |
| `hr-staff.php` (Admin, HR, Visitors & Audit Log) | Full Control | View Only | Blocked |
| `system-manual.php` (System Manual PDF) | Full | View / Download | Blocked |

---

## 4. Module Reference

1. **`setup.php` & `login.php`:** One-time Admin setup and role-aware login (Email for Admin/HR, Username for Visitor) with rate limiting.
2. **`dashboard.php`:** KPI summary, department & class charts, recent registrations, and recent audit activity.
3. **`members-list.php`:** Searchable/filterable member directory with List & Card views, incomplete profile alerts, duplicate cleanup, bulk delete, and Mark Deceased modal (with E.C. calendar picker).
4. **`deceased-members.php`:** Dedicated Deceased Members Memorial directory with Card & List views, E.C. Date of Passing, memorial notes, print support, and Admin memorial edit/restore modals.
5. **`register-member.php`:** 5-section registration form, real-time duplicate verification, photo/document upload, and bulk Excel import.
6. **`member-profile.php`:** Complete member profile, Edit All modal, Physical ID card + QR issuance, Annual Class Upgrade history, 3-Year Department Rotation history, and 2-page printable A4 dossier.
7. **`attendance.php`:** 7-tab Attendance Center (Marking, Analytics Dashboard, Individual Member Attendance Profile with Total row, Engagement Report, Dual Calendar Range Search, Consecutive Absences 10+, Program Repetition Report with Total row).
8. **`leaves.php` & `approvals.php`:** Multi-program leave submissions with pure E.C. dates, live countdowns, and Admin approval queues for leaves and sensitive field changes.
9. **`reports.php`:** 5 report categories with customizable columns and Excel/CSV/Print exports.
10. **`form-fields.php`:** Dynamic form field configuration (labels, options, required/sensitive/masked flags).
11. **`hr-staff.php`:** Governance hub for Administrator profile, HR Officers + RBAC Matrix, Visitor Accounts + Activity Controls, and Append-Only Audit Trail.
12. **`settings.php`:** Organization branding, logo/stamp upload, ID card rules, theme accent, and full JSON system backup export.
13. **`system-manual.php`:** In-app printable & 1-click PDF System Manual (`Wuludebrihan_System_Manual_All_Actors.pdf`).
