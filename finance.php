<?php
/** finance.php — Income, trainer payouts, expenses, profit, pending dues, CSV export (admin only) */
session_start(); require 'db.php';
require_role(['admin']);
$month = max(1, min(12, (int)($_GET['month'] ?? date('n')))); $year = (int)($_GET['year'] ?? date('Y'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check('finance.php');
    $act = $_POST['action'] ?? '';
    if ($act === 'expense') {
        $cat = trim($_POST['category'] ?? ''); $amt = (float)($_POST['amount'] ?? 0); $dt = $_POST['date'] ?? date('Y-m-d'); $note = trim($_POST['note'] ?? '');
        if ($cat === '' || $amt <= 0) set_flash('error', 'Category and a positive amount are required.');
        else { $s = $conn->prepare("INSERT INTO EXPENSES (CATEGORY,AMOUNT,EXP_DATE,NOTE) VALUES (?,?,?,?)"); $s->bind_param("sdss", $cat, $amt, $dt, $note);
               $s->execute(); $s->close(); log_activity('EXPENSE_ADD', "$cat ₹$amt"); set_flash('success', 'Expense recorded.'); }
    } elseif ($act === 'del_expense') {
        $id = (int)$_POST['id']; $s = $conn->prepare("DELETE FROM EXPENSES WHERE EXID=?"); $s->bind_param("i", $id); $s->execute(); $s->close(); set_flash('success', 'Expense deleted.');
    }
    redirect("finance.php?month=$month&year=$year");
}

if (($_GET['export'] ?? '') === 'payments') {            // CSV export (opens in Excel)
    header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=payments_{$year}_{$month}.csv");
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Receipt', 'Date', 'Member', 'Gym ₹', 'Trainer ₹', 'Trainer', 'Total ₹']);
    $s = $conn->prepare("SELECT PAY.PID, PAY.PAYMENT_DATE, M.NAME, PAY.GYM_PAYMENT, PAY.TRAINER_PAYMENT, T.NAME TN FROM PAYMENT PAY JOIN MEMBERS M ON PAY.MID=M.MID LEFT JOIN TRAINER T ON PAY.TID=T.TID WHERE MONTH(PAY.PAYMENT_DATE)=? AND YEAR(PAY.PAYMENT_DATE)=? ORDER BY PAY.PAYMENT_DATE");
    $s->bind_param("ii", $month, $year); $s->execute(); $r = $s->get_result();
    while ($x = $r->fetch_assoc()) fputcsv($o, ['IF-' . str_pad($x['PID'], 5, '0', STR_PAD_LEFT), $x['PAYMENT_DATE'], $x['NAME'], $x['GYM_PAYMENT'], $x['TRAINER_PAYMENT'], $x['TN'], $x['GYM_PAYMENT'] + $x['TRAINER_PAYMENT']]);
    exit;
}

$s = $conn->prepare("SELECT COALESCE(SUM(GYM_PAYMENT),0) g, COALESCE(SUM(TRAINER_PAYMENT),0) t FROM PAYMENT WHERE MONTH(PAYMENT_DATE)=? AND YEAR(PAYMENT_DATE)=?");
$s->bind_param("ii", $month, $year); $s->execute(); $inc = $s->get_result()->fetch_assoc(); $s->close();
$s = $conn->prepare("SELECT COALESCE(SUM(AMOUNT),0) e FROM EXPENSES WHERE MONTH(EXP_DATE)=? AND YEAR(EXP_DATE)=?");
$s->bind_param("ii", $month, $year); $s->execute(); $exp = (float)$s->get_result()->fetch_assoc()['e']; $s->close();
$profit = $inc['g'] - $exp;     // trainer fees are pass-through: collected from members and paid out to trainers

$s = $conn->prepare("SELECT T.NAME, COUNT(DISTINCT PAY.MID) members, SUM(PAY.TRAINER_PAYMENT) payout FROM PAYMENT PAY JOIN TRAINER T ON PAY.TID=T.TID
  WHERE PAY.TRAINER_PAYMENT>0 AND MONTH(PAY.PAYMENT_DATE)=? AND YEAR(PAY.PAYMENT_DATE)=? GROUP BY T.TID, T.NAME ORDER BY payout DESC");
$s->bind_param("ii", $month, $year); $s->execute(); $payouts = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
$s = $conn->prepare("SELECT * FROM EXPENSES WHERE MONTH(EXP_DATE)=? AND YEAR(EXP_DATE)=? ORDER BY EXP_DATE DESC");
$s->bind_param("ii", $month, $year); $s->execute(); $exps = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
$dues = $conn->query("SELECT M.MID, M.NAME, M.MPHONE, P.PLAN_NAME, (P.FEES_INR_MONTH*P.DURATION_MONTH) plan_total,
  COALESCE((SELECT SUM(GYM_PAYMENT) FROM PAYMENT WHERE MID=M.MID AND PAYMENT_DATE>=M.START_DATE),0) paid
  FROM MEMBERS M JOIN PLANS P ON M.PLID=P.PLID HAVING plan_total>paid ORDER BY (plan_total-paid) DESC")->fetch_all(MYSQLI_ASSOC);
$totalDues = array_sum(array_map(fn($d) => $d['plan_total'] - $d['paid'], $dues));
$months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
$pageTitle = 'Finance'; $activeNav = 'finance';
include 'includes/header.php';
?>
<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px"><div><h1>🏦 Finance & Profit</h1><p><?= $months[$month] ?> <?= $year ?></p></div>
<form method="GET" class="filter-bar"><select name="month" class="form-control" style="width:auto"><?php foreach ($months as $k => $v): ?><option value="<?= $k ?>" <?= $k == $month ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<select name="year" class="form-control" style="width:auto"><?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?><option <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select>
<button class="btn btn-primary">Filter</button><a class="btn btn-outline" href="finance.php?month=<?= $month ?>&year=<?= $year ?>&export=payments">⬇ Export CSV</a><button type="button" class="btn btn-outline" onclick="window.print()">🖨 Print / PDF</button></form></div>
<?php show_flash(); ?>
<div class="stats-grid">
  <div class="stat-card green"><div class="stat-label">Gym income</div><div class="stat-value">₹<?= number_format($inc['g']) ?></div></div>
  <div class="stat-card blue"><div class="stat-label">Trainer payouts</div><div class="stat-value">₹<?= number_format($inc['t']) ?></div></div>
  <div class="stat-card red"><div class="stat-label">Expenses</div><div class="stat-value">₹<?= number_format($exp) ?></div></div>
  <div class="stat-card <?= $profit >= 0 ? 'green' : 'red' ?>"><div class="stat-label">Net profit</div><div class="stat-value">₹<?= number_format($profit) ?></div></div>
  <div class="stat-card"><div class="stat-label">Pending dues (all)</div><div class="stat-value">₹<?= number_format($totalDues) ?></div></div>
</div>
<div class="grid-2">
  <div class="card"><div class="card-header"><h2>🏅 Trainer payouts</h2></div><div class="table-wrapper"><table><thead><tr><th>Trainer</th><th>Members paid</th><th>Payout</th></tr></thead><tbody>
    <?php foreach ($payouts as $p): ?><tr><td><?= htmlspecialchars($p['NAME']) ?></td><td><?= $p['members'] ?></td><td class="text-accent">₹<?= number_format($p['payout']) ?></td></tr>
    <?php endforeach; if (!$payouts) echo '<tr><td colspan="3" class="td-muted">No trainer payments this month.</td></tr>'; ?></tbody></table></div></div>
  <div class="card"><div class="card-header"><h2>🧾 Expenses</h2></div><div class="card-body no-print">
    <form method="POST" class="filter-bar"><?= csrf_field() ?><input type="hidden" name="action" value="expense">
      <input name="category" class="form-control" style="width:120px" placeholder="Category" required><input name="amount" type="number" step="0.01" class="form-control" style="width:110px" placeholder="₹" required>
      <input name="date" type="date" class="form-control" style="width:auto" value="<?= date('Y-m-d') ?>"><input name="note" class="form-control" style="width:140px" placeholder="Note"><button class="btn btn-primary btn-sm">Add</button></form></div>
    <div class="table-wrapper"><table><tbody><?php foreach ($exps as $e): ?><tr><td class="td-muted"><?= date('d M', strtotime($e['EXP_DATE'])) ?></td><td><?= htmlspecialchars($e['CATEGORY']) ?><div class="td-muted" style="font-size:12px"><?= htmlspecialchars($e['NOTE'] ?? '') ?></div></td><td class="text-red">₹<?= number_format($e['AMOUNT']) ?></td>
      <td class="no-print"><form method="POST" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="action" value="del_expense"><input type="hidden" name="id" value="<?= $e['EXID'] ?>"><button class="btn btn-danger btn-sm">🗑</button></form></td></tr>
    <?php endforeach; if (!$exps) echo '<tr><td class="td-muted">No expenses this month.</td></tr>'; ?></tbody></table></div></div>
</div>
<div class="card"><div class="card-header"><h2>⏳ Pending dues</h2><span class="badge badge-red">₹<?= number_format($totalDues) ?></span></div><div class="table-wrapper"><table>
<thead><tr><th>Member</th><th>Plan</th><th>Plan total</th><th>Paid</th><th>Due</th><th class="no-print">Action</th></tr></thead><tbody>
<?php foreach ($dues as $d): $due = $d['plan_total'] - $d['paid']; ?><tr><td><a href="member_detail.php?id=<?= $d['MID'] ?>"><?= htmlspecialchars($d['NAME']) ?></a></td><td class="td-muted"><?= htmlspecialchars($d['PLAN_NAME']) ?></td>
  <td>₹<?= number_format($d['plan_total']) ?></td><td class="text-green">₹<?= number_format($d['paid']) ?></td><td class="text-red"><strong>₹<?= number_format($due) ?></strong></td>
  <td class="no-print"><a class="btn btn-outline btn-sm" href="add_payment.php?mid=<?= $d['MID'] ?>">Collect</a> <a class="btn btn-green btn-sm" target="_blank" rel="noopener" href="<?= htmlspecialchars(wa_link($d['MPHONE'], "Hi {$d['NAME']}, a balance of ₹" . number_format($due) . " is pending on your IronForge membership. Please clear it at your earliest. Thank you!")) ?>">💬 Remind</a></td></tr>
<?php endforeach; if (!$dues) echo '<tr><td colspan="6" class="td-muted">No pending dues 🎉</td></tr>'; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
