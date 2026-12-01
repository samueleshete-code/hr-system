# Attendance System - Quick Start Checklist

## Pre-Installation Checklist

- [ ] MySQL server is running (check phpMyAdmin accessible)
- [ ] PHP version 7.4 or higher
- [ ] Apache/XAMPP configured correctly
- [ ] Database `wuludebirhan_db` exists
- [ ] All existing member data is backed up

## Installation (5-10 minutes)

### 1. Database Setup
```bash
# Navigate to your wuludebirhan directory
cd C:\xampp\htdocs\wuludebirhan

# Using MySQL command line:
mysql -u root -p wuludebirhan_db < database/migrations/create_attendance_tables.sql

# OR using phpMyAdmin:
# - Go to http://localhost/phpmyadmin
# - Select wuludebirhan_db
# - Click Import tab
# - Upload database/migrations/create_attendance_tables.sql
# - Click Go
```

- [ ] Verify tables created:
  ```sql
  SHOW TABLES LIKE 'attendance%';
  SHOW TABLES LIKE 'program_types';
  SHOW TABLES LIKE 'class_levels';
  ```

### 2. File Verification

Verify these files exist in your installation:

```
✓ attendance.php                              (Main interface)
✓ api/attendance.php                          (API router)
✓ app/services/AttendanceService.php         (Business logic)
✓ app/controllers/AttendanceController.php   (Endpoints)
✓ database/migrations/create_attendance_tables.sql (Schema)
```

- [ ] All files in place
- [ ] File permissions are readable

### 3. Access the System

```
URL: http://localhost/wuludebirhan/attendance.php
```

- [ ] Page loads without errors
- [ ] Dashboard displays correctly
- [ ] Can see all navigation tabs

### 4. Test Basic Workflow

#### Test 1: Mark Attendance
1. [ ] Click "Daily Attendance" tab
2. [ ] Select today's date
3. [ ] Select any Program Type
4. [ ] Select any Class Level
5. [ ] Click "Load Members"
6. [ ] Should see member list load
7. [ ] Click status buttons (P/A/L) for a member
8. [ ] Click "Save All Attendance"
9. [ ] Should see success message

#### Test 2: View Member History
1. [ ] Click "Member History" tab
2. [ ] Type a member name in search
3. [ ] Click member from results
4. [ ] Should see member stats and history

#### Test 3: Generate Report
1. [ ] Click "Engagement Report" tab
2. [ ] Set date range (last 30 days)
3. [ ] Click "Generate Report"
4. [ ] Should see breakdown by engagement level

#### Test 4: Check Alerts
1. [ ] Click "Alerts" tab
2. [ ] Should show active absence alerts (if any)
3. [ ] Try resolving an alert (optional)

## Post-Installation Configuration

### Add Navigation Menu Item

**Location:** Your main `index.php` or `dashboard.php`

```html
<!-- Add this to your navigation menu -->
<li>
    <a href="attendance.php" class="nav-link">
        📅 Attendance System
    </a>
</li>
```

### Set Permissions (if using access control)

Add to your auth/permission system:

```php
// User role: HR_STAFF or ADMIN can access attendance module
if (in_array($userRole, ['ADMIN', 'HR_STAFF'])) {
    // Show attendance link
}
```

### Configure Email Notifications (Optional)

If you want to send email alerts for low attendance:

```php
// In AttendanceService.php, add after checkAbsenceAlerts():
if ($consecutiveAbsences >= 10) {
    // Send email to member's emergency contact
    $emergencyContact = $this->getMemberEmergencyContact($memberId);
    sendNotificationEmail($emergencyContact, $memberId, $consecutiveAbsences);
}
```

## Common Issues & Solutions

### Issue: "Database connection failed"

**Solution:**
```php
// Check config.php has correct credentials:
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wuludebirhan_db');
```

### Issue: "Class not found" error

**Solution:**
- Check namespace in file: `namespace App\Controllers;`
- Verify file is in correct folder: `app/controllers/`
- Check require_once includes in `api/attendance.php`

### Issue: Members not loading

**Solution:**
```sql
-- Verify members table has data
SELECT COUNT(*) FROM members WHERE status = 'Active';

-- Verify class_levels table has data
SELECT COUNT(*) FROM class_levels WHERE is_active = TRUE;
```

### Issue: Styling looks broken

**Solution:**
- Clear browser cache (Ctrl+F5)
- Check browser console for errors (F12)
- Verify CSS variables in browser dev tools

## First-Time Setup Instructions for Users

### For HR Staff / Attendance Takers:

1. **Login** to the system
2. **Navigate** to Attendance System from menu
3. **Daily Marking Workflow:**
   - Select today's date
   - Choose program type
   - Choose class level
   - Load members
   - Mark attendance (P/A/L)
   - Save

4. **View Reports:**
   - Engagement Report: See which members are keeping up
   - Member History: Look up individual attendance
   - Alerts: Check who needs outreach

5. **Export Data:**
   - Use Export buttons for spreadsheet analysis
   - Use Print buttons for physical records

### For Administrators:

1. **Monitor Dashboard** for alerts
2. **Resolve Alerts** when members return
3. **Run Monthly Reports** for oversight
4. **Back up Data** regularly

## Performance Notes

- **Small database (< 1000 members):** No optimization needed
- **Large database (> 5000 members):** Consider database indexing (included in schema)
- **Historical archiving:** Move records > 1 year old to archive table annually

## Next Steps

1. ✅ Complete checklist above
2. 📖 Read full setup guide: `ATTENDANCE_SETUP.md`
3. 📊 Generate first month of test data
4. 👥 Train staff on system usage
5. 🚀 Begin live tracking

## Support Resources

| Issue | Location |
|-------|----------|
| Detailed setup | ATTENDANCE_SETUP.md |
| API reference | api/attendance.php comments |
| Database schema | database/migrations/ |
| Business logic | app/services/AttendanceService.php |
| Troubleshooting | ATTENDANCE_SETUP.md > Troubleshooting |

## Quick Reference: API Endpoints

```bash
# Mark attendance
curl -X POST http://localhost/wuludebirhan/api/attendance/mark \
  -H "Content-Type: application/json" \
  -d '{
    "member_id": "WB-000001",
    "date": "2026-11-23",
    "program_type": "Prayer",
    "class_level": "12A",
    "status": "Present"
  }'

# Get dashboard stats
curl http://localhost/wuludebirhan/api/attendance/dashboard?date=2026-11-23

# Get engagement report
curl http://localhost/wuludebirhan/api/attendance/engagement?startDate=2026-10-24&endDate=2026-11-23

# Get alerts
curl http://localhost/wuludebirhan/api/attendance/alerts

# Export data
curl http://localhost/wuludebirhan/api/attendance/export?startDate=2026-01-01&endDate=2026-11-23&format=csv > attendance.csv
```

---

**Setup Time:** ~10 minutes  
**Live System Ready:** Yes  
**Data Loss Risk:** None (non-destructive installation)  
**Rollback Possible:** Yes (remove created tables)

**You're ready to go!** 🎉
