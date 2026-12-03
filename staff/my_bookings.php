<?php
/*
 * staff/my_bookings.php — the logged-in staff member's own bookings.
 *
 * IN:     GET msg = submitted | waitlisted (set by booking_save.php)
 *         GET show = upcoming (default) | past | all
 * TABLE:  READ Booking JOIN Room, LEFT JOIN Booking_Approval (admin remarks)
 * OUT:    stats (total / pending / rejected; + approved on desktop), then the bookings with a
 *         coloured status badge and a Cancel button (posts to
 *         booking_cancel.php) on bookings that are still Pending/Approved
 *         and haven't started.
 *         Phone: a card list, filters in a side drawer, a floating
 *         Back/Home/Exit menu. Tablet/desktop: a table. JS: my_bookings.js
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


// ---------- Numbers for the stats row (counts the list shown below) ----------
$count = ['total' => count($bookings), 'Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
foreach ($bookings as $b) {
    if (isset($count[$b['Booking_Status']])) {
        $count[$b['Booking_Status']]++;
    }
}

// Only bookings that are still active and haven't started can be cancelled.
function can_cancel(array $b): bool {
    return in_array($b['Booking_Status'], ['Pending', 'Approved'], true) && (int)$b['Not_Started'];
}

// The Cancel form. Used twice: a red "Cancel" button in the desktop table
// and a bin icon in the phone list. $button is the HTML inside <button>.
function cancel_form(array $b, string $show, string $class, string $button): void { ?>
  <form class="inline" method="post" action="<?= e(url('staff/booking_cancel.php')) ?>"
        onsubmit="return confirm('Cancel this booking? This cannot be undone.')">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($b['Booking_ID']) ?>">
    <input type="hidden" name="show" value="<?= e($show) ?>">
    <button class="<?= e($class) ?>" type="submit" aria-label="Cancel booking <?= e($b['Booking_Title']) ?>"><?= $button ?></button>
  </form>
<?php }

$filters = ['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'];

$page_title = 'My bookings';
$body_class = 'page-my-bookings';   // phone "app" layout, see "My bookings" in base.css
require __DIR__ . '/../includes/header.php';
?>
<!-- Layout: phones get a card list + a floating menu (like an app);
     tablet/desktop (768px+) get the table. Both are in the HTML and the
     CSS shows one of them, so the page never scrolls sideways. -->
<div class="toolbar">
  <div>
    <h1>Your bookings</h1>
    <p class="muted bk-today"><?= e(date('l, j F Y')) ?></p>
  </div>
  <a class="btn bk-desktop" href="<?= e(url('staff/free_rooms.php')) ?>">Book a room</a>
</div>

<div class="bk-stats">
  <div><span class="bk-stat-value"><?= $count['total'] ?></span><span class="bk-stat-label">Total bookings</span></div>
  <div><span class="bk-stat-value"><?= $count['Pending'] ?></span><span class="bk-stat-label">Pending</span></div>
  <div class="bk-desktop"><span class="bk-stat-value"><?= $count['Approved'] ?></span><span class="bk-stat-label">Approved</span></div>
  <div><span class="bk-stat-value"><?= $count['Rejected'] ?></span><span class="bk-stat-label">Rejected</span></div>
</div>

<div class="bk-heading">
  <h2>Booking details <span class="muted">· <?= e($filters[$show]) ?></span></h2>
</div>

<?php // Upcoming / Past / All. On a phone this is a side drawer opened by
      // the "Filter" tab on the left edge; on desktop it is a normal row. ?>
<button type="button" class="bk-filter-tab" id="filterToggle"
        aria-controls="filterPanel" aria-expanded="false">Filter</button>
<div class="bk-filter-panel" id="filterPanel">
  <p class="bk-filter-title">Show bookings</p>
  <p class="actions">
    <?php foreach ($filters as $key => $label): ?>
      <a class="btn btn-small <?= $show === $key ? '' : 'btn-secondary' ?>"
         href="<?= e(url('staff/my_bookings.php?show=' . $key)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </p>
</div>
<div class="bk-backdrop" id="filterBackdrop" hidden></div>

<?php if (!$bookings): ?>
  <p class="muted">No <?= $show === 'all' ? '' : e($show) . ' ' ?>bookings.</p>
<?php else: ?>

<?php // ---------- Phone: card list ---------- ?>
<ul class="bk-list">
  <?php foreach ($bookings as $b): ?>
    <li class="bk-item">
      <div class="bk-row">
        <span class="bk-time"><?= e(date('D j M', strtotime($b['Booking_Date']))) ?> · <?= e($b['Start_Time']) ?> – <?= e($b['End_Time']) ?></span>
        <span class="badge badge-<?= e(strtolower($b['Booking_Status'])) ?>"><?= e($b['Booking_Status']) ?></span>
      </div>
      <div class="bk-row bk-room">
        <h3><?= e($b['Room_Name']) ?></h3>
        <?php if (can_cancel($b)): ?>
          <?php // Bin icon (drawn with SVG, no image file needed) ?>
          <?php cancel_form($b, $show, 'bk-bin', '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M9 3h6l1 2h4v2H4V5h4l1-2zm-3 6h12l-1 12H7L6 9zm4 2v8h1.5v-8H10zm3.5 0v8H15v-8h-1.5z"/></svg>'); ?>
        <?php endif; ?>
      </div>
      <p class="bk-sub"><?= e($b['Room_Code']) ?> · <?= e($b['Booking_Title']) ?> · <?= e($b['Booking_Attendee_Count']) ?> people · Ref #<?= e($b['Booking_ID']) ?></p>
      <?php if ($b['Booking_Approval_Remarks']): ?>
        <p class="bk-sub bk-remark">Admin: <?= e($b['Booking_Approval_Remarks']) ?></p>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>

<?php // ---------- Tablet/desktop: table ---------- ?>
<div class="table-wrap bk-desktop">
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
          <td>
            <?php if (can_cancel($b)): ?>
              <?php cancel_form($b, $show, 'btn btn-small btn-danger', 'Cancel'); ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php // ---------- Phone only: "Add booking" bar + floating menu ---------- ?>
<div class="bk-bottom-bar">
  <a class="btn bk-add" href="<?= e(url('staff/free_rooms.php')) ?>">Add booking</a>
</div>

<div class="fab" id="fab">
  <nav class="fab-menu" id="fabMenu" aria-label="Quick menu" hidden>
    <button type="button" class="fab-item fab-back" id="fabBack">&larr; Back</button>
    <a class="fab-item fab-home" href="<?= e(url(home_for($me['role']))) ?>">&#8962; Home</a>
    <a class="fab-item fab-exit" href="<?= e(url('auth/logout.php')) ?>">&#x21E5; Exit</a>
  </nav>
  <button type="button" class="fab-toggle" id="fabToggle"
          aria-controls="fabMenu" aria-expanded="false" aria-label="Open quick menu">
    <span class="fab-dots" aria-hidden="true">&middot;&middot;&middot;</span>
    <span class="fab-x" aria-hidden="true">&times;</span>
  </button>
</div>

<script src="<?= e(url('assets/js/my_bookings.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php';
