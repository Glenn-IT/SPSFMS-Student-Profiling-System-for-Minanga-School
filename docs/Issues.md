# Issues & Enhancements Log

### 1. Admin Dashboard Graph Totals
- **Target URL:** `http://localhost/SPSFMS-Student-Profiling-System-for-Minanga-School/views/admin/dashboard.php`
- [x] **Add total numbers on all graphs on the admin dashboard:**
  - Added header count badges on all 3 cards: Enrollment Distribution, Gender Distribution, and Students Per Grade Level.
  - Added center doughnut cutout plugin rendering dynamic `TOTAL` and numeric count in both Enrollment and Gender doughnuts.
  - Updated doughnut legends with counts: `Elementary: X`, `Junior High: Y`, `Senior High: Z`, and `Male: X`, `Female: Y`.
  - Added `barDataLabels` plugin on the "Students Per Grade Level" bar chart to render exact counts directly above every bar.

### 2. Submenu on Account Management for Unregistered Students
- [x] **Create a submenu on account management for list of students that have no account yet but are already added in student management:**
  - Created dedicated view [`views/admin/students-without-account.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/admin/students-without-account.php) with KPI cards, multi-field filters, and modern table.
  - Added "Create Account" modal with pre-filled details, username generator, and password configuration.
  - Updated [`includes/admin-sidebar.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/includes/admin-sidebar.php) to support expandable submenu with live count badge of unregistered students.
  - Added submenu styles in [`assets/css/admin.css`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/assets/css/admin.css).

### 3. Student LRN Validation: Numbers Only & Exactly 12 Digits
- [x] **LRN on account creation must accept only numbers and be exactly 12 digits:**
  - Added strict numeric-only input filtering (`oninput="this.value = this.value.replace(/\D/g, '')"`, `maxlength="12"`, `pattern="\d{12}"`, `inputmode="numeric"`) in [`views/admin/accounts.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/admin/accounts.php), [`views/admin/students-without-account.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/admin/students-without-account.php), and [`views/auth/register.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/auth/register.php).
  - Enforced client-side regex `/^\d{12}$/` validation before submission.
  - Enforced backend validation `!ctype_digit((string)$lrn) || strlen((string)$lrn) !== 12` in both [`api/accounts/create.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/api/accounts/create.php) and [`api/auth/register.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/api/auth/register.php).

### 4. Grade Management for Grade 1, 2, and 3: Letter Descriptors (K–3 Scale)
- [x] **Grades 1, 2, 3 now use the same Letter Descriptors scale as Kindergarten:**
  - Updated [`config/constants.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/config/constants.php) `isKindergartenGrade()` to include Kindergarten, Grade 1, Grade 2, and Grade 3 (K–3).
  - Updated [`views/teacher/grades.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/teacher/grades.php) roster grading and individual grade sheets to use letter selects (A, B, C, D, E), auto-calculate letter final grades, and display K–3 performance standard guidelines for Grade 1, 2, 3 as well as Kinder.
  - Synchronized [`assets/js/sf9-renderer.js`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/assets/js/sf9-renderer.js) to compute K–3 Letter Descriptors and render the official K–3 Achievement table for Kindergarten through Grade 3.
  - Updated [`views/student/dashboard.php`](file:///C:/xampp/htdocs/SPSFMS-Student-Profiling-System-for-Minanga-School/views/student/dashboard.php) to display letter grades and prevent PHP numeric formatting warnings on letter values.
