<?php
/** equipment.php — Equipment & maintenance manager */
session_start(); require 'db.php';
$pageTitle = 'Equipment'; $activeNav = 'equipment';
$isAdmin = current_role() === 'admin';
$conds = ['good', 'fair', 'poor', 'out_of_service'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check('equipment.php');
    $act = $_POST['action'] ?? '';
    if ($act === 'add' && $isAdmin) {
        $n = trim($_POST['name'] ?? ''); $cat = trim($_POST['category'] ?? '');
        $pd = $_POST['purchase'] ?: null; $ns = $_POST['next'] ?: null;
        if ($n === '') set_flash('error', 'Equipment name is required.');
        else { $s = $conn->prepare("INSERT INTO EQUIPMENT (NAME,CATEGORY,PURCHASE_DATE,NEXT_SERVICE) VALUES (?,?,?,?)");
               $s->bind_param("ssss", $n, $cat, $pd, $ns); $s->execute(); $s->close(); log_activity('EQUIP_ADD', $n); set_flash('success', 'Equipment added.'); }
    } elseif ($act === 'serviced') {
        $id = (int)$_POST['id']; $months = max(1, min(12, (int)($_POST['months'] ?? 3)));
        $s = $conn->prepare("UPDATE EQUIPMENT SET LAST_SERVICE=CURDATE(), NEXT_SERVICE=DATE_ADD(CURDATE(), INTERVAL ? MONTH), CONDITION_STATUS='good' WHERE EQID=?");
        $s->bind_param("ii", $months, $id); $s->execute(); $s->close(); log_activity('EQUIP_SERVICE', "Equipment #$id serviced"); set_flash('success', 'Marked as serviced.');
    } elseif ($act === 'condition') {
        $id = (int)$_POST['id']; $c = $_POST['cond'] ?? '';
        if (in_array($c, $conds, true)) { $s = $conn->prepare("UPDATE EQUIPMENT SET CONDITION_STATUS=? WHERE EQID=?"); $s->bind_param("si", $c, $id); $s->execute(); $s->close(); set_flash('success', 'Condition updated.'); }
    } elseif ($act === 'delete' && $isAdmin) {
        $id = (int)$_POST['id']; $s = $conn->prepare("DELETE FROM EQUIPMENT WHERE EQID=?"); $s->bind_param("i", $id); $s->execute(); $s->close();
        log_activity('EQUIP_DELETE', "Equipment #$id"); set_flash('success', 'Equipment removed.');
    }
    redirect('equipment.php');
}
$rows = $conn->query("SELECT * FROM EQUIPMENT ORDER BY (NEXT_SERVICE IS NULL), NEXT_SERVICE")->fetch_all(MYSQLI_ASSOC);
$overdue = count(array_filter($rows, fn($r) => $r['NEXT_SERVICE'] && days_until($r['NEXT_SERVICE']) < 0));
include 'includes/header.php';
$cc = ['good' => 'badge-green', 'fair' => 'badge-amber', 'poor' => 'badge-red', 'out_of_service' => 'badge-red'];
?>
<div class="page-header"><h1>🛠️ Equipment & Maintenance</h1><p><?= count($rows) ?> machines · <span class="<?= $overdue ? 'text-red' : 'text-green' ?>"><?= $overdue ?> service overdue</span></p></div>
<?php show_flash(); ?>
<div class="grid-side">
<?php if ($isAdmin): ?><div class="card"><div class="card-header"><h2>➕ Add equipment</h2></div><div class="card-body">
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="form-group"><label>Name *</label><input name="name" class="form-control" required></div><br>
    <div class="form-group"><label>Category</label><input name="category" class="form-control" placeholder="Cardio / Strength"></div><br>
    <div class="form-group"><label>Purchase date</label><input type="date" name="purchase" class="form-control"></div><br>
    <div class="form-group"><label>Next service due</label><input type="date" name="next" class="form-control"></div><br>
    <button class="btn btn-primary btn-full">Add</button></form></div></div><?php endif; ?>
<div class="card" <?= $isAdmin ? '' : 'style="grid-column:1/-1"' ?>><div class="table-wrapper"><table>
<thead><tr><th>Equipment</th><th>Condition</th><th>Last service</th><th>Next service</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $d = $r['NEXT_SERVICE'] ? days_until($r['NEXT_SERVICE']) : null; ?>
<tr><td><strong><?= htmlspecialchars($r['NAME']) ?></strong><div class="td-muted" style="font-size:12px"><?= htmlspecialchars($r['CATEGORY'] ?? '') ?><?= $r['PURCHASE_DATE'] ? ' · bought ' . date('M Y', strtotime($r['PURCHASE_DATE'])) : '' ?></div></td>
  <td><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="condition"><input type="hidden" name="id" value="<?= $r['EQID'] ?>">
    <select name="cond" class="form-control" style="width:auto;padding:4px" onchange="this.form.submit()"><?php foreach ($conds as $c): ?><option value="<?= $c ?>" <?= $r['CONDITION_STATUS'] === $c ? 'selected' : '' ?>><?= str_replace('_', ' ', $c) ?></option><?php endforeach; ?></select></form></td>
  <td class="td-muted"><?= $r['LAST_SERVICE'] ? date('d M Y', strtotime($r['LAST_SERVICE'])) : '—' ?></td>
  <td><?php if ($d === null): ?>—<?php elseif ($d < 0): ?><span class="badge badge-red">Overdue <?= abs($d) ?>d</span><?php elseif ($d <= 14): ?><span class="badge badge-amber">In <?= $d ?>d</span><?php else: ?><span class="td-muted"><?= date('d M Y', strtotime($r['NEXT_SERVICE'])) ?></span><?php endif; ?></td>
  <td><div style="display:flex;gap:6px"><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="serviced"><input type="hidden" name="id" value="<?= $r['EQID'] ?>"><input type="hidden" name="months" value="3"><button class="btn btn-green btn-sm" title="Mark serviced (next in 3 months)">✔ Serviced</button></form>
  <?php if ($isAdmin): ?><form method="POST" onsubmit="return confirm('Remove this equipment?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['EQID'] ?>"><button class="btn btn-danger btn-sm">🗑</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div></div>
</div>
<?php include 'includes/footer.php'; ?>
