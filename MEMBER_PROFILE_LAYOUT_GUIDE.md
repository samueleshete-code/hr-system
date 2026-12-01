# Member Profile Page Layout Guide

**Status**: ✅ NEW DESIGN DEPLOYED  
**Date**: November 20, 2026  

---

## Page Structure Overview

```
┌───────────────────────────────────────────────────────────────────┐
│                      Page Header (Layout.php)                     │
│                   [Sidebar | Topbar | Navigation]                 │
└───────────────────────────────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│              Member Profile Container (Two Column)                │
├────────────────────┬────────────────────────────────────────────┤
│                    │                                            │
│     LEFT SIDEBAR   │         MAIN CONTENT AREA                 │
│   (340px fixed)    │         (Flexible width)                  │
│                    │                                            │
│ • Member Photo     │ Profile Header (Dark Brown)               │
│ • Name & Info      │ ─────────────────────────────             │
│ • ID Badge         │ Title + Back Button                       │
│ • Status Badge     │                                            │
│ • Quick Fields     │ Tab Navigation                             │
│ • Attendance       │ ─────────────────────────────             │
│ • Buttons          │ Tab 1 | Tab 2 | Tab 3 | Tab 4            │
│                    │                                            │
│                    │ Tab Content (Active)                       │
│                    │ ─────────────────────────────             │
│                    │ Form Grid (2 columns)                      │
│                    │ • Field 1: Value 1                        │
│                    │ • Field 2: Value 2                        │
│                    │ • Field 3: Value 3                        │
│                    │ • Field 4: Value 4                        │
│                    │                                            │
└────────────────────┴────────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│                      Page Footer (Layout_footer.php)              │
└───────────────────────────────────────────────────────────────────┘
```

---

## Sidebar Layout (Left Panel)

```
┌─────────────────────────────────┐
│                                 │
│      SIDEBAR (340px)            │
│                                 │
│  ┌─────────────────────────┐   │
│  │                         │   │
│  │    MEMBER PHOTO         │   │
│  │   (Circle 120x120)      │   │
│  │   [Avatar/Image]        │   │
│  │                         │   │
│  └─────────────────────────┘   │
│                                 │
│  ┌─────────────────────────┐   │
│  │ Full Member Name        │   │
│  │ Christian Name          │   │
│  └─────────────────────────┘   │
│                                 │
│  ┌─────────────────────────┐   │
│  │ ID Badge (Golden)       │   │
│  │ Member ID: WB-000001    │   │
│  └─────────────────────────┘   │
│                                 │
│  ┌─────────────────────────┐   │
│  │ Status Badge (Color)    │   │
│  │ [Active|Inactive|Archive]  │
│  └─────────────────────────┘   │
│                                 │
│  ┌─────────────────────────┐   │
│  │ QUICK INFO SECTION      │   │
│  │ Gender: ወንድ (Male)     │   │
│  │ Phone: +251911234567    │   │
│  │ City: Addis Ababa       │   │
│  │ Class: Grade 10         │   │
│  │ Department: Music       │   │
│  └─────────────────────────┘   │
│                                 │
│  ┌─────────────────────────┐   │
│  │ ATTENDANCE STATISTICS   │   │
│  │ ┌────────┬────────┬─────┐   │
│  │ │ Present│  Late  │Absent│   │
│  │ │   24   │   3    │  2   │   │
│  │ └────────┴────────┴─────┘   │
│  │ ┌─────────────────────┐     │
│  │ │  Attendance: 88%    │     │
│  │ │  (Green Background) │     │
│  │ └─────────────────────┘     │
│  └─────────────────────────┘   │
│                                 │
│  ┌────────────┬────────────┐   │
│  │   EDIT     │   PRINT    │   │
│  │  Button    │   Button   │   │
│  │(Brown)     │  (Golden)  │   │
│  └────────────┴────────────┘   │
│                                 │
└─────────────────────────────────┘
```

---

## Main Content Area (Right Panel)

### Header Section
```
┌────────────────────────────────────────────────────────┐
│ [Dark Brown Background #8B4513]                        │
│                                                        │
│ Title: "የአባል ሙሉ መረጃ (Member Profile)"    [← Back]│
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Tab Navigation
```
┌────────────────────────────────────────────────────────┐
│ Light Gray Background                                  │
│                                                        │
│ │ Tab 1     │ Tab 2    │ Tab 3      │ Tab 4        │  │
│ │ Personal  │ Address  │ Education  │ Sunday School│  │
│ │ (Active)  │          │            │              │  │
│ │ [Brown ▯] │          │            │              │  │
│ │──────────────────────────────────────────────────│  │
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Tab Content Area
```
┌────────────────────────────────────────────────────────┐
│ Padding: 20px                                          │
│                                                        │
│ ┌──────────────────────┬──────────────────────────┐   │
│ │ Field 1 Label        │ Field 2 Label            │   │
│ │ ┌────────────────┐   │ ┌────────────────────┐   │   │
│ │ │ Value 1        │   │ │ Value 2            │   │   │
│ │ └────────────────┘   │ └────────────────────┘   │   │
│ └──────────────────────┴──────────────────────────┘   │
│                                                        │
│ ┌──────────────────────┬──────────────────────────┐   │
│ │ Field 3 Label        │ Field 4 Label            │   │
│ │ ┌────────────────┐   │ ┌────────────────────┐   │   │
│ │ │ Value 3        │   │ │ Value 4            │   │   │
│ │ └────────────────┘   │ └────────────────────┘   │   │
│ └──────────────────────┴──────────────────────────┘   │
│                                                        │
│ ┌──────────────────────────────────────────────────┐  │
│ │ Full Width Field Label                           │  │
│ │ ┌──────────────────────────────────────────────┐ │  │
│ │ │ Full Width Value                           │ │  │
│ │ └──────────────────────────────────────────────┘ │  │
│ └──────────────────────────────────────────────────┘  │
│                                                        │
└────────────────────────────────────────────────────────┘
```

---

## Tab Details

### Tab 1: Personal Information (1. የግል መረጃ)

Left Column:
- Fayda ID (የፋይዳ መለያ ቁጥር)
- Gender (ጾታ)
- Date of Birth (የትውልድ ቀን)

Right Column:
- Marital Status (የጋብቻ ሁኔታ)
- Clergy Rank (የክህነት ደረጃ)
- Confessor Name (የንስሐ አባት ስም)

Full Width:
- Confessor Phone (የንስሐ አባት ስልክ)

---

### Tab 2: Address & Contact (2. አድራሻ)

Left Column:
- Phone (ስልክ ቁጥር)
- City (ከተማ)
- Woreda (ወረዳ)
- Kebele (ቀበሌ)

Right Column:
- Email (ኢሜይል)
- Sub-City (ክፍለ ከተማ)
- House No (የቤት ቁጥር)
- Emergency Contact Name (የአደጋ ጊዜ ተጠሪ ስም)

Full Width:
- Relationship (ዝምድና)
- Contact Phone (የተጠሪ ስልክ ቁጥር)

---

### Tab 3: Education & Employment (3. ትምህርት)

Left Column:
- Education Level (የትምህርት ደረጃ)
- Profession (ሙያ)

Right Column:
- Field of Study (የትምህርት መስክ)
- Workplace (የሚስሪያ ቤት)

Full Width:
- Languages (የሚችሏቸው ቋንቋዎች)
- Music Skills (የዜማ ክህሎት)
- Artistic Skills (የኪነ-ጥበብ ተሰጥኦ)

---

### Tab 4: Sunday School Info (4. ሰንበት)

Left Column:
- Join Year (የገቡበት ዓ.ም)
- Department (የአገልግሎት ክፍል)

Right Column:
- Current Class (የአሁኑ ክፍል)
- Position (አገልግሎት / ኃላፊነት)

---

## Component Styling

### Photo Circle
```
Size: 120x120px
Shape: Circular (border-radius: 50%)
Border: 3px solid #8B4513
Background: #f0f0f0
Fallback: Gender emoji (👩 or 🧑)
```

### ID Badge
```
Background: #E6C98E (Golden)
Text: #5D4037 (Dark Brown)
Padding: 6px 12px
Border-radius: 4px
Font: 12px, weight 600
Text: Center aligned
Full width
```

### Status Badge
```
Options:
- Active: Green background (#d4edda), Green text (#155724)
- Inactive: Red background (#f8d7da), Red text (#721c24)
- Archived: Gray background (#e2e3e5), Gray text (#383d41)

Padding: 6px 8px
Border-radius: 4px
Font: 11px, weight 600
```

### Tab Buttons
```
Default:
- Background: Light gray (#f8f9fa)
- Text: Gray (#666)
- Border: None initially

Hover:
- Background: Lighter gray (#e9ecef)

Active:
- Text: Brown (#8B4513)
- Border-bottom: 3px solid #8B4513
```

### Form Values
```
Background: #f8f9fa
Border-radius: 4px
Padding: 8px 12px
Min-height: 36px
Font: 14px
Color: #1a1a1a
```

### Attendance Cards
```
Background: #f8f9fa
Border-radius: 4px
Padding: 12px
Text-align: Center

Small Font: 11px, uppercase, weight 600
Large Font: 20px, weight 700

Rate Box:
- Background: Green (#d4edda)
- Text: Green (#155724)
- Font: 24px, weight 700
```

---

## Responsive Behavior

### Desktop (>768px)
- Two-column layout visible
- Sidebar fixed at 340px
- Main content flexible
- 2-column form grid
- All components visible

### Tablet (768px - 1024px)
- Two-column layout
- Sidebar might wrap
- Main content adjusts

### Mobile (<768px)
- Single column layout
- Sidebar moves above content
- Main content below
- 1-column form grid
- Touch-friendly buttons

---

## Color Palette

### Primary Colors
```
Brown: #8B4513 (Main theme color)
Gold: #E6C98E (Accent color)
Dark Brown: #5D4037 (Dark text/contrast)
```

### Background Colors
```
Sidebar: #fafcff (Light blue-gray)
Tab Area: #f8f9fa (Very light gray)
Form Values: #f8f9fa (Light gray)
Attendance Rate: #d4edda (Light green)
```

### Border Colors
```
Standard: #dee2e6 (Light gray)
```

### Status Colors
```
Active: #d4edda (Green background), #155724 (Green text)
Inactive: #f8d7da (Red background), #721c24 (Red text)
Archived: #e2e3e5 (Gray background), #383d41 (Gray text)
```

### Text Colors
```
Primary: #1a1a1a (Dark text)
Secondary: #666 (Muted text)
Accent: #8B4513 (Brown)
```

---

## Typography

### Font Hierarchy

**Large Headings**
- Size: 18px
- Weight: 700 (Bold)
- Color: #1a1a1a
- Usage: Tab titles

**Medium Headings**
- Size: 14px
- Weight: 600
- Color: #1a1a1a
- Usage: Form values

**Standard Text**
- Size: 13px
- Weight: 400
- Color: #1a1a1a
- Usage: Body text

**Labels**
- Size: 12px
- Weight: 600
- Color: #666
- Transform: Uppercase
- Usage: Field labels

**Small Text**
- Size: 11px
- Weight: 600
- Color: #666
- Usage: Badges, stats

---

## Spacing Standards

### Padding
```
Container: 20px
Sections: 16px
Fields: 12px
Buttons: 8px-12px
```

### Margins
```
Between sections: 12-16px
Between fields: 10px
Between elements: 6-8px
```

### Gaps
```
Column gap: 16px
Row gap: 12px
Sidebar gap: 20px
```

---

## Button Styling

### Edit Button (Admin Only)
```
Background: #8B4513 (Brown)
Text: White
Padding: 8px 12px
Border-radius: 4px
Font: 12px, weight 600
Hover: #6a3410 (Darker brown)
```

### Print Button
```
Background: #E6C98E (Golden)
Text: #5D4037 (Dark brown)
Border: 1px solid #d4b570
Padding: 8px 12px
Border-radius: 4px
Font: 12px, weight 600
Hover: #dab968 (Darker gold)
```

---

## Interaction States

### Tab Switching
```
1. User clicks tab
2. Current tab button gets "active" class
3. Current tab content hides (display: none)
4. New tab content shows (display: block)
5. No page reload
6. Smooth transition
```

### Hover Effects
```
Tab buttons: Lighten background
Buttons: Darken background
Form values: (No change, read-only)
```

---

## Accessibility Features

✅ Semantic HTML structure  
✅ Proper heading hierarchy (h1, h2, labels)  
✅ Color + text for status indication  
✅ Clear, readable font sizes  
✅ Good contrast ratios  
✅ Touch-friendly button sizes  
✅ Proper label associations  

---

## Performance Optimizations

✅ Inline CSS (no external stylesheet)  
✅ Minimal JavaScript (tab switching only)  
✅ Responsive images with lazy loading  
✅ Single database query  
✅ CSS Grid for efficient layout  
✅ Media queries for responsive behavior  

---

## Browser Support

✅ Modern browsers (Chrome, Firefox, Edge, Safari)  
✅ Mobile browsers (iOS Safari, Chrome Mobile)  
✅ Graceful degradation for older browsers  

---

**Design Guide Complete**  
**Status**: ✅ READY FOR REFERENCE  
**Last Updated**: November 20, 2026

