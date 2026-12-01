# Quick Start Guide — Member Profile Redesign

**Status**: ✅ LIVE & READY  
**URL**: `http://localhost/wuludebirhan/public/member-profile.php?id=WB-000001`  

---

## Access the Page

### Direct URL
```
http://localhost/wuludebirhan/public/member-profile.php?id=WB-000001
```

### From Members Directory
1. Go to: `/public/members-list.php`
2. Click any member name
3. Profile page opens

---

## Page Layout

```
┌─ Header with Member Selector ─┐
├─ Action Buttons Bar ──────────┤
├─ Sidebar ──── Main Content ───┤
│  (320px)    (Tabs & Data)     │
│              - Personal Info  │
│              - Service History│
│              - Documents      │
└───────────────────────────────┘
```

---

## Key Sections

### Left Sidebar
```
[Photo Circle]
    Name
    ID Badge
    Status Badge
────────────────
Quick Info:
  • Fayda ID
  • Gender
  • DOB
  • Clergy Rank
  • Confessor
────────────────
Physical ID Box
  ⚠️ AWAITING
  (Request Button)
────────────────
Attendance Stats:
  [====🟩 88%]
  Present: 24
  Late: 3
  Absent: 2
```

### Right Tabs
1. **Personal & Address Details**
   - Current Department & Status
   - Personal Information
   - Address Information

2. **Service History**
   - Timeline of events
   - Dates and details

3. **Uploaded Documents**
   - Document list
   - Upload area

---

## Features

### Member Selector
- Top right dropdown
- Quick switch between members
- Shows "ID — Name" format

### Action Buttons
| Button | Color | Function |
|--------|-------|----------|
| ✎ Edit | Yellow | Update semester |
| 🆔 ID | Tan | Generate ID card |
| 📄 PDF | Gray | Download PDF |
| 🖨️ Print | Brown | Print profile |

### Sidebar Data
- Photo (120x120 circle)
- Name & title
- Quick reference (6 fields)
- Physical ID status (yellow)
- Attendance progress bar
- Attendance stats (3 boxes)

### Tab Content
- 2-column form layout
- Section titles
- Field labels & values
- Service history timeline
- Document manager

---

## How to Use

### View Member Info
```
1. Open member profile
2. Scroll through sidebar
3. See all quick info
4. Click tabs for details
```

### Switch Members
```
1. Use dropdown at top
2. Select different member
3. Page updates automatically
```

### Check Attendance
```
1. Look at sidebar
2. See progress bar
3. View Present/Late/Absent counts
4. Check overall percentage
```

### View Service History
```
1. Click "Service History" tab
2. See timeline of events
3. Bullet points with dates
4. Event descriptions
```

### Print Profile
```
1. Click "🖨️ Print" button
2. Opens in same window
3. Use browser print (Ctrl+P)
4. Select printer
```

---

## Color Guide

### UI Colors
```
Brown #8B4513    — Headers, main theme
Gold #E6C98E     — ID badges, accents
Green #28a745    — Status, buttons
Blue #0066cc     — Active tabs
Yellow #FFF3CD   — Warnings
Gray #f8f9fa     — Backgrounds
```

### Badge Colors
```
Status Badges:
  Green (#28a745)  → Active
  Yellow           → Pending
  Red (#f8d7da)    → Archived

Attendance Boxes:
  Green (#d4edda)  → Present
  Yellow (#fff3cd) → Late
  Red (#f8d7da)    → Absent
```

---

## Information Displayed

### Sidebar Quick Info
- Member photo
- Full name & Christian name
- Member ID
- Member status
- Fayda ID number
- Gender
- Date of birth
- Clergy rank
- Confessor name
- Physical ID status
- Attendance statistics

### Main Content
- **Tab 1**: Personal info, address
- **Tab 2**: Service history, events
- **Tab 3**: Documents, uploads

---

## Responsive Design

### Desktop
- Sidebar: 320px (fixed, sticky)
- Main: Flexible width
- Side-by-side layout

### Tablet
- Sidebar: 280px (adjusted)
- Main: Flexible
- Side-by-side layout

### Mobile
- Full-width stacked layout
- Sidebar above main content
- Single column forms

---

## Tips & Tricks

### Quick Navigation
- Click back arrow to go back
- Use member dropdown to switch
- Tab content switches instantly

### Visual Indicators
- **Blue underline** = active tab
- **Green badge** = Active status
- **Yellow box** = Needs attention
- **Progress bar** = Attendance %

### Printing
- Use Print button to open
- Opens in same window (not new tab)
- Ready for system print dialog
- Can save as PDF

---

## Common Tasks

### Find Member Info
1. Use member selector dropdown
2. Look in sidebar quick info
3. Click tabs for detailed info

### Check Attendance
1. Look at sidebar progress bar
2. See percentage at top
3. View three stat boxes below

### View Service History
1. Click "Service History" tab
2. Read bullet-point timeline
3. Hover over dates for details

### Access Documents
1. Click "Documents (1)" tab
2. See upload area
3. Upload or download files

---

## Troubleshooting

### Member Selector Empty
- Only shows "Active" members
- Check member status is "Active"

### No Service History
- No records created yet
- Service history tab shows message

### Photo Not Showing
- Shows gender emoji placeholder
- Upload photo from admin panel

### Print Button Not Working
- Opens print page in same window
- Use browser print (Ctrl+P)

---

## Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| `Ctrl+P` | Open print dialog |
| `Ctrl+S` | Save current page |
| `Backspace` | Go back to previous page |
| `Tab` | Navigate between fields |

---

## Page Elements

### Header
- Title: "Individual Member Profile"
- Back arrow (clickable)
- Member selector dropdown

### Action Bar
- Edit button (yellow)
- ID Card button (tan)
- PDF button (gray)
- Print button (brown)

### Sidebar
- Photo circle
- Name section
- ID badge
- Status badge
- Quick info fields
- Physical ID box
- Attendance stats

### Main Content
- Tab navigation (3 tabs)
- Tab content area
- Field grids (2 columns)
- Service history list

---

## Performance

✅ **Fast Loading** - Optimized queries
✅ **Smooth Animations** - 0.3s transitions
✅ **Responsive** - Works on all devices
✅ **Secure** - All input validated
✅ **Mobile Friendly** - Touch optimized

---

## Browser Support

✅ Chrome
✅ Firefox
✅ Edge
✅ Safari
✅ Mobile browsers

---

## Data Fields

### Displayed in Profile
- Member ID
- Full Name
- Christian Name
- Gender
- Date of Birth
- Phone
- Email
- City & Address
- Current Class
- Department
- Education
- Marital Status
- Clergy Rank
- Member Position
- Confessor Info
- Attendance Stats
- Service History

---

## Status Indicators

### Status Badges
- **Green**: Active member
- **Yellow**: Pending status
- **Red**: Archived/Inactive

### Physical ID
- **⚠️ Yellow Box**: Awaiting ID card
- Shows processing status

### Attendance
- **Green Bar**: Attendance progress
- **Percentage**: Overall rate
- **3 Boxes**: Present/Late/Absent

---

## Ready to Use!

The member profile page is fully operational with:

✅ Professional design
✅ Two-column layout
✅ Sidebar with quick info
✅ Tabbed interface
✅ Member selector
✅ Action buttons
✅ Attendance tracking
✅ Service history
✅ Responsive design
✅ Full mobile support

---

**Quick Start Complete!**  
**Ready to explore member profiles!**

