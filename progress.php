<?php
/** progress.php — Body progress tracker (staff view) */
session_start(); require 'db.php'; require 'includes/progress_widget.php';
$mid = (int)($_GET['mid'] ?? 0);
$s = $conn->prepare("SELECT NAME FROM MEMBERS WHERE MID=?"); $s->bind_param("i", $mid); $s->execute();
$m = $s->get_result()->fetch_assoc(); $s->close();
if (!$m) { set_flash('error', 'Member not found.'); redirect('view_members.php'); }
progress_handle($mid, "progress.php?mid=$mid");
$pageTitle = 'Body Progress'; $activeNav = 'members';
include 'includes/header.php';
?>
<div class="page-header flex-between"><div><h1>⚖️ Body Progress</h1><p><?= htmlspecialchars($m['NAME']) ?> · Member #<?= $mid ?></p></div>
<a href="member_detail.php?id=<?= $mid ?>" class="btn btn-outline">⬅ Profile</a></div>
<?php show_flash(); progress_render($mid); include 'includes/footer.php'; ?>
