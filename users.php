<?php
/** users.php — Staff accounts & roles (admin only) */
session_start(); require 'db.php';
require_role(['admin']);
$pageTitle = 'Staff Users'; $activeNav = 'users';
$roles = ['admin', 'receptionist', 'trainer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check('users.php');
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? ''; $r = $_POST['role'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $u) || strlen($p) < 6 || !in_array($r, $roles, true)) set_flash('error', 'Username 3-30 letters/digits/_, password min 6 chars, valid role required.');
        else { $h = password_hash($p, PASSWORD_DEFAULT); $s = $conn->prepare("INSERT INTO ADMIN (USERNAME,PASSWORD,ROLE) VALUES (?,?,?)"); $s->bind_param("sss", $u, $h, $r);
               if ($s->execute()) { log_activity('USER_ADD', "$u ($r)"); set_flash('success', "User $u created."); } else set_flash('error', 'Username already exists.'); $s->close(); }
    } elseif ($act === 'delete') {
        $id = (int)$_POST['id'];
        if ($id == $_SESSION['admin_id']) set_flash('error', "You can't delete your own account.");
        else { $s = $conn->prepare("DELETE FROM ADMIN WHERE AID=?"); $s->bind_param("i", $id); $s->execute(); $s->close(); log_activity('USER_DELETE', "User #$id"); set_flash('success', 'User deleted.'); }
    } elseif ($act === 'reset') {
        $id = (int)$_POST['id']; $p = $_POST['password'] ?? '';
        if (strlen($p) < 6) set_flash('error', 'Password must be at least 6 characters.');
        else { $h = password_hash($p, PASSWORD_DEFAULT); $s = $conn->prepare("UPDATE ADMIN SET PASSWORD=? WHERE AID=?"); $s->bind_param("si", $h, $id); $s->execute(); $s->close(); log_activity('USER_RESET', "User #$id"); set_flash('success', 'Password reset.'); }
    }
    redirect('users.php');
}
$users = $conn->query("SELECT AID, USERNAME, ROLE, CREATED_AT FROM ADMIN ORDER BY AID")->fetch_all(MYSQLI_ASSOC);
include 'includes/header.php';
?>
<div class="page-header"><h1>🔐 Staff Users & Roles</h1><p>Admin: everything · Receptionist: members, attendance, payments · Trainer: view members, attendance, workout plans, progress</p></div>
<?php show_flash(); ?>
<div class="grid-side">
  <div class="card"><div class="card-header"><h2>➕ New user</h2></div><div class="card-body"><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="form-group"><label>Username</label><input name="username" class="form-control" required></div><br>
    <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" minlength="6" required></div><br>
    <div class="form-group"><label>Role</label><select name="role" class="form-control"><?php foreach ($roles as $r): ?><option><?= $r ?></option><?php endforeach; ?></select></div><br>
    <button class="btn btn-primary btn-full">Create</button></form></div></div>
  <div class="card"><div class="table-wrapper"><table><thead><tr><th>User</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($users as $u): ?><tr><td><?= htmlspecialchars($u['USERNAME']) ?></td><td><span class="badge badge-amber"><?= $u['ROLE'] ?></span></td><td class="td-muted"><?= date('d M Y', strtotime($u['CREATED_AT'])) ?></td>
    <td><div style="display:flex;gap:6px"><form method="POST" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $u['AID'] ?>"><input type="password" name="password" class="form-control" style="width:120px;padding:4px 8px" placeholder="New password" minlength="6" required><button class="btn btn-outline btn-sm">Reset</button></form>
    <?php if ($u['AID'] != $_SESSION['admin_id']): ?><form method="POST" onsubmit="return confirm('Delete user?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['AID'] ?>"><button class="btn btn-danger btn-sm">🗑</button></form><?php endif; ?></div></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
</div>
<?php include 'includes/footer.php'; ?>
