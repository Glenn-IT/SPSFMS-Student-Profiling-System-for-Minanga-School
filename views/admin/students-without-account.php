<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$user = requireAuth('admin');
$activePage = 'students-without-account';

// Query active students who do not have an account in users
$sql = "
    SELECT s.id, s.lrn, s.first_name, s.middle_name, s.last_name, s.grade_level, s.section, s.sex, s.age, s.email, s.contact, s.school_year
    FROM students s
    LEFT JOIN users u ON u.lrn = s.lrn AND u.role = 'student'
    WHERE u.id IS NULL AND s.status = 'active'
    ORDER BY s.grade_level, s.last_name, s.first_name
";
$students = $pdo->query($sql)->fetchAll();
$total = count($students);

$elem = count(array_filter($students, fn($s) => stripos($s['grade_level'], 'kinder') !== false || in_array($s['grade_level'], ['Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6'])));
$jhs  = count(array_filter($students, fn($s) => in_array($s['grade_level'], ['Grade 7','Grade 8','Grade 9','Grade 10'])));
$shs  = count(array_filter($students, fn($s) => in_array($s['grade_level'], ['Grade 11','Grade 12'])));

// Global security questions
$secQuestions = [];
try {
    $secQuestions = $pdo->query("SELECT question FROM security_questions ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}
if (empty($secQuestions)) {
    $secQuestions = ["What is the name of your first pet?", "What is your mother's maiden name?", "What city were you born in?"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php $pageTitle = 'Students Without Account — Admin'; include __DIR__ . '/../../includes/head.php'; ?>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/theme.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
  <style>
    .lrn-code { font-family: monospace; font-size: .88rem; font-weight: 700; letter-spacing: .5px; }
    .filter-card { background: #fff; border: 1px solid var(--gray-200); border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.25rem; }
  </style>
</head>
<body>
<div id="desktop-only-overlay"><i class="fas fa-desktop"></i><h4>Desktop Required</h4><p>Please use a computer (1024px+).</p></div>
<?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<div class="app-wrapper">
  <div class="main-content page-content">
    <nav class="top-navbar">
      <div>
        <div class="page-title">Students Without Account</div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item text-muted">Admin</li>
            <li class="breadcrumb-item"><a href="accounts.php" class="text-decoration-none">Accounts</a></li>
            <li class="breadcrumb-item active">Students Without Account</li>
          </ol>
        </nav>
      </div>
      <div class="ms-auto">
        <div class="user-menu">
          <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <div><div class="user-name"><?= htmlspecialchars($user['name']) ?></div><div class="user-role">Administrator</div></div>
        </div>
      </div>
    </nav>

    <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h3 class="mb-1">Students Without User Account</h3>
        <p class="mb-0 text-muted">Enrolled students in the Student Management masterlist who do not yet have a login credential.</p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="accounts.php" class="btn btn-outline-secondary">
          <i class="fas fa-arrow-left me-1"></i>All Accounts
        </a>
        <a href="students.php" class="btn btn-outline-primary">
          <i class="fas fa-users me-1"></i>Student Masterlist
        </a>
      </div>
    </div>

    <!-- KPI Stats -->
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-md-6">
        <div class="stat-card yellow">
          <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
          <div>
            <div class="stat-value" id="stat-total"><?= $total ?></div>
            <div class="stat-label">Pending Student Accounts</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card green">
          <div class="stat-icon"><i class="fas fa-child"></i></div>
          <div>
            <div class="stat-value" id="stat-elem"><?= $elem ?></div>
            <div class="stat-label">Elementary (K–Gr. 6)</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card blue">
          <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
          <div>
            <div class="stat-value" id="stat-jhs"><?= $jhs ?></div>
            <div class="stat-label">Junior High (Gr. 7–10)</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card red">
          <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
          <div>
            <div class="stat-value" id="stat-shs"><?= $shs ?></div>
            <div class="stat-label">Senior High (Gr. 11–12)</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-card shadow-sm">
      <div class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="filter-search" class="form-control" placeholder="Search by Student Name or 12-digit LRN..." oninput="filterTable()">
          </div>
        </div>
        <div class="col-md-3">
          <select id="filter-grade" class="form-select" onchange="onGradeFilterChange()">
            <option value="">All Grade Levels</option>
            <?php foreach (GRADE_LEVELS as $gl): ?>
            <option value="<?= htmlspecialchars($gl) ?>"><?= htmlspecialchars($gl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <select id="filter-section" class="form-select" onchange="filterTable()">
            <option value="">All Sections</option>
          </select>
        </div>
        <div class="col-md-1">
          <button class="btn btn-outline-secondary w-100" onclick="resetFilters()" title="Reset Filters"><i class="fas fa-sync-alt"></i></button>
        </div>
      </div>
    </div>

    <!-- Students Table -->
    <div class="card border-0 shadow-sm">
      <div class="card-header d-flex align-items-center justify-content-between">
        <div>
          <i class="fas fa-list-ul me-2" style="color:var(--primary);"></i>
          <span>Unregistered Students (<span id="students-count"><?= $total ?></span>)</span>
        </div>
        <span class="badge bg-warning bg-opacity-10 text-dark fw-semibold" id="table-badge">
          <i class="fas fa-info-circle me-1"></i>Showing students needing login accounts
        </span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-modern mb-0" id="students-table">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>LRN (12 Digits)</th>
                <th>Full Name</th>
                <th>Grade Level</th>
                <th>Section</th>
                <th>Sex</th>
                <th>Contact / Email</th>
                <th class="text-center" style="width:140px;">Action</th>
              </tr>
            </thead>
            <tbody id="students-tbody">
              <?php if (empty($students)): ?>
              <tr id="no-students-row">
                <td colspan="8" class="text-center py-5 text-muted">
                  <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>
                  <strong>All enrolled students currently have accounts!</strong>
                  <p class="small text-muted mb-0">Newly enrolled students in Student Management without an account will automatically appear here.</p>
                </td>
              </tr>
              <?php else: foreach ($students as $i => $s): ?>
              <tr id="row-student-<?= $s['id'] ?>" 
                  data-id="<?= $s['id'] ?>"
                  data-lrn="<?= htmlspecialchars($s['lrn']) ?>"
                  data-name="<?= htmlspecialchars($s['last_name'].', '.$s['first_name'].' '.$s['middle_name']) ?>"
                  data-firstname="<?= htmlspecialchars($s['first_name']) ?>"
                  data-lastname="<?= htmlspecialchars($s['last_name']) ?>"
                  data-grade="<?= htmlspecialchars($s['grade_level']) ?>"
                  data-section="<?= htmlspecialchars($s['section']) ?>"
                  data-email="<?= htmlspecialchars($s['email'] ?? '') ?>"
                  data-sex="<?= htmlspecialchars($s['sex']) ?>">
                <td><?= $i + 1 ?></td>
                <td>
                  <span class="lrn-code text-primary"><?= htmlspecialchars($s['lrn']) ?></span>
                </td>
                <td>
                  <div class="fw-bold text-dark"><?= htmlspecialchars($s['last_name']) ?>, <?= htmlspecialchars($s['first_name'].' '.$s['middle_name']) ?></div>
                  <div class="text-muted small">Age: <?= (int)$s['age'] ?: '-' ?></div>
                </td>
                <td>
                  <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold"><?= htmlspecialchars($s['grade_level']) ?></span>
                </td>
                <td><?= htmlspecialchars($s['section']) ?></td>
                <td><?= htmlspecialchars($s['sex']) ?></td>
                <td>
                  <div class="small"><?= htmlspecialchars($s['email'] ?: 'No email on file') ?></div>
                  <div class="text-muted small"><?= htmlspecialchars($s['contact'] ?: '-') ?></div>
                </td>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-primary px-3" onclick="openCreateModalForStudent(<?= htmlspecialchars(json_encode($s)) ?>)">
                    <i class="fas fa-user-plus me-1"></i>Create
                  </button>
                </td>
              </tr>
              <?php endforeach; endif; ?>
              <tr id="filter-no-match" class="d-none">
                <td colspan="8" class="text-center py-4 text-muted">No students match your filter criteria.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Create Student Account -->
<div class="modal fade" id="createStudentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Create Student Account</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <!-- Student Info Banner -->
        <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center gap-3">
          <div class="fs-3 text-primary"><i class="fas fa-user-graduate"></i></div>
          <div>
            <div class="fw-bold" id="modal-student-name">Student Name</div>
            <div class="small text-muted" id="modal-student-meta">Grade & Section</div>
          </div>
        </div>

        <form id="create-student-form" onsubmit="submitStudentAccount(event)">
          <!-- LRN (Only Numbers, Exactly 12 Digits) -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Student LRN (12 Digits) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text bg-light"><i class="fas fa-id-card"></i></span>
              <input type="text" id="modal-lrn" class="form-control font-monospace fw-bold" 
                     placeholder="12-digit numeric LRN" 
                     maxlength="12" pattern="\d{12}" inputmode="numeric" 
                     oninput="this.value = this.value.replace(/\D/g, '')" required readonly>
            </div>
            <div class="form-text small">DepEd Learner Reference Number (numbers only, exactly 12 digits).</div>
          </div>

          <!-- Suggested Username -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fas fa-user"></i></span>
              <input type="text" id="modal-username" class="form-control" placeholder="Choose username" required>
              <button type="button" class="btn btn-outline-secondary" onclick="useLrnAsUsername()" title="Set username to LRN">Use LRN</button>
            </div>
            <div class="form-text small">Student will use this username (or LRN) to log in.</div>
          </div>

          <!-- Email -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fas fa-envelope"></i></span>
              <input type="email" id="modal-email" class="form-control" placeholder="student@example.com" required>
            </div>
          </div>

          <!-- Password & Confirm -->
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Initial Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-lock"></i></span>
                <input type="password" id="modal-password" class="form-control" placeholder="Min 6 characters" minlength="6" required>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-check"></i></span>
                <input type="password" id="modal-confirm" class="form-control" placeholder="Re-type password" required>
              </div>
            </div>
          </div>

          <div class="d-flex align-items-center justify-content-between mb-3">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="generateDefaultPassword()">
              <i class="fas fa-magic me-1"></i>Default Password: <code>Minanga@2025</code>
            </button>
            <button type="button" class="btn btn-sm btn-link text-decoration-none" onclick="togglePasswordVisibility()">
              <i class="fas fa-eye me-1" id="eye-icon"></i>Show Passwords
            </button>
          </div>

          <div id="modal-error-box" class="alert alert-danger py-2 small d-none"></div>

          <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-2 border-top">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="modal-submit-btn">
              <i class="fas fa-user-plus me-1"></i>Create Account
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/lib/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/components.js"></script>
<script>
showDesktopOnlyWarning();
const BASE = '<?= BASE_URL ?>';
const SECTION_MAP = <?= json_encode(SECTION_MAP) ?>;

let modalInstance = null;
let currentSelectedStudent = null;

function onGradeFilterChange() {
  const g = document.getElementById('filter-grade').value;
  const secSelect = document.getElementById('filter-section');
  secSelect.innerHTML = '<option value="">All Sections</option>';
  if (g && SECTION_MAP[g]) {
    SECTION_MAP[g].forEach(s => {
      const opt = document.createElement('option');
      opt.value = s;
      opt.textContent = s;
      secSelect.appendChild(opt);
    });
  }
  filterTable();
}

function filterTable() {
  const term = document.getElementById('filter-search').value.trim().toLowerCase();
  const grade = document.getElementById('filter-grade').value;
  const section = document.getElementById('filter-section').value;
  const tbody = document.getElementById('students-tbody');
  const rows = tbody.querySelectorAll('tr[id^="row-student-"]');
  const noMatch = document.getElementById('filter-no-match');

  let visible = 0;
  rows.forEach(r => {
    const lrn = (r.getAttribute('data-lrn') || '').toLowerCase();
    const name = (r.getAttribute('data-name') || '').toLowerCase();
    const rGrade = r.getAttribute('data-grade') || '';
    const rSec = r.getAttribute('data-section') || '';

    const matchText = !term || lrn.includes(term) || name.includes(term);
    const matchGrade = !grade || rGrade === grade;
    const matchSec = !section || rSec === section;

    if (matchText && matchGrade && matchSec) {
      r.classList.remove('d-none');
      visible++;
    } else {
      r.classList.add('d-none');
    }
  });

  if (noMatch) {
    noMatch.classList.toggle('d-none', visible > 0 || rows.length === 0);
  }
}

function resetFilters() {
  document.getElementById('filter-search').value = '';
  document.getElementById('filter-grade').value = '';
  document.getElementById('filter-section').innerHTML = '<option value="">All Sections</option>';
  filterTable();
}

function openCreateModalForStudent(s) {
  currentSelectedStudent = s;
  document.getElementById('modal-student-name').textContent = `${s.last_name}, ${s.first_name} ${s.middle_name || ''}`.trim();
  document.getElementById('modal-student-meta').textContent = `${s.grade_level} — Section ${s.section} (S.Y. ${s.school_year || '<?= SCHOOL_YEAR ?>'})`;
  
  const lrnInput = document.getElementById('modal-lrn');
  lrnInput.value = s.lrn;
  
  // Default username to LRN
  document.getElementById('modal-username').value = s.lrn;
  
  // Default email to student email if exists, or standard school format
  document.getElementById('modal-email').value = s.email || `${s.lrn}@minanga.edu.ph`;
  
  // Default password
  document.getElementById('modal-password').value = 'Minanga@2025';
  document.getElementById('modal-confirm').value = 'Minanga@2025';
  
  document.getElementById('modal-error-box').classList.add('d-none');
  
  if (!modalInstance) {
    modalInstance = new bootstrap.Modal(document.getElementById('createStudentModal'));
  }
  modalInstance.show();
}

function useLrnAsUsername() {
  const lrn = document.getElementById('modal-lrn').value;
  if (lrn) document.getElementById('modal-username').value = lrn;
}

function generateDefaultPassword() {
  document.getElementById('modal-password').value = 'Minanga@2025';
  document.getElementById('modal-confirm').value = 'Minanga@2025';
}

function togglePasswordVisibility() {
  const p1 = document.getElementById('modal-password');
  const p2 = document.getElementById('modal-confirm');
  const icon = document.getElementById('eye-icon');
  const isPw = p1.type === 'password';
  p1.type = isPw ? 'text' : 'password';
  p2.type = isPw ? 'text' : 'password';
  icon.className = isPw ? 'fas fa-eye-slash me-1' : 'fas fa-eye me-1';
}

async function submitStudentAccount(e) {
  e.preventDefault();
  const errBox = document.getElementById('modal-error-box');
  errBox.classList.add('d-none');

  const lrn = document.getElementById('modal-lrn').value.trim();
  const username = document.getElementById('modal-username').value.trim();
  const email = document.getElementById('modal-email').value.trim();
  const password = document.getElementById('modal-password').value;
  const confirm = document.getElementById('modal-confirm').value;

  // LRN validation: strictly numbers and 12 digits
  if (!/^\d{12}$/.test(lrn)) {
    errBox.textContent = 'LRN must be exactly 12 numeric digits (no letters or symbols).';
    errBox.classList.remove('d-none');
    return;
  }

  if (!username || !email || !password) {
    errBox.textContent = 'Please fill in all required fields.';
    errBox.classList.remove('d-none');
    return;
  }

  if (password.length < 6) {
    errBox.textContent = 'Password must be at least 6 characters.';
    errBox.classList.remove('d-none');
    return;
  }

  if (password !== confirm) {
    errBox.textContent = 'Passwords do not match.';
    errBox.classList.remove('d-none');
    return;
  }

  const submitBtn = document.getElementById('modal-submit-btn');
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';

  try {
    const res = await fetch(`${BASE}/api/accounts/create.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        role: 'student',
        lrn: lrn,
        username: username,
        email: email,
        password: password
      })
    });

    const data = await res.json();
    if (!data.ok) {
      errBox.textContent = data.message || 'Failed to create student account.';
      errBox.classList.remove('d-none');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Create Account';
      return;
    }

    // Success
    showToast(`Account successfully created for student ${currentSelectedStudent ? currentSelectedStudent.last_name : lrn}!`, 'success');
    modalInstance.hide();

    // Remove row from table
    if (currentSelectedStudent) {
      const row = document.getElementById(`row-student-${currentSelectedStudent.id}`);
      if (row) row.remove();
    }

    // Decrement counters
    const countEl = document.getElementById('students-count');
    const totalEl = document.getElementById('stat-total');
    let curr = parseInt(countEl.textContent) || 1;
    curr = Math.max(0, curr - 1);
    countEl.textContent = curr;
    totalEl.textContent = curr;

    const remainingRows = document.querySelectorAll('#students-tbody tr[id^="row-student-"]');
    if (remainingRows.length === 0) {
      const tbody = document.getElementById('students-tbody');
      tbody.innerHTML = `
        <tr id="no-students-row">
          <td colspan="8" class="text-center py-5 text-muted">
            <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>
            <strong>All enrolled students currently have accounts!</strong>
            <p class="small text-muted mb-0">Newly enrolled students in Student Management without an account will automatically appear here.</p>
          </td>
        </tr>`;
    }
  } catch (err) {
    errBox.textContent = 'Network or server error occurred. Please try again.';
    errBox.classList.remove('d-none');
  } finally {
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Create Account';
  }
}
</script>
</body>
</html>
