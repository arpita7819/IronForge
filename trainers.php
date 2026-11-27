<?php
/**
 * trainers.php — Manage gym trainers (view, add, edit, delete)
 */
session_start();
require 'db.php';
require_role(['admin']);

$pageTitle = 'Trainers';
$activeNav = 'trainers';

$errors = [];
$editTrainer = null;

// ---- Handle POST (Add / Edit) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name']   ?? '');
    $spec   = trim($_POST['spec']   ?? '');
    $phone  = trim($_POST['phone']  ?? '');
    $tid    = (int)($_POST['tid']   ?? 0);

    if ($name === '')  $errors[] = 'Trainer name is required.';
    if ($phone !== '' && !preg_match('/^[6-9]\d{9}$/', $phone))
        $errors[] = 'Enter a valid 10-digit mobile number.';

    if (empty($errors)) {
        if ($tid > 0) {
            // Edit
            $stmt = $conn->prepare("UPDATE TRAINER SET NAME=?, SPECIALIZATION=?, TPHONE=? WHERE TID=?");
            $stmt->bind_param("sssi", $name, $spec, $phone, $tid);
            $msg = "Trainer \"$name\" updated successfully.";
        } else {
            // Add
            $stmt = $conn->prepare("INSERT INTO TRAINER (NAME, SPECIALIZATION, TPHONE) VALUES (?,?,?)");
            $stmt->bind_param("sss", $name, $spec, $phone);
            $msg = "Trainer \"$name\" added successfully.";
        }
        if ($stmt->execute()) {
            $stmt->close();
            set_flash('success', $msg);
            redirect('trainers.php');
        } else {
            $errors[] = 'Database error. Please try again.';
            $stmt->close();
        }
    }
}

// ---- Handle Delete ----
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    // Check if trainer has members
    $check = $conn->prepare("SELECT COUNT(*) AS c FROM MEMBERS WHERE TID=?");
    $check->bind_param("i", $delId);
    $check->execute();
    $cnt = $check->get_result()->fetch_assoc()['c'];
    $check->close();

    if ($cnt > 0) {
        set_flash('error', "Cannot delete: $cnt member(s) are assigned to this trainer. Reassign them first.");
    } else {
        $del = $conn->prepare("DELETE FROM TRAINER WHERE TID=?");
        $del->bind_param("i", $delId);
        $del->execute();
        $del->close();
        set_flash('success', 'Trainer deleted.');
    }
    redirect('trainers.php');
}

// ---- Load trainer for editing ----
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $estmt  = $conn->prepare("SELECT * FROM TRAINER WHERE TID=?");
    $estmt->bind_param("i", $editId);
    $estmt->execute();
    $editTrainer = $estmt->get_result()->fetch_assoc();
    $estmt->close();
}

// ---- Fetch all trainers with member count ----
$trainers = $conn->query("
    SELECT T.*, COUNT(M.MID) AS member_count
    FROM TRAINER T
    LEFT JOIN MEMBERS M ON T.TID = M.TID
    GROUP BY T.TID, T.NAME, T.SPECIALIZATION, T.TPHONE, T.CREATED_AT
    ORDER BY T.NAME
");

include 'includes/header.php';
?>

<div class="page-header">
  <h1>🏅 Trainers</h1>
  <p>Manage your gym's trainer roster</p>
</div>

<?php show_flash(); ?>

<div style="display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start">

  <!-- ===== ADD / EDIT FORM ===== -->
  <div class="card">
    <div class="card-header">
      <h2><?= $editTrainer ? '✏️ Edit Trainer' : '➕ Add Trainer' ?></h2>
      <?php if ($editTrainer): ?>
        <a href="trainers.php" class="btn btn-outline btn-sm">✕ Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          ❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?php if ($editTrainer): ?>
          <input type="hidden" name="tid" value="<?= $editTrainer['TID'] ?>">
        <?php endif; ?>

        <div class="form-group" style="margin-bottom:14px">
          <label>Full Name *</label>
          <input type="text" name="name" class="form-control"
                 placeholder="e.g. Arjun Singh"
                 value="<?= htmlspecialchars($editTrainer['NAME'] ?? $_POST['name'] ?? '') ?>" required>
        </div>

        <div class="form-group" style="margin-bottom:14px">
          <label>Specialization</label>
          <input type="text" name="spec" class="form-control"
                 placeholder="e.g. Strength & Conditioning"
                 value="<?= htmlspecialchars($editTrainer['SPECIALIZATION'] ?? $_POST['spec'] ?? '') ?>">
        </div>

        <div class="form-group" style="margin-bottom:20px">
          <label>Mobile Number</label>
          <input type="tel" name="phone" class="form-control"
                 placeholder="9XXXXXXXXX" maxlength="10"
                 value="<?= htmlspecialchars($editTrainer['TPHONE'] ?? $_POST['phone'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary btn-full">
          <?= $editTrainer ? '💾 Save Changes' : '➕ Add Trainer' ?>
        </button>
      </form>
    </div>
  </div>

  <!-- ===== TRAINER LIST ===== -->
  <div class="card">
    <div class="card-header">
      <h2>All Trainers</h2>
      <span class="badge badge-amber"><?= $trainers->num_rows ?> total</span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Trainer</th>
            <th>Specialization</th>
            <th>Phone</th>
            <th>Members</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($trainers->num_rows > 0): ?>
            <?php while ($t = $trainers->fetch_assoc()): ?>
              <tr>
                <td>
                  <div class="member-name-cell">
                    <div class="avatar" style="background:rgba(59,130,246,0.15);color:var(--blue)">
                      <?= strtoupper(substr($t['NAME'],0,1)) ?>
                    </div>
                    <div>
                      <div><?= htmlspecialchars($t['NAME']) ?></div>
                      <div class="td-muted" style="font-size:11px">#<?= $t['TID'] ?></div>
                    </div>
                  </div>
                </td>
                <td class="td-muted"><?= $t['SPECIALIZATION'] ? htmlspecialchars($t['SPECIALIZATION']) : '<span style="color:var(--text-muted)">—</span>' ?></td>
                <td class="td-muted"><?= $t['TPHONE'] ? htmlspecialchars($t['TPHONE']) : '—' ?></td>
                <td>
                  <span class="badge <?= $t['member_count'] > 0 ? 'badge-green' : 'badge-red' ?>">
                    <?= $t['member_count'] ?> member<?= $t['member_count'] !== 1 ? 's' : '' ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:6px">
                    <a href="trainers.php?edit=<?= $t['TID'] ?>" class="btn btn-outline btn-sm">✏️</a>
                    <a href="trainers.php?delete=<?= $t['TID'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete trainer <?= htmlspecialchars(addslashes($t['NAME'])) ?>?')">🗑</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5">
              <div class="empty-state">
                <span class="empty-icon">🏅</span>
                <p>No trainers added yet.</p>
              </div>
            </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
