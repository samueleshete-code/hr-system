# Files Reference — Complete Project Structure

**Project**: Wuludebrihan Sunday School Management System  
**Phase**: 2 (Foundation) Complete  
**Last Updated**: November 19, 2026

## Configuration Files

### `.env` (Environment Variables — LOCAL ONLY)
- **Type**: Configuration
- **Lines**: 60
- **Purpose**: Local development settings
- **Contents**: Database credentials, API keys, secrets
- **⚠️ IMPORTANT**: Do NOT commit to Git
- **Usage**: Loaded automatically by bootstrap.php

### `.env.example` (Configuration Template)
- **Type**: Template
- **Lines**: 60
- **Purpose**: Template for creating .env
- **Usage**: Copy to .env and fill in your values
- **Safe to commit**: YES

### `.gitignore` (Git Ignore Rules)
- **Type**: Git configuration
- **Lines**: 50
- **Purpose**: Prevent committing sensitive files
- **Protected**: .env, /storage/logs/, /vendor/, node_modules/

### `.htaccess` (Apache Configuration)
- **Type**: Server configuration
- **Lines**: 40
- **Purpose**: URL rewriting, security headers
- **Usage**: Auto-loaded by Apache
- **Sets**: Upload limits, X-headers, blocks hidden files

---

## Documentation Files

### `README.md` (Complete User Guide)
- **Type**: Documentation
- **Lines**: 500+
- **Sections**:
  - System requirements
  - Installation steps
  - Configuration guide
  - Project structure
  - User roles & permissions
  - Usage guide (register member, leave requests, etc.)
  - Security best practices
  - Backup & restore
  - Troubleshooting guide
  - Development guidelines

### `QUICK_START.md` (5-Minute Setup)
- **Type**: Quick reference
- **Lines**: 200
- **Best for**: First-time setup
- **Contents**:
  - Start XAMPP
  - Create database
  - Verify system
  - Create admin account
  - Login

### `PHASE_2_COMPLETE.md` (Technical Summary)
- **Type**: Technical documentation
- **Lines**: 300+
- **Contents**:
  - What was built in Phase 2
  - Database schema details
  - Security measures
  - File structure created
  - Instructions for Phase 3

### `IMPLEMENTATION_STATUS.md` (Project Status)
- **Type**: Status report
- **Lines**: 400+
- **Contains**:
  - Current phase status
  - What is working
  - What is not yet implemented
  - Estimated timelines
  - Deployment path

### `PHASE_2_SUMMARY.txt` (Quick Summary)
- **Type**: Summary
- **Lines**: 300+
- **Purpose**: Executive overview
- **Quick reference**: Copy this to understand Phase 2

### `FILES_REFERENCE.md` (This File)
- **Type**: Reference
- **Purpose**: Quick reference of all files
- **Usage**: Find what file does what

---

## PHP Application Files

### Core Configuration

#### `app/config/bootstrap.php` (Application Initialization)
- **Type**: PHP configuration
- **Lines**: 140+
- **Responsibility**: Initialize entire application
- **What it does**:
  - Loads .env environment variables
  - Defines application paths
  - Sets PHP settings (error handling, timezone)
  - Configures sessions
  - Registers PHP autoloader
  - Initializes database connection
  - Sets security headers
- **When it runs**: Included by every PHP file
- **Critical**: Yes — application won't work without it

#### `app/config/database.php` (Database Connection)
- **Type**: PHP class (singleton)
- **Lines**: 200+
- **Namespace**: `App\Config\Database`
- **Responsibility**: PDO database management
- **Public Methods**:
  - `getInstance()` — Get singleton connection
  - `getConnection()` — Get PDO object
  - `query($sql, $params)` — Execute prepared statement
  - `fetchOne($sql, $params)` — Fetch single row
  - `fetchAll($sql, $params)` — Fetch multiple rows
  - `insert($table, $data)` — Insert record
  - `update($table, $data, $where)` — Update record
  - `delete($table, $where)` — Delete record
  - `beginTransaction()` — Start transaction
  - `commit()` — Commit transaction
  - `rollback()` — Rollback transaction
- **Testing**: `testConnection()` — Verify DB works

**Example Usage**:
```php
$db = Database::getInstance();
$members = $db->fetchAll("SELECT * FROM members WHERE status = ?", ['Active']);
```

### Services (Business Logic)

#### `app/services/AuthService.php` (Authentication & Permissions)
- **Type**: PHP class
- **Lines**: 350+
- **Namespace**: `App\Services\AuthService`
- **Responsibility**: Handle user authentication, permissions, passwords
- **Public Methods**:
  - `hashPassword($password)` — Hash password with bcrypt
  - `verifyPassword($password, $hash)` — Verify password
  - `loginAdmin($email, $password)` — Admin login
  - `loginHR($email, $password)` — HR officer login
  - `getHRPermissions($hrId)` — Get HR officer permissions
  - `hasPermission($permissionKey)` — Check if user has permission
  - `checkSessionValidity()` — Validate session timeout
  - `logout()` — Destroy session and log event
  - `changePassword($userId, $userRole, $oldPassword, $newPassword)` — Change password

**Example Usage**:
```php
$auth = new AuthService();
$user = $auth->loginAdmin('admin@example.com', 'password123');
if ($user) {
    // Login successful
}
```

### Middleware (Cross-Cutting Concerns)

#### `app/middleware/Auth.php` (Authentication & Permission Checking)
- **Type**: PHP class (static methods)
- **Lines**: 120+
- **Namespace**: `App\Middleware\Auth`
- **Responsibility**: Verify user is authenticated and has permissions
- **Public Methods**:
  - `requireLogin()` — Enforce login, send 401 if not
  - `requireAdmin()` — Enforce admin role
  - `requireHR()` — Enforce HR officer role
  - `requirePermission($permissionKey)` — Check specific permission
  - `optionalLogin()` — Get user if logged in (no error if not)
  - `isAdmin()` — Check if current user is admin
  - `isHR()` — Check if current user is HR

**Example Usage** (in API endpoint):
```php
$user = Auth::requireAdmin(); // Sends 403 if not admin
// Continue with admin-only operation
```

### Helpers (Utility Functions)

#### `app/helpers/ResponseHelper.php` (API Response Formatting)
- **Type**: PHP class (static methods)
- **Lines**: 80+
- **Namespace**: `App\Helpers\ResponseHelper`
- **Responsibility**: Format JSON responses consistently
- **Public Methods**:
  - `success($data, $message, $statusCode)` — Return 200 success
  - `error($message, $statusCode, $errors)` — Return error
  - `unauthorized($message)` — Return 401
  - `forbidden($message)` — Return 403
  - `notFound($message)` — Return 404
  - `validationError($errors, $message)` — Return 422 validation error

**Example Usage**:
```php
ResponseHelper::success(['id' => 123, 'name' => 'John'], 'Member created', 201);
ResponseHelper::error('Invalid email', 400);
```

---

## Public Web Files

### `public/setup.php` (Initial Admin Setup Wizard)
- **Type**: PHP page (HTML+PHP)
- **Lines**: 250+
- **Responsibility**: Create initial administrator account
- **Access**: Anyone on first run, disabled after admin created
- **Form Fields**:
  - Full name
  - Phone number
  - Email address
  - Title/position
  - Password (12+ chars required)
  - Confirm password
- **Validation**:
  - Email format checked
  - Password strength enforced
  - Unique email check
- **On Success**: Redirects to login.php
- **Security**: 
  - One-time only (checks if admin exists)
  - Bcrypt password hashing
  - CSRF not needed (no admin yet)

### `public/system-check.php` (System Health Verification)
- **Type**: PHP page (HTML+PHP)
- **Lines**: 350+
- **Responsibility**: Verify system is properly configured
- **Checks**:
  - PHP version (8.2+ required)
  - Required PHP extensions (pdo, pdo_mysql, mbstring, json, fileinfo)
  - .env file exists and readable
  - Storage directories exist and writable
  - Database connection works
  - Required tables exist
  - Admin account status
- **Display**: Color-coded status (green pass, red fail, yellow warning)
- **Usage**: Run this first to troubleshoot setup issues
- **Access**: No authentication required

### `public/index.php` (Main Application Page)
- **Type**: PHP page
- **Status**: ⬜ To be connected in Phase 3+
- **Current State**: Existing HTML preserved
- **Will be**: Connected to PHP backend for member management

### `public/login.php` (Login Page)
- **Type**: PHP page
- **Status**: ⬜ To be connected in Phase 3
- **Current State**: Existing HTML preserved
- **Will be**: Connected to authentication API

### `public/logout.php` (Logout Handler)
- **Type**: PHP endpoint
- **Status**: ⬜ To be created in Phase 3
- **Will do**: Call AuthService::logout() and redirect

### `public/assets/` (CSS, JavaScript, Images)
- **Type**: Static files
- **Status**: ✅ Preserved from original
- **Contains**:
  - CSS stylesheets
  - JavaScript files
  - Images and icons
  - Original design fully preserved

### `public/api/` (API Endpoints)
- **Type**: PHP endpoints
- **Status**: ⬜ To be created Phases 3-10
- **Planned files**:
  - `auth.php` — Login/logout endpoints
  - `members.php` — Member CRUD API
  - `leaves.php` — Leave request API
  - `approvals.php` — Change approval API
  - `reports.php` — Report generation API
  - `settings.php` — Settings API
  - `admin.php` — Admin management API
  - etc.

---

## Database Files

### `database/schema.sql` (Database Structure)
- **Type**: SQL schema
- **Lines**: 300+
- **Tables Created**: 11
- **Table List**:
  1. `system_settings` — Global system configuration
  2. `admin_accounts` — Administrator accounts
  3. `hr_officers` — HR staff accounts
  4. `hr_permissions` — Permission matrix for HR
  5. `form_fields` — Dynamic form field definitions
  6. `members` — Core member records
  7. `member_documents` — Uploaded files
  8. `sensitive_change_requests` — Change approval workflow
  9. `leave_requests` — Leave management
  10. `attendance_records` — Attendance tracking
  11. `audit_logs` — Immutable activity logs
- **Charset**: UTF8MB4 (supports Amharic)
- **Engine**: InnoDB (transactions, foreign keys)
- **Indexes**: Yes (performance optimized)
- **Initial Data**: Yes (system settings, default form fields)

---

## Storage Directories

### `storage/private/uploads/` (Secure File Storage)
- **Type**: Directory
- **Purpose**: Store uploaded member photos and documents
- **Security**: 
  - Outside web root (not directly accessible)
  - Can only be accessed through PHP
  - Files downloaded via authenticated API
- **Usage**: When member uploads photo or document

### `storage/logs/` (Application Logs)
- **Type**: Directory
- **Purpose**: Store error and activity logs
- **Files**:
  - `php-errors.log` — PHP errors
  - `app.log` — Application errors
  - `audit.log` — Audit trail (append-only)
  - `access.log` — API access log
  - `sql.log` — Database queries (development only)

---

## File Dependencies & Loading Order

```
Request arrives
    ↓
public/index.php (or other entry point)
    ↓
app/config/bootstrap.php
    ├─ Load .env environment
    ├─ Define application paths
    ├─ Set PHP settings
    ├─ Configure sessions
    ├─ Register autoloader
    └─ Initialize Database::getInstance()
    ↓
app/config/database.php
    └─ Establish PDO connection
    ↓
Request handler
    ├─ Auth::requireLogin() [app/middleware/Auth.php]
    ├─ AuthService methods [app/services/AuthService.php]
    ├─ ResponseHelper::success() [app/helpers/ResponseHelper.php]
    └─ Return JSON response
```

---

## How to Add New Features

### Adding a New API Endpoint

1. **Create controller file** in `public/api/{resource}.php`
2. **Include bootstrap** at top: `require_once '../app/config/bootstrap.php';`
3. **Check authentication**: `$user = \App\Middleware\Auth::requireLogin();`
4. **Check permissions**: `\App\Middleware\Auth::requirePermission('permission.key');`
5. **Get database**: `$db = \App\Config\Database::getInstance()->getConnection();`
6. **Use prepared statements**: `$db->prepare($sql)->execute($params);`
7. **Return response**: `\App\Helpers\ResponseHelper::success($data);`

**Example**:
```php
<?php
require_once '../../app/config/bootstrap.php';

// Check authentication
$user = \App\Middleware\Auth::requireAdmin();

// Get database
$db = \App\Config\Database::getInstance()->getConnection();

// Execute query
$stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$_GET['id']]);

// Return response
\App\Helpers\ResponseHelper::success($stmt->fetch());
```

### Adding a New Service Class

1. **Create in** `app/services/{ServiceName}.php`
2. **Use namespace**: `namespace App\Services;`
3. **Dependency injection**: Accept dependencies in constructor
4. **Single responsibility**: One service = one domain
5. **Public methods**: Business logic exposed
6. **Error handling**: Throw or return safe errors

---

## File Statistics

| Category | Count | Lines | Status |
|----------|-------|-------|--------|
| Configuration | 4 | 180 | ✅ |
| Documentation | 7 | 2,500+ | ✅ |
| PHP Classes | 5 | 890 | ✅ |
| Public Pages | 7 | 600+ | ✅ +⬜ |
| Database | 1 | 300+ | ✅ |
| **TOTAL** | **24** | **~5,000** | **✅ Phase 2** |

---

## Quick File Lookup

**Need to fix password hashing?**
→ `app/services/AuthService.php` line ~35

**Need to add database query?**
→ `app/config/database.php` line ~60+ (methods)

**Need to check permissions?**
→ `app/middleware/Auth.php` line ~20+

**Setup wizard broken?**
→ `public/setup.php` line ~50+ (form handling)

**API response format wrong?**
→ `app/helpers/ResponseHelper.php` line ~10+

**App not starting?**
→ `app/config/bootstrap.php` line ~1+

**Database not connecting?**
→ `app/config/database.php` line ~40+

---

**Project**: Wuludebrihan Sunday School Management System  
**Phase**: 2 (Foundation)  
**Status**: ✅ Complete  
**Total Project Files**: 24+  
**Total Project Lines**: ~5,000+  
**Ready for Phase 3**: Yes
