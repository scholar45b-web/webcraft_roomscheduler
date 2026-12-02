<?php
/*
 * staff/feedback.php — report how a room's facilities are working (Staff).
 *
 * IN:     GET room, facility (optional, pre-select them; the room page
 *         staff/room_availability.php links here with ?room=)
 * TABLE:  READ Room, READ Room_Facility JOIN Facility (dropdowns),
 *         READ Facility_Feedback JOIN Room LEFT JOIN Facility (your reports)
 * OUT:    a form posting to feedback_save.php, and a table of your own
 *         earlier reports with the admin's status and reply
 *
 * The Facility dropdown only lists what the chosen room really has.
 * All rooms' facilities are put on the page once (data-facilities JSON),
 * and assets/js/feedback.js swaps the options when the room changes.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';
$me = require_role('Staff');

const FEEDBACK_CONDITIONS = ['Working well', 'Needs maintenance', 'Not working'];

// ---------- 1. Rooms, and each room's facilities ----------
$rooms = active_rooms($conn);

// $facilitiesByRoom = [Room_ID => [[id, name, quantity], ...], ...]
$facilitiesByRoom = [];
$result = $conn->query(
    'SELECT rf.Room_ID, f.Facility_ID, f.Facility_Name, rf.Room_Facility_Quantity
       FROM Room_Facility rf
       JOIN Facility f ON f.Facility_ID = rf.Facility_ID
      ORDER BY f.Facility_Name'
);   // no user input in this query, so nothing to bind
foreach ($result as $row) {
    $facilitiesByRoom[(int)$row['Room_ID']][] = [
        'id'   => (int)$row['Facility_ID'],
        'name' => $row['Facility_Name'],
        'qty'  => (int)$row['Room_Facility_Quantity'],
    ];
}

// ---------- 2. What to pre-select (after an error, or from a link) ----------
$roomId     = (int)old('room_id', (string)int_param($_GET, 'room'));
$facilityId = (int)old('facility_id', (string)int_param($_GET, 'facility'));
$condition  = old('condition');
$comment    = old('comment');

// ---------- 3. Your own reports ----------
$stmt = $conn->prepare(
    'SELECT fb.Feedback_Created_At, fb.Feedback_Condition, fb.Feedback_Comment,
            fb.Feedback_Status, fb.Feedback_Admin_Response,
            r.Room_Code, r.Room_Name, f.Facility_Name
       FROM Facility_Feedback fb
       JOIN Room r          ON r.Room_ID = fb.Feedback_Room_ID
       LEFT JOIN Facility f ON f.Facility_ID = fb.Feedback_Facility_ID   -- LEFT: NULL = whole room
      WHERE fb.Feedback_User_ID = ?
      ORDER BY fb.Feedback_Created_At DESC'
);
$stmt->bind_param('i', $me['id']);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Badge colours (classes from base.css)
$conditionBadge = ['Working well' => 'badge-approved', 'Needs maintenance' => 'badge-pending', 'Not working' => 'badge-rejected'];
$statusBadge    = ['Open' => 'badge-pending', 'In progress' => 'badge-pending', 'Resolved' => 'badge-approved', 'Noted' => 'badge-cancelled'];

$page_title = 'Feedback';
require __DIR__ . '/../includes/header.php';
?>
<h1>Facility feedback</h1>
<p class="muted form-narrow">Tell the faculty office how a room's equipment is working,
  especially if something needs maintenance or is broken.</p>

<form class="card form-narrow" method="post" action="<?= e(url('staff/feedback_save.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-row">
    <label for="room_id">Room</label>
    <select id="room_id" name="room_id" required>
      <option value="">-- Select a room --</option>
      <?php foreach ($rooms as $r): ?>
        <option value="<?= e($r['Room_ID']) ?>" <?= (int)$r['Room_ID'] === $roomId ? 'selected' : '' ?>>
          <?= e($r['Room_Code']) ?> - <?= e($r['Room_Name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-row">
    <label for="facility_id">Facility</label>
    <!-- Options for the pre-selected room are printed here; feedback.js
         rebuilds them from data-facilities when another room is picked. -->
    <select id="facility_id" name="facility_id"
            data-facilities="<?= e(json_encode($facilitiesByRoom)) ?>"
            data-selected="<?= e($facilityId ?: '') ?>">
      <option value="">The room in general</option>
      <?php foreach ($facilitiesByRoom[$roomId] ?? [] as $f): ?>
        <option value="<?= e($f['id']) ?>" <?= $f['id'] === $facilityId ? 'selected' : '' ?>>
          <?= e($f['name']) ?> (<?= e($f['qty']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <fieldset class="form-row">
    <legend>How is it working?</legend>
    <?php foreach (FEEDBACK_CONDITIONS as $c): ?>
      <label class="radio">
        <input type="radio" name="condition" value="<?= e($c) ?>" required <?= $c === $condition ? 'checked' : '' ?>>
        <?= e($c) ?>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <div class="form-row">
    <label for="comment">What happened? <span class="hint">(required unless it's working well, up to 500 characters)</span></label>
    <textarea id="comment" name="comment" rows="4" maxlength="500"
              placeholder="e.g. The projector shows no picture from the HDMI cable."><?= e($comment) ?></textarea>
  </div>

  <button class="btn" type="submit">Send feedback</button>
</form>

<h2>Your reports</h2>
<?php if (!$reports): ?>
  <p class="muted">You haven't sent any feedback yet.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Sent</th><th>Room</th><th>Facility</th><th>Condition</th><th>Your comment</th><th>Status</th></tr>
    </thead>
    <tbody>
      <?php foreach ($reports as $fb): ?>
        <tr>
          <td><?= e(date('j M Y', strtotime($fb['Feedback_Created_At']))) ?></td>
          <td><?= e($fb['Room_Name']) ?> <span class="muted">(<?= e($fb['Room_Code']) ?>)</span></td>
          <td><?= e($fb['Facility_Name'] ?? 'Room in general') ?></td>
          <td><span class="badge <?= e($conditionBadge[$fb['Feedback_Condition']]) ?>"><?= e($fb['Feedback_Condition']) ?></span></td>
          <td><?= e($fb['Feedback_Comment'] ?? '') ?></td>
          <td>
            <span class="badge <?= e($statusBadge[$fb['Feedback_Status']]) ?>"><?= e($fb['Feedback_Status']) ?></span>
            <?php if ($fb['Feedback_Admin_Response']): ?>
              <div class="muted">Admin: <?= e($fb['Feedback_Admin_Response']) ?></div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<script src="<?= e(url('assets/js/feedback.js')) ?>" defer></script>
<?php
clear_old();
require __DIR__ . '/../includes/footer.php';
