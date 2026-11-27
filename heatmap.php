<?php
/** heatmap.php — Peak-hour heatmap (day x hour) + live crowd meter */
session_start(); require 'db.php';
$pageTitle = 'Peak Hours & Crowd'; $activeNav = 'heatmap';

$grid = []; $max = 0;
$r = $conn->query("SELECT DAYOFWEEK(ATTENDANCE_DATE) d, HOUR(CHECKIN_TIME) h, COUNT(*) c FROM ATTENDANCE
  WHERE MARK='P' AND CHECKIN_TIME IS NOT NULL AND ATTENDANCE_DATE >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) GROUP BY d, h");
while ($x = $r->fetch_assoc()) { $grid[$x['d']][$x['h']] = (int)$x['c']; $max = max($max, (int)$x['c']); }
$live = (int)$conn->query("SELECT COUNT(*) c FROM ATTENDANCE WHERE ATTENDANCE_DATE=CURDATE() AND MARK='P' AND CHECKIN_TIME IS NOT NULL AND CHECKOUT_TIME IS NULL")->fetch_assoc()['c'];
$today = (int)$conn->query("SELECT COUNT(*) c FROM ATTENDANCE WHERE ATTENDANCE_DATE=CURDATE() AND MARK='P'")->fetch_assoc()['c'];
$hourTot = array_fill(5, 17, 0);
foreach ($grid as $d => $hs) foreach ($hs as $h => $c) if (isset($hourTot[$h])) $hourTot[$h] += $c;
arsort($hourTot); $peakH = key($hourTot);
$days = [2 => 'Mon', 3 => 'Tue', 4 => 'Wed', 5 => 'Thu', 6 => 'Fri', 7 => 'Sat', 1 => 'Sun'];
$cap = 25; $pct = min(100, round($live / $cap * 100));
include 'includes/header.php';
?>
<meta http-equiv="refresh" content="60">
<div class="page-header"><h1>🔥 Peak Hours & Crowd</h1><p>Check-in times of the last 60 days · live occupancy refreshes every minute</p></div>
<div class="stats-grid">
  <div class="stat-card green"><div class="stat-label">In the gym now</div><div class="big"><?= $live ?></div>
    <div class="bar" style="margin-top:10px"><i style="width:<?= $pct ?>%;background:<?= $pct > 80 ? 'var(--red)' : ($pct > 50 ? 'var(--accent)' : 'var(--green)') ?>"></i></div>
    <div class="td-muted" style="font-size:12px"><?= $pct > 80 ? 'Very crowded' : ($pct > 50 ? 'Moderately busy' : 'Quiet') ?> (capacity <?= $cap ?>)</div></div>
  <div class="stat-card blue"><div class="stat-label">Check-ins today</div><div class="stat-value"><?= $today ?></div></div>
  <div class="stat-card"><div class="stat-label">Busiest hour</div><div class="stat-value"><?= $max ? date('g A', strtotime("$peakH:00")) : '—' ?></div></div>
</div>
<div class="card"><div class="card-header"><h2>Day × Hour heatmap</h2></div><div class="card-body table-wrapper">
<table class="heat"><thead><tr><th></th><?php for ($h = 5; $h <= 21; $h++): ?><th><?= date('ga', strtotime("$h:00")) ?></th><?php endfor; ?></tr></thead><tbody>
<?php foreach ($days as $d => $lbl): ?><tr><th style="text-align:right;padding-right:6px;width:auto"><?= $lbl ?></th>
<?php for ($h = 5; $h <= 21; $h++): $c = $grid[$d][$h] ?? 0; $a = $max ? $c / $max : 0; ?>
  <td title="<?= $lbl ?> <?= $h ?>:00 — <?= $c ?> check-ins" style="background:rgba(245,166,35,<?= $c ? round(.12 + .88 * $a, 2) : .04 ?>);color:<?= $a > .6 ? '#111' : 'var(--text-muted)' ?>"><?= $c ?: '' ?></td>
<?php endfor; ?></tr><?php endforeach; ?></tbody></table>
<p class="td-muted" style="margin-top:12px;font-size:13px">Darker = busier. Use this to schedule trainers and plan maintenance in quiet slots.</p></div></div>
<?php include 'includes/footer.php'; ?>
