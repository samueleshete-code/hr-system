# Wuludebrihan Sunday School Management System

A comprehensive PHP/MySQL member and workflow management system for Wuludebrihan Sunday School, with bilingual (Amharic/English) support.

## Overview

This application manages:
- Member registration and profiles
- Member directory with search and filtering
- Leave request workflow
- Sensitive data change approvals
- HR officer management
- Dynamic form field configuration
- Attendance tracking
- Audit trails
- System settings and branding

## System Requirements

- **PHP**: 8.2 or higher (compatible with XAMPP)
- **MySQL**: 5.7+ or MariaDB 10.2+
- **Server**: Apache (included with XAMPP)
- **Operating System**: Windows, macOS, or Linux

## Installation

### 1. Install XAMPP

Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)

- Windows: Run the installer
- macOS: Use DMG installer
- Linux: Follow the documentation

### 2. Clone/Copy Project

Copy the project folder to your XAMPP htdocs directory:

```
C:\xampp\htdocs\wuludebrihan\    (Windows)
/Applications/XAMPP/htdocs/wuludebrihan/   (macOS)
/opt/lampp/htdocs/wuludebrihan/   (Linux)
```

### 3. Configure Environment

Copy `.env.example` to `.env`:

```bash
cp .env.example .env
```

Edit `.env` with your local database settings:

```env
DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASS=
DB_NAME=wuludebrihan_db
```

### 4. Create Database

Start XAMPP and open MySQL:

```bash
mysql -u root
```

Import the schema:

```sql
SOURCE C:\xampp\htdocs\wuludebrihan\database\schema.sql;
```

Or copy-paste the contents of `schema.sql` into phpMyAdmin.

### 5. Access Setup Wizard

Start Apache and MySQL in XAMPP Control Panel.

Open your browser and navigate to:

```
http://localhost/wuludebrihan/setup.php
```

Follow the setup wizard to create your initial administrator account.

**Important**: 
- Use a **strong password** (minimum 12 characters, mixed case, numbers, special characters)
- Save the credentials in a secure location
- The setup page will be disabled after the first admin is created

### 6. Login

After setup, access the application at:

```
http://localhost/wuludebrihan/
```

Login with the administrator credentials you just created.

## Project Structure

```
wuludebrihan/
├── app/
│   ├── config/
│   │   ├── bootstrap.php         # Application initialization
│   │   └── database.php          # PDO database configuration
│   ├── services/
│   │   └── AuthService.php       # Authentication logic
│   ├── middleware/
│   │   └── Auth.php              # Session/permission validation
│   └── helpers/
│       └── ResponseHelper.php    # Standardized API responses
│
├── index.php                     # Main application entry point
├── login.php                     # Login page
├── logout.php                    # Logout handler
├── setup.php                     # Initial admin setup wizard
├── dashboard.php                 # Dashboard
├── assets/
│   ├── css/                      # Stylesheets
│   ├── js/                       # JavaScript files
│   └── images/                   # Images and logos
├── api/
│   ├── auth.php                  # Authentication endpoints
│   ├── members.php               # Member management API
│   └── ...                       # Other API endpoints
│
├── database/
│   └── schema.sql                # Database schema
│
├── storage/
│   ├── private/                  # Encrypted files, not web-accessible
│   └── logs/                     # Application logs
│
├── .env                          # Environment variables (local, not in Git)
├── .env.example                  # Example environment template
├── .gitignore                    # Git ignore rules
└── README.md                     # This file
```

## Configuration

### Environment Variables (.env)

Key settings in `.env`:

```env
# Database
DB_HOST=localhost
DB_NAME=wuludebrihan_db

# Application
APP_ENV=development
DEFAULT_LANGUAGE=am              # am (Amharic) or en (English)

# Security
JWT_SECRET=your-secret-key       # Change this in production!
SESSION_TIMEOUT=3600             # Session timeout in seconds

# File Uploads
MAX_UPLOAD_SIZE=52428800         # 50 MB
```

### Database Configuration

The database is automatically created by importing `schema.sql`.

Default tables include:
- `admin_accounts` - Administrator accounts
- `hr_officers` - HR staff
- `members` - Member records
- `leave_requests` - Leave workflow
- `sensitive_change_requests` - Change approvals
- `audit_logs` - Activity audit trail
- `system_settings` - System configuration

## User Roles & Permissions

### Administrator
- Full system access
- Manage HR officers
- Configure permissions
- Approve sensitive changes
- Manage system settings
- View audit logs

### HR Officer
- View/register members (if permitted)
- Edit members (if permitted)
- Submit leave requests
- Request sensitive changes (if permitted)
- View permitted reports (if permitted)
- Limited based on assigned permissions

## Usage

### Login

1. Go to `http://localhost/wuludebrihan/login.php`
2. Enter email and password
3. Click "Login"

### Register Members

1. Navigate to "አዲስ አባል ምዝገባ" (New Member Registration)
2. Fill in the registration form
3. Upload member photo and documents
4. Click "አባሉን መዝግብ" (Save Member)

### Leave Requests

1. Go to "Leave Requests — ፈቃዶች"
2. Click "+ አዲስ የፈቃድ ጥያቄ" (New Leave Request)
3. Select member, leave type, dates, and reason
4. Submit for approval

### View Members

1. Go to "የአባላት መዝገብ" (Member Directory)
2. Use search, filters, and department selection
3. Click on member name to view profile

## Security

### Best Practices

1. **Change Default Password**: Change admin password after setup
2. **HTTPS**: Use HTTPS in production (not needed for local)
3. **Backup**: Regularly backup the database
4. **Environment Variables**: Never commit `.env` to version control
5. **File Permissions**: Ensure `/storage/private` is not web-accessible

### Password Security

- Passwords are hashed using bcrypt (12 rounds)
- Never stored in plaintext
- Use strong passwords (min 12 characters, mixed case, numbers, special chars)

### Session Security

- Sessions are tied to user activity (auto-timeout after 3600 seconds)
- Session ID regenerated on login
- CSRF protection on all state-changing operations
- SQL injection prevented through prepared statements

## Backup & Restore

### Backup Database

```bash
mysqldump -u root wuludebrihan_db > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore Database

```bash
mysql -u root wuludebrihan_db < backup_20240101_120000.sql
```

## Troubleshooting

### Database Connection Error

**Problem**: "Cannot connect to database"

**Solution**:
1. Check XAMPP MySQL is running
2. Verify `.env` database credentials
3. Ensure database exists: `CREATE DATABASE wuludebrihan_db;`

### Setup Page Not Working

**Problem**: Setup page shows blank or 500 error

**Solution**:
1. Check PHP version: `php -v` (must be 8.2+)
2. Check database connection
3. Enable display_errors in `php.ini`
4. Check logs in `/storage/logs/`

### Can't Login

**Problem**: Login fails with correct credentials

**Solution**:
1. Check database has admin_accounts table
2. Verify admin account exists: `SELECT * FROM admin_accounts;`
3. Check session.save_path is writable
4. Clear browser cookies and try again

### File Upload Not Working

**Problem**: Upload fails or file not saved

**Solution**:
1. Check `/storage/private/uploads/` exists and is writable
2. Verify MAX_UPLOAD_SIZE in `.env`
3. Check file extension is in ALLOWED_FILE_TYPES
4. Ensure server file_uploads = On in php.ini

### No Data Showing

**Problem**: Dashboard shows 0 members, tables are empty

**Solution**:
1. Import sample data: Check if JSON backup needs to be seeded
2. Verify members table has records: `SELECT COUNT(*) FROM members;`
3. Check user role - HR officers see filtered data
4. Refresh page and check browser console for errors

## Development

### Adding New Pages

1. Create PHP page in the project root (`/`)
2. Create corresponding API endpoint in `/api/`
3. Add authentication middleware as needed
4. Follow existing patterns for consistency

### Adding New API Endpoints

1. Create endpoint in `/api/{resource}.php`
2. Check authentication/permissions
3. Use ResponseHelper for standardized responses
4. Document endpoint behavior

### Database Queries

Always use prepared statements:

```php
$db = Database::getInstance()->getConnection();
$sql = "SELECT * FROM members WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$memberId]);
$member = $stmt->fetch();
```

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review logs in `/storage/logs/`
3. Check browser console for JavaScript errors
4. Verify database integrity

## License

This system is proprietary to Wuludebrihan Sunday School.

## Version History

- **1.0.0** (2024) - Initial release with full member management, leave workflow, and approvals
