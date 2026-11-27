<?php
/**
 * view_members.php — List all members with search, filter, and actions
 */
session_start();
require 'db.php';

$pageTitle = 'Members';
$activeNav = 'members';

// ---- Filters ----
$search  = sanitize($_GET['search']  ?? '');
$status  = sanitize($_GET['status']  ?? '');
$planId  = (int)($_GET['plan'] ?? 0);

// Build WHERE clause
$where = "WHERE 1=1";
if ($search !== '') {
    $where .= " AND (M.NAME LIKE '%$search%' OR M.MPHONE LIKE '%$search%')";
}
if ($status === 'active') {
    $where .= " AND M.END_DATE >= CURDATE()";
} elseif ($status === 'expired') {
    $where .= " AND M.END_DATE < CURDATE()";
} elseif ($status === 'expiring') {
    $where .= " AND M.END_DATE >= CURDATE() AND M.END_DATE <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
}
if ($planId > 0) {
    $where .= " AND M.PLID = $planId";
}

$members = $conn->query("
    SELECT M.MID, M.NAME, M.GENDER, M.AGE, M.MPHONE, M.START_DATE, M.END_DATE,
           P.PLAN_NAME, P.FEES_INR_MONTH,
           T.NAME AS TNAME
    FROM MEMBERS M
    LEFT JOIN PLANS   P ON M.PLID = P.PLID
    LEFT JOIN TRAINER T ON M.TID  = T.TID
    $where
    ORDER BY M.MID DESC
");

$plans = $conn->query("SELECT PLID, PLAN_NAME FROM PLANS ORDER BY PLAN_NAME");

$totalCount = $members->num_rows;

include 'includes/header.php';
?>

<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px">
  <div>
    <h1>👥 Members</h1>
    <p><?= $totalCount ?> member<?= $totalCount !== 1 ? 's' : '' ?> found</p>
  </div>
  <a href="add_member.php" class="btn btn-primary">➕ Add Member</a>
</div>

<?php show_flash(); ?>

<!-- ===== FILTER BAR ===== -->
<form method="GET" style="margin-bottom:20px">
  <div class="filter-bar">
    <input
      type="text"
      name="search"
      class="search-input"
      placeholder="Search by name or phone..."
      value="<?= htmlspecialchars($search) ?>"
    >

    <select name="status" class="form-control" style="width:auto;min-width:150px">
      <option value="">All Status</option>
      <option value="active"   <?= $status==='active'   ? 'selected':'' ?>>✅ Active</option>
      <option value="expired"  <?= $status==='expired'  ? 'selected':'' ?>>❌ Expired</option>
      <option value="expiring" <?= $status==='expiring' ? 'selected':'' ?>>⚠️ Expiring Soon</option>
    </select>

    <select name="plan" class="form-control" style="width:auto;min-width:160px">
      <option value="">All Plans</option>
      <?php while ($p = $plans->fetch_assoc()): ?>
        <option value="<?= $p['PLID'] ?>" <?= $planId == $p['PLID'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($p['PLAN_NAME']) ?>
        </option>
      <?php endwhile; ?>
    </select>

    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <?php if ($search || $status || $planId): ?>
      <a href="view_members.php" class="btn btn-outline">✕ Clear</a>
    <?php endif; ?>
  </div>
</form>

<!-- ===== MEMBERS TABLE ===== -->
<div class="card">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Member</th>
          <th>Phone</th>
          <th>Age / Gender</th>
          <th>Plan</th>
          <th>Trainer</th>
          <th>Start</th>
          <th>Expiry</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($totalCount > 0): ?>
          <?php while ($row = $members->fetch_assoc()): ?>
            <tr>
              <td class="td-muted"><?= $row['MID'] ?></td>
              <td>
                <div class="member-name-cell">
                  <div class="avatar"><?= strtoupper(substr($row['NAME'],0,1)) ?></div>
                  <div>
                    <div><?= htmlspecialchars($row['NAME']) ?></div>
                  </div>
                </div>
              </td>
              <td class="td-muted"><?= htmlspecialchars($row['MPHONE']) ?></td>
              <td class="td-muted"><?= $row['AGE'] ?> / <?= $row['GENDER'] ?></td>
              <td>
                <span class="badge badge-blue"><?= htmlspecialchars($row['PLAN_NAME']) ?></span>
              </td>
              <td class="td-muted"><?= $row['TNAME'] ? htmlspecialchars($row['TNAME']) : '<span style="color:var(--text-muted)">—</span>' ?></td>
              <td class="td-muted"><?= date('d M Y', strtotime($row['START_DATE'])) ?></td>
              <td class="td-muted">
                <?php
                  $days = days_until($row['END_DATE']);
                  $cls  = $days < 0 ? 'expiry-expired' : ($days <= 7 ? 'expiry-soon' : 'expiry-ok');
                ?>
                <span class="<?= $cls ?>"><?= date('d M Y', strtotime($row['END_DATE'])) ?></span>
              </td>
              <td><?= expiry_badge($row['END_DATE']) ?></td>
              <td>
                <div style="display:flex;gap:6px">
                  <a href="member_detail.php?id=<?= $row['MID'] ?>" class="btn btn-outline btn-sm" title="View">👁</a>
                  <?php if (in_array(current_role(), ['admin','receptionist'])): ?><a href="edit_member.php?id=<?= $row['MID'] ?>" class="btn btn-outline btn-sm" title="Edit">✏️</a>
                  <a href="renew.php?mid=<?= $row['MID'] ?>" class="btn btn-outline btn-sm" title="Renew / Freeze">🔄</a><?php endif; ?>
                  <?php if (current_role() === 'admin'): ?>
                  <form method="POST" action="delete_member.php" style="display:inline" onsubmit="return confirm('Delete this member? This cannot be undone.')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $row['MID'] ?>">
                    <button class="btn btn-danger btn-sm" title="Delete">🗑</button></form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="10">
              <div class="empty-state">
                <span class="empty-icon">🔍</span>
                <p>No members found matching your criteria.</p>
                <a href="add_member.php" class="btn btn-primary" style="margin-top:14px">➕ Add First Member</a>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
