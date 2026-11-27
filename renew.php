<?php
/** renew.php — One-click renewal (payment + new end date) and membership freeze */
session_start(); require 'db.php';
require_role(['admin', 'receptionist']);
$mid = (int)($_GET['mid'] ?? $_POST['mid'] ?? 0);
$s = $conn->prepare("SELECT M.*, P.PLAN_NAME, P.FEES_INR_MONTH, P.DURATION_MONTH FROM MEMBERS M JOIN PLANS P ON M.PLID=P.PLID WHERE M.MID=?");
$s->bind_param("i", $mid); $s->execute(); $m = $s->get_result()->fetch_assoc(); $s->close();
if (!$m) { set_flash('error', 'Member not found.'); redirect('view_members.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check("renew.php?mid=$mid");
    $action = $_POST['action'] ?? '';
    if ($action === 'renew') {
        $plid = (int)($_POST['plid'] ?? 0);
        $p = $conn->prepare("SELECT PLAN_NAME, FEES_INR_MONTH, DURATION_MONTH FROM PLANS WHERE PLID=?");
        $p->bind_param("i", $plid); $p->execute(); $plan = $p->get_result()->fetch_assoc(); $p->close();
        if ($plan) {
            $amount = $plan['FEES_INR_MONTH'] * $plan['DURATION_MONTH'];
            $base = max(strtotime($m['END_DATE']), strtotime('today'));            // extend from expiry, or from today if already expired
            $newEnd = date('Y-m-d', strtotime("+{$plan['DURATION_MONTH']} months", $base));
            $conn->begin_transaction();
            try {
                $u = $conn->prepare("UPDATE MEMBERS SET PLID=?, END_DATE=? WHERE MID=?");
                $u->bind_param("isi", $plid, $newEnd, $mid); $u->execute(); $u->close();
                $i = $conn->prepare("INSERT INTO PAYMENT (MID, GYM_PAYMENT, TRAINER_PAYMENT, TID, PAYMENT_DATE) VALUES (?,?,0,NULL,CURDATE())");
                $i->bind_param("id", $mid, $amount); $i->execute(); $pid = $conn->insert_id; $i->close();
                $conn->commit();
                log_activity('RENEW', "{$m['NAME']} → {$plan['PLAN_NAME']} till $newEnd (₹" . number_format($amount) . ")");
                set_flash('success', "Renewed till " . date('d M Y', strtotime($newEnd)) . ". Payment of ₹" . number_format($amount) . " recorded.");
                redirect("receipt.php?pid=$pid");
            } catch (Throwable $e) { $conn->rollback(); set_flash('error', 'Renewal failed.'); redirect("renew.php?mid=$mid"); }
        }
    } elseif ($action === 'freeze') {
        $days = (int)($_POST['days'] ?? 0);
        if ($days < 1 || $days > 60 || $m['FROZEN_DAYS'] + $days > 90) {
            set_flash('error', 'Freeze must be 1-60 days (max 90 days total per member).');
        } else {
            $u = $conn->prepare("UPDATE MEMBERS SET END_DATE=DATE_ADD(END_DATE, INTERVAL ? DAY), FROZEN_DAYS=FROZEN_DAYS+? WHERE MID=?");
            $u->bind_param("iii", $days, $days, $mid); $u->execute(); $u->close();
            log_activity('FREEZE', "{$m['NAME']} frozen $days days (reason: " . trim($_POST['reason'] ?? '-') . ")");
            set_flash('success', "Membership frozen: $days day(s) added to the expiry date.");
        }
        redirect("renew.php?mid=$mid");
    }
}
$plans = $conn->query("SELECT * FROM PLANS ORDER BY FEES_INR_MONTH");
$pageTitle = 'Renew / Freeze'; $activeNav = 'members';
include 'includes/header.php';
$days = days_until($m['END_DATE']);
?>
<div class="page-header flex-between"><div><h1>🔄 Renew / Freeze</h1><p><?= htmlspecialchars($m['NAME']) ?> · <?= htmlspecialchars($m['PLAN_NAME']) ?> · <?= $days >= 0 ? "$days day(s) left" : 'expired ' . abs($days) . ' day(s) ago' ?> (<?= date('d M Y', strtotime($m['END_DATE'])) ?>)</p></div>
<a href="member_detail.php?id=<?= $mid ?>" class="btn btn-outline">⬅ Profile</a></div>
<?php show_flash(); ?>
<div class="grid-2">
  <div class="card"><div class="card-header"><h2>🔄 Renew membership</h2></div><div class="card-body">
    <form method="POST"><?= csrf_field() ?><input type="hidden" name="mid" value="<?= $mid ?>"><input type="hidden" name="action" value="renew">
      <div class="form-group"><label>Plan</label><select name="plid" class="form-control">
        <?php while ($p = $plans->fetch_assoc()): ?><option value="<?= $p['PLID'] ?>" <?= $p['PLID'] == $m['PLID'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($p['PLAN_NAME']) ?> — ₹<?= number_format($p['FEES_INR_MONTH'] * $p['DURATION_MONTH']) ?> (<?= $p['DURATION_MONTH'] ?> mo)</option><?php endwhile; ?></select></div>
      <p class="td-muted" style="margin:12px 0">Records the full plan payment today and extends the expiry from the current end date (or from today if already expired) — in one transaction.</p>
      <button class="btn btn-primary btn-full">✅ Renew &amp; record payment</button></form></div></div>
  <div class="card"><div class="card-header"><h2>❄️ Freeze membership</h2><span class="badge badge-blue"><?= (int)$m['FROZEN_DAYS'] ?>/90 days used</span></div><div class="card-body">
    <form method="POST"><?= csrf_field() ?><input type="hidden" name="mid" value="<?= $mid ?>"><input type="hidden" name="action" value="freeze">
      <div class="form-group"><label>Freeze for (days)</label><input type="number" name="days" class="form-control" min="1" max="60" value="7" required></div><br>
      <div class="form-group"><label>Reason</label><input name="reason" class="form-control" placeholder="Travel, injury, exams..." maxlength="100"></div>
      <p class="td-muted" style="margin:12px 0">The expiry date moves forward by the number of days frozen.</p>
      <button class="btn btn-outline btn-full">❄️ Freeze</button></form></div></div>
</div>
<?php include 'includes/footer.php'; ?>
