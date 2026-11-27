<?php
require_once __DIR__ . '/notify.php';
$__role  = current_role();
$__notes = get_notifications();
$__title = $pageTitle ?? 'IronForge';
function nav_group(string $t) { echo "<div class='nav-group'>$t</div>"; }
function nav_item(string $href, string $label, string $key, ?array $roles = null) {
    global $activeNav, $__role;
    if ($roles && !in_array($__role, $roles, true)) return;
    echo "<a href='$href' class='nav-link " . (($activeNav ?? '') === $key ? 'active' : '') . "'>$label</a>";
}
$A = ['admin']; $AR = ['admin', 'receptionist'];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($__title) ?> — IronForge GMS</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:wght@600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="brand">🏋️ IRONFORGE<small>GYM MANAGEMENT</small></div>
  <?php nav_group('Overview');
  nav_item('dashboard.php', '📊 Dashboard', 'dashboard');
  nav_item('notifications.php', '🔔 Notifications (' . count($__notes) . ')', 'notifications');
  nav_group('Members');
  nav_item('view_members.php', '👥 All Members', 'members');
  nav_item('add_member.php', '➕ Add Member', 'add_member', $AR);
  nav_item('workouts.php', '📝 Workout & Diet', 'workouts');
  nav_item('leaderboard.php', '🏆 Leaderboard', 'leaderboard');
  nav_group('Daily Ops');
  nav_item('checkin.php', '📷 QR Check-in Kiosk', 'checkin');
  nav_item('attendance.php', '📋 Attendance', 'attendance');
  nav_item('attendance_log.php', '🗂 Attendance Log', 'attendance_log');
  nav_item('equipment.php', '🛠️ Equipment', 'equipment');
  nav_group('Money');
  nav_item('payments.php', '💳 Payments', 'payment', $AR);
  nav_item('add_payment.php', '💰 Record Payment', 'add_payment', $AR);
  nav_item('finance.php', '🏦 Finance & Profit', 'finance', $A);
  nav_group('Insights');
  nav_item('churn.php', '📉 Churn Predictor', 'churn');
  nav_item('heatmap.php', '🔥 Peak Hours & Crowd', 'heatmap');
  nav_item('reports.php', '📈 Reports', 'reports', $A);
  nav_group('Admin');
  nav_item('trainers.php', '🏅 Trainers', 'trainers', $A);
  nav_item('plans.php', '📦 Plans', 'plans', $A);
  nav_item('users.php', '🔐 Staff Users', 'users', $A);
  nav_item('activity.php', '🧾 Activity Log', 'activity', $A);
  nav_item('logout.php', '🚪 Logout', ''); ?>
</aside>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <h2><?= htmlspecialchars($__title) ?></h2>
    </div>
    <div class="top-right">
      <a href="notifications.php" class="bell" title="Notifications">🔔<?php if ($__notes): ?><b><?= count($__notes) ?></b><?php endif; ?></a>
      <span>👤 <?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?> <span class="badge badge-amber"><?= htmlspecialchars($__role) ?></span></span>
    </div>
  </div>
  <div class="content">
