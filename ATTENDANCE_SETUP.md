# Attendance System Module - Installation & Setup Guide

## Overview

This comprehensive Attendance System Module adds complete attendance marking, tracking, and reporting capabilities to the Wuludebrihan Sunday School member management system.

## Features Implemented

✅ **Daily Attendance Marking** - Mark members as Present/Absent/Leave per session
✅ **Bulk Import** - Mark attendance for entire classes at once
✅ **Member History** - View individual member attendance records with statistics
✅ **Date Range Filtering** - Query attendance records by custom date ranges
✅ **Engagement Reports** - Categorize members by attendance rate (High/Medium/Low)
✅ **Absence Alerts** - Automatic detection of 10+ consecutive absences
✅ **Dashboard** - Quick statistics and active alerts overview
✅ **CSV Export** - Download attendance data for external analysis
✅ **Responsive Design** - Works on desktop and mobile devices

## Installation Steps

### Step 1: Run Database Migration

Execute the SQL migration to create all required tables:

```bash
# Method 1: Using MySQL client
mysql -u root -p wuludebrihan_db < database/migrations/create_attendance_tables.sql

# Method 2: Using phpMyAdmin
# 1. Go to phpMyAdmin (http://localhost/phpmyadmin)
# 2. Select your database
# 3. Click "Import" tab
# 4. Select database/migrations/create_attendance_tables.sql
# 5. Click "Go"
```

**Tables Created:**
- `attendance_records` - Main attendance entries
- `attendance_summary` - Cached statistics per member
- `program_types` - Available program types
- `class_levels` - Available class levels
- `absence_alerts` - 10+ consecutive absence alerts
- `attendance_audit_log` - Audit trail of changes

### Step 2: Verify File Structure

Ensure these new files are in place:

```
wuludebirhan/
├── attendance.php                          (Main UI)
├── api/attendance.php                      (API Router)
├── app/
│   ├── services/AttendanceService.php     (Business logic)
│   ├── controllers/AttendanceController.php (API endpoints)
│   └── config/database.php                (Already exists)
├── database/migrations/
│   └── create_attendance_tables.sql       (Schema)
└── ATTENDANCE_SETUP.md                    (This file)
```

### Step 3: Update Menu Navigation

Add a link to the Attendance System in your main navigation. Update your `index.php` or `dashboard.php`:

```html
<!-- Add this to your main navigation menu -->
<a href="attendance.php" class="nav-link">
    📅 Attendance System
</a>
```

### Step 4: Test Installation

1. **Access the System**
   - Navigate to `http://localhost/wuludebirhan/attendance.php`
   - You should see the Attendance System interface

2. **Verify Database Connection**
   - The dashboard should load without errors
   - Try clicking "Load Members" with today's date

3. **Run Basic Workflow**
   - Go to "Daily Attendance" tab
   - Select a date, program type, and class
   - Click "Load Members"
   - Mark a few members as Present/Absent
   - Click "Save All Attendance"

## Module Architecture

### Database Schema

#### attendance_records
```sql
- id: Primary key
- member_id: FK to members.id
- attendance_date: Date of session
- program_type: Type of program
- class_level: Class/group level
- status: Present | Absent | Leave
- notes: Optional notes
- marked_by: Who marked the attendance
- created_at / updated_at: Timestamps
```

#### attendance_summary (Cached Stats)
```sql
- member_id: Unique reference to member
- total_marked: Total sessions marked
- total_present: Count of "Present" marks
- total_absent: Count of "Absent" marks
- total_leave: Count of "Leave" marks
- attendance_rate: Calculated percentage
- consecutive_absences: Running count
- engagement_level: High | Medium | Low (auto-calculated)
```

### API Endpoints

#### Marking Attendance
```
POST /api/attendance/mark
Payload: {
  "member_id": "WB-000001",
  "date": "2026-11-23",
  "program_type": "Prayer",
  "class_level": "12A",
  "status": "Present",
  "notes": "Optional notes"
}
```

```
POST /api/attendance/bulk
Payload: {
  "records": [
    {"member_id": "WB-000001", "date": "2026-11-23", ...},
    {"member_id": "WB-000002", "date": "2026-11-23", ...}
  ]
}
```

#### Retrieving Data
```
GET /api/attendance/dashboard?date=2026-11-23&class_level=12A
GET /api/attendance/records?startDate=2026-01-01&endDate=2026-11-23&program_type=Prayer
GET /api/attendance/member/{memberId}?member_id=WB-000001&startDate=2026-01-01&endDate=2026-11-23
GET /api/attendance/engagement?startDate=2026-01-01&endDate=2026-11-23&class_level=12A
GET /api/attendance/alerts
GET /api/attendance/program-types
GET /api/attendance/class-levels
```

#### Managing Alerts
```
POST /api/attendance/alerts/{alertId}/resolve?alert_id=1
Payload: {"notes": "Member has resumed attendance"}
```

#### Export
```
GET /api/attendance/export?startDate=2026-01-01&endDate=2026-11-23&format=csv
```

### Service Layer (AttendanceService.php)

**Key Methods:**
- `markAttendance()` - Record a single attendance
- `markBulkAttendance()` - Record multiple attendances
- `getAttendanceRecords()` - Query records with filters
- `getMemberAttendanceHistory()` - Get member's history
- `calculateMemberStats()` - Compute engagement metrics
- `updateAttendanceSummary()` - Cache statistics
- `checkAbsenceAlerts()` - Detect 10+ consecutive absences
- `getEngagementReport()` - Generate categorized report
- `deleteAttendanceRecord()` - Remove record with audit log

### Controller Layer (AttendanceController.php)

Implements all API endpoints with:
- Input validation
- Error handling
- Response formatting
- Audit logging

## Usage Guide

### Daily Attendance Marking

1. Click "📋 Daily Attendance" tab
2. Select:
   - **Date**: The session date
   - **Program Type**: Type of program (Prayer, Conference, etc.)
   - **Class Level**: The class/group
3. Click "Load Members"
4. For each member, click P (Present), A (Absent), or L (Leave)
5. Add optional notes if needed
6. Click "💾 Save All Attendance"

**Key Features:**
- Members default to "Absent" status
- Quick click buttons for fast marking
- Bulk save with error reporting
- Automatic duplicate handling (updates existing records)

### Member History Lookup

1. Click "👤 Member History" tab
2. Search for member by name, ID, or phone
3. Select from results
4. Optional: Filter by date range
5. View:
   - Attendance statistics
   - Full attendance history
   - Calculated attendance rate
   - Engagement level

**Export Options:**
- 🖨️ Print: Browser print dialog
- 📥 Export CSV: Download for spreadsheet analysis

### Engagement Reports

1. Click "📈 Engagement Report" tab
2. Set date range (from/to dates)
3. Optional: Filter by class level
4. Click "Generate Report"
5. View breakdown:
   - **High (≥75%)**: Consistent attendees
   - **Medium (50-74%)**: Moderate engagement
   - **Low (<50%)**: Needs follow-up

### Absence Alerts

1. Click "🚨 Absence Alerts" tab
2. Auto-detects members with 10+ consecutive absences
3. View:
   - Member name & contact info
   - Number of consecutive days absent
   - Alert creation date
4. Click "Resolve" to mark alert as handled
   - Add resolution notes
   - Alert is marked resolved but remains in history

### Dashboard Overview

- **Attendance Statistics**: For selected date
- **Active Alerts**: Currently unresolved alerts
- **Quick Access**: To all system features

## Customization

### Adding New Program Types

Add to database:
```sql
INSERT INTO program_types (code, name_english, name_amharic, description)
VALUES ('CUSTOM', 'Custom Program', 'ተጨማሪ', 'Custom program description');
```

### Adding New Class Levels

Add to database:
```sql
INSERT INTO class_levels (code, name, name_amharic, sort_order)
VALUES ('SPECIAL', 'Special Class', 'ልዩ ክፍል', 27);
```

### Modifying Engagement Thresholds

Edit `AttendanceService.php`, in `calculateMemberStats()`:
```php
// Current thresholds
if ($stats['attendance_rate'] >= 75) {
    $stats['engagement_level'] = 'High';
} elseif ($stats['attendance_rate'] >= 50) {
    $stats['engagement_level'] = 'Medium';
} else {
    $stats['engagement_level'] = 'Low';
}
```

### Changing Consecutive Absence Alert Threshold

Edit `AttendanceService.php`, in `checkAbsenceAlerts()`:
```php
// Current threshold: 10 days
if ($consecutiveAbsences >= 10) {
    // ... create alert
}
```

## Security Considerations

✅ **Implemented:**
- Session-based authentication required
- Prepared statements for SQL injection prevention
- Input sanitization
- Audit logging of all changes
- Role-based access control ready

⚠️ **Additional Recommendations:**
- Use HTTPS in production
- Implement rate limiting on API endpoints
- Add IP whitelisting for sensitive operations
- Regular database backups
- Encrypt sensitive data like phone numbers

## Troubleshooting

### "Database connection failed"
- Verify `.env` database credentials
- Check MySQL is running
- Ensure database user has correct permissions

### "Class not found" errors
- Verify file paths are correct
- Check namespace declarations match folder structure
- Ensure all files are created in correct locations

### Members not loading
- Verify `members` table exists and has records
- Check class_level values match between tables
- Ensure member status is "Active"

### Engagement report shows all zeros
- Verify attendance records exist for date range
- Check program types match between dropdown and records
- Ensure date format is YYYY-MM-DD

## Performance Optimization

For large member bases (500+):

1. **Add Indexes** (already included in schema):
   - `idx_member_date` on member_id + attendance_date
   - `idx_program_date` on program_type + attendance_date
   - `idx_engagement` on engagement_level

2. **Cache Summary Stats**: Run periodically:
   ```bash
   # Create a cron job to update attendance_summary
   */5 * * * * curl http://localhost/wuludebirhan/api/attendance/cache-refresh
   ```

3. **Archive Old Records**: Keep current year active, archive previous years

## Support & Maintenance

### Regular Maintenance Tasks

**Weekly:**
- Review absence alerts
- Verify data accuracy

**Monthly:**
- Generate engagement reports
- Identify low-attendance members for outreach
- Backup database

**Quarterly:**
- Analyze trends
- Adjust thresholds if needed
- Update class levels for new academic year

### Backup & Recovery

```bash
# Backup attendance data
mysqldump -u root -p wuludebrihan_db attendance_records > backup_$(date +%Y%m%d).sql

# Restore from backup
mysql -u root -p wuludebirhan_db < backup_20261123.sql
```

## Future Enhancements

Potential improvements:
- 📊 Advanced analytics & charts (Chart.js/Google Charts)
- 📧 Email notifications for low attendance
- 📱 Mobile app for field attendance marking
- 🔔 SMS alerts to parents/guardians
- 📋 Customizable report templates
- 🗓️ Calendar view of attendance
- 👥 Group permissions & multi-manager support
- 🌐 API rate limiting & webhooks

## Support

For issues or questions:
1. Check troubleshooting section above
2. Review error logs: `/logs/attendance_*.log`
3. Test API endpoints directly using Postman/cURL
4. Contact system administrator

---

**Version:** 1.0.0  
**Last Updated:** November 2026  
**Compatibility:** PHP 7.4+, MySQL 5.7+, Wuludebirhan MS 1.0+
