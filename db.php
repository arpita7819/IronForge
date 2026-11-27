<?php
/**
 * db.php — DB connection, auth guard, and shared helpers (v2)
 */
if (session_status() === PHP_SESSION_NONE) session_start();

try {
    $conn = new mysqli("localhost", "root", "Arpita@123", "gym_db");   // edit credentials here if needed
    $__connErr = $conn->connect_error;
} catch (mysqli_sql_exception $e) { $__connErr = $e->getMessage(); }   // PHP 8.1+ throws instead of returning an error
if ($__connErr) {
    die("<div style='font-family:sans-serif;padding:40px;background:#0d0f14;color:#e8453c;'>
         <h2>Database Connection Failed</h2><p>" . htmlspecialchars($__connErr) . "</p>
         <p style='color:#8a8fa8;font-size:13px'>Ensure MySQL is running and <strong>gym_db</strong> exists (import gym_db.sql).</p></div>");
}
$conn->set_charset("utf8mb4");

const QR_SALT = 'ironforge-change-this-secret';   // change before real use

// ---------- Basic helpers ----------
function sanitize($data) { global $conn; return $conn->real_escape_string(trim((string)$data)); }
function redirect(string $url): void { header("Location: $url"); exit(); }

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $icon = ['success' => '✅', 'error' => '❌', 'info' => 'ℹ️'][$f['type']] ?? 'ℹ️';
        echo "<div class='alert alert-{$f['type']}'>{$icon} " . htmlspecialchars($f['message']) . "</div>";
        unset($_SESSION['flash']);
    }
}
function days_until(string $dateStr): int {
    $diff = (new DateTime('today'))->diff(new DateTime($dateStr));
    return $diff->invert ? -$diff->days : $diff->days;
}
function expiry_badge(string $endDate): string {
    $days = days_until($endDate);
    if ($days < 0)  return "<span class='badge badge-red'>Expired</span>";
    if ($days <= 7) return "<span class='badge badge-amber'>Expires in {$days}d</span>";
    return "<span class='badge badge-green'>Active</span>";
}

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_ok(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }
function csrf_check(string $back = 'dashboard.php'): void {
    if (!csrf_ok()) { set_flash('error', 'Security token expired. Please try again.'); redirect($back); }
}

// ---------- Roles & activity log ----------
function current_role(): string { return $_SESSION['role'] ?? ''; }
function require_role(array $roles): void {
    if (!in_array(current_role(), $roles, true)) {
        set_flash('error', 'Access denied: your role cannot open that page.');
        redirect('dashboard.php');
    }
}
function log_activity(string $action, string $detail = ''): void {
    global $conn;
    $u = $_SESSION['admin_name'] ?? 'system';
    $s = $conn->prepare("INSERT INTO ACTIVITY_LOG (USERNAME, ACTION, DETAIL) VALUES (?,?,?)");
    $s->bind_param("sss", $u, $action, $detail);
    $s->execute(); $s->close();
}

// ---------- WhatsApp & QR ----------
function wa_link(string $phone, string $msg): string {
    return 'https://wa.me/91' . preg_replace('/\D/', '', $phone) . '?text=' . rawurlencode($msg);
}
function qr_payload(int $mid): string { return 'IFG-' . $mid . '-' . substr(hash('sha256', $mid . QR_SALT), 0, 8); }
function qr_parse(string $code): int {
    if (preg_match('/^IFG-(\d+)-([a-f0-9]{8})$/', trim($code), $m)
        && hash_equals(substr(hash('sha256', $m[1] . QR_SALT), 0, 8), $m[2])) return (int)$m[1];
    return 0;
}

// ---------- Gamification ----------
function streak_bonus(int $run): int {
    return ($run >= 3 ? 15 : 0) + ($run >= 7 ? 50 : 0) + ($run >= 14 ? 100 : 0) + ($run >= 30 ? 300 : 0);
}
/** $dates = list of 'Y-m-d' on which the member was Present. */
function gamify(array $dates): array {
    $dates = array_values(array_unique($dates)); sort($dates);
    $count = count($dates); $pts = $count * 10; $best = 0; $run = 0; $prev = null;
    foreach ($dates as $d) {
        $t = strtotime($d);
        if ($prev !== null && round(($t - $prev) / 86400) == 1) $run++;
        else { $pts += streak_bonus($run); $run = 1; }
        $best = max($best, $run); $prev = $t;
    }
    $pts += streak_bonus($run);
    $current = 0;
    if ($prev !== null && round((strtotime('today') - $prev) / 86400) <= 1) $current = $run;
    $level = level_for($pts);
    $badges = [];
    if ($count >= 1)   $badges[] = ['🌱', 'First Rep'];
    if ($best >= 3)    $badges[] = ['⚡', '3-Day Spark'];
    if ($best >= 7)    $badges[] = ['🔥', '7-Day Streak'];
    if ($best >= 30)   $badges[] = ['🏆', '30-Day Warrior'];
    if ($count >= 25)  $badges[] = ['💪', '25 Visits'];
    if ($count >= 100) $badges[] = ['👑', 'Century Club'];
    return compact('count', 'pts', 'best', 'current', 'level', 'badges');
}
function level_for(int $pts): array {
    if ($pts >= 700) return ['Legend', '👑', null];
    if ($pts >= 300) return ['Beast', '🦁', 700];
    if ($pts >= 100) return ['Warrior', '⚔️', 300];
    return ['Rookie', '🥉', 100];
}
function present_dates(int $mid): array {
    global $conn;
    $s = $conn->prepare("SELECT ATTENDANCE_DATE FROM ATTENDANCE WHERE MID=? AND MARK='P'");
    $s->bind_param("i", $mid); $s->execute();
    $out = array_column($s->get_result()->fetch_all(MYSQLI_ASSOC), 'ATTENDANCE_DATE');
    $s->close(); return $out;
}

// ---------- Auth guard (every page except these) ----------
$__public = ['index.php', 'login.php', 'logout.php', 'member_login.php', 'portal.php'];
if (!in_array(basename($_SERVER['SCRIPT_NAME']), $__public, true) && !isset($_SESSION['admin_id'])) {
    redirect('index.php');
}
