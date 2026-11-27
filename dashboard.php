<?php
/**
 * dashboard.php — Admin Dashboard with live statistics
 */
session_start();
require 'db.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

// ---- Fetch Stats ----
$totalMembers   = $conn->query("SELECT COUNT(*) AS c FROM MEMBERS")->fetch_assoc()['c'];
$activeMembers  = $conn->query("SELECT COUNT(*) AS c FROM MEMBERS WHERE END_DATE >= CURDATE()")->fetch_assoc()['c'];
$expiredMembers = $totalMembers - $activeMembers;
$todayAttendance= $conn->query("SELECT COUNT(*) AS c FROM ATTENDANCE WHERE ATTENDANCE_DATE = CURDATE() AND MARK='P'")->fetch_assoc()['c'];
$monthRevenue   = $conn->query("SELECT COALESCE(SUM(GYM_PAYMENT + IFNULL(TRAINER_PAYMENT,0)),0) AS total FROM PAYMENT WHERE MONTH(PAYMENT_DATE)=MONTH(CURDATE()) AND YEAR(PAYMENT_DATE)=YEAR(CURDATE())")->fetch_assoc()['total'];
$totalTrainers  = $conn->query("SELECT COUNT(*) AS c FROM TRAINER")->fetch_assoc()['c'];

// Expiring soon (within 7 days)
$expiringSoon = $conn->query("SELECT COUNT(*) AS c FROM MEMBERS WHERE END_DATE >= CURDATE() AND END_DATE <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['c'];

// Recent members
$recentMembers = $conn->query("
    SELECT M.MID, M.NAME, M.GENDER, M.START_DATE, M.END_DATE,
           P.PLAN_NAME, T.NAME AS TNAME
    FROM MEMBERS M
    LEFT JOIN PLANS P ON M.PLID = P.PLID
    LEFT JOIN TRAINER T ON M.TID = T.TID
    ORDER BY M.MID DESC
    LIMIT 5
");

// Today's attendance summary
$attendanceSummary = $conn->query("
    SELECT A.MID, M.NAME, A.MARK
    FROM ATTENDANCE A
    JOIN MEMBERS M ON A.MID = M.MID
    WHERE A.ATTENDANCE_DATE = CURDATE()
    ORDER BY A.AID DESC
    LIMIT 5
");

include 'includes/header.php';
?>

<!-- Flash messages -->
<?php show_flash(); ?>

<!-- Expiring soon alert -->
<?php include 'includes/expiring_alert.php'; ?>

<!-- ===== STAT CARDS ===== -->
<div class="stats-grid">
  <div class="stat-card">
    <span class="stat-icon">👥</span>
    <div class="stat-value"><?= $totalMembers ?></div>
    <div class="stat-label">Total Members</div>
  </div>
  <div class="stat-card green">
    <span class="stat-icon">✅</span>
    <div class="stat-value"><?= $activeMembers ?></div>
    <div class="stat-label">Active Members</div>
  </div>
  <div class="stat-card blue">
    <span class="stat-icon">📋</span>
    <div class="stat-value"><?= $todayAttendance ?></div>
    <div class="stat-label">Present Today</div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">💰</span>
    <div class="stat-value">₹<?= number_format($monthRevenue) ?></div>
    <div class="stat-label">Revenue This Month</div>
  </div>
  <div class="stat-card red">
    <span class="stat-icon">⚠️</span>
    <div class="stat-value"><?= $expiringSoon ?></div>
    <div class="stat-label">Expiring Soon</div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">🏅</span>
    <div class="stat-value"><?= $totalTrainers ?></div>
    <div class="stat-label">Trainers</div>
  </div>
</div>

<!-- ===== QUICK ACTIONS ===== -->
<div class="card mb-4" style="margin-bottom:24px">
  <div class="card-header">
    <h2>⚡ Quick Actions</h2>
  </div>
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
    <a href="add_member.php"   class="btn btn-primary">➕ Add Member</a>
    <a href="attendance.php"   class="btn btn-outline">📋 Mark Attendance</a>
    <a href="add_payment.php"  class="btn btn-outline">💳 Record Payment</a>
    <a href="view_members.php" class="btn btn-outline">👥 View All Members</a>
    <a href="checkin.php"      class="btn btn-outline">📷 QR Kiosk</a>
    <a href="churn.php"        class="btn btn-outline">📉 At-Risk Members</a>
    <a href="leaderboard.php"  class="btn btn-outline">🏆 Leaderboard</a>
    <a href="heatmap.php"      class="btn btn-outline">🔥 Peak Hours</a>
    <?php if (current_role() === 'admin'): ?><a href="reports.php" class="btn btn-outline">📊 Reports</a><a href="finance.php" class="btn btn-outline">🏦 Finance</a><?php endif; ?>
  </div>
</div>

<!-- ===== TWO COLUMN: Recent Members + Today's Attendance ===== -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

  <!-- Recent Members -->
  <div class="card">
    <div class="card-header">
      <h2>🆕 Recent Members</h2>
      <a href="view_members.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>Member</th><th>Plan</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if ($recentMembers->num_rows > 0): ?>
          <?php while ($row = $recentMembers->fetch_assoc()): ?>
            <tr>
              <td>
                <div class="member-name-cell">
                  <div class="avatar"><?= strtoupper(substr($row['NAME'],0,1)) ?></div>
                  <div>
                    <div><?= htmlspecialchars($row['NAME']) ?></div>
                    <div class="td-muted"><?= htmlspecialchars($row['TNAME'] ?? 'No trainer') ?></div>
                  </div>
                </div>
              </td>
              <td class="td-muted"><?= htmlspecialchars($row['PLAN_NAME']) ?></td>
              <td><?= expiry_badge($row['END_DATE']) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:30px">No members yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Today's Attendance -->
  <div class="card">
    <div class="card-header">
      <h2>📅 Today's Attendance</h2>
      <a href="attendance.php" class="btn btn-outline btn-sm">Mark</a>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>Member</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if ($attendanceSummary->num_rows > 0): ?>
          <?php while ($row = $attendanceSummary->fetch_assoc()): ?>
            <tr>
              <td>
                <div class="member-name-cell">
                  <div class="avatar"><?= strtoupper(substr($row['NAME'],0,1)) ?></div>
                  <?= htmlspecialchars($row['NAME']) ?>
                </div>
              </td>
              <td>
                <?php if ($row['MARK'] === 'P'): ?>
                  <span class="badge badge-green">Present</span>
                <?php else: ?>
                  <span class="badge badge-red">Absent</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:30px">No attendance marked today</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
