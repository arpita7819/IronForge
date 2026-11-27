<?php if (!empty($expiringSoon) && $expiringSoon > 0): ?>
  <div class="alert alert-warn">⚠️ <strong><?= (int)$expiringSoon ?></strong> membership(s) expire within 7 days.
    <a href="view_members.php?status=expiring" style="text-decoration:underline">Review &amp; renew →</a></div>
<?php endif; ?>
