<?php
/** workouts.php — Auto-generated workout & diet plans by goal + level, with trainer notes */
session_start(); require 'db.php';
$mid = (int)($_GET['mid'] ?? $_POST['mid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mid) {
    csrf_check("workouts.php?mid=$mid");
    $goal = $_POST['goal'] ?? ''; $level = $_POST['level'] ?? ''; $notes = trim($_POST['notes'] ?? '');
    if (in_array($goal, ['weight_loss', 'muscle_gain', 'flexibility']) && in_array($level, ['beginner', 'intermediate', 'advanced'])) {
        $s = $conn->prepare("UPDATE MEMBERS SET GOAL=?, LEVEL=?, TRAINER_NOTES=? WHERE MID=?");
        $s->bind_param("sssi", $goal, $level, $notes, $mid); $s->execute(); $s->close();
        log_activity('PLAN_ASSIGN', "Member #$mid → $goal/$level");
        set_flash('success', 'Workout plan assigned.');
    } else set_flash('error', 'Choose a valid goal and level.');
    redirect("workouts.php?mid=$mid");
}
$members = $conn->query("SELECT MID, NAME, GOAL, LEVEL FROM MEMBERS ORDER BY NAME")->fetch_all(MYSQLI_ASSOC);
$m = null; $tpl = null;
if ($mid) {
    $s = $conn->prepare("SELECT * FROM MEMBERS WHERE MID=?"); $s->bind_param("i", $mid); $s->execute(); $m = $s->get_result()->fetch_assoc(); $s->close();
    if ($m && $m['GOAL']) {
        $s = $conn->prepare("SELECT * FROM WORKOUT_TEMPLATES WHERE GOAL=? AND LEVEL=?"); $s->bind_param("ss", $m['GOAL'], $m['LEVEL']);
        $s->execute(); $tpl = $s->get_result()->fetch_assoc(); $s->close();
    }
}
$pageTitle = 'Workout & Diet'; $activeNav = 'workouts';
include 'includes/header.php';
$goalNames = ['weight_loss' => '🔥 Weight Loss', 'muscle_gain' => '💪 Muscle Gain', 'flexibility' => '🧘 Flexibility'];
?>
<div class="page-header"><h1>📝 Workout & Diet Plans</h1><p>Pick a goal and level — the system assigns a weekly plan; trainers can add custom notes.</p></div>
<?php show_flash(); ?>
<div class="grid-side">
  <div class="card"><div class="card-header"><h2>Assign plan</h2></div><div class="card-body">
    <form method="GET" style="margin-bottom:16px"><div class="form-group"><label>Member</label>
      <select name="mid" class="form-control" onchange="this.form.submit()"><option value="">-- Select --</option>
      <?php foreach ($members as $x): ?><option value="<?= $x['MID'] ?>" <?= $x['MID'] == $mid ? 'selected' : '' ?>><?= htmlspecialchars($x['NAME']) ?></option><?php endforeach; ?></select></div></form>
    <?php if ($m): ?><form method="POST"><?= csrf_field() ?><input type="hidden" name="mid" value="<?= $mid ?>">
      <div class="form-group"><label>Goal</label><select name="goal" class="form-control">
        <?php foreach ($goalNames as $k => $v): ?><option value="<?= $k ?>" <?= $m['GOAL'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div><br>
      <div class="form-group"><label>Level</label><select name="level" class="form-control">
        <?php foreach (['beginner', 'intermediate', 'advanced'] as $l): ?><option value="<?= $l ?>" <?= $m['LEVEL'] === $l ? 'selected' : '' ?>><?= ucfirst($l) ?></option><?php endforeach; ?></select></div><br>
      <div class="form-group"><label>Trainer notes (custom)</label><textarea name="notes" class="form-control" maxlength="1000"><?= htmlspecialchars($m['TRAINER_NOTES'] ?? '') ?></textarea></div><br>
      <button class="btn btn-primary btn-full">💾 Assign / Update</button></form><?php endif; ?>
  </div></div>
  <div>
    <?php if ($tpl): ?><div class="card"><div class="card-header"><h2><?= htmlspecialchars($tpl['TITLE']) ?></h2><span class="badge badge-purple"><?= htmlspecialchars($m['NAME']) ?></span></div><div class="card-body">
      <h3 class="text-accent">🏋️ Weekly routine</h3><p style="white-space:pre-line;margin:8px 0 18px"><?= htmlspecialchars($tpl['PLAN_TEXT']) ?></p>
      <h3 class="text-accent">🥗 Diet guidance</h3><p style="margin:8px 0 18px"><?= htmlspecialchars($tpl['DIET_TEXT']) ?></p>
      <?php if ($m['TRAINER_NOTES']): ?><h3 class="text-accent">🗒 Trainer notes</h3><p style="white-space:pre-line;margin-top:8px"><?= htmlspecialchars($m['TRAINER_NOTES']) ?></p><?php endif; ?>
      <p class="no-print" style="margin-top:16px"><button class="btn btn-outline btn-sm" onclick="window.print()">🖨 Print plan</button></p></div></div>
    <?php else: ?><div class="card"><div class="card-header"><h2>Members &amp; plans</h2></div><div class="table-wrapper"><table>
      <thead><tr><th>Member</th><th>Goal</th><th>Level</th></tr></thead><tbody>
      <?php foreach ($members as $x): ?><tr><td><a href="workouts.php?mid=<?= $x['MID'] ?>"><?= htmlspecialchars($x['NAME']) ?></a></td>
        <td><?= $x['GOAL'] ? $goalNames[$x['GOAL']] : '<span class="td-muted">Not assigned</span>' ?></td><td><?= ucfirst($x['LEVEL']) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
