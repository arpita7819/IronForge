<?php
/** activity.php — Audit trail: who did what (admin only) */
session_start(); require 'db.php';
require_role(['admin']);
$pageTitle = 'Activity Log'; $activeNav = 'activity';
$rows = $conn->query("SELECT * FROM ACTIVITY_LOG ORDER BY LID DESC LIMIT 200")->fetch_all(MYSQLI_ASSOC);
include 'includes/header.php';
?>
<div class="page-header"><h1>🧾 Activity Log</h1><p>Last 200 actions by staff</p></div>
<div class="card"><div class="table-wrapper"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="td-muted"><?= date('d M Y, h:i A', strtotime($r['CREATED_AT'])) ?></td><td><?= htmlspecialchars($r['USERNAME']) ?></td>
<td><span class="badge <?= str_contains($r['ACTION'], 'DELETE') ? 'badge-red' : 'badge-blue' ?>"><?= htmlspecialchars($r['ACTION']) ?></span></td><td class="td-muted"><?= htmlspecialchars($r['DETAIL']) ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="4"><div class="empty-state">No activity yet.</div></td></tr>'; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
