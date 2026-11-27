<?php
session_start(); require 'db.php';
$pageTitle = 'Notifications'; $activeNav = 'notifications';
$notes = get_notifications_page();
function get_notifications_page() { require_once 'includes/notify.php'; return get_notifications(); }
include 'includes/header.php';
?>
<div class="page-header"><h1>🔔 Notifications</h1><p>Expiring memberships, overdue equipment and at-risk members</p></div>
<div class="card"><?php if ($notes): ?><div class="table-wrapper"><table><tbody>
<?php foreach ($notes as [$icon, $text, $link]): ?>
  <tr><td style="font-size:22px;width:50px"><?= $icon ?></td><td><?= htmlspecialchars($text) ?></td>
  <td style="text-align:right"><a href="<?= $link ?>" class="btn btn-outline btn-sm">Open →</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="empty-state"><span class="empty-icon">🎉</span><p>All clear — nothing needs attention.</p></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
