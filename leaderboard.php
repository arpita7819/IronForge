<?php
/** leaderboard.php — Gamification: points, levels, streaks, badges */
session_start(); require 'db.php';
$pageTitle = 'Leaderboard'; $activeNav = 'leaderboard';

$byMember = [];
$r = $conn->query("SELECT MID, ATTENDANCE_DATE FROM ATTENDANCE WHERE MARK='P'");
while ($x = $r->fetch_assoc()) $byMember[$x['MID']][] = $x['ATTENDANCE_DATE'];
$month = [];
$r = $conn->query("SELECT MID, COUNT(*) c FROM ATTENDANCE WHERE MARK='P' AND MONTH(ATTENDANCE_DATE)=MONTH(CURDATE()) AND YEAR(ATTENDANCE_DATE)=YEAR(CURDATE()) GROUP BY MID");
while ($x = $r->fetch_assoc()) $month[$x['MID']] = $x['c'];

$board = [];
$mem = $conn->query("SELECT MID, NAME FROM MEMBERS");
while ($m = $mem->fetch_assoc()) {
    $g = gamify($byMember[$m['MID']] ?? []);
    $board[] = $g + ['MID' => $m['MID'], 'NAME' => $m['NAME'], 'month' => $month[$m['MID']] ?? 0];
}
usort($board, fn($a, $b) => $b['pts'] <=> $a['pts']);
include 'includes/header.php';
?>
<div class="page-header"><h1>🏆 Leaderboard</h1><p>10 pts per visit · streak bonuses (3d +15, 7d +50, 14d +100, 30d +300) · levels: Rookie → Warrior (100) → Beast (300) → Legend (700)</p></div>
<?php if (count($board) >= 3): ?>
<div class="stats-grid">
<?php foreach (array_slice($board, 0, 3) as $i => $b): ?>
  <div class="stat-card <?= ['', 'blue', 'green'][$i] ?>"><span class="stat-icon"><?= ['🥇', '🥈', '🥉'][$i] ?></span>
    <div class="stat-value" style="font-size:26px"><?= htmlspecialchars($b['NAME']) ?></div>
    <div class="stat-label"><?= $b['pts'] ?> pts · <?= $b['level'][1] . ' ' . $b['level'][0] ?></div></div>
<?php endforeach; ?></div><?php endif; ?>
<div class="card"><div class="table-wrapper"><table>
<thead><tr><th>#</th><th>Member</th><th>Level</th><th>Points</th><th>This month</th><th>Streak (now / best)</th><th>Badges</th></tr></thead><tbody>
<?php foreach ($board as $i => $b): ?>
<tr><td class="td-muted"><?= $i + 1 ?></td>
  <td><a href="member_detail.php?id=<?= $b['MID'] ?>"><?= htmlspecialchars($b['NAME']) ?></a></td>
  <td><span class="badge badge-purple"><?= $b['level'][1] . ' ' . $b['level'][0] ?></span></td>
  <td style="font-weight:700;color:var(--accent)"><?= $b['pts'] ?></td>
  <td><?= $b['month'] ?> visits</td>
  <td>🔥 <?= $b['current'] ?> / <?= $b['best'] ?></td>
  <td><?php foreach ($b['badges'] as [$e, $n]): ?><span title="<?= $n ?>" style="font-size:20px"><?= $e ?></span><?php endforeach; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
