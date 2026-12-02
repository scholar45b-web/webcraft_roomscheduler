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
          <?php
            // Booking requests still waiting for a decision, for the menu badge.
            $pendingBookings = (int)$conn->query("SELECT COUNT(*) FROM Booking WHERE Booking_Status = 'Pending'")->fetch_row()[0];
          ?>
          <a href="<?= e(url('admin/requests.php')) ?>">Requests<?= $pendingBookings ? ' (' . $pendingBookings . ')' : '' ?></a>
          <a href="<?= e(url('admin/rooms.php')) ?>">Rooms</a>
          <a href="<?= e(url('admin/accounts.php')) ?>">Accounts</a>
          <?php
            // Count waiting "forgot password" requests for the menu badge.
            // try/catch: if 06_password_reset.sql isn't imported yet, show 0
            // instead of breaking every admin page.
            try {
                $pendingResets = (int)$conn->query("SELECT COUNT(*) FROM Password_Reset_Request WHERE Reset_Request_Status = 'Pending'")->fetch_row()[0];
            } catch (mysqli_sql_exception $e) {
                $pendingResets = 0;
            }
          ?>
          <a href="<?= e(url('admin/reset_requests.php')) ?>">Reset requests<?= $pendingResets ? ' (' . $pendingResets . ')' : '' ?></a>
          <?php
            // Facility reports still to fix (Open or In progress). Same
            // try/catch idea: 0 if 07_facility_feedback.sql isn't imported.
            try {
                $openFeedback = (int)$conn->query("SELECT COUNT(*) FROM Facility_Feedback WHERE Feedback_Status IN ('Open', 'In progress')")->fetch_row()[0];
            } catch (mysqli_sql_exception $e) {
                $openFeedback = 0;
            }
          ?>
          <a href="<?= e(url('admin/feedback.php')) ?>">Feedback<?= $openFeedback ? ' (' . $openFeedback . ')' : '' ?></a>
        <?php else: ?>
          <a href="<?= e(url('staff/free_rooms.php')) ?>">Find a room</a>
          <a href="<?= e(url('staff/my_bookings.php')) ?>">My bookings</a>
          <a href="<?= e(url('staff/feedback.php')) ?>">Feedback</a>
        <?php endif; ?>
        <?php // Clicking your own name opens the change-password page ?>
        <a class="nav-user" href="<?= e(url('change_password.php')) ?>" title="Change your password"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</a>
        <a href="<?= e(url('auth/logout.php')) ?>">Log out</a>
      </nav>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php show_flash(); ?>
