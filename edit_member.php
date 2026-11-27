<?php
/**
 * edit_member.php — Edit an existing member's details
 */
session_start();
require 'db.php';
require_role(['admin','receptionist']);

$id = (int)($_GET['id'] ?? $_POST['mid'] ?? 0);
if ($id < 1) { set_flash('error','Invalid member ID.'); redirect('view_members.php'); }

$errors = [];

// Load existing data
$stmt = $conn->prepare("SELECT * FROM MEMBERS WHERE MID=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$member) { set_flash('error','Member not found.'); redirect('view_members.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name']   ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $age    = (int)($_POST['age']   ?? 0);
    $phone  = trim($_POST['phone']  ?? '');
    $plid   = (int)($_POST['plid']  ?? 0);
    $start  = trim($_POST['start']  ?? '');
    $tid    = ($_POST['tid'] === '' || $_POST['tid'] === '0') ? null : (int)$_POST['tid'];

    if ($name === '')             $errors[] = 'Name is required.';
    if ($age < 14 || $age > 100) $errors[] = 'Age must be 14–100.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) $errors[] = 'Enter valid 10-digit mobile number.';
    if ($plid < 1)                $errors[] = 'Please select a plan.';
    if ($start === '')            $errors[] = 'Start date is required.';

    if (empty($errors)) {
        $pRes  = $conn->prepare("SELECT DURATION_MONTH FROM PLANS WHERE PLID=?");
        $pRes->bind_param("i", $plid);
        $pRes->execute();
        $pData = $pRes->get_result()->fetch_assoc();
        $pRes->close();

        if (!$pData) { $errors[] = 'Selected plan not found.'; }
    }
    if (empty($errors)) {
        $end = date('Y-m-d', strtotime("+{$pData['DURATION_MONTH']} months", strtotime($start)));

        $upd = $conn->prepare("
            UPDATE MEMBERS SET NAME=?, GENDER=?, AGE=?, MPHONE=?, TID=?, PLID=?, START_DATE=?, END_DATE=?
            WHERE MID=?
        ");
        $upd->bind_param("ssisiissi", $name, $gender, $age, $phone, $tid, $plid, $start, $end, $id);

        if ($upd->execute()) {
            $upd->close();
            log_activity('MEMBER_EDIT', "{$name} (#$id)");
            set_flash('success', "Member updated successfully.");
            redirect('view_members.php');
        } else {
            $errors[] = 'Update failed. Please try again.';
            $upd->close();
        }
    }
    // Repopulate member array with POST values for re-display
    $member = array_merge($member, $_POST);
}

$trainers = $conn->query("SELECT TID, NAME FROM TRAINER ORDER BY NAME");
$plans    = $conn->query("SELECT PLID, PLAN_NAME, FEES_INR_MONTH, DURATION_MONTH FROM PLANS ORDER BY FEES_INR_MONTH");

$pageTitle = 'Edit Member';
$activeNav = 'members';
include 'includes/header.php';
?>

<div class="page-header flex-between" style="flex-wrap:wrap;gap:12px">
  <div>
    <h1>✏️ Edit Member</h1>
    <p>Update details for <strong><?= htmlspecialchars($member['NAME']) ?></strong></p>
  </div>
  <a href="view_members.php" class="btn btn-outline">⬅ Back</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    ❌ <strong>Please fix:</strong>
    <ul style="margin-top:6px;margin-left:16px">
      <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>Member Details</h2></div>
  <div class="card-body">
    <form method="POST" novalidate>
      <input type="hidden" name="mid" value="<?= $id ?>">

      <div class="form-grid">
        <div class="form-group span-2">
          <label>Full Name *</label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($member['NAME']) ?>" required>
        </div>
        <div class="form-group">
          <label>Gender *</label>
          <select name="gender" class="form-control">
            <?php foreach (['M'=>'Male','F'=>'Female','Other'=>'Other'] as $v=>$l): ?>
              <option value="<?=$v?>" <?= $member['GENDER']===$v?'selected':'' ?>><?=$l?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Age *</label>
          <input type="number" name="age" class="form-control" min="14" max="100"
                 value="<?= $member['AGE'] ?>" required>
        </div>
        <div class="form-group">
          <label>Mobile Number *</label>
          <input type="tel" name="phone" class="form-control" maxlength="10"
                 value="<?= htmlspecialchars($member['MPHONE']) ?>" required>
        </div>
        <div class="form-group">
          <label>Start Date *</label>
          <input type="date" name="start" class="form-control"
                 value="<?= $member['START_DATE'] ?>" required>
        </div>
        <div class="form-group span-2">
          <label>Trainer (optional)</label>
          <select name="tid" class="form-control">
            <option value="">No Trainer</option>
            <?php while ($t = $trainers->fetch_assoc()): ?>
              <option value="<?= $t['TID'] ?>" <?= $member['TID']==$t['TID']?'selected':'' ?>>
                <?= htmlspecialchars($t['NAME']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group span-2">
          <label>Membership Plan *</label>
          <select name="plid" class="form-control">
            <?php while ($p = $plans->fetch_assoc()): ?>
              <option value="<?= $p['PLID'] ?>" <?= $member['PLID']==$p['PLID']?'selected':'' ?>>
                <?= htmlspecialchars($p['PLAN_NAME']) ?> — ₹<?= number_format($p['FEES_INR_MONTH']) ?>/month
                (<?= $p['DURATION_MONTH'] ?> month<?= $p['DURATION_MONTH']>1?'s':'' ?>)
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <hr class="divider">
      <div style="display:flex;gap:12px;justify-content:flex-end">
        <a href="view_members.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
