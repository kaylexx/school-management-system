# PGCPS Design Specifications

## Design Reference Files
All Figma designs exported to: `/assets/design-reference/`

### Available Design Files:
✅ Sign in (inactive state): Sign in (inactive State).png
✅ Sign in (active state reveal password): Signin (active state reveal password).png
✅ Sign in (active state): Signin (active state).png
✅ Sign in (incorrect email): Signin (incorrect email).png
✅ Sign in (incorrect password): Signin (incorrect password).png
✅ Student Registration (full page): Student Registration full page.png
✅ Student Registration (normal page): Student Registration normal page.png

---

## 🎨 EXTRACTED DESIGN SYSTEM

### Color Palette
```css
/* Primary Colors */
--primary-blue: #5B8FFC;          /* Primary button, links */
--primary-blue-hover: #4A7EEB;    /* Button hover state */
--brand-blue: #5B8FFC;            /* "School" text in logo */

/* Text Colors */
--text-dark: #1A1A1A;             /* Headings, primary text */
--text-gray: #6B7280;             /* Secondary text, placeholders */
--text-light: #9CA3AF;            /* Disabled text */
--text-error: #DC2626;            /* Error messages */

/* Background Colors */
--bg-white: #FFFFFF;
--bg-light-gray: #F9FAFB;         /* Input backgrounds */
--bg-overlay: rgba(0, 0, 0, 0.4); /* Image overlay on left side */

/* Border Colors */
--border-default: #E5E7EB;        /* Input borders (inactive) */
--border-active: #5B8FFC;         /* Input borders (active/focus) */
--border-error: #DC2626;          /* Input borders (error state) */

/* Button Colors */
--btn-primary-bg: #5B8FFC;
--btn-primary-text: #FFFFFF;
--btn-disabled-bg: #D1D5DB;
--btn-disabled-text: #9CA3AF;
```

### Typography
```css
/* Font Family */
font-family: 'Lato', sans-serif;

/* Headings */
h1 (Welcome!):
  - font-size: 48px
  - font-weight: 700 (Bold)
  - color: #1A1A1A
  - line-height: 1.2

h2 (Student Registration):
  - font-size: 24px
  - font-weight: 600 (Semi-bold)
  - color: #1A1A1A

/* Body Text */
p (Subtitle):
  - font-size: 16px
  - font-weight: 400 (Regular)
  - color: #6B7280
  - line-height: 1.5

/* Input Text */
Input labels/placeholders:
  - font-size: 14px
  - font-weight: 400
  - color: #9CA3AF (placeholder), #1A1A1A (filled)

/* Error Text */
Error messages:
  - font-size: 12px
  - font-weight: 400
  - color: #DC2626

/* Links */
Links (Sign Up, Forgot password):
  - font-size: 14px
  - font-weight: 500
  - color: #5B8FFC
  - text-decoration: none
```

### Layout Specifications

#### Sign-In Page Layout
```
Split Screen Layout (50/50):
- Left: Image with overlay + testimonial
- Right: Login form (white background)

Form Container:
- Width: 400px (max)
- Padding: 40px
- Background: white
- Border-radius: 0

Logo:
- Position: Top left (40px from edges)
- Text: "Maryland School" (Maryland = gray, School = blue)

Form Elements Spacing:
- Title to subtitle: 12px
- Subtitle to first input: 32px
- Input to input: 16px
- Input to checkbox: 20px
- Checkbox to button: 24px
- Button to link: 20px
```

#### Input Fields
```css
Input Styling:
- Height: 48px
- Padding: 12px 16px
- Border: 1px solid #E5E7EB (inactive)
- Border-radius: 8px
- Background: #F9FAFB
- Font-size: 14px

Active State:
- Border: 2px solid #5B8FFC
- Background: #FFFFFF
- Box-shadow: 0 0 0 3px rgba(91, 143, 252, 0.1)

Error State:
- Border: 2px solid #DC2626
- Error message below input (red text, 12px)
```

#### Buttons
```css
Primary Button (Continue):
- Width: 100%
- Height: 48px
- Background: #5B8FFC
- Color: white
- Border-radius: 8px
- Font-size: 16px
- Font-weight: 600
- Box-shadow: none
- Transition: all 0.2s ease

Hover:
- Background: #4A7EEB
- Box-shadow: 0 4px 12px rgba(91, 143, 252, 0.3)

Disabled:
- Background: #D1D5DB
- Color: #9CA3AF
- Cursor: not-allowed
```

#### Student Registration Form
```
Form Container:
- Width: 420px
- Padding: 32px
- Background: white
- Border-radius: 0

Sections:
1. Student Information (top)
2. Divider line: "Parent/Guardian Information"
3. Parent Information (bottom)

Input Fields (Full width):
- Full name
- Grade Level (dropdown)
- Select gender (dropdown)
- Email address (with @ icon)
- Medical Information (textarea)
- Address (textarea)
- Enter password (with eye icon)
- Confirm password (with eye icon)

Parent Section Fields:
- Select title (dropdown)
- Full name
- Select gender (dropdown)
- Email address
- Phone (+1 123-456-7890 format)
- Relationship to student (dropdown)
- Address

Bottom:
- Terms checkbox
- Continue button (blue, full width)
- "Have an account? Sign In" link
```

---

## Available Images
Located in: `/assets/images/`
- hero image.png (landing page hero)
- Login Image.png (login page image) ← Use for sign-in left side
- Student registration image.png ← Use for student reg left side
- parent registration image.png ← Use for parent reg left side
- Logo.png (Maryland School Logo)
- event image.png
- free-and-reduced-meal.png
- celebrating hispanic heritage dance.png
- celebrating hispanic heritage pupusa.png
- your voice your school.png
- school year.png
- maryland general assembly.png
- international-parent-leadership-consortium-group.png
- last frame.png

---

## Form States Implementation

### Sign-In Form States
1. **Inactive State** (Sign in (inactive State).png)
   - Empty inputs with placeholder text
   - Gray borders
   - Light gray background in inputs

2. **Active State** (Signin (active state).png)
   - User typing in input
   - Blue border on focused input
   - Text visible
   - Password dots visible

3. **Reveal Password** (Signin (active state reveal password).png)
   - Eye icon toggles password visibility
   - Password text shown instead of dots

4. **Incorrect Email** (Signin (incorrect email).png)
   - Red border on email input
   - Error message: "Incorrect email try again"
   - Error text below input (12px, red)

5. **Incorrect Password** (Signin (incorrect password).png)
   - Red border on password input
   - Error message below password field

---

## Icons & UI Elements

### Input Icons (Right side)
- Email field: @ icon (gray)
- Password field: Eye icon (toggles visibility)
- Phone field: Phone icon (gray)
- User icon: Person icon (gray)

### Checkbox
- Unchecked: Empty square with border
- Checked: Blue background with white checkmark
- Size: 20px × 20px
- Border-radius: 4px

### Dropdowns
- Chevron down icon (right side)
- Opens on click
- Same styling as text inputs

---

## Testimonial Card (Left Side)
```
Overlay: rgba(0, 0, 0, 0.4)
Quote: White text, italic, 18px
Author: "Thomas Cranbury"
Title: "Principal"
School: "Maryland Public School"
Stars: 5 stars (yellow)
Navigation: Circular arrows (< >)
Position: Bottom left of image
```

---

## Project Assets Structure
```
/assets/
├── design-reference/     ← Figma design exports (reference only)
├── images/              ← Actual images used in website
└── svg/                 ← SVG icons
```

---

## Implementation Priority
1. ✅ Landing page (using hero image.png) - **80% Complete**
2. 🔧 Sign in page (using Login Image.png + design states) - **Next**
3. 🔧 Student registration (using Student registration image.png)
4. 🔧 Parent registration (using parent registration image.png)
5. 🔧 OTP verification page

---

## Design Principles
- ✅ Split-screen layout (50% image, 50% form)
- ✅ Clean, minimalist design
- ✅ Clear visual hierarchy
- ✅ Consistent spacing (8px grid system)
- ✅ Accessible color contrast
- ✅ Mobile-responsive (form stacks on mobile)
- ✅ Clear error states
- ✅ Password visibility toggle
- ✅ Form validation feedback
