<?php
/*
 * admin/requests.php — admin home page: booking requests inbox.
 * PLACEHOLDER until Step 8 (it exists now so admins have a landing page).
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$page_title = 'Requests';
require __DIR__ . '/../includes/header.php';
?>
<h1>Booking requests</h1>
<p class="muted">The requests inbox is built in Step 8. For now, manage
  <a href="<?= e(url('admin/accounts.php')) ?>">accounts</a> and
  <a href="<?= e(url('admin/rooms.php')) ?>">rooms</a>.</p>
<?php require __DIR__ . '/../includes/footer.php';
