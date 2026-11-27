<?php
/**
 * plans.php — Manage membership plans (add, edit, delete)
 */
session_start();
require 'db.php';
require_role(['admin']);

$pageTitle = 'Membership Plans';
$activeNav = 'plans';

$errors      = [];
$editPlan    = null;

// ---- Handle DELETE ----
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $check = $conn->prepare("SELECT COUNT(*) AS c FROM MEMBERS WHERE PLID=?");
    $check->bind_param("i", $delId);
    $check->execute();
    $cnt = $check->get_result()->fetch_assoc()['c'];
    $check->close();

    if ($cnt > 0) {
        set_flash('error', "Cannot delete: $cnt member(s) are on this plan.");
    } else {
        $del = $conn->prepare("DELETE FROM PLANS WHERE PLID=?");
        $del->bind_param("i", $delId);
        $del->execute();
        $del->close();
        set_flash('success', 'Plan deleted successfully.');
    }
    redirect('plans.php');
}

// ---- Load plan for editing ----
if (isset($_GET['edit'])) {
    $editId  = (int)$_GET['edit'];
    $estmt   = $conn->prepare("SELECT * FROM PLANS WHERE PLID=?");
    $estmt->bind_param("i", $editId);
    $estmt->execute();
    $editPlan = $estmt->get_result()->fetch_assoc();
    $estmt->close();
}

// ---- Handle POST (Add / Edit) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['plan_name'] ?? '');
    $fees     = (float)($_POST['fees']   ?? 0);
    $duration = (int)($_POST['duration'] ?? 0);
    $plid     = (int)($_POST['plid']     ?? 0);

    if ($name === '')    $errors[] = 'Plan name is required.';
    if ($fees <= 0)      $errors[] = 'Fees must be greater than 0.';
    if ($duration < 1)   $errors[] = 'Duration must be at least 1 month.';

    if (empty($errors)) {
        if ($plid > 0) {
            $stmt = $conn->prepare("UPDATE PLANS SET PLAN_NAME=?, FEES_INR_MONTH=?, DURATION_MONTH=? WHERE PLID=?");
            $stmt->bind_param("sdii", $name, $fees, $duration, $plid);
            $msg = "Plan \"$name\" updated.";
        } else {
            $stmt = $conn->prepare("INSERT INTO PLANS (PLAN_NAME, FEES_INR_MONTH, DURATION_MONTH) VALUES (?,?,?)");
            $stmt->bind_param("sdi", $name, $fees, $duration);
            $msg = "Plan \"$name\" created.";
        }
        if ($stmt->execute()) {
            $stmt->close();
            set_flash('success', $msg);
            redirect('plans.php');
        } else {
            $errors[] = 'Database error. Please try again.';
            $stmt->close();
        }
    } else {
        // Keep edit context on error
        if ($plid > 0) $editPlan = ['PLID'=>$plid,'PLAN_NAME'=>$name,'FEES_INR_MONTH'=>$fees,'DURATION_MONTH'=>$duration];
    }
}

// ---- Fetch all plans with member count ----
$plans = $conn->query("
    SELECT P.*, COUNT(M.MID) AS member_count,
           SUM(CASE WHEN M.END_DATE >= CURDATE() THEN 1 ELSE 0 END) AS active_count
    FROM PLANS P
    LEFT JOIN MEMBERS M ON P.PLID = M.PLID
    GROUP BY P.PLID, P.PLAN_NAME, P.FEES_INR_MONTH, P.DURATION_MONTH, P.CREATED_AT
    ORDER BY P.FEES_INR_MONTH ASC
");

include 'includes/header.php';
?>

<div class="page-header">
  <h1>📦 Membership Plans</h1>
  <p>Create and manage gym subscription plans</p>
</div>

<?php show_flash(); ?>

<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

  <!-- ===== ADD / EDIT FORM ===== -->
  <div class="card">
    <div class="card-header">
      <h2><?= $editPlan ? '✏️ Edit Plan' : '➕ New Plan' ?></h2>
      <?php if ($editPlan): ?>
        <a href="plans.php" class="btn btn-outline btn-sm">✕ Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          ❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?php if ($editPlan): ?>
          <input type="hidden" name="plid" value="<?= $editPlan['PLID'] ?>">
        <?php endif; ?>

        <div class="form-group" style="margin-bottom:14px">
          <label>Plan Name *</label>
          <input type="text" name="plan_name" class="form-control"
                 placeholder="e.g. Premium Half Year"
                 value="<?= htmlspecialchars($editPlan['PLAN_NAME'] ?? '') ?>" required>
        </div>

        <div class="form-group" style="margin-bottom:14px">
          <label>Monthly Fees (₹) *</label>
          <input type="number" name="fees" class="form-control"
                 min="1" step="0.01" placeholder="999.00"
                 value="<?= htmlspecialchars($editPlan['FEES_INR_MONTH'] ?? '') ?>"
                 oninput="calcPlanTotal()" required>
        </div>

        <div class="form-group" style="margin-bottom:14px">
          <label>Duration (Months) *</label>
          <input type="number" name="duration" class="form-control"
                 min="1" max="24" placeholder="3"
                 value="<?= htmlspecialchars($editPlan['DURATION_MONTH'] ?? '') ?>"
                 oninput="calcPlanTotal()" required>
        </div>

        <!-- Live total display -->
        <div style="background:var(--bg-input);border:1px solid var(--border);border-radius:var(--radius);
                    padding:14px 16px;margin-bottom:20px">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">
            Total Plan Value
          </div>
          <div id="planTotal" style="font-family:var(--font-display);font-size:26px;font-weight:900;
               color:var(--accent);letter-spacing:-1px">₹0</div>
          <div id="planBreakdown" style="font-size:12px;color:var(--text-muted);margin-top:3px"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-full">
          <?= $editPlan ? '💾 Save Changes' : '➕ Create Plan' ?>
        </button>
      </form>
    </div>
  </div>

  <!-- ===== PLANS LIST ===== -->
  <div class="card">
    <div class="card-header">
      <h2>All Plans</h2>
      <span class="badge badge-amber"><?= $plans->num_rows ?> plan<?= $plans->num_rows !== 1 ? 's' : '' ?></span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Plan Name</th>
            <th>Fees / Month</th>
            <th>Duration</th>
            <th>Total Value</th>
            <th>Members</th>
            <th>Active</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($plans->num_rows > 0):
            $plans->data_seek(0);
            $colors = ['badge-amber','badge-blue','badge-green','badge-red'];
            $ci = 0;
            while ($p = $plans->fetch_assoc()):
              $total = $p['FEES_INR_MONTH'] * $p['DURATION_MONTH'];
          ?>
            <tr>
              <td class="td-muted"><?= $p['PLID'] ?></td>
              <td>
                <span class="badge <?= $colors[$ci % 4] ?>">
                  <?= htmlspecialchars($p['PLAN_NAME']) ?>
                </span>
                <?php $ci++; ?>
              </td>
              <td style="font-weight:600;color:var(--accent)">
                ₹<?= number_format($p['FEES_INR_MONTH']) ?>
              </td>
              <td class="td-muted">
                <?= $p['DURATION_MONTH'] ?> month<?= $p['DURATION_MONTH'] > 1 ? 's' : '' ?>
              </td>
              <td style="font-weight:600;color:var(--green)">
                ₹<?= number_format($total) ?>
              </td>
              <td>
                <span class="badge badge-blue"><?= $p['member_count'] ?></span>
              </td>
              <td>
                <span class="badge badge-green"><?= $p['active_count'] ?></span>
              </td>
              <td>
                <div style="display:flex;gap:6px">
                  <a href="plans.php?edit=<?= $p['PLID'] ?>" class="btn btn-outline btn-sm">✏️</a>
                  <a href="plans.php?delete=<?= $p['PLID'] ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Delete this plan?')">🗑</a>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8">
              <div class="empty-state">
                <span class="empty-icon">📦</span>
                <p>No plans yet. Create your first plan.</p>
              </div>
            </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function calcPlanTotal() {
    var fees     = parseFloat(document.querySelector('[name="fees"]').value)     || 0;
    var duration = parseInt(document.querySelector('[name="duration"]').value)   || 0;
    var total    = fees * duration;
    document.getElementById('planTotal').textContent =
        '₹' + total.toLocaleString('en-IN', {minimumFractionDigits:0});
    document.getElementById('planBreakdown').textContent =
        duration > 0 && fees > 0
            ? '₹' + fees.toLocaleString('en-IN') + ' × ' + duration + ' month' + (duration > 1 ? 's' : '')
            : '';
}
// Init on load for edit mode
calcPlanTotal();
</script>

<?php include 'includes/footer.php'; ?>
