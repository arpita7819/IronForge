<?php
/**
 * delete_member.php — Safely delete a member and related records
 */
session_start();
require 'db.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { set_flash('error','Delete must be submitted from the members list.'); redirect('view_members.php'); }
csrf_check('view_members.php');
$id = (int)($_POST['id'] ?? 0);
if ($id < 1) { set_flash('error','Invalid member ID.'); redirect('view_members.php'); }

// Verify exists
$stmt = $conn->prepare("SELECT NAME FROM MEMBERS WHERE MID=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) { set_flash('error','Member not found.'); redirect('view_members.php'); }

// Delete related records first (FK safety)
foreach (['ATTENDANCE','PAYMENT'] as $tbl) {
    $d = $conn->prepare("DELETE FROM $tbl WHERE MID=?");
    $d->bind_param("i", $id);
    $d->execute();
    $d->close();
}

// Delete member
$del = $conn->prepare("DELETE FROM MEMBERS WHERE MID=?");
$del->bind_param("i", $id);
if ($del->execute()) {
    log_activity('MEMBER_DELETE', "{$row['NAME']} (#$id)");
    set_flash('success', "Member \"{$row['NAME']}\" has been deleted.");
} else {
    set_flash('error', "Failed to delete member.");
}
$del->close();

redirect('view_members.php');
