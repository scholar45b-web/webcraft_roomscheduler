<?php
/*
 * header.php — top of every page: <head>, the nav bar and flash messages.
 *
 * IN:     $page_title (set by the page before including this file);
 *         current_user() from auth.php
 * OUT:    HTML up to the opening <main>; footer.php closes it
 */
$user = current_user();
$page_title = $page_title ?? 'Room Booking';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> · FCSHD Room Booking</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
</head>
<body>
<header class="nav">
  <div class="container nav-inner">
    <a class="brand" href="<?= e(url($user ? home_for($user['role']) : 'index.php')) ?>">FCSHD Room Booking</a>
    <?php if ($user): ?>
      <nav class="nav-links" aria-label="Main">
        <?php if ($user['role'] === 'Admin'): ?>
          <a href="<?= e(url('admin/requests.php')) ?>">Requests</a>
          <a href="<?= e(url('admin/rooms.php')) ?>">Rooms</a>
          <a href="<?= e(url('admin/accounts.php')) ?>">Accounts</a>
        <?php else: ?>
          <a href="<?= e(url('staff/free_rooms.php')) ?>">Find a room</a>
          <a href="<?= e(url('staff/rooms.php')) ?>">Rooms</a>
          <a href="<?= e(url('staff/my_bookings.php')) ?>">My bookings</a>
        <?php endif; ?>
        <span class="nav-user"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</span>
        <a href="<?= e(url('auth/logout.php')) ?>">Log out</a>
      </nav>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php show_flash(); ?>
