<?php
/**
 * add_member.php — Add a new gym member
 * Fixed: SQL injection via prepared statements, input validation, proper end date calc.
 */
session_start();
require 'db.php';
require_role(['admin','receptionist']);

$pageTitle = 'Add Member';
$activeNav = 'add_member';

$errors = [];
$old    = [];  // Preserve form values on error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;

    // ---- Validation ----
    $name   = trim($_POST['name']   ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $age    = (int)($_POST['age']   ?? 0);
    $phone  = trim($_POST['phone']  ?? '');
    $plid   = (int)($_POST['plid']  ?? 0);
    $start  = trim($_POST['start']  ?? '');
    $tid    = ($_POST['tid'] === '' || $_POST['tid'] === '0') ? null : (int)$_POST['tid'];

    if ($name === '')            $errors[] = 'Member name is required.';
    if (strlen($name) < 2)      $errors[] = 'Name must be at least 2 characters.';
    if (!in_array($gender, ['M','F','Other'])) $errors[] = 'Please select a valid gender.';
    if ($age < 14 || $age > 100) $errors[] = 'Age must be between 14 and 100.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) $errors[] = 'Enter a valid 10-digit Indian mobile number.';
    if ($plid < 1)               $errors[] = 'Please select a membership plan.';
    if ($start === '')           $errors[] = 'Start date is required.';
    if ($start !== '' && strtotime($start) === false) $errors[] = 'Invalid start date.';

    if (empty($errors)) {
        // Fetch plan duration
        $stmt = $conn->prepare("SELECT DURATION_MONTH FROM PLANS WHERE PLID=?");
        $stmt->bind_param("i", $plid);
        $stmt->execute();
        $planData = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$planData) {
            $errors[] = 'Selected plan not found.';
        } else {
            $duration = (int)$planData['DURATION_MONTH'];
            $end = date('Y-m-d', strtotime("+$duration months", strtotime($start)));

            // Insert member using prepared statement
            $stmt = $conn->prepare("
                INSERT INTO MEMBERS (NAME, GENDER, AGE, MPHONE, TID, PLID, START_DATE, END_DATE)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssisisss", $name, $gender, $age, $phone, $tid, $plid, $start, $end);

            if ($stmt->execute()) {
                $stmt->close();
                log_activity('MEMBER_ADD', $name);
                set_flash('success', "Member \"$name\" added successfully! Membership valid until $end.");
                redirect('dashboard.php');
            } else {
                $errors[] = 'Database error: Could not add member. Please try again.';
                $stmt->close();
            }
        }
    }
}

// Fetch trainers and plans for dropdowns
$trainers = $conn->query("SELECT TID, NAME, SPECIALIZATION FROM TRAINER ORDER BY NAME");
$plans    = $conn->query("SELECT PLID, PLAN_NAME, FEES_INR_MONTH, DURATION_MONTH FROM PLANS ORDER BY FEES_INR_MONTH");

include 'includes/header.php';
?>

<div class="page-header">
  <h1>➕ Add New Member</h1>
  <p>Register a new gym member and assign their plan</p>
</div>

<!-- Errors -->
<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    ❌ <strong>Please fix the following:</strong>
    <ul style="margin-top:6px;margin-left:16px">
      <?php foreach ($errors as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>Member Details</h2>
  </div>
  <div class="card-body">
    <form method="POST" novalidate>

      <div class="form-grid">

        <!-- Name -->
        <div class="form-group span-2">
          <label for="name">Full Name *</label>
          <input type="text" id="name" name="name" class="form-control"
                 placeholder="e.g. Rahul Sharma"
                 value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
        </div>

        <!-- Gender -->
        <div class="form-group">
          <label for="gender">Gender *</label>
          <select id="gender" name="gender" class="form-control">
            <option value="">-- Select --</option>
            <?php foreach (['M' => 'Male', 'F' => 'Female', 'Other' => 'Other'] as $val => $lbl): ?>
              <option value="<?= $val ?>" <?= (($old['gender'] ?? '') === $val) ? 'selected' : '' ?>>
                <?= $lbl ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Age -->
        <div class="form-group">
          <label for="age">Age *</label>
          <input type="number" id="age" name="age" class="form-control"
                 min="14" max="100" placeholder="18"
                 value="<?= htmlspecialchars($old['age'] ?? '') ?>" required>
        </div>

        <!-- Phone -->
        <div class="form-group">
          <label for="phone">Mobile Number *</label>
          <input type="tel" id="phone" name="phone" class="form-control"
                 placeholder="9XXXXXXXXX" maxlength="10"
                 value="<?= htmlspecialchars($old['phone'] ?? '') ?>" required>
        </div>

        <!-- Start Date -->
        <div class="form-group">
          <label for="start">Start Date *</label>
          <input type="date" id="start" name="start" class="form-control"
                 value="<?= htmlspecialchars($old['start'] ?? date('Y-m-d')) ?>" required>
        </div>

        <!-- Trainer -->
        <div class="form-group span-2">
          <label for="tid">Assign Trainer (optional)</label>
          <select id="tid" name="tid" class="form-control">
            <option value="">No Trainer</option>
            <?php while ($t = $trainers->fetch_assoc()): ?>
              <option value="<?= $t['TID'] ?>"
                <?= (($old['tid'] ?? '') == $t['TID']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['NAME']) ?>
                <?= $t['SPECIALIZATION'] ? '— ' . htmlspecialchars($t['SPECIALIZATION']) : '' ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Plan -->
        <div class="form-group span-2">
          <label for="plid">Membership Plan *</label>
          <select id="plid" name="plid" class="form-control" onchange="updatePlanInfo(this)">
            <option value="">-- Select a Plan --</option>
            <?php while ($p = $plans->fetch_assoc()): ?>
              <option value="<?= $p['PLID'] ?>"
                      data-duration="<?= $p['DURATION_MONTH'] ?>"
                      data-price="<?= $p['FEES_INR_MONTH'] ?>"
                <?= (($old['plid'] ?? '') == $p['PLID']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['PLAN_NAME']) ?>
                — ₹<?= number_format($p['FEES_INR_MONTH']) ?>/month
                (<?= $p['DURATION_MONTH'] ?> month<?= $p['DURATION_MONTH'] > 1 ? 's' : '' ?>)
              </option>
            <?php endwhile; ?>
          </select>
          <!-- Plan info hint -->
          <div id="planInfo" style="margin-top:8px;font-size:13px;color:var(--text-muted)"></div>
        </div>

      </div><!-- /.form-grid -->

      <hr class="divider">

      <div style="display:flex;gap:12px;justify-content:flex-end">
        <a href="dashboard.php" class="btn btn-outline">⬅ Cancel</a>
        <button type="submit" class="btn btn-primary">✅ Add Member</button>
      </div>

    </form>
  </div>
</div>

<script>
function updatePlanInfo(sel) {
    var opt = sel.options[sel.selectedIndex];
    var infoEl = document.getElementById('planInfo');
    if (!opt.value) { infoEl.textContent = ''; return; }

    var duration = opt.getAttribute('data-duration');
    var price    = opt.getAttribute('data-price');
    var startEl  = document.getElementById('start');
    var startVal = startEl.value;

    var endText = '';
    if (startVal) {
        var startDate = new Date(startVal);
        startDate.setMonth(startDate.getMonth() + parseInt(duration));
        endText = ' → Ends on ' + startDate.toLocaleDateString('en-IN', {day:'numeric',month:'short',year:'numeric'});
    }
    infoEl.innerHTML =
        '💡 Duration: <strong style="color:var(--accent)">' + duration + ' month' + (duration > 1 ? 's' : '') + '</strong>' +
        '  |  Total: <strong style="color:var(--accent)">₹' + parseInt(price).toLocaleString('en-IN') + '</strong>' +
        '<span style="color:var(--green)">' + endText + '</span>';
}

// Recalculate when start date changes
document.getElementById('start').addEventListener('change', function() {
    var sel = document.getElementById('plid');
    if (sel.value) updatePlanInfo(sel);
});
</script>

<?php include 'includes/footer.php'; ?>
