<?php
/** receipt.php — Printable payment receipt */
session_start(); require 'db.php';
$pid = (int)($_GET['pid'] ?? 0);
$s = $conn->prepare("SELECT PAY.*, M.NAME, M.MPHONE, P.PLAN_NAME, T.NAME AS TNAME FROM PAYMENT PAY JOIN MEMBERS M ON PAY.MID=M.MID
  LEFT JOIN PLANS P ON M.PLID=P.PLID LEFT JOIN TRAINER T ON PAY.TID=T.TID WHERE PAY.PID=?");
$s->bind_param("i", $pid); $s->execute(); $r = $s->get_result()->fetch_assoc(); $s->close();
if (!$r) { set_flash('error', 'Receipt not found.'); redirect('payments.php'); }
$pageTitle = 'Receipt'; $activeNav = 'payment';
include 'includes/header.php';
$total = $r['GYM_PAYMENT'] + $r['TRAINER_PAYMENT'];
?>
<?php show_flash(); ?>
<div class="no-print" style="margin-bottom:16px;display:flex;gap:10px">
  <button class="btn btn-primary" onclick="window.print()">🖨 Print</button>
  <a class="btn btn-outline" href="payments.php">⬅ Payments</a>
  <a class="btn btn-green" target="_blank" rel="noopener" href="<?= htmlspecialchars(wa_link($r['MPHONE'], "Hi {$r['NAME']}, thanks for your payment of ₹" . number_format($total) . " at IronForge (Receipt #IF-" . str_pad($pid, 5, '0', STR_PAD_LEFT) . "). 💪")) ?>">💬 Send on WhatsApp</a></div>
<div class="card" style="max-width:560px"><div class="card-body">
  <div class="flex-between"><div><div class="big" style="font-size:34px">IRONFORGE</div><div class="td-muted">Gym Management System</div></div>
  <div style="text-align:right"><strong>Receipt #IF-<?= str_pad($pid, 5, '0', STR_PAD_LEFT) ?></strong><div class="td-muted"><?= date('d M Y', strtotime($r['PAYMENT_DATE'])) ?></div></div></div>
  <hr class="divider">
  <p><strong><?= htmlspecialchars($r['NAME']) ?></strong> · Member #<?= $r['MID'] ?> · <?= htmlspecialchars($r['MPHONE']) ?></p>
  <p class="td-muted">Plan: <?= htmlspecialchars($r['PLAN_NAME']) ?></p><br>
  <table><tr><td>Gym membership</td><td style="text-align:right">₹<?= number_format($r['GYM_PAYMENT'], 2) ?></td></tr>
  <?php if ($r['TRAINER_PAYMENT'] > 0): ?><tr><td>Personal training<?= $r['TNAME'] ? ' (' . htmlspecialchars($r['TNAME']) . ')' : '' ?></td><td style="text-align:right">₹<?= number_format($r['TRAINER_PAYMENT'], 2) ?></td></tr><?php endif; ?>
  <tr><td><strong>Total paid</strong></td><td style="text-align:right;font-size:20px;color:var(--accent)"><strong>₹<?= number_format($total, 2) ?></strong></td></tr></table>
  <p class="td-muted" style="margin-top:20px;font-size:12px;text-align:center">Thank you for training with IronForge!</p>
</div></div>
<?php include 'includes/footer.php'; ?>
