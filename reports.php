<?php
/**
 * reports.php — Analytics & Reports
 */
session_start();
require 'db.php';
require_role(['admin']);

$pageTitle = 'Reports';
$activeNav = 'reports';

// ---- Monthly Revenue (last 6 months) ----
$revenueData = $conn->query("
    SELECT DATE_FORMAT(PAYMENT_DATE,'%b %Y') AS month_label,
           MONTH(PAYMENT_DATE) AS mon, YEAR(PAYMENT_DATE) AS yr,
           SUM(GYM_PAYMENT + IFNULL(TRAINER_PAYMENT,0)) AS total
    FROM PAYMENT
    WHERE PAYMENT_DATE >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY yr, mon, month_label
    ORDER BY yr, mon
");
$revLabels = []; $revValues = [];
while ($r = $revenueData->fetch_assoc()) {
    $revLabels[] = $r['month_label'];
    $revValues[] = (float)$r['total'];
}

// ---- Plan Distribution ----
$planDist = $conn->query("
    SELECT P.PLAN_NAME, COUNT(M.MID) AS cnt
    FROM PLANS P
    LEFT JOIN MEMBERS M ON P.PLID = M.PLID
    GROUP BY P.PLID, P.PLAN_NAME
    ORDER BY cnt DESC
");
$planLabels = []; $planCounts = [];
while ($p = $planDist->fetch_assoc()) {
    $planLabels[] = $p['PLAN_NAME'];
    $planCounts[] = (int)$p['cnt'];
}

// ---- Attendance trend (last 14 days) ----
$attTrend = $conn->query("
    SELECT ATTENDANCE_DATE, SUM(MARK='P') AS present, SUM(MARK='A') AS absent
    FROM ATTENDANCE
    WHERE ATTENDANCE_DATE >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY ATTENDANCE_DATE
    ORDER BY ATTENDANCE_DATE
");
$attDates = []; $attPresent = []; $attAbsent = [];
while ($a = $attTrend->fetch_assoc()) {
    $attDates[]   = date('d M', strtotime($a['ATTENDANCE_DATE']));
    $attPresent[] = (int)$a['present'];
    $attAbsent[]  = (int)$a['absent'];
}

// ---- Gender split ----
$gender = $conn->query("SELECT GENDER, COUNT(*) AS c FROM MEMBERS GROUP BY GENDER");
$gLabels = []; $gCounts = [];
while ($g = $gender->fetch_assoc()) {
    $gLabels[] = $g['GENDER'] === 'M' ? 'Male' : ($g['GENDER'] === 'F' ? 'Female' : 'Other');
    $gCounts[] = (int)$g['c'];
}

// ---- Summary numbers ----
$totalRevenue  = $conn->query("SELECT COALESCE(SUM(GYM_PAYMENT+IFNULL(TRAINER_PAYMENT,0)),0) AS t FROM PAYMENT")->fetch_assoc()['t'];
$thisMonth     = $conn->query("SELECT COALESCE(SUM(GYM_PAYMENT+IFNULL(TRAINER_PAYMENT,0)),0) AS t FROM PAYMENT WHERE MONTH(PAYMENT_DATE)=MONTH(CURDATE()) AND YEAR(PAYMENT_DATE)=YEAR(CURDATE())")->fetch_assoc()['t'];
$avgAttendance = $conn->query("SELECT ROUND(AVG(daily),1) AS avg FROM (SELECT ATTENDANCE_DATE, SUM(MARK='P') AS daily FROM ATTENDANCE GROUP BY ATTENDANCE_DATE) x")->fetch_assoc()['avg'];
$topTrainer    = $conn->query("SELECT T.NAME, COUNT(M.MID) AS cnt FROM TRAINER T LEFT JOIN MEMBERS M ON T.TID=M.TID GROUP BY T.TID, T.NAME ORDER BY cnt DESC LIMIT 1")->fetch_assoc();

include 'includes/header.php';
?>

<div class="page-header">
  <h1>📊 Reports & Analytics</h1>
  <p>Business insights and performance metrics</p>
</div>

<!-- Summary cards -->
<div class="stats-grid" style="margin-bottom:28px">
  <div class="stat-card">
    <span class="stat-icon">💰</span>
    <div class="stat-value">₹<?= number_format($totalRevenue) ?></div>
    <div class="stat-label">All-time Revenue</div>
  </div>
  <div class="stat-card green">
    <span class="stat-icon">📅</span>
    <div class="stat-value">₹<?= number_format($thisMonth) ?></div>
    <div class="stat-label">This Month</div>
  </div>
  <div class="stat-card blue">
    <span class="stat-icon">📈</span>
    <div class="stat-value"><?= $avgAttendance ?? 0 ?></div>
    <div class="stat-label">Avg Daily Check-ins</div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">🏅</span>
    <div class="stat-value" style="font-size:20px"><?= $topTrainer ? htmlspecialchars($topTrainer['NAME']) : '—' ?></div>
    <div class="stat-label">Top Trainer (by members)</div>
  </div>
</div>

<!-- Charts row 1 -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px">

  <!-- Revenue Chart -->
  <div class="card">
    <div class="card-header"><h2>💰 Monthly Revenue</h2></div>
    <div class="card-body">
      <canvas id="revenueChart" height="120"></canvas>
    </div>
  </div>

  <!-- Plan Distribution -->
  <div class="card">
    <div class="card-header"><h2>📦 Plan Distribution</h2></div>
    <div class="card-body" style="display:flex;align-items:center;justify-content:center">
      <canvas id="planChart" height="180"></canvas>
    </div>
  </div>

</div>

<!-- Charts row 2 -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">

  <!-- Attendance Trend -->
  <div class="card">
    <div class="card-header"><h2>📋 Attendance (Last 14 Days)</h2></div>
    <div class="card-body">
      <canvas id="attChart" height="120"></canvas>
    </div>
  </div>

  <!-- Gender Split -->
  <div class="card">
    <div class="card-header"><h2>⚧ Gender Split</h2></div>
    <div class="card-body" style="display:flex;align-items:center;justify-content:center">
      <canvas id="genderChart" height="180"></canvas>
    </div>
  </div>

</div>

<!-- Load Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Shared defaults
Chart.defaults.color = '#8a8fa8';
Chart.defaults.font.family = "'Barlow', sans-serif";
Chart.defaults.borderColor = '#252836';

var amber  = '#f5a623';
var green  = '#27c96e';
var red    = '#e8453c';
var blue   = '#3b82f6';
var purple = '#a855f7';
var bg     = 'rgba(245,166,35,0.12)';

// ---- Revenue Bar Chart ----
new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($revLabels) ?>,
    datasets: [{
      label: 'Revenue (₹)',
      data: <?= json_encode($revValues) ?>,
      backgroundColor: amber,
      borderRadius: 5,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { display: false } },
      y: {
        beginAtZero: true,
        ticks: { callback: v => '₹' + v.toLocaleString('en-IN') }
      }
    }
  }
});

// ---- Plan Doughnut ----
new Chart(document.getElementById('planChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($planLabels) ?>,
    datasets: [{
      data: <?= json_encode($planCounts) ?>,
      backgroundColor: [amber, green, blue, purple, red],
      borderColor: '#1a1d27',
      borderWidth: 3,
    }]
  },
  options: {
    responsive: true,
    cutout: '65%',
    plugins: {
      legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12 } }
    }
  }
});

// ---- Attendance Line Chart ----
new Chart(document.getElementById('attChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($attDates) ?>,
    datasets: [
      {
        label: 'Present',
        data: <?= json_encode($attPresent) ?>,
        borderColor: green,
        backgroundColor: 'rgba(39,201,110,0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: green,
      },
      {
        label: 'Absent',
        data: <?= json_encode($attAbsent) ?>,
        borderColor: red,
        backgroundColor: 'rgba(232,69,60,0.07)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: red,
      }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'top' } },
    scales: {
      x: { grid: { display: false } },
      y: { beginAtZero: true, ticks: { stepSize: 1 } }
    }
  }
});

// ---- Gender Doughnut ----
new Chart(document.getElementById('genderChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($gLabels) ?>,
    datasets: [{
      data: <?= json_encode($gCounts) ?>,
      backgroundColor: [blue, amber, purple],
      borderColor: '#1a1d27',
      borderWidth: 3,
    }]
  },
  options: {
    responsive: true,
    cutout: '60%',
    plugins: {
      legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12 } }
    }
  }
});
</script>

<?php include 'includes/footer.php'; ?>
