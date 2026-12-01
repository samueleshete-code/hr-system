# Phase 4 Quick Reference Guide

**Status**: ✅ COMPLETE  
**Date**: November 20, 2026  

---

## What's Working

### Member Management
✅ View member directory with search/filter  
✅ View member profile  
✅ View member print page  
✅ Register new members (admin only)  
✅ Archive/delete members (admin only)  

### Print System
✅ Print button on profile page  
✅ Opens in SAME WINDOW (not new tab)  
✅ Professional print layout  
✅ System print dialog works  
✅ Can save as PDF  

### Database
✅ All member information stored  
✅ Attendance tracking  
✅ File uploads (photos, documents)  
✅ Form field configuration  

---

## How to Use

### View All Members
```
1. Login: http://localhost/wuludebirhan/public/login.php
2. Click: "Members" or navigate to: /public/members-list.php
3. See: List of all members with search/filter
```

### View Single Member Profile
```
1. On Members List page
2. Click: Member name or "View" button
3. See: Member profile with all details
```

### Print Member Profile
```
1. On Member Profile page
2. Click: Print button (📄 icon)
3. Opens: Print page in SAME WINDOW
4. Click: Print button on print page
5. Opens: System print dialog
6. Choose: "Print to paper" or "Save as PDF"
```

### Register New Member
```
1. On Members List page (admin only)
2. Click: "Register New Member" button
3. Fill: Registration form
4. Click: Submit
5. Member added to system
```

---

## Files & Pages

| Page | URL | Purpose |
|------|-----|---------|
| Members List | `/public/members-list.php` | View all members, search, filter |
| Member Profile | `/public/member-profile.php?id=WB-000001` | View member details |
| Member Print | `/public/member-print.php?id=WB-000001` | Print-friendly member profile |
| Register Member | `/public/register-member.php` | Add new member |

| API | URL | Purpose |
|-----|-----|---------|
| Members API | `/public/api/members.php` | Member operations |
| Upload API | `/public/api/upload.php` | Photo/document uploads |

---

## Print Button Implementation

### ✅ CORRECT
```php
<!-- Opens in SAME window -->
<a href="member-print.php?id=WB-000001" class="btn btn-sm btn-outline">
    📄 Print
</a>
```

### ❌ WRONG (NOT USED)
```php
<!-- Opens in NEW window/tab (not used) -->
<a href="member-print.php?id=WB-000001" target="_blank" class="btn btn-sm btn-outline">
    📄 Print
</a>
```

---

## Print Page Flow

```
User on Profile Page
    ↓
Click Print Button
    ↓
Print Page loads in SAME WINDOW
    ↓
User sees professional print layout
    ↓
Click Print button on print page
    ↓
System print dialog opens
    ↓
Choose: Print or Save as PDF
```

---

## Member Information Sections

### Section 1: Personal
- Name, Christian name, Gender
- Date of birth, Marital status
- Clergy rank, Confessor info

### Section 2: Address & Contact
- Phone, Email
- City, Woreda, House number
- Emergency contact

### Section 3: Education & Employment
- Education level, Field of study
- Profession, Workplace
- Languages, Music, Art skills

### Section 4: Sunday School
- Join year, Current class
- Department, Member position
- Attendance rate

---

## Database Schema

### Members Table Fields
```
- id (Primary key, e.g., WB-000001)
- full_name
- christian_name
- gender (Male/Female)
- dob_eth (Date of birth, Ethiopian calendar)
- phone
- email
- city, sub_city, woreda, kebele
- education_level, field_of_study
- profession, workplace
- current_class, department
- status (Active/Inactive/Archived)
- photo_path (for member photo)
- created_at, updated_at
```

---

## Security Features

✅ Login required for all pages  
✅ Admin-only operations (register, edit, delete)  
✅ SQL injection prevention (prepared statements)  
✅ XSS prevention (HTML escaping)  
✅ CSRF protection middleware  
✅ Rate limiting on API  

---

## Testing Checklist

Before using with real members:

- [ ] Login works
- [ ] Members list loads
- [ ] Search functionality works
- [ ] Filter by department works
- [ ] Filter by status works
- [ ] Click member name opens profile
- [ ] Print button opens print page in same window
- [ ] Print page layout looks good
- [ ] Print dialog opens
- [ ] Back buttons navigate correctly

---

## Common Tasks

### Search for Member
```
1. Go to Members List
2. Type name, ID, or phone in search box
3. Click Search
4. Results appear
```

### Filter by Department
```
1. Go to Members List
2. Select department from dropdown
3. Click Search
4. Only members in that department shown
```

### Filter by Status
```
1. Go to Members List
2. Select status (Active/Inactive/Archived)
3. Click Search
4. Only members with that status shown
```

### View Member's Attendance
```
1. Go to Member Profile
2. Look for attendance section
3. See: Present, Late, Absent counts
4. See: Attendance percentage
```

### Combine Multiple Filters
```
1. Go to Members List
2. Enter search term (optional)
3. Select department (optional)
4. Select status (optional)
5. Click Search
6. Results filtered by all criteria
```

---

## Troubleshooting

### Member Profile Shows Blank
**Solution**: Make sure you're logged in, then try accessing specific member:
```
/public/member-profile.php?id=WB-000001
```

### Print Button Not Working
**Solution**: Check that member-print.php file exists and is accessible

### Search Not Finding Members
**Solution**: Check member information is in database with correct spelling

### Photos Not Showing
**Solution**: Use upload API to add photo:
```
/public/api/upload.php?id=WB-000001&type=photo
```

---

## API Examples

### Get All Members
```
GET /public/api/members.php?action=list
```

### Get Single Member
```
GET /public/api/members.php?action=get&id=WB-000001
```

### Create Member
```
POST /public/api/members.php?action=create
Body: JSON with member data
```

### Update Member
```
PUT /public/api/members.php?action=update&id=WB-000001
Body: JSON with updated fields
```

### Archive Member
```
DELETE /public/api/members.php?action=archive&id=WB-000001
```

---

## Next Phase (Phase 5)

**Coming Soon**:
- Leave request forms
- Leave approval workflow
- Notification system
- Leave status tracking

---

## Support Files

For detailed information, see:

- `PHASE_4_COMPLETE_FINAL.md` — Full Phase 4 documentation
- `PHASE_4_VERIFICATION_FINAL.md` — Verification results
- `BUTTON_IMPLEMENTATION_VERIFICATION.md` — Print button details
- `ACTION_CHECKLIST.md` — Tasks completed
- `IMPLEMENTATION_STATUS.md` — Overall system status

---

**Last Updated**: November 20, 2026  
**Status**: ✅ READY FOR USE  
**Next Step**: Phase 5 Development

