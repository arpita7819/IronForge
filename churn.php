<?php
/** churn.php — Smart Churn Predictor: ranks active members by risk of quitting */
session_start(); require 'db.php';
$pageTitle = 'Churn Predictor'; $activeNav = 'churn';

$res = $conn->query("
  SELECT M.MID, M.NAME, M.MPHONE, M.END_DATE, P.PLAN_NAME,
    (SELECT MAX(ATTENDANCE_DATE) FROM ATTENDANCE A WHERE A.MID=M.MID AND A.MARK='P') AS last_visit,
    (SELECT COUNT(*) FROM ATTENDANCE A WHERE A.MID=M.MID AND A.MARK='P' AND A.ATTENDANCE_DATE>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)) AS p30
  FROM MEMBERS M LEFT JOIN PLANS P ON M.PLID=P.PLID WHERE M.END_DATE >= CURDATE()");
$rows = [];
while ($r = $res->fetch_assoc()) {
    $since = $r['last_visit'] ? -days_until($r['last_visit']) : 30;         // days since last visit
    $left  = days_until($r['END_DATE']);
    $s1 = min(45, $since * 3);                                               // absence (0-45)
    $s2 = (int)round(30 * (1 - min(1, $r['p30'] / 12)));                     // low 30-day attendance (0-30)
    $s3 = $left <= 7 ? 25 : ($left <= 14 ? 12 : 0);                          // near expiry (0-25)
    $r['score'] = min(100, $s1 + $s2 + $s3); $r['since'] = $since; $r['left'] = $left;
    $rows[] = $r;
}
usort($rows, fn($a, $b) => $b['score'] <=> $a['score']);
$high = count(array_filter($rows, fn($r) => $r['score'] >= 60));
$med  = count(array_filter($rows, fn($r) => $r['score'] >= 35 && $r['score'] < 60));
include 'includes/header.php';
?>
<div class="page-header"><h1>📉 Churn Predictor</h1><p>Risk score = days since last visit (45) + low 30-day attendance (30) + nearness to expiry (25)</p></div>
<div class="stats-grid">
  <div class="stat-card red"><div class="stat-label">High risk</div><div class="stat-value"><?= $high ?></div></div>
  <div class="stat-card"><div class="stat-label">Medium risk</div><div class="stat-value"><?= $med ?></div></div>
  <div class="stat-card green"><div class="stat-label">Healthy</div><div class="stat-value"><?= count($rows) - $high - $med ?></div></div>
</div>
<div class="card"><div class="table-wrapper"><table>
<thead><tr><th>Member</th><th>Last visit</th><th>Visits (30d)</th><th>Expires</th><th>Risk</th><th>Reach out</th></tr></thead><tbody>
<?php foreach ($rows as $r):
  $c = $r['score'] >= 60 ? 'badge-red' : ($r['score'] >= 35 ? 'badge-amber' : 'badge-green');
  $lbl = $r['score'] >= 60 ? 'High' : ($r['score'] >= 35 ? 'Medium' : 'Low');
  $msg = "Hi {$r['NAME']}, we miss you at IronForge! Your membership is valid till " . date('d M Y', strtotime($r['END_DATE'])) . ". Come back this week - we'd love to see you. 💪"; ?>
<tr>
  <td><div class="member-name-cell"><div class="avatar"><?= strtoupper(substr($r['NAME'], 0, 1)) ?></div>
    <div><a href="member_detail.php?id=<?= $r['MID'] ?>"><?= htmlspecialchars($r['NAME']) ?></a><div class="td-muted" style="font-size:12px"><?= htmlspecialchars($r['PLAN_NAME']) ?></div></div></div></td>
  <td class="td-muted"><?= $r['last_visit'] ? ($r['since'] == 0 ? 'Today' : $r['since'] . 'd ago') : 'Never' ?></td>
  <td><?= $r['p30'] ?></td>
  <td class="td-muted"><?= $r['left'] ?>d left</td>
  <td style="min-width:150px"><span class="badge <?= $c ?>"><?= $lbl ?> · <?= $r['score'] ?></span><div class="bar" style="margin-top:6px"><i style="width:<?= $r['score'] ?>%;background:<?= $r['score'] >= 60 ? 'var(--red)' : ($r['score'] >= 35 ? 'var(--accent)' : 'var(--green)') ?>"></i></div></td>
  <td><a target="_blank" rel="noopener" class="btn btn-green btn-sm" href="<?= htmlspecialchars(wa_link($r['MPHONE'], $msg)) ?>">💬 WhatsApp</a></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6"><div class="empty-state">No active members.</div></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
