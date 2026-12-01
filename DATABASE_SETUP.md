# Database Setup Guide — Wuludebrihan Sunday School MS

## Prerequisites
- XAMPP installed (Apache + MySQL running)
- PHP 8.0 or later (included with XAMPP)
- Browser access to `http://localhost/wuludebirhan/`

---

## Step 1 — Start XAMPP Services

Open `C:\xampp\xampp-control.exe` and click **Start** for both:
- Apache
- MySQL

---

## Step 2 — Import the Database Schema

### Option A — phpMyAdmin (Recommended)

1. Open `http://localhost/phpmyadmin/` in your browser
2. Click **New** in the left panel
3. Database name: `wuludebrihan_db`
4. Collation: `utf8mb4_unicode_ci`
5. Click **Create**
6. Click the new `wuludebrihan_db` database
7. Click **Import** tab
8. Click **Choose File** and select `C:\xampp\htdocs\wuludebirhan\schema.sql`
9. Click **Go**

You should see: *"7 tables created, X rows inserted"*

### Option B — Command Line

```
cd C:\xampp\mysql\bin
mysql -u root -e "source C:/xampp/htdocs/wuludebirhan/schema.sql"
```

---

## Step 3 — Configure the .env File

The `.env` file is at `C:\xampp\htdocs\wuludebirhan\.env`.

Default settings work for a standard XAMPP install:

```
DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASS=
DB_NAME=wuludebrihan_db
```

If your XAMPP MySQL has a root password, set `DB_PASS=your_password`.

---

## Step 4 — Verify the System

Open: `http://localhost/wuludebirhan/public/system-check.php`

All items should show **✅ PASS**.  
If any database tables show **MISSING**, re-run the import in Step 2.

---

## Step 5 — Create the Administrator Account

Open: `http://localhost/wuludebirhan/public/setup.php`

Fill in:
- **Full Name** (Amharic or English): e.g. `ቀሲስ ዳዊት ብርሃኑ`
- **Phone**: `+251 911 556 677`
- **Email**: `admin@wuludebrihan.org`
- **Title**: `የሰንበት ት/ቤት ዋና ጸሐፊና አስተዳዳሪ`
- **Password**: minimum 12 characters (save it securely)

Click **Create Administrator Account**.

> After creation, the setup page disables itself. You cannot create a second admin this way.

---

## Step 6 — Login

Open: `http://localhost/wuludebirhan/public/login.php`

Use the email and password you created in Step 5.

You will be redirected to the dashboard: `http://localhost/wuludebirhan/public/dashboard.php`

---

## What the Schema Creates

| Table | Purpose | Rows seeded |
|-------|---------|-------------|
| `system_settings` | Org name, ID prefix, ID card settings | 1 (defaults) |
| `admin_accounts` | Administrator account | 0 (use setup.php) |
| `hr_officers` | HR staff accounts | 2 (from JSON backup) |
| `hr_permissions` | Per-officer permission matrix | 24 (12 per HR officer) |
| `form_fields` | Registration form field definitions | 31 (from JSON backup) |
| `members` | Member records | 7 (from JSON backup) |
| `member_custom_field_values` | Values for custom fields | 0 |
| `service_history` | Member service history | 6 |
| `member_documents` | Uploaded files metadata | 0 |
| `member_id_cards` | Physical card issuance log | 1 (WB-000006) |
| `sensitive_change_requests` | Pending change approvals | 0 |
| `leave_requests` | Leave request records | 0 |
| `attendance_sessions` | Attendance event sessions | 0 |
| `attendance_records` | Individual attendance records | 0 |
| `notifications` | System notifications | 0 |
| `audit_logs` | Immutable audit trail | 8 |

---

## HR Officers — Setting Passwords

The 2 HR officers from the backup (Betelehem and Samuel) have no passwords yet.  
To set their passwords, use the Admin panel:

1. Login as Administrator
2. Go to **HR & Admin** (`hr-staff.php`)
3. The HR officers appear in the table
4. Use the **API** directly for now (Phase 9 will add a password-reset UI):

```
POST /wuludebirhan/public/api/hr-officers.php?action=reset-password
```

Or simply delete and re-create them through the Add HR modal (which requires a password on creation).

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Cannot connect to database" | Check DB_PASS in .env, ensure MySQL is running |
| "Table X doesn't exist" | Re-import schema.sql via phpMyAdmin |
| Blank page after login | Enable APP_DEBUG=true in .env to see errors |
| Amharic text shows ??? | Ensure MySQL charset is utf8mb4 (schema.sql sets this) |
| File uploads fail | Check that `storage/private/uploads/` directory exists and is writable |
| Session expires immediately | Increase SESSION_TIMEOUT in .env (default: 3600 seconds) |

---

## Directory Structure

```
wuludebirhan/
├── .env                     ← Local config (never commit)
├── .htaccess                ← Apache: blocks /app/ and /storage/
├── schema.sql               ← Full database schema + seed data
├── DATABASE_SETUP.md        ← This file
│
├── app/                     ← PHP classes (not web-accessible)
│   ├── config/
│   │   ├── bootstrap.php    ← App init, session, autoloader
│   │   └── database.php     ← PDO singleton
│   ├── middleware/
│   │   ├── Auth.php         ← Session auth checks
│   │   ├── Csrf.php         ← CSRF token management
│   │   └── RateLimit.php    ← Login rate limiting
│   ├── models/
│   │   └── Member.php       ← Member model (search, stats)
│   ├── services/
│   │   └── AuthService.php  ← Login, logout, audit, bcrypt
│   ├── helpers/
│   │   └── ResponseHelper.php ← JSON response helpers
│   └── views/
│       ├── layout.php       ← Shared sidebar + header template
│       └── layout_footer.php ← Closing HTML tags
│
├── public/                  ← Web-accessible pages
│   ├── index.php            ← Entry point (redirects)
│   ├── login.php            ← Login form
│   ├── logout.php           ← Logout handler
│   ├── setup.php            ← One-time admin setup wizard
│   ├── system-check.php     ← Health check page
│   ├── dashboard.php        ← Dashboard with real stats + charts
│   ├── members-list.php     ← Member directory
│   ├── member-profile.php   ← Member profile (3 tabs + edit)
│   ├── register-member.php  ← Registration form (31 fields)
│   ├── form-fields.php      ← Form field builder
│   ├── approvals.php        ← Approval center
│   ├── leaves.php           ← Leave requests
│   ├── reports.php          ← Reports + export
│   ├── hr-staff.php         ← HR management + audit log
│   ├── settings.php         ← System settings
│   └── api/
│       ├── auth.php         ← Login/logout API
│       ├── members.php      ← Member CRUD API
│       ├── form-fields.php  ← Form fields CRUD API
│       ├── hr-officers.php  ← HR management API
│       ├── upload.php       ← Photo/document upload API
│       ├── leaves.php       ← Leave requests API
│       └── approvals.php    ← Sensitive change approvals API
│
└── storage/                 ← Private files (not web-accessible)
    ├── .htaccess            ← Denies all web access
    ├── private/
    │   └── uploads/
    │       ├── photos/      ← Member passport photos
    │       └── documents/   ← Scanned forms, certificates
    └── logs/
        └── php-errors.log   ← Error log
```
