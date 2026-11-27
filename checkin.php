<?php
/** checkin.php — QR kiosk: scan a member QR (or type ID) to check in / check out */
session_start(); require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $out = fn($ok, $msg, $type = '') => print(json_encode(['ok' => $ok, 'msg' => $msg, 'type' => $type]));
    if (!csrf_ok()) { $out(false, 'Session expired — reload the page.'); exit; }
    $code = trim($_POST['code'] ?? '');
    $mid = qr_parse($code);
    if (!$mid && ctype_digit($code)) $mid = (int)$code;            // manual entry by member ID
    if (!$mid) { $out(false, 'Invalid or tampered QR code.'); exit; }

    $s = $conn->prepare("SELECT NAME, END_DATE FROM MEMBERS WHERE MID=?"); $s->bind_param("i", $mid); $s->execute();
    $m = $s->get_result()->fetch_assoc(); $s->close();
    if (!$m) { $out(false, "Member #$mid not found."); exit; }
    if (days_until($m['END_DATE']) < 0) { $out(false, "{$m['NAME']}: membership EXPIRED on " . date('d M Y', strtotime($m['END_DATE']))); exit; }

    $s = $conn->prepare("SELECT AID, MARK, CHECKIN_TIME, CHECKOUT_TIME FROM ATTENDANCE WHERE MID=? AND ATTENDANCE_DATE=CURDATE()");
    $s->bind_param("i", $mid); $s->execute(); $a = $s->get_result()->fetch_assoc(); $s->close();

    if (!$a) {
        $s = $conn->prepare("INSERT INTO ATTENDANCE (MID, ATTENDANCE_DATE, MARK, CHECKIN_TIME) VALUES (?, CURDATE(), 'P', CURTIME())");
        $s->bind_param("i", $mid); $s->execute(); $s->close();
        $out(true, "Welcome, {$m['NAME']}! Checked IN at " . date('h:i A'), 'in');
    } elseif ($a['MARK'] === 'A' || !$a['CHECKIN_TIME']) {
        $s = $conn->prepare("UPDATE ATTENDANCE SET MARK='P', CHECKIN_TIME=CURTIME(), CHECKOUT_TIME=NULL WHERE AID=?");
        $s->bind_param("i", $a['AID']); $s->execute(); $s->close();
        $out(true, "Welcome, {$m['NAME']}! Checked IN at " . date('h:i A'), 'in');
    } elseif (!$a['CHECKOUT_TIME']) {
        $s = $conn->prepare("UPDATE ATTENDANCE SET CHECKOUT_TIME=CURTIME() WHERE AID=?");
        $s->bind_param("i", $a['AID']); $s->execute(); $s->close();
        $out(true, "Good workout, {$m['NAME']}! Checked OUT at " . date('h:i A'), 'out');
    } else {
        $out(false, "{$m['NAME']} has already completed today's session.");
    }
    exit;
}

$inside = $conn->query("SELECT M.NAME, A.CHECKIN_TIME FROM ATTENDANCE A JOIN MEMBERS M ON A.MID=M.MID
  WHERE A.ATTENDANCE_DATE=CURDATE() AND A.MARK='P' AND A.CHECKIN_TIME IS NOT NULL AND A.CHECKOUT_TIME IS NULL ORDER BY A.CHECKIN_TIME")->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'QR Check-in Kiosk'; $activeNav = 'checkin';
include 'includes/header.php';
?>
<div class="page-header"><h1>📷 QR Check-in Kiosk</h1><p>Scan the member's QR pass (from their profile or portal). First scan = check-in, second = check-out.</p></div>
<div class="grid-2">
  <div class="card"><div class="card-header"><h2>Scanner</h2></div><div class="card-body">
    <div id="reader" style="width:100%;max-width:420px;margin:auto"></div>
    <div id="result" style="margin-top:18px;padding:18px;border-radius:8px;text-align:center;font-size:18px;display:none"></div>
    <hr class="divider">
    <div class="form-group"><label>No camera? Enter Member ID</label>
      <div style="display:flex;gap:8px"><input id="manual" class="form-control" placeholder="e.g. 3" inputmode="numeric">
      <button class="btn btn-primary" onclick="send(document.getElementById('manual').value)">Go</button></div></div>
  </div></div>
  <div class="card"><div class="card-header"><h2>🟢 Inside now</h2><span class="badge badge-green" id="cnt"><?= count($inside) ?></span></div>
    <div class="table-wrapper"><table><tbody>
    <?php foreach ($inside as $i): ?><tr><td><?= htmlspecialchars($i['NAME']) ?></td><td class="td-muted">since <?= date('h:i A', strtotime($i['CHECKIN_TIME'])) ?></td></tr>
    <?php endforeach; if (!$inside): ?><tr><td class="td-muted">Nobody checked in right now.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
var CSRF = <?= json_encode(csrf_token()) ?>, busy = false;
function send(code) {
  code = (code || '').trim(); if (!code || busy) return; busy = true;
  var fd = new FormData(); fd.append('code', code); fd.append('csrf', CSRF);
  fetch('checkin.php', {method:'POST', body: fd}).then(r => r.json()).then(d => {
    var el = document.getElementById('result'); el.style.display = 'block';
    el.style.background = d.ok ? 'rgba(39,201,110,.12)' : 'rgba(232,69,60,.12)';
    el.style.color = d.ok ? 'var(--green)' : 'var(--red)';
    el.textContent = (d.ok ? (d.type === 'in' ? '✅ ' : '👋 ') : '❌ ') + d.msg;
    if (d.ok) setTimeout(() => location.reload(), 2500); else setTimeout(() => { busy = false; }, 2500);
  }).catch(() => { busy = false; });
}
try {
  var scanner = new Html5Qrcode("reader");
  scanner.start({facingMode: "environment"}, {fps: 10, qrbox: 240}, txt => send(txt)).catch(() => {
    document.getElementById('reader').innerHTML = '<p class="td-muted">Camera unavailable (needs HTTPS or localhost). Use manual entry.</p>'; });
} catch (e) {}
</script>
<?php include 'includes/footer.php'; ?>
