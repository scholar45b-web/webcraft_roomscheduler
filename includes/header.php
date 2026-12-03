<?php
/*
 * header.php — top of every page: <head>, the nav bar and flash messages.
 *
 * IN:     $page_title (set by the page before including this file);
 *         $body_class (optional: a page-specific class for <body>, e.g. the
 *         phone layout on My bookings); current_user() from auth.php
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
<body<?= !empty($body_class) ? ' class="' . e($body_class) . '"' : '' ?>>
<header class="nav">
  <div class="container nav-inner">
    <a class="brand" href="<?= e(url($user ? home_for($user['role']) : 'index.php')) ?>">FCSHD Room Booking</a>
    <?php if ($user): ?>
      <?php
        // ---------- Menu links for this role: [path, label, count] ----------
        // The counts become "(3)" badges, and their total shows on the Menu
        // button so the admin sees there is work waiting without opening it.
        if ($user['role'] === 'Admin') {
            // Booking requests still waiting for a decision.
            $pendingBookings = (int)$conn->query("SELECT COUNT(*) FROM Booking WHERE Booking_Status = 'Pending'")->fetch_row()[0];
            // Waiting "forgot password" requests. try/catch: if
            // 06_password_reset.sql isn't imported yet, show 0 instead of
            // breaking every admin page.
            try {
                $pendingResets = (int)$conn->query("SELECT COUNT(*) FROM Password_Reset_Request WHERE Reset_Request_Status = 'Pending'")->fetch_row()[0];
            } catch (mysqli_sql_exception $e) {
                $pendingResets = 0;
            }
            // Facility reports still to fix (Open or In progress). Same
            // try/catch idea: 0 if 07_facility_feedback.sql isn't imported.
            try {
                $openFeedback = (int)$conn->query("SELECT COUNT(*) FROM Facility_Feedback WHERE Feedback_Status IN ('Open', 'In progress')")->fetch_row()[0];
            } catch (mysqli_sql_exception $e) {
                $openFeedback = 0;
            }
            $menu = [
                ['admin/requests.php',       'Requests',       $pendingBookings],
                ['admin/rooms.php',          'Rooms',          0],
                ['admin/accounts.php',       'Accounts',       0],
                ['admin/reset_requests.php', 'Reset requests', $pendingResets],
                ['admin/feedback.php',       'Feedback',       $openFeedback],
            ];
        } else {
            $menu = [
                ['staff/free_rooms.php',  'Find a room', 0],
                ['staff/my_bookings.php', 'My bookings', 0],
                ['staff/feedback.php',    'Feedback',    0],
            ];
        }
        $waiting = array_sum(array_column($menu, 2));
        $here = $_SERVER['SCRIPT_NAME'] ?? '';   // to mark the page you are on
      ?>
      <?php // <details> opens and closes without any JavaScript; nav_menu.js
            // only adds "close when you click elsewhere / press Esc". ?>
      <details class="nav-menu">
        <summary>Menu<?= $waiting ? ' <span class="nav-count">' . $waiting . '</span>' : '' ?></summary>
        <nav class="nav-links" aria-label="Main">
          <?php foreach ($menu as [$path, $label, $n]): ?>
            <a href="<?= e(url($path)) ?>"<?= str_ends_with($here, '/' . $path) ? ' aria-current="page"' : '' ?>><?= e($label) ?><?= $n ? ' (' . $n . ')' : '' ?></a>
          <?php endforeach; ?>
          <?php // Clicking your own name opens the change-password page ?>
          <a class="nav-user" href="<?= e(url('change_password.php')) ?>" title="Change your password"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</a>
          <a href="<?= e(url('auth/logout.php')) ?>">Log out</a>
        </nav>
      </details>
      <script src="<?= e(url('assets/js/nav_menu.js')) ?>" defer></script>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php show_flash(); ?>
