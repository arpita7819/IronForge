<?php
/**
 * add_payment.php — Record a gym or trainer payment
 */
session_start();
require 'db.php';
require_role(['admin','receptionist']);

$pageTitle = 'Add Payment';
$activeNav = 'payment';

$errors = [];
$prefillMid = (int)($_GET['mid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid     = (int)($_POST['mid']     ?? 0);
    $gym     = (float)($_POST['gym']   ?? 0);
    $trainer = (float)($_POST['trainer'] ?? 0);
    $tid     = ($_POST['tid'] === '' || $_POST['tid'] === '0') ? null : (int)$_POST['tid'];
    $payDate = trim($_POST['pay_date'] ?? date('Y-m-d'));

    if ($mid < 1)     $errors[] = 'Please select a member.';
    if ($gym <= 0)    $errors[] = 'Gym payment must be greater than 0.';
    if ($payDate === '') $errors[] = 'Payment date is required.';

    if (empty($errors)) {
        // Verify member
        $mStmt = $conn->prepare("SELECT NAME FROM MEMBERS WHERE MID=?");
        $mStmt->bind_param("i", $mid);
        $mStmt->execute();
        $mRow = $mStmt->get_result()->fetch_assoc();
        $mStmt->close();

        if (!$mRow) {
            $errors[] = "Member ID #$mid not found.";
        } else {
            $ins = $conn->prepare("
                INSERT INTO PAYMENT (MID, GYM_PAYMENT, TRAINER_PAYMENT, TID, PAYMENT_DATE)
                VALUES (?, ?, ?, ?, ?)
            ");
            $ins->bind_param("iddis", $mid, $gym, $trainer, $tid, $payDate);
            if ($ins->execute()) {
                $ins->close();
                $newPid = $conn->insert_id; $total = $gym + $trainer;
                log_activity('PAYMENT_ADD', "₹$total from {$mRow['NAME']}");
                set_flash('success', "Payment of ₹" . number_format($total) . " recorded for {$mRow['NAME']}.");
                redirect('receipt.php?pid=' . $newPid);
            } else {
                $errors[] = 'Failed to record payment. Please try again.';
                $ins->close();
            }
        }
    }
}

$members  = $conn->query("SELECT MID, NAME FROM MEMBERS ORDER BY NAME");
$trainers = $conn->query("SELECT TID, NAME FROM TRAINER ORDER BY NAME");

include 'includes/header.php';
?>

<div class="page-header">
  <h1>💳 Record Payment</h1>
  <p>Add a gym or trainer payment entry</p>
</div>

<?php show_flash(); ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-error">❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<div class="card" style="max-width:600px">
  <div class="card-header"><h2>Payment Details</h2></div>
  <div class="card-body">
    <form method="POST" novalidate>

      <div class="form-grid single">

        <!-- Member -->
        <div class="form-group">
          <label for="mid">Member *</label>
          <select id="mid" name="mid" class="form-control" required>
            <option value="">-- Select Member --</option>
            <?php while ($m = $members->fetch_assoc()): ?>
              <option value="<?= $m['MID'] ?>"
                <?= (($prefillMid == $m['MID']) || (($_POST['mid'] ?? 0) == $m['MID'])) ? 'selected' : '' ?>>
                #<?= $m['MID'] ?> — <?= htmlspecialchars($m['NAME']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Payment Date -->
        <div class="form-group">
          <label for="pay_date">Payment Date *</label>
          <input type="date" id="pay_date" name="pay_date" class="form-control"
                 value="<?= htmlspecialchars($_POST['pay_date'] ?? date('Y-m-d')) ?>" required>
        </div>

        <!-- Gym Payment -->
        <div class="form-group">
          <label for="gym">Gym Payment (₹) *</label>
          <input type="number" id="gym" name="gym" class="form-control"
                 min="1" step="0.01" placeholder="0.00"
                 value="<?= htmlspecialchars($_POST['gym'] ?? '') ?>"
                 oninput="calcTotal()" required>
        </div>

        <!-- Trainer Payment -->
        <div class="form-group">
          <label for="trainer">Trainer Payment (₹) <span class="text-muted">(optional)</span></label>
          <input type="number" id="trainer" name="trainer" class="form-control"
                 min="0" step="0.01" placeholder="0.00"
                 value="<?= htmlspecialchars($_POST['trainer'] ?? '') ?>"
                 oninput="calcTotal()">
        </div>

        <!-- Trainer -->
        <div class="form-group">
          <label for="tid">Trainer (if applicable)</label>
          <select id="tid" name="tid" class="form-control">
            <option value="">No Trainer</option>
            <?php while ($t = $trainers->fetch_assoc()): ?>
              <option value="<?= $t['TID'] ?>"
                <?= (($_POST['tid'] ?? '') == $t['TID']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['NAME']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Total display -->
        <div class="form-group">
          <label>Total Payment</label>
          <div id="totalDisplay" style="font-family:var(--font-display);font-size:28px;
               font-weight:900;color:var(--accent);letter-spacing:-1px;padding:6px 0">
            ₹0
          </div>
        </div>

      </div>

      <hr class="divider">
      <div style="display:flex;gap:12px;justify-content:flex-end">
        <a href="dashboard.php" class="btn btn-outline">⬅ Cancel</a>
        <button type="submit" class="btn btn-primary">💾 Record Payment</button>
      </div>

    </form>
  </div>
</div>

<script>
function calcTotal() {
    var gym     = parseFloat(document.getElementById('gym').value)     || 0;
    var trainer = parseFloat(document.getElementById('trainer').value) || 0;
    var total   = gym + trainer;
    document.getElementById('totalDisplay').textContent = '₹' + total.toLocaleString('en-IN');
}
</script>

<?php include 'includes/footer.php'; ?>
