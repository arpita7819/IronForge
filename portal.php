<?php
/** portal.php — Member self-service portal */
session_start(); require 'db.php'; require 'includes/progress_widget.php';
if (isset($_GET['logout'])) { unset($_SESSION['member_id'], $_SESSION['member_name']); redirect('member_login.php'); }
if (empty($_SESSION['member_id'])) redirect('member_login.php');
$mid = (int)$_SESSION['member_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'pw') {
    if (!csrf_ok()) { set_flash('error', 'Security token expired.'); redirect('portal.php'); }
    $new = $_POST['new'] ?? '';
    if (strlen($new) < 6) set_flash('error', 'Password must be at least 6 characters.');
    else { $h = password_hash($new, PASSWORD_DEFAULT); $u = $conn->prepare("UPDATE MEMBERS SET PASSWORD=? WHERE MID=?");
           $u->bind_param("si", $h, $mid); $u->execute(); $u->close(); set_flash('success', 'Password updated.'); }
    redirect('portal.php');
}
progress_handle($mid, 'portal.php');

$s = $conn->prepare("SELECT M.*, P.PLAN_NAME, T.NAME AS TNAME FROM MEMBERS M LEFT JOIN PLANS P ON M.PLID=P.PLID LEFT JOIN TRAINER T ON M.TID=T.TID WHERE M.MID=?");
$s->bind_param("i", $mid); $s->execute(); $m = $s->get_result()->fetch_assoc(); $s->close();
$g = gamify(present_dates($mid)); $days = days_until($m['END_DATE']);
$att = $conn->query("SELECT ATTENDANCE_DATE, MARK FROM ATTENDANCE WHERE MID=$mid AND ATTENDANCE_DATE>=DATE_SUB(CURDATE(),INTERVAL 29 DAY)");
$cal = []; while ($a = $att->fetch_assoc()) $cal[$a['ATTENDANCE_DATE']] = $a['MARK'];
$pays = $conn->query("SELECT PAYMENT_DATE, GYM_PAYMENT, TRAINER_PAYMENT FROM PAYMENT WHERE MID=$mid ORDER BY PAYMENT_DATE DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$tpl = null;
if ($m['GOAL']) { $t = $conn->prepare("SELECT * FROM WORKOUT_TEMPLATES WHERE GOAL=? AND LEVEL=?"); $t->bind_param("ss", $m['GOAL'], $m['LEVEL']); $t->execute(); $tpl = $t->get_result()->fetch_assoc(); $t->close(); }
$next = $g['level'][2];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My IronForge</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:wght@600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css"></head><body>
<div class="topbar"><h2>🏋️ IronForge · My Portal</h2><div class="top-right"><span>Hi, <?= htmlspecialchars($m['NAME']) ?></span><a class="btn btn-outline btn-sm" href="portal.php?logout=1">Logout</a></div></div>
<div class="content" style="max-width:1100px;margin:auto">
<?php show_flash(); ?>
<div class="stats-grid">
  <div class="stat-card <?= $days < 0 ? 'red' : ($days <= 7 ? '' : 'green') ?>"><div class="stat-label">Membership</div><div class="stat-value"><?= $days >= 0 ? $days . ' days' : 'Expired' ?></div><span class="td-muted"><?= htmlspecialchars($m['PLAN_NAME']) ?> · till <?= date('d M Y', strtotime($m['END_DATE'])) ?></span></div>
  <div class="stat-card purple"><div class="stat-label">Level</div><div class="stat-value"><?= $g['level'][1] . ' ' . $g['level'][0] ?></div><span class="td-muted"><?= $g['pts'] ?> pts<?= $next ? " · " . ($next - $g['pts']) . " to next" : ' · max level!' ?></span></div>
  <div class="stat-card"><div class="stat-label">Streak</div><div class="stat-value">🔥 <?= $g['current'] ?></div><span class="td-muted">Best <?= $g['best'] ?> days · <?= $g['count'] ?> visits</span></div>
</div>
<div class="grid-2">
  <div class="card"><div class="card-header"><h2>📷 My QR pass</h2></div><div class="card-body" style="text-align:center">
    <div id="qr" style="display:inline-block;background:#fff;padding:10px;border-radius:8px"></div>
    <p class="td-muted" style="margin-top:10px">Show this at the kiosk to check in / out.</p></div></div>
  <div class="card"><div class="card-header"><h2>🏅 Badges</h2></div><div class="card-body">
    <?php foreach ($g['badges'] as [$e, $n]): ?><span class="pill"><?= $e ?> <?= $n ?></span><?php endforeach; if (!$g['badges']) echo '<p class="td-muted">Attend to earn badges!</p>'; ?>
    <hr class="divider"><h3 style="font-size:15px">Last 30 days</h3><div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:10px">
    <?php for ($i = 29; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i day")); $mk = $cal[$d] ?? '';
      $col = $mk === 'P' ? 'var(--green)' : ($mk === 'A' ? 'var(--red)' : 'var(--border)'); ?><span title="<?= date('d M', strtotime($d)) ?>" style="width:22px;height:22px;border-radius:4px;background:<?= $col ?>"></span><?php endfor; ?></div></div></div>
</div>
<?php if ($tpl): ?><div class="card"><div class="card-header"><h2>📝 My plan — <?= htmlspecialchars($tpl['TITLE']) ?></h2></div><div class="card-body">
  <p style="white-space:pre-line"><?= htmlspecialchars($tpl['PLAN_TEXT']) ?></p><hr class="divider"><p>🥗 <?= htmlspecialchars($tpl['DIET_TEXT']) ?></p>
  <?php if ($m['TRAINER_NOTES']): ?><hr class="divider"><p>🗒 <strong>Trainer<?= $m['TNAME'] ? ' ' . htmlspecialchars($m['TNAME']) : '' ?>:</strong> <?= nl2br(htmlspecialchars($m['TRAINER_NOTES'])) ?></p><?php endif; ?></div></div><?php endif; ?>
<h2 style="font-family:var(--font-display);margin:10px 0 14px">⚖️ My Progress</h2>
<?php progress_render($mid); ?>
<div class="grid-2">
  <div class="card"><div class="card-header"><h2>💳 Payments</h2></div><div class="table-wrapper"><table><tbody>
    <?php foreach ($pays as $p): ?><tr><td class="td-muted"><?= date('d M Y', strtotime($p['PAYMENT_DATE'])) ?></td><td>₹<?= number_format($p['GYM_PAYMENT'] + $p['TRAINER_PAYMENT']) ?></td></tr>
    <?php endforeach; if (!$pays) echo '<tr><td class="td-muted">No payments yet</td></tr>'; ?></tbody></table></div></div>
  <div class="card"><div class="card-header"><h2>🔑 Change password</h2></div><div class="card-body"><form method="POST"><?= csrf_field() ?><input type="hidden" name="form" value="pw">
    <div class="form-group"><label>New password (min 6)</label><input class="form-control" type="password" name="new" minlength="6" required></div><br><button class="btn btn-outline">Update</button></form></div></div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'),{text:<?= json_encode(qr_payload($mid)) ?>,width:170,height:170});</script>
</body></html>
