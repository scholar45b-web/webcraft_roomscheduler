<?php
/*
 * staff/free_rooms.php — staff home page: free-rooms search (fetch).
 * PLACEHOLDER until Step 6 (it exists now so staff have a landing page).
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Staff');

$page_title = 'Find a room';
require __DIR__ . '/../includes/header.php';
?>
<h1>Find a free room</h1>
<p class="muted">The free-rooms search is built in Step 6. For now, you can
  <a href="<?= e(url('staff/rooms.php')) ?>">browse the rooms</a>.</p>
<?php require __DIR__ . '/../includes/footer.php';
