<?php
/*
 * staff/my_bookings.php — the logged-in staff member's own bookings.
 *
 * IN:     GET msg = submitted | waitlisted (set by booking_save.php)
 *         GET show = upcoming (default) | past | all
 * TABLE:  READ Booking JOIN Room, LEFT JOIN Booking_Approval (admin remarks)
 * OUT:    a table of bookings with a coloured status badge, and a Cancel
 *         button (posts to booking_cancel.php) on bookings that are still
 *         Pending/Approved and haven't started
 *
 * Only rows where Booking_Requester_ID = the logged-in user are read,
 * so nobody can see anyone else's bookings.
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Staff');

// ---------- Message after submitting a booking ----------
$msg = $_GET['msg'] ?? '';
if ($msg === 'submitted') {
    flash('success', 'Booking submitted. It is now waiting for admin approval.');
} elseif ($msg === 'waitlisted') {
    flash('success', 'Booking submitted. Someone else has already requested an overlapping time, '
        . 'so yours is in the queue behind theirs.');
}

// ---------- Which bookings to show ----------
$show = $_GET['show'] ?? 'upcoming';
if (!in_array($show, ['upcoming', 'past', 'all'], true)) {
    $show = 'upcoming';
}

$sql = "SELECT b.Booking_ID, b.Booking_Title, b.Booking_Date,
               TIME_FORMAT(b.Booking_Start_Time, '%H:%i') AS Start_Time,
               TIME_FORMAT(b.Booking_End_Time,   '%H:%i') AS End_Time,
               b.Booking_Attendee_Count, b.Booking_Status,
               TIMESTAMP(b.Booking_Date, b.Booking_Start_Time) > NOW() AS Not_Started,
               r.Room_Code, r.Room_Name,
               a.Booking_Approval_Remarks
          FROM Booking b
          JOIN Room r ON r.Room_ID = b.Booking_Room_ID
          LEFT JOIN Booking_Approval a ON a.Booking_Approval_Booking_ID = b.Booking_ID
         WHERE b.Booking_Requester_ID = ?";

if ($show === 'upcoming') {
    $sql .= ' AND b.Booking_Date >= CURDATE() ORDER BY b.Booking_Date, b.Booking_Start_Time';
} elseif ($show === 'past') {
    $sql .= ' AND b.Booking_Date < CURDATE() ORDER BY b.Booking_Date DESC, b.Booking_Start_Time DESC';
} else {
    $sql .= ' ORDER BY b.Booking_Date DESC, b.Booking_Start_Time DESC';
}

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $me['id']);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'My bookings';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <h1>My bookings</h1>
  <a class="btn" href="<?= e(url('staff/free_rooms.php')) ?>">Book a room</a>
</div>

<p class="actions">
  <?php foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $key => $label): ?>
    <a class="btn btn-small <?= $show === $key ? '' : 'btn-secondary' ?>"
       href="<?= e(url('staff/my_bookings.php?show=' . $key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</p>

<?php if (!$bookings): ?>
  <p class="muted">No <?= $show === 'all' ? '' : e($show) . ' ' ?>bookings.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Time</th>
        <th>Room</th>
        <th>Title</th>
        <th>People</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= e(date('D j M Y', strtotime($b['Booking_Date']))) ?></td>
          <td><?= e($b['Start_Time']) ?>–<?= e($b['End_Time']) ?></td>
          <td><?= e($b['Room_Name']) ?> <span class="muted">(<?= e($b['Room_Code']) ?>)</span></td>
          <td><?= e($b['Booking_Title']) ?></td>
          <td><?= e($b['Booking_Attendee_Count']) ?></td>
          <td>
            <span class="badge badge-<?= e(strtolower($b['Booking_Status'])) ?>"><?= e($b['Booking_Status']) ?></span>
            <?php if ($b['Booking_Approval_Remarks']): ?>
              <div class="muted"><?= e($b['Booking_Approval_Remarks']) ?></div>
            <?php endif; ?>
          </td>
          <td class="actions">
            <?php // Only bookings that are still active and haven't started can be cancelled ?>
            <?php if (in_array($b['Booking_Status'], ['Pending', 'Approved'], true) && (int)$b['Not_Started']): ?>
              <form class="inline" method="post" action="<?= e(url('staff/booking_cancel.php')) ?>"
                    onsubmit="return confirm('Cancel this booking? This cannot be undone.')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($b['Booking_ID']) ?>">
                <input type="hidden" name="show" value="<?= e($show) ?>">
                <button class="btn btn-small btn-danger" type="submit">Cancel</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php';
