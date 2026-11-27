<?php
/**
 * payments.php — View all payment records with filters
 */
session_start();
require 'db.php';
require_role(['admin','receptionist']);

$pageTitle = 'Payment History';
$activeNav = 'payment';

// ---- Filters ----
$search   = sanitize($_GET['search']  ?? '');
$month    = (int)($_GET['month']      ?? date('n'));
$year     = (int)($_GET['year']       ?? date('Y'));

$where = "WHERE MONTH(PAY.PAYMENT_DATE)=$month AND YEAR(PAY.PAYMENT_DATE)=$year";
if ($search !== '') {
    $where .= " AND M.NAME LIKE '%$search%'";
}

$payments = $conn->query("
    SELECT PAY.PID, PAY.PAYMENT_DATE,
           PAY.GYM_PAYMENT, PAY.TRAINER_PAYMENT,
           M.MID, M.NAME AS MNAME,
           T.NAME AS TNAME
    FROM PAYMENT PAY
    JOIN MEMBERS M  ON PAY.MID = M.MID
    LEFT JOIN TRAINER T ON PAY.TID = T.TID
    $where
    ORDER BY PAY.PAYMENT_DATE DESC, PAY.PID DESC
");

// Month totals
$totals = $conn->query("
    SELECT
        COALESCE(SUM(GYM_PAYMENT),0)            AS gym_total,
        COALESCE(SUM(IFNULL(TRAINER_PAYMENT,0)),0) AS trainer_total,
        COALESCE(SUM(GYM_PAYMENT + IFNULL(TRAINER_PAYMENT,0)),0) AS grand_total,
        COUNT(*) AS txn_count
    FROM PAYMENT
    WHERE MONTH(PAYMENT_DATE)=$month AND YEAR(PAYMENT_DATE)=$year
")->fetch_assoc();

// Build month/year options
$months = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
           7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
$years = range(date('Y'), date('Y') - 3);

include 'includes/header.php';
?>

<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px">
  <div>
    <h1>💳 Payment History</h1>
    <p><?= $totals['txn_count'] ?> transaction<?= $totals['txn_count'] != 1 ? 's' : '' ?>
       in <?= $months[$month] ?> <?= $year ?></p>
  </div>
  <a href="add_payment.php" class="btn btn-primary">➕ Record Payment</a>
</div>

<?php show_flash(); ?>

<!-- ===== MONTH SUMMARY CARDS ===== -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <div class="stat-card">
    <span class="stat-icon">🧾</span>
    <div class="stat-value" style="font-size:28px"><?= $totals['txn_count'] ?></div>
    <div class="stat-label">Transactions</div>
  </div>
  <div class="stat-card green">
    <span class="stat-icon">🏢</span>
    <div class="stat-value" style="font-size:24px">₹<?= number_format($totals['gym_total']) ?></div>
    <div class="stat-label">Gym Revenue</div>
  </div>
  <div class="stat-card blue">
    <span class="stat-icon">🏅</span>
    <div class="stat-value" style="font-size:24px">₹<?= number_format($totals['trainer_total']) ?></div>
    <div class="stat-label">Trainer Revenue</div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">💰</span>
    <div class="stat-value" style="font-size:24px">₹<?= number_format($totals['grand_total']) ?></div>
    <div class="stat-label">Total Revenue</div>
  </div>
</div>

<!-- ===== FILTER BAR ===== -->
<form method="GET" style="margin-bottom:20px">
  <div class="filter-bar">
    <input type="text" name="search" class="search-input"
           placeholder="Search by member name..."
           value="<?= htmlspecialchars($search) ?>">

    <select name="month" class="form-control" style="width:auto">
      <?php foreach ($months as $m => $label): ?>
        <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>

    <select name="year" class="form-control" style="width:auto">
      <?php foreach ($years as $y): ?>
        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="payments.php" class="btn btn-outline">↺ Reset</a>
  </div>
</form>

<!-- ===== PAYMENTS TABLE ===== -->
<div class="card">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Member</th>
          <th>Trainer</th>
          <th>Gym Payment</th>
          <th>Trainer Payment</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($payments->num_rows > 0): ?>
          <?php
            $grandTotal = 0;
            while ($row = $payments->fetch_assoc()):
              $rowTotal = $row['GYM_PAYMENT'] + ($row['TRAINER_PAYMENT'] ?? 0);
              $grandTotal += $rowTotal;
          ?>
            <tr>
              <td class="td-muted"><?= $row['PID'] ?></td>
              <td class="td-muted"><?= date('d M Y', strtotime($row['PAYMENT_DATE'])) ?></td>
              <td>
                <div class="member-name-cell">
                  <div class="avatar"><?= strtoupper(substr($row['MNAME'],0,1)) ?></div>
                  <div>
                    <div><?= htmlspecialchars($row['MNAME']) ?></div>
                    <div class="td-muted" style="font-size:11px">ID #<?= $row['MID'] ?></div>
                  </div>
                </div>
              </td>
              <td class="td-muted">
                <?= $row['TNAME'] ? htmlspecialchars($row['TNAME']) : '<span style="color:var(--text-muted)">—</span>' ?>
              </td>
              <td style="color:var(--green);font-weight:600">
                ₹<?= number_format($row['GYM_PAYMENT']) ?>
              </td>
              <td class="td-muted">
                <?= $row['TRAINER_PAYMENT'] > 0
                    ? '₹' . number_format($row['TRAINER_PAYMENT'])
                    : '<span style="color:var(--text-muted)">—</span>' ?>
              </td>
              <td style="font-weight:700;color:var(--accent)">
                ₹<?= number_format($rowTotal) ?>
              </td>
            </tr>
          <?php endwhile; ?>

          <!-- Totals row -->
          <tr style="background:var(--bg-secondary);border-top:2px solid var(--border-accent)">
            <td colspan="4" style="font-weight:700;padding:14px 16px;
                font-family:var(--font-display);letter-spacing:1px;text-transform:uppercase;
                color:var(--text-muted);font-size:13px">
              Month Total
            </td>
            <td style="font-weight:700;color:var(--green);padding:14px 16px">
              ₹<?= number_format($totals['gym_total']) ?>
            </td>
            <td style="font-weight:700;color:var(--blue);padding:14px 16px">
              ₹<?= number_format($totals['trainer_total']) ?>
            </td>
            <td style="font-weight:900;color:var(--accent);font-size:16px;
                font-family:var(--font-display);padding:14px 16px">
              ₹<?= number_format($totals['grand_total']) ?>
            </td>
          </tr>

        <?php else: ?>
          <tr><td colspan="7">
            <div class="empty-state">
              <span class="empty-icon">💳</span>
              <p>No payment records found for <?= $months[$month] ?> <?= $year ?>.</p>
              <a href="add_payment.php" class="btn btn-primary" style="margin-top:14px">➕ Record Payment</a>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
