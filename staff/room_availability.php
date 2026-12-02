<?php
/*
 * staff/room_availability.php — one room's free and booked times on ONE
 * chosen day (Staff). Opened from "Check availability" on staff/rooms.php.
 *
 * IN:     GET id (Room_ID), GET date (YYYY-MM-DD, defaults to today)
 * TABLE:  READ Room, READ Booking
 * OUT:    the working day 08:00-17:00 split into Free / Booked blocks;
 *         each Free block links to book.php with the room, date and times
 *         filled in
 *
 * Only one day is shown at a time on purpose: listing every future
 * booking ("today to the end of time") would be long and hard to read.
 * Only APPROVED bookings make a block Booked. Pending requests are shown
 * as a note, because they don't block the room (they are a queue).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';
require_role('Staff');

// ---------- The room ----------
$id = int_param($_GET, 'id');
$stmt = $conn->prepare(
    'SELECT Room_ID, Room_Code, Room_Name, Room_Type, Room_Capacity, Room_Location
       FROM Room
      WHERE Room_ID = ? AND Room_Is_Active = 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc() ?: not_found();
$stmt->close();

// ---------- The chosen day (today unless a valid future date is given) ----------
$today = date('Y-m-d');
$date  = is_string($_GET['date'] ?? null) && $_GET['date'] !== '' ? $_GET['date'] : $today;
$error = '';

$d = DateTime::createFromFormat('!Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    $error = 'That is not a valid date, so today is shown instead.';
    $date  = $today;
} elseif ($date < $today) {
    $error = 'That date has passed, so today is shown instead.';
    $date  = $today;
}

// ---------- That day's bookings for this room ----------
$stmt = $conn->prepare(
    "SELECT Booking_Status,
            TIME_FORMAT(Booking_Start_Time, '%H:%i') AS s,
            TIME_FORMAT(Booking_End_Time,   '%H:%i') AS e
       FROM Booking
      WHERE Booking_Room_ID = ? AND Booking_Date = ?
        AND Booking_Status IN ('Approved', 'Pending')
      ORDER BY Booking_Start_Time"
);
$stmt->bind_param('is', $id, $date);
$stmt->execute();
$approved = [];
$pending  = [];
foreach ($stmt->get_result() as $b) {
    if ($b['Booking_Status'] === 'Approved') {
        $approved[] = $b;
    } else {
        $pending[] = $b;
    }
}
$stmt->close();

// ---------- Split the working day into Free / Booked blocks ----------
// Walk from 08:00 through the approved bookings (already sorted by start).
// Any gap before the next booking is free. "HH:MM" strings compare
// correctly as text, so '09:30' < '10:00' works without converting.
$blocks = [];
$cursor = BOOKING_DAY_START;
foreach ($approved as $b) {
    if ($b['s'] > $cursor && $cursor < BOOKING_DAY_END) {
        $blocks[] = ['type' => 'free', 's' => $cursor, 'e' => min($b['s'], BOOKING_DAY_END)];
    }
    $blocks[] = ['type' => 'booked', 's' => $b['s'], 'e' => $b['e']];
    $cursor = max($cursor, $b['e']);
}
if ($cursor < BOOKING_DAY_END) {
    $blocks[] = ['type' => 'free', 's' => $cursor, 'e' => BOOKING_DAY_END];
}

// For each free block, list Pending requests that overlap it, so the user
// knows they would be queued behind someone.
foreach ($blocks as &$block) {
    $block['pending'] = [];
    if ($block['type'] === 'free') {
        foreach ($pending as $p) {
            if ($p['s'] < $block['e'] && $p['e'] > $block['s']) {
                $block['pending'][] = $p['s'] . '–' . $p['e'];
            }
        }
    }
}
unset($block);   // break the & reference left by the loop

$prevDay = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDay = date('Y-m-d', strtotime($date . ' +1 day'));
$dayUrl  = static function (string $day) use ($id): string {
    return url('staff/room_availability.php?id=' . $id . '&date=' . $day);
};

$page_title = 'Availability · ' . $room['Room_Name'];
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($room['Room_Name']) ?> <span class="muted">(<?= e($room['Room_Code']) ?>)</span></h1>
<p class="muted">
  <?= e($room['Room_Type']) ?> · up to <?= e($room['Room_Capacity']) ?> people · <?= e($room['Room_Location']) ?>
</p>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<!-- data-autosubmit (filters.js): picking a date reloads the page at once -->
<form class="card form-narrow" method="get" data-autosubmit>
  <input type="hidden" name="id" value="<?= e($id) ?>">
  <div class="form-row">
    <label for="date">Select a date</label>
    <input type="date" id="date" name="date" min="<?= e($today) ?>" value="<?= e($date) ?>" required>
  </div>
  <button class="btn" type="submit">Show availability</button>
</form>

<div class="toolbar">
  <h2><?= e(date('l, j F Y', strtotime($date))) ?></h2>
  <p class="actions">
    <?php if ($date > $today): ?>
      <a class="btn btn-secondary btn-small" href="<?= e($dayUrl($prevDay)) ?>">&larr; Previous day</a>
    <?php endif; ?>
    <a class="btn btn-secondary btn-small" href="<?= e($dayUrl($nextDay)) ?>">Next day &rarr;</a>
  </p>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Time (24-hour)</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($blocks as $block): ?>
        <tr>
          <td><?= e($block['s']) ?>–<?= e($block['e']) ?></td>
          <?php if ($block['type'] === 'free'): ?>
            <td>
              <span class="badge badge-approved">Free</span>
              <?php if ($block['pending']): ?>
                <?php // array_unique: two people may have requested the same time ?>
                <div class="muted">Pending request(s): <?= e(implode(', ', array_unique($block['pending']))) ?> — you would be queued for those times</div>
              <?php endif; ?>
            </td>
            <td class="actions">
              <a class="btn btn-small" href="<?= e(url('staff/book.php?' . http_build_query([
                    'room_id'    => $id,
                    'date'       => $date,
                    'start_time' => $block['s'],
                    'end_time'   => $block['e'],
                 ]))) ?>">Book in this time</a>
            </td>
          <?php else: ?>
            <td><span class="badge badge-rejected">Booked</span></td>
            <td></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<p><a href="<?= e(url('staff/rooms.php')) ?>">&larr; Back to rooms</a></p>

<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
