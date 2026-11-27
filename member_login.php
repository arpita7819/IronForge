<?php
/** member_login.php — Member self-service portal login (phone + password; default password = phone) */
session_start(); require 'db.php';
if (isset($_SESSION['member_id'])) redirect('portal.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? ''); $pw = $_POST['password'] ?? '';
    $s = $conn->prepare("SELECT MID, NAME, MPHONE, PASSWORD FROM MEMBERS WHERE MPHONE=? LIMIT 1");
    $s->bind_param("s", $phone); $s->execute(); $m = $s->get_result()->fetch_assoc(); $s->close();
    $ok = $m && ($m['PASSWORD'] ? password_verify($pw, $m['PASSWORD']) : hash_equals($m['MPHONE'], $pw));
    if ($ok) { session_regenerate_id(true); $_SESSION['member_id'] = $m['MID']; $_SESSION['member_name'] = $m['NAME']; redirect('portal.php'); }
    $error = 'Invalid phone number or password.';
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Member Login — IronForge</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:wght@600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css"></head><body>
<div class="login-page"><div class="login-card">
  <div class="login-logo"><span class="logo-icon">🙋</span><h1>Member Portal</h1><p>IronForge Gym</p></div>
  <?php if ($error): ?><div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST" novalidate>
    <div class="form-group" style="margin-bottom:16px"><label>Registered mobile number</label><input class="form-control" name="phone" inputmode="numeric" maxlength="10" required></div>
    <div class="form-group" style="margin-bottom:24px"><label>Password</label><input class="form-control" type="password" name="password" required>
      <div class="td-muted" style="font-size:12px;margin-top:4px">First time? Your password is your mobile number — change it inside the portal.</div></div>
    <button class="btn btn-primary btn-full">Sign in</button></form>
  <p style="text-align:center;margin-top:20px"><a href="index.php" class="td-muted">← Staff login</a></p>
</div></div></body></html>
