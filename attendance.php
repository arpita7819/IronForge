<?php
/**
 * attendance.php — Mark and view member attendance
 */
session_start();
require 'db.php';

$pageTitle = 'Attendance';
$activeNav = 'attendance';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid  = (int)($_POST['mid'] ?? 0);
    $mark = trim($_POST['mark'] ?? '');

    if ($mid < 1) $errors[] = 'Please enter a valid Member ID.';
    if (!in_array($mark, ['P','A'])) $errors[] = 'Invalid attendance status.';

    if (empty($errors)) {
        // Check member exists
        $mStmt = $conn->prepare("SELECT NAME FROM MEMBERS WHERE MID=?");
        $mStmt->bind_param("i", $mid);
        $mStmt->execute();
        $mRow = $mStmt->get_result()->fetch_assoc();
        $mStmt->close();

        if (!$mRow) {
            $errors[] = "Member ID #$mid not found.";
        } else {
            // Check duplicate for today
            $dupStmt = $conn->prepare("SELECT AID FROM ATTENDANCE WHERE MID=? AND ATTENDANCE_DATE=CURDATE()");
            $dupStmt->bind_param("i", $mid);
            $dupStmt->execute();
            $dup = $dupStmt->get_result()->num_rows;
            $dupStmt->close();

            if ($dup > 0) {
                // Update instead of duplicate
                $upd = $conn->prepare("UPDATE ATTENDANCE SET MARK=?, CHECKIN_TIME=IF(?='P', COALESCE(CHECKIN_TIME, CURTIME()), NULL) WHERE MID=? AND ATTENDANCE_DATE=CURDATE()");
                $upd->bind_param("ssi", $mark, $mark, $mid);
                $upd->execute();
                $upd->close();
                $statusWord = $mark === 'P' ? 'Present' : 'Absent';
                set_flash('info', "Attendance for {$mRow['NAME']} updated to $statusWord for today.");
            } else {
                $ins = $conn->prepare("INSERT INTO ATTENDANCE (MID, ATTENDANCE_DATE, MARK, CHECKIN_TIME) VALUES (?, CURDATE(), ?, IF(?='P', CURTIME(), NULL))");
                $ins->bind_param("iss", $mid, $mark, $mark);
                $ins->execute();
                $ins->close();
                $statusWord = $mark === 'P' ? 'Present' : 'Absent';
                set_flash('success', "{$mRow['NAME']} marked as $statusWord.");
            }
            redirect('attendance.php');
        }
    }
}

// Today's full attendance list
$today = $conn->query("
    SELECT A.AID, A.MID, M.NAME, A.MARK, A.ATTENDANCE_DATE
    FROM ATTENDANCE A
    JOIN MEMBERS M ON A.MID = M.MID
    WHERE A.ATTENDANCE_DATE = CURDATE()
    ORDER BY A.AID DESC
");

// All members for quick-select
$allMembers = $conn->query("SELECT MID, NAME FROM MEMBERS WHERE END_DATE >= CURDATE() ORDER BY NAME");

$presentCount = 0; $absentCount = 0;
$todayRows = [];
while ($r = $today->fetch_assoc()) {
    $todayRows[] = $r;
    if ($r['MARK'] === 'P') $presentCount++; else $absentCount++;
}

include 'includes/header.php';
?>

<div class="page-header">
  <h1>📋 Attendance</h1>
  <p>Mark and track daily gym attendance &mdash; <?= date('l, d M Y') ?></p>
</div>

<?php show_flash(); ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-error">❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

  <!-- Mark Form -->
  <div class="card">
    <div class="card-header"><h2>Mark Attendance</h2></div>
    <div class="card-body">
      <form method="POST" novalidate>

        <div class="form-group" style="margin-bottom:16px">
          <label for="mid">Member</label>
          <select id="mid" name="mid" class="form-control">
            <option value="">-- Select Member --</option>
            <?php $allMembers->data_seek(0); while ($am = $allMembers->fetch_assoc()): ?>
              <option value="<?= $am['MID'] ?>"
                <?= (($_POST['mid'] ?? '') == $am['MID']) ? 'selected' : '' ?>>
                #<?= $am['MID'] ?> — <?= htmlspecialchars($am['NAME']) ?>
              </option>
            <?php endwhile; ?>
          </select>
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
            Showing only active members
          </div>
        </div>

        <div class="form-group" style="margin-bottom:20px">
          <label>Status</label>
          <div style="display:flex;gap:10px;margin-top:4px">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 18px;
                          border:1px solid var(--border);border-radius:var(--radius);flex:1;
                          transition:all 0.2s" id="lblP">
              <input type="radio" name="mark" value="P"
                     <?= (($_POST['mark'] ?? 'P') === 'P') ? 'checked' : '' ?>
                     onchange="highlightRadio()">
              <span>✅ Present</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 18px;
                          border:1px solid var(--border);border-radius:var(--radius);flex:1;
                          transition:all 0.2s" id="lblA">
              <input type="radio" name="mark" value="A"
                     <?= (($_POST['mark'] ?? '') === 'A') ? 'checked' : '' ?>
                     onchange="highlightRadio()">
              <span>❌ Absent</span>
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-full">✔ Submit Attendance</button>
      </form>
    </div>
  </div>

  <!-- Today's Summary -->
  <div class="card">
    <div class="card-header">
      <h2>📅 Today's Summary</h2>
      <div style="display:flex;gap:8px">
        <span class="badge badge-green"><?= $presentCount ?> Present</span>
        <span class="badge badge-red"><?= $absentCount ?> Absent</span>
      </div>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>#</th><th>Member</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if (!empty($todayRows)): ?>
            <?php foreach ($todayRows as $r): ?>
              <tr>
                <td class="td-muted"><?= $r['MID'] ?></td>
                <td>
                  <div class="member-name-cell">
                    <div class="avatar"><?= strtoupper(substr($r['NAME'],0,1)) ?></div>
                    <?= htmlspecialchars($r['NAME']) ?>
                  </div>
                </td>
                <td>
                  <?php if ($r['MARK'] === 'P'): ?>
                    <span class="badge badge-green">Present</span>
                  <?php else: ?>
                    <span class="badge badge-red">Absent</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3">
              <div class="empty-state" style="padding:30px">
                <span class="empty-icon" style="font-size:32px">📭</span>
                <p>No attendance marked yet today.</p>
              </div>
            </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function highlightRadio() {
    var p = document.querySelector('input[value="P"]').checked;
    document.getElementById('lblP').style.borderColor = p ? 'var(--green)' : 'var(--border)';
    document.getElementById('lblP').style.background  = p ? 'rgba(39,201,110,0.08)' : '';
    document.getElementById('lblA').style.borderColor = !p ? 'var(--red)' : 'var(--border)';
    document.getElementById('lblA').style.background  = !p ? 'rgba(232,69,60,0.08)' : '';
}
// Init on page load
highlightRadio();
</script>

<?php include 'includes/footer.php'; ?>
