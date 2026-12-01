# Wuludebrihan System — Quick Start Guide

## 🚀 First Time Setup (5 minutes)

### Step 1: Start XAMPP
1. Open **XAMPP Control Panel** (Windows: `C:\xampp\xampp-control.exe`)
2. Click **Start** for both **Apache** and **MySQL**
3. Wait until both show as running (green background)

### Step 2: Create Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar
3. Name it: `wuludebrihan_db`
4. Click **Create**
5. Click on the new database, then click the **SQL** tab
6. Open the file: `C:\xampp\htdocs\wuludebirhan\schema.sql`
7. Copy all the content and paste into phpMyAdmin SQL tab
8. Click **Go** to import the schema

### Step 3: Verify System
1. Open browser: `http://localhost/wuludebirhan/system-check.php`
2. Scroll down and check for green ✓ marks on all items
3. If you see any red ✗, fix the issues (usually just need to restart MySQL)

### Step 4: Create Admin Account
1. Go to: `http://localhost/wuludebirhan/setup.php`
2. Fill in the form:
   - **Full Name**: Your name (e.g., ቀሲስ ዳዊት ብርሃኑ)
   - **Phone**: Your phone (e.g., +251 911 556 677)
   - **Email**: Email address
   - **Title**: Your position (e.g., System Administrator)
   - **Password**: Create strong password (12+ chars, uppercase, numbers, special)
   - **Confirm Password**: Re-enter password
3. Click **Create Administrator Account**
4. You'll be redirected to login page

### Step 5: Login
1. Go to: `http://localhost/wuludebirhan/login.php`
2. Enter your email and password
3. Click **Login**

✅ **You're now ready to use the system!**

---

## 📝 Configuration

The system is already configured for local development. Key settings in `.env`:

```env
DB_HOST=localhost          # Your database server
DB_NAME=wuludebrihan_db    # Database name
DB_USER=root               # MySQL user
DB_PASS=                   # MySQL password (blank by default)
DEFAULT_LANGUAGE=am        # Amharic (or 'en' for English)
```

---

## 🔒 Security Reminders

1. **Change Default Admin Password**: After first login, change your password
2. **Use Strong Passwords**: Minimum 12 characters, mix of upper/lower, numbers, special chars
3. **Don't Share `.env`**: This file contains database credentials
4. **Backup Database**: Regularly backup your data

---

## 🆘 Troubleshooting

### "Cannot connect to database"
- ✓ Make sure MySQL is running (green in XAMPP)
- ✓ Verify database name is `wuludebrihan_db`
- ✓ Check username is `root` with blank password

### "Setup page shows blank"
- ✓ Make sure Apache is running
- ✓ Check PHP version: PHP must be 8.2+
- ✓ Look at logs in `storage/logs/` for errors

### "No admin account"
- ✓ Run setup.php again: `http://localhost/wuludebirhan/setup.php`

### "Can't login"
- ✓ Check email and password are correct
- ✓ Try clearing browser cookies
- ✓ Make sure admin account exists in phpMyAdmin

---

## 📂 Project Structure

```
wuludebirhan/
├── public/               # Website files (what users see)
│   ├── index.php         # Main application
│   ├── login.php         # Login page
│   ├── setup.php         # Admin setup
│   └── assets/           # CSS, JS, images
│
├── app/                  # PHP classes (not web-accessible)
│   ├── config/           # Database & settings
│   ├── services/         # Business logic
│   ├── middleware/       # Security checks
│   └── helpers/          # Utility functions
│
├── database/
│   └── schema.sql        # Database structure
│
├── storage/
│   ├── private/          # Secure file storage
│   └── logs/             # Error logs
│
└── .env                  # Configuration (don't share!)
```

---

## 🎯 Common Tasks

### View Members
1. Login to the system
2. Click "የአባላት መዝገብ" (Member Directory)
3. Search or filter members

### Register New Member
1. Click "አዲስ አባል ምዝገባ" (New Member Registration)
2. Fill in the registration form
3. Upload member photo and documents (optional)
4. Click "አባሉን መዝግብ" (Save Member)

### Submit Leave Request
1. Click "Leave Requests — ፈቃዶች"
2. Click "+ አዲስ የፈቃድ ጥያቄ" (New Leave Request)
3. Select member, type, dates, reason
4. Click "ጥያቄውን አስገባ" (Submit)

### View Reports
1. Click "የሪፖርት ማዕከል (Reports)"
2. Select report type and filters
3. Click export button (Excel, CSV, or PDF)

---

## ❓ Getting Help

If something doesn't work:

1. **Check System**: Visit `http://localhost/wuludebirhan/system-check.php`
2. **Check Logs**: Look in `storage/logs/` directory
3. **Read README**: Full documentation in `README.md`
4. **Check Browser Console**: Press F12 for JavaScript errors

---

## 📞 Support

For detailed documentation, see:
- `README.md` — Complete setup and user guide
- `PHASE_2_COMPLETE.md` — Technical details about what was built

---

**Last Updated**: November 19, 2026  
**Version**: 1.0.0 (Foundation Phase Complete)
