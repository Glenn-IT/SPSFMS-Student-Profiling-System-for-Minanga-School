<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$user = requireAuth('admin');
$activePage = 'dashboard';

// Server-side stats
$total  = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$elem   = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active' AND (grade_level LIKE '%kinder%' OR grade_level IN ('Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6'))")->fetchColumn();
$jhs    = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active' AND grade_level IN ('Grade 7','Grade 8','Grade 9','Grade 10')")->fetchColumn();
$shs    = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active' AND grade_level IN ('Grade 11','Grade 12')")->fetchColumn();
$male   = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active' AND sex='Male'")->fetchColumn();
$female = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active' AND sex='Female'")->fetchColumn();

$gradeCounts = [];
foreach (GRADE_LEVELS as $gl) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM students WHERE status='active' AND grade_level=?");
    $s->execute([$gl]);
    $gradeCounts[] = (int)$s->fetchColumn();
}

$recentStmt = $pdo->query("SELECT * FROM students WHERE status='active' ORDER BY created_at DESC LIMIT 7");
$recent = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php $pageTitle = 'Dashboard — Admin'; include __DIR__ . '/../../includes/head.php'; ?>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/theme.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
<div id="desktop-only-overlay"><i class="fas fa-desktop"></i><h4>Desktop Required</h4><p>Please use a computer (1024px+) to access this portal.</p></div>

<?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<div class="app-wrapper">
  <div class="main-content page-content">
    <nav class="top-navbar">
      <div>
        <div class="page-title">Dashboard</div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item text-muted">Admin</li><li class="breadcrumb-item active">Dashboard</li></ol></nav>
      </div>
      <div class="ms-auto d-flex align-items-center gap-2">
        <span style="font-size:.78rem;color:var(--gray-600);">S.Y. <?= SCHOOL_YEAR ?></span>
        <div class="user-menu">
          <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <div><div class="user-name"><?= htmlspecialchars($user['name']) ?></div><div class="user-role">Administrator</div></div>
        </div>
      </div>
    </nav>

    <div class="page-header d-flex align-items-center gap-3">
      <img src="<?= BASE_URL ?>/img/MIS-Logo.jpg" alt="<?= SCHOOL_NAME ?>" style="width:58px;height:58px;border-radius:12px;object-fit:cover;border:1px solid #e2e8f0;box-shadow:0 2px 8px rgba(0,0,0,.08);flex-shrink:0;" onerror="this.style.display='none'">
      <div>
        <h3 class="mb-1">Welcome back, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>!</h3>
        <p class="mb-0 text-muted">Here's an overview of <?= SCHOOL_NAME ?> — S.Y. <?= SCHOOL_YEAR ?></p>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-md-6">
        <div class="stat-card blue"><div class="stat-icon"><i class="fas fa-users"></i></div>
          <div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Students</div></div></div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card green"><div class="stat-icon"><i class="fas fa-child"></i></div>
          <div><div class="stat-value"><?= $elem ?></div><div class="stat-label">Elementary (Kinder–Gr. 6)</div></div></div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card yellow"><div class="stat-icon"><i class="fas fa-user-friends"></i></div>
          <div><div class="stat-value"><?= $jhs ?></div><div class="stat-label">Junior High (Gr. 7–10)</div></div></div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="stat-card red"><div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
          <div><div class="stat-value"><?= $shs ?></div><div class="stat-label">Senior High (Gr. 11–12)</div></div></div>
      </div>
    </div>

    <!-- Charts -->
    <div class="row g-3 mb-4">
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-chart-pie me-2" style="color:var(--primary);"></i>Enrollment Distribution</span>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold" style="font-size:.78rem;"><i class="fas fa-users me-1"></i>Total: <?= $elem + $jhs + $shs ?></span>
          </div>
          <div class="card-body d-flex align-items-center justify-content-center">
            <canvas id="enrollmentChart" style="max-height:220px;"></canvas>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-venus-mars me-2" style="color:var(--primary);"></i>Gender Distribution</span>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold" style="font-size:.78rem;"><i class="fas fa-venus-mars me-1"></i>Total: <?= $male + $female ?></span>
          </div>
          <div class="card-body d-flex align-items-center justify-content-center">
            <canvas id="genderChart" style="max-height:220px;"></canvas>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-bar-chart me-2" style="color:var(--primary);"></i>Students Per Grade Level</span>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold" style="font-size:.78rem;"><i class="fas fa-layer-group me-1"></i>Total: <?= $total ?></span>
          </div>
          <div class="card-body"><canvas id="gradeChart" style="max-height:220px;"></canvas></div>
        </div>
      </div>
    </div>

    <!-- Recent Students -->
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="fas fa-clock me-2" style="color:var(--primary);"></i>Recently Enrolled Students</span>
        <div class="d-flex align-items-center gap-2">
          <div class="input-group input-group-sm" style="width:220px;">
            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="recentStudentsSearch" class="form-control" placeholder="Search...">
          </div>
          <a href="students.php" class="btn btn-sm btn-primary">View All</a>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-modern mb-0" id="recentStudentsTable">
            <thead><tr><th>#</th><th>LRN</th><th>Full Name</th><th>Grade Level</th><th>Section</th><th>Sex</th><th>Status</th></tr></thead>
            <tbody>
              <?php if (empty($recent)): ?>
              <tr><td colspan="7" class="text-center py-4 text-muted">No students found.</td></tr>
              <?php else: foreach ($recent as $i => $s): ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td><span style="font-family:monospace;font-size:.82rem;"><?= htmlspecialchars($s['lrn']) ?></span></td>
                <td><strong><?= htmlspecialchars($s['last_name']) ?></strong>, <?= htmlspecialchars($s['first_name'].' '.$s['middle_name']) ?></td>
                <td><?= htmlspecialchars($s['grade_level']) ?></td>
                <td><?= htmlspecialchars($s['section']) ?></td>
                <td><?= htmlspecialchars($s['sex']) ?></td>
                <td><span class="badge-active">Active</span></td>
              </tr>
              <?php endforeach; endif; ?>
              <tr id="recentStudentsNoMatch" class="d-none"><td colspan="7" class="text-center py-4 text-muted">No matching students found.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/SPSFMS-Student-Profiling-System-for-Minanga-School/assets/lib/bootstrap.bundle.min.js"></script>
<script src="/SPSFMS-Student-Profiling-System-for-Minanga-School/assets/lib/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/components.js"></script>
<script>
showDesktopOnlyWarning();

const ELEM=<?= $elem ?>, JHS=<?= $jhs ?>, SHS=<?= $shs ?>, MALE=<?= $male ?>, FEMALE=<?= $female ?>;
const GRADE_LABELS = <?= json_encode(array_map(fn($g)=>str_replace(['Kindergarten','Grade '], ['Kinder','Gr.'], $g), GRADE_LEVELS)) ?>;
const GRADE_COUNTS = <?= json_encode($gradeCounts) ?>;

const doughnutCenterText = {
  id: 'doughnutCenterText',
  afterDraw(chart) {
    if (chart.config.type !== 'doughnut') return;
    const { ctx, chartArea: { top, bottom, left, right } } = chart;
    const total = chart.data.datasets[0].data.reduce((a, b) => a + (Number(b) || 0), 0);
    ctx.save();
    const centerX = (left + right) / 2;
    const centerY = (top + bottom) / 2;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = '600 10px sans-serif';
    ctx.fillStyle = '#64748b';
    ctx.fillText('TOTAL', centerX, centerY - 10);
    ctx.font = 'bold 20px sans-serif';
    ctx.fillStyle = '#0f172a';
    ctx.fillText(total, centerX, centerY + 10);
    ctx.restore();
  }
};

const barDataLabels = {
  id: 'barDataLabels',
  afterDatasetsDraw(chart) {
    const { ctx, data } = chart;
    ctx.save();
    ctx.font = 'bold 11px sans-serif';
    ctx.fillStyle = '#1e293b';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'bottom';
    chart.getDatasetMeta(0).data.forEach((bar, index) => {
      const val = data.datasets[0].data[index];
      if (val !== undefined && val !== null) {
        ctx.fillText(val, bar.x, bar.y - 3);
      }
    });
    ctx.restore();
  }
};

new Chart(document.getElementById('enrollmentChart'), {
  type:'doughnut',
  data:{
    labels: [`Elementary: ${ELEM}`, `Junior High: ${JHS}`, `Senior High: ${SHS}`],
    datasets:[{ data:[ELEM,JHS,SHS], backgroundColor:['#34a853','#1a73e8','#ea4335'], borderWidth:0 }]
  },
  options:{
    plugins:{
      legend:{ position:'bottom', labels:{ font:{ size:11 } } },
      tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}` } }
    },
    cutout:'65%'
  },
  plugins: [doughnutCenterText]
});

new Chart(document.getElementById('genderChart'), {
  type:'doughnut',
  data:{ labels:[`Male: ${MALE}`, `Female: ${FEMALE}`], datasets:[{ data:[MALE,FEMALE], backgroundColor:['#1a73e8','#ea4335'], borderWidth:0 }] },
  options:{
    plugins:{
      legend:{ position:'bottom', labels:{ font:{ size:11 } } },
      tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}` } }
    },
    cutout:'65%'
  },
  plugins: [doughnutCenterText]
});

new Chart(document.getElementById('gradeChart'), {
  type:'bar',
  data:{ labels:GRADE_LABELS, datasets:[{ label:'Students', data:GRADE_COUNTS, backgroundColor:'#1a73e8', borderRadius:4 }] },
  options:{
    layout:{ padding:{ top:16 } },
    plugins:{ legend:{ display:false } },
    scales:{ x:{ grid:{ display:false } }, y:{ beginAtZero:true, ticks:{ precision:0 }, grace:'10%' } }
  },
  plugins: [barDataLabels]
});

const recentStudentsSearch = document.getElementById('recentStudentsSearch');
if (recentStudentsSearch) {
  const table = document.getElementById('recentStudentsTable');
  const noMatchRow = document.getElementById('recentStudentsNoMatch');
  const rows = Array.from(table.querySelectorAll('tbody tr')).filter(row => row !== noMatchRow);
  recentStudentsSearch.addEventListener('input', function () {
    const term = this.value.trim().toLowerCase();
    let visibleCount = 0;
    rows.forEach(row => {
      const match = row.textContent.toLowerCase().includes(term);
      row.classList.toggle('d-none', !match);
      if (match) visibleCount++;
    });
    if (noMatchRow) noMatchRow.classList.toggle('d-none', visibleCount !== 0 || rows.length === 0);
  });
}
</script>
</body>
</html>
