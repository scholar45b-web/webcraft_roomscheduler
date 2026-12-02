<?php
/*
 * staff/room_availability.php — one room's free and booked times on ONE
 * chosen day (Staff). Opened from "See available times" on a result card
 * in Find a room (staff/free_rooms.php), with the searched date filled in.
 *
 * IN:     GET id (Room_ID), GET date (YYYY-MM-DD, defaults to today)
 * TABLE:  READ Room, READ Booking, READ Room_Facility JOIN Facility
 * OUT:    a stats bar (capacity, floor, type and the room's facilities);
 *         the working day 08:00-17:00 split into Free / Booked blocks;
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

// ---------- The room's facilities (for the stats bar) ----------
// Room_Facility is the junction table between Room and Facility
// (many-to-many): one row per facility the room has, with how many.
$stmt = $conn->prepare(
    'SELECT f.Facility_ID, f.Facility_Name, f.Facility_Description,
            rf.Room_Facility_Quantity, rf.Room_Facility_Notes
       FROM Room_Facility rf
       JOIN Facility f ON f.Facility_ID = rf.Facility_ID
      WHERE rf.Room_ID = ?
      ORDER BY f.Facility_Type, f.Facility_Name'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$facilities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---------- Problems already reported and not fixed yet ----------
// $issues = [Facility_ID => 'Not working' | 'Needs maintenance'], key 0 = the room
// in general. "Not working" wins if both were reported. try/catch: if
// 07_facility_feedback.sql isn't imported yet, the page still works.
$issues = [];
try {
    $stmt = $conn->prepare(
        "SELECT Feedback_Facility_ID, Feedback_Condition
           FROM Facility_Feedback
          WHERE Feedback_Room_ID = ?
            AND Feedback_Status IN ('Open', 'In progress')
            AND Feedback_Condition <> 'Working well'"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $key = (int)$row['Feedback_Facility_ID'];   // NULL becomes 0
        if (($issues[$key] ?? '') !== 'Not working') {
            $issues[$key] = $row['Feedback_Condition'];
        }
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    $issues = [];
}

$prevDay = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDay = date('Y-m-d', strtotime($date . ' +1 day'));
$dayUrl  = static function (string $day) use ($id): string {
    return url('staff/room_availability.php?id=' . $id . '&date=' . $day);
};

$page_title = 'Availability · ' . $room['Room_Name'];
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($room['Room_Name']) ?> <span class="muted">(<?= e($room['Room_Code']) ?>)</span></h1>

<!-- Stats bar: the room's basics, then one tile per facility (from Room_Facility) -->
<section class="stats-bar" aria-label="Room details and facilities">
  <div class="stat">
    <span class="stat-value"><?= e($room['Room_Capacity']) ?></span>
    <span class="stat-label">people max</span>
  </div>
  <div class="stat">
    <span class="stat-value"><?= e($room['Room_Location']) ?></span>
    <span class="stat-label">floor</span>
  </div>
  <div class="stat">
    <span class="stat-value stat-text"><?= e($room['Room_Type']) ?></span>
    <span class="stat-label">room type</span>
  </div>
  <?php foreach ($facilities as $f): ?>
    <div class="stat stat-facility" title="<?= e($f['Facility_Description'] ?? '') ?>">
      <span class="stat-value"><?= e($f['Room_Facility_Quantity']) ?> ×</span>
      <span class="stat-label"><?= e($f['Facility_Name']) ?></span>
      <?php if ($f['Room_Facility_Notes']): ?>
        <span class="stat-note"><?= e($f['Room_Facility_Notes']) ?></span>
      <?php endif; ?>
      <?php if (isset($issues[(int)$f['Facility_ID']])): ?>
        <span class="stat-issue">Reported: <?= e(strtolower($issues[(int)$f['Facility_ID']])) ?></span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$facilities): ?>
    <div class="stat stat-facility">
      <span class="stat-label">No facilities listed for this room</span>
    </div>
  <?php endif; ?>
  <?php if (isset($issues[0])): ?>
    <div class="stat stat-facility">
      <span class="stat-label">The room in general</span>
      <span class="stat-issue">Reported: <?= e(strtolower($issues[0])) ?></span>
    </div>
  <?php endif; ?>
</section>
<p><a href="<?= e(url('staff/feedback.php?room=' . $id)) ?>">Something not working in this room? Report it</a></p>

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

<p><a href="<?= e(url('staff/free_rooms.php')) ?>">&larr; Back to Find a room</a></p>

<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
