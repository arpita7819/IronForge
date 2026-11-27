<?php
/**
 * member_detail.php — View full profile of a single member
 */
session_start();
require 'db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) { set_flash('error','Invalid member ID.'); redirect('view_members.php'); }

$stmt = $conn->prepare("
    SELECT M.*, P.PLAN_NAME, P.FEES_INR_MONTH, P.DURATION_MONTH,
           T.NAME AS TNAME, T.SPECIALIZATION AS TSPEC, T.TPHONE
    FROM MEMBERS M
    LEFT JOIN PLANS   P ON M.PLID = P.PLID
    LEFT JOIN TRAINER T ON M.TID  = T.TID
    WHERE M.MID = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$m) { set_flash('error','Member not found.'); redirect('view_members.php'); }

// Attendance history (last 30 records)
$attend = $conn->prepare("SELECT ATTENDANCE_DATE, MARK FROM ATTENDANCE WHERE MID=? ORDER BY ATTENDANCE_DATE DESC LIMIT 30");
$attend->bind_param("i", $id);
$attend->execute();
$attendRows = $attend->get_result();
$attend->close();

// Payment history
$pays = $conn->prepare("SELECT PAYMENT_DATE, GYM_PAYMENT, TRAINER_PAYMENT FROM PAYMENT WHERE MID=? ORDER BY PAYMENT_DATE DESC LIMIT 10");
$pays->bind_param("i", $id);
$pays->execute();
$payRows = $pays->get_result();
$pays->close();

// Attendance stats
$astats = $conn->prepare("SELECT
    SUM(MARK='P') AS present,
    SUM(MARK='A') AS absent,
    COUNT(*) AS total
    FROM ATTENDANCE WHERE MID=?");
$astats->bind_param("i", $id);
$astats->execute();
$as = $astats->get_result()->fetch_assoc();
$astats->close();

$pageTitle = htmlspecialchars($m['NAME']);
$activeNav = 'members';

$g = gamify(present_dates($id));
include 'includes/header.php';

$days = days_until($m['END_DATE']);
?>

<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px">
  <div>
    <h1>👤 <?= htmlspecialchars($m['NAME']) ?></h1>
    <p>Member ID #<?= $m['MID'] ?></p>
  </div>
  <div style="display:flex;gap:10px">
    <a href="progress.php?mid=<?= $id ?>" class="btn btn-outline">⚖️ Progress</a>
    <a href="workouts.php?mid=<?= $id ?>" class="btn btn-outline">📝 Plan</a>
    <a target="_blank" rel="noopener" href="<?= htmlspecialchars(wa_link($m['MPHONE'], "Hi {$m['NAME']}, your IronForge membership expires on " . date('d M Y', strtotime($m['END_DATE'])) . ". Renew soon to keep your streak going! 💪")) ?>" class="btn btn-green">💬 WhatsApp</a>
    <?php if (in_array(current_role(), ['admin','receptionist'])): ?>
    <a href="renew.php?mid=<?= $id ?>" class="btn btn-outline">🔄 Renew/Freeze</a>
    <a href="edit_member.php?id=<?= $id ?>" class="btn btn-outline">✏️ Edit</a><?php endif; ?>
    <a href="view_members.php" class="btn btn-outline">⬅ Back</a>
  </div>
</div>

<?php show_flash(); ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

  <!-- Personal Info -->
  <div class="card">
    <div class="card-header"><h2>Personal Info</h2></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:14px">

      <div style="display:flex;align-items:center;gap:16px;margin-bottom:6px">
        <div class="avatar" style="width:56px;height:56px;font-size:22px"><?= strtoupper(substr($m['NAME'],0,1)) ?></div>
        <div>
          <div style="font-size:18px;font-weight:600"><?= htmlspecialchars($m['NAME']) ?></div>
          <div class="td-muted">Member since <?= date('d M Y', strtotime($m['START_DATE'])) ?></div>
        </div>
      </div>

      <?php
      $infoRows = [
        ['📱 Phone',   $m['MPHONE']],
        ['🎂 Age',     $m['AGE'] . ' years'],
        ['⚧ Gender',  $m['GENDER'] === 'M' ? 'Male' : ($m['GENDER'] === 'F' ? 'Female' : 'Other')],
      ];
      foreach ($infoRows as [$label, $val]): ?>
        <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
          <span style="color:var(--text-muted);font-size:13px"><?= $label ?></span>
          <span style="font-size:14px"><?= htmlspecialchars($val) ?></span>
        </div>
      <?php endforeach; ?>

    </div>
  </div>

  <!-- Membership Info -->
  <div class="card">
    <div class="card-header"><h2>Membership</h2></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:14px">

      <?php
      $memRows = [
        ['📦 Plan',       $m['PLAN_NAME']],
        ['💰 Fees',       '₹' . number_format($m['FEES_INR_MONTH']) . '/month'],
        ['📅 Start',      date('d M Y', strtotime($m['START_DATE']))],
        ['🏁 Expires',    date('d M Y', strtotime($m['END_DATE']))],
        ['🏅 Trainer',    $m['TNAME'] ?? 'Not assigned'],
      ];
      foreach ($memRows as [$label, $val]): ?>
        <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
          <span style="color:var(--text-muted);font-size:13px"><?= $label ?></span>
          <span style="font-size:14px"><?= htmlspecialchars($val) ?></span>
        </div>
      <?php endforeach; ?>

      <div style="margin-top:4px">
        <?= expiry_badge($m['END_DATE']) ?>
        <?php if ($days >= 0): ?>
          <span class="td-muted" style="margin-left:8px;font-size:13px"><?= $days ?> day<?= $days !== 1 ? 's' : '' ?> remaining</span>
        <?php else: ?>
          <span class="text-red" style="margin-left:8px;font-size:13px">Expired <?= abs($days) ?> day<?= abs($days) !== 1 ? 's' : '' ?> ago</span>
        <?php endif; ?>
      </div>

    </div>
  </div>

</div>

<!-- Gamification + QR pass -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card"><div class="card-header"><h2>🏆 Level &amp; Badges</h2><span class="badge badge-purple"><?= $g['level'][1] . ' ' . $g['level'][0] ?> · <?= $g['pts'] ?> pts</span></div>
    <div class="card-body">
      <p>🔥 Current streak <strong><?= $g['current'] ?></strong> day(s) · Best <strong><?= $g['best'] ?></strong> · Total visits <strong><?= $g['count'] ?></strong></p>
      <?php if ($g['level'][2]): ?><div class="bar" style="margin:10px 0"><i style="width:<?= min(100, round($g['pts'] / $g['level'][2] * 100)) ?>%"></i></div>
        <div class="td-muted" style="font-size:12px"><?= $g['level'][2] - $g['pts'] ?> pts to next level</div><?php endif; ?>
      <div style="margin-top:12px"><?php foreach ($g['badges'] as [$e, $n]): ?><span class="pill"><?= $e ?> <?= $n ?></span><?php endforeach; if (!$g['badges']) echo '<span class="td-muted">No badges yet</span>'; ?></div>
    </div></div>
  <div class="card"><div class="card-header"><h2>📷 QR Pass</h2></div><div class="card-body" style="text-align:center">
    <div id="qr" style="display:inline-block;background:#fff;padding:8px;border-radius:8px"></div>
    <p class="td-muted" style="margin-top:8px;font-size:12px">Scan at the kiosk to check in/out</p>
    <button class="btn btn-outline btn-sm no-print" onclick="window.print()">🖨 Print pass</button></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'),{text:<?= json_encode(qr_payload($id)) ?>,width:140,height:140});</script>

<!-- Attendance & Payment -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

  <!-- Attendance -->
  <div class="card">
    <div class="card-header">
      <h2>📋 Attendance</h2>
      <div style="display:flex;gap:10px;font-size:13px">
        <span class="badge badge-green"><?= $as['present'] ?> Present</span>
        <span class="badge badge-red"><?= $as['absent'] ?> Absent</span>
      </div>
    </div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Date</th><th>Status</th></tr></thead>
        <tbody>
          <?php if ($attendRows->num_rows > 0): ?>
            <?php while ($ar = $attendRows->fetch_assoc()): ?>
              <tr>
                <td class="td-muted"><?= date('d M Y', strtotime($ar['ATTENDANCE_DATE'])) ?></td>
                <td>
                  <?php if ($ar['MARK'] === 'P'): ?>
                    <span class="badge badge-green">Present</span>
                  <?php else: ?>
                    <span class="badge badge-red">Absent</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:20px">No attendance records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Payments -->
  <div class="card">
    <div class="card-header">
      <h2>💳 Payments</h2>
      <?php if (in_array(current_role(), ['admin','receptionist'])): ?><a href="add_payment.php?mid=<?= $id ?>" class="btn btn-outline btn-sm">+ Add</a><?php endif; ?>
    </div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Date</th><th>Gym</th><th>Trainer</th></tr></thead>
        <tbody>
          <?php if ($payRows->num_rows > 0): ?>
            <?php while ($pr = $payRows->fetch_assoc()): ?>
              <tr>
                <td class="td-muted"><?= date('d M Y', strtotime($pr['PAYMENT_DATE'])) ?></td>
                <td class="text-green">₹<?= number_format($pr['GYM_PAYMENT']) ?></td>
                <td class="td-muted">
                  <?= $pr['TRAINER_PAYMENT'] ? '₹' . number_format($pr['TRAINER_PAYMENT']) : '—' ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:20px">No payment records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
