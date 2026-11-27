<?php
/** index.php — Staff login (hashed passwords + roles) */
session_start();
if (isset($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit(); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'db.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT AID, USERNAME, PASSWORD, ROLE FROM ADMIN WHERE USERNAME=?");
        $stmt->bind_param("s", $username); $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc(); $stmt->close();
        $ok = false;
        if ($u) {
            if (password_verify($password, $u['PASSWORD'])) $ok = true;
            elseif (hash_equals($u['PASSWORD'], $password)) {      // legacy plain-text → upgrade to hash
                $ok = true; $h = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE ADMIN SET PASSWORD=? WHERE AID=?");
                $up->bind_param("si", $h, $u['AID']); $up->execute(); $up->close();
            }
        }
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $u['AID']; $_SESSION['admin_name'] = $u['USERNAME']; $_SESSION['role'] = $u['ROLE'];
            log_activity('LOGIN', 'Signed in');
            header("Location: dashboard.php"); exit();
        }
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Login — IronForge GMS</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:wght@600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css"></head><body>
<div class="login-page"><div class="login-card">
  <div class="login-logo"><span class="logo-icon">🏋️</span><h1>IronForge</h1><p>Gym Management System</p></div>
  <p class="login-form-title">Sign in to your staff account</p>
  <?php if ($error): ?><div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST" autocomplete="off" novalidate>
    <div class="form-group" style="margin-bottom:16px"><label for="username">Username</label>
      <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autocomplete="username"></div>
    <div class="form-group" style="margin-bottom:24px"><label for="password">Password</label>
      <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password"></div>
    <button type="submit" class="btn btn-primary btn-full">🔓 Login to Dashboard</button>
  </form>
  <p style="text-align:center;margin-top:20px"><a href="member_login.php" class="text-accent">🙋 Member? Open the member portal →</a></p>
  <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:20px">IronForge GMS &copy; <?= date('Y') ?></p>
</div></div></body></html>
