<?php
/**
 * attendance_log.php — Full attendance log with date range filter
 */
session_start();
require 'db.php';

$pageTitle = 'Attendance Log';
$activeNav = 'attendance';

$dateFrom = sanitize($_GET['from'] ?? date('Y-m-01'));
$dateTo   = sanitize($_GET['to']   ?? date('Y-m-d'));
$search   = sanitize($_GET['search'] ?? '');
$markFilter = sanitize($_GET['mark'] ?? '');

$where = "WHERE A.ATTENDANCE_DATE BETWEEN '$dateFrom' AND '$dateTo'";
if ($search !== '') $where .= " AND M.NAME LIKE '%$search%'";
if (in_array($markFilter, ['P','A'])) $where .= " AND A.MARK='$markFilter'";

$records = $conn->query("
    SELECT A.AID, A.MID, A.ATTENDANCE_DATE, A.MARK, M.NAME
    FROM ATTENDANCE A
    JOIN MEMBERS M ON A.MID = M.MID
    $where
    ORDER BY A.ATTENDANCE_DATE DESC, A.AID DESC
");

// Summary for date range
$summary = $conn->query("
    SELECT SUM(MARK='P') AS present, SUM(MARK='A') AS absent, COUNT(*) AS total
    FROM ATTENDANCE A
    JOIN MEMBERS M ON A.MID = M.MID
    $where
")->fetch_assoc();

include 'includes/header.php';
?>

<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px">
  <div>
    <h1>📋 Attendance Log</h1>
    <p>Full attendance history across all members</p>
  </div>
  <a href="attendance.php" class="btn btn-primary">➕ Mark Attendance</a>
</div>

<?php show_flash(); ?>

<!-- Summary -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px">
  <div class="stat-card blue">
    <span class="stat-icon">📊</span>
    <div class="stat-value"><?= $summary['total'] ?></div>
    <div class="stat-label">Total Records</div>
  </div>
  <div class="stat-card green">
    <span class="stat-icon">✅</span>
    <div class="stat-value"><?= $summary['present'] ?></div>
    <div class="stat-label">Present</div>
  </div>
  <div class="stat-card red">
    <span class="stat-icon">❌</span>
    <div class="stat-value"><?= $summary['absent'] ?></div>
    <div class="stat-label">Absent</div>
  </div>
</div>

<!-- Filter -->
<form method="GET" style="margin-bottom:20px">
  <div class="filter-bar" style="flex-wrap:wrap">
    <input type="text" name="search" class="search-input"
           placeholder="Search by member name..."
           value="<?= htmlspecialchars($search) ?>">

    <div style="display:flex;align-items:center;gap:8px">
      <label style="font-size:12px;color:var(--text-muted);white-space:nowrap">From</label>
      <input type="date" name="from" class="form-control" style="width:auto"
             value="<?= htmlspecialchars($dateFrom) ?>">
    </div>

    <div style="display:flex;align-items:center;gap:8px">
      <label style="font-size:12px;color:var(--text-muted);white-space:nowrap">To</label>
      <input type="date" name="to" class="form-control" style="width:auto"
             value="<?= htmlspecialchars($dateTo) ?>">
    </div>

    <select name="mark" class="form-control" style="width:auto">
      <option value="">All</option>
      <option value="P" <?= $markFilter==='P'?'selected':'' ?>>✅ Present</option>
      <option value="A" <?= $markFilter==='A'?'selected':'' ?>>❌ Absent</option>
    </select>

    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="attendance_log.php" class="btn btn-outline">↺ Reset</a>
  </div>
</form>

<!-- Table -->
<div class="card">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Member</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($records->num_rows > 0): ?>
          <?php while ($row = $records->fetch_assoc()): ?>
            <tr>
              <td class="td-muted"><?= $row['AID'] ?></td>
              <td class="td-muted"><?= date('D, d M Y', strtotime($row['ATTENDANCE_DATE'])) ?></td>
              <td>
                <div class="member-name-cell">
                  <div class="avatar"><?= strtoupper(substr($row['NAME'],0,1)) ?></div>
                  <div>
                    <div><?= htmlspecialchars($row['NAME']) ?></div>
                    <div class="td-muted" style="font-size:11px">ID #<?= $row['MID'] ?></div>
                  </div>
                </div>
              </td>
              <td>
                <?php if ($row['MARK'] === 'P'): ?>
                  <span class="badge badge-green">✅ Present</span>
                <?php else: ?>
                  <span class="badge badge-red">❌ Absent</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">
            <div class="empty-state">
              <span class="empty-icon">📭</span>
              <p>No attendance records found for this date range.</p>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
