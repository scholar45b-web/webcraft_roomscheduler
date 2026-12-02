<?php
/*
 * staff/rooms.php — browse bookable rooms (Staff).
 *
 * IN:     GET type, min_capacity, location (all optional filters)
 * TABLE:  READ Room (active rooms only)
 * OUT:    room cards, each with a "Check availability" link
 *
 * The WHERE clause grows one "AND ... = ?" per filled-in filter, and the
 * matching value is bound — user input never goes into the SQL text.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Staff');

$type     = (string)($_GET['type'] ?? '');
$minCap   = filter_var($_GET['min_capacity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$location = trim((string)($_GET['location'] ?? ''));

$sql    = 'SELECT Room_ID, Room_Code, Room_Name, Room_Type, Room_Capacity, Room_Location FROM Room WHERE Room_Is_Active = 1';
$types  = '';
$params = [];

if (in_array($type, ROOM_TYPES, true)) {       // unknown types are ignored
    $sql .= ' AND Room_Type = ?';
    $types .= 's';
    $params[] = $type;
} else {
    $type = '';
}
if ($minCap !== false) {
    $sql .= ' AND Room_Capacity >= ?';
    $types .= 'i';
    $params[] = $minCap;
}
if ($location !== '') {
    $sql .= ' AND Room_Location LIKE ?';
    $types .= 's';
    $params[] = '%' . $location . '%';
}
$sql .= ' ORDER BY Room_Capacity, Room_Code';

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);   // ... spreads the array into separate arguments
}
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Rooms';
require __DIR__ . '/../includes/header.php';
?>
<h1>Rooms</h1>

<form class="card filters" method="get" data-autosubmit>
  <div class="form-row">
    <label for="type">Type</label>
    <select id="type" name="type">
      <option value="">Any</option>
      <?php foreach (ROOM_TYPES as $t): ?>
        <option value="<?= e($t) ?>" <?= $t === $type ? 'selected' : '' ?>><?= e($t) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-row">
    <label for="min_capacity">At least (people)</label>
    <input id="min_capacity" name="min_capacity" type="number" min="1" value="<?= $minCap !== false ? e($minCap) : '' ?>">
  </div>
  <div class="form-row">
    <label for="location">Location</label>
    <input id="location" name="location" value="<?= e($location) ?>" placeholder="e.g. Floor 1">
  </div>
  <div class="form-row actions">
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-secondary" href="<?= e(url('staff/rooms.php')) ?>">Reset</a>
  </div>
</form>

<p class="muted"><?= count($rooms) ?> room(s) found.</p>

<?php if (!$rooms): ?>
  <p>No rooms match those filters.</p>
<?php else: ?>
<div class="grid">
  <?php foreach ($rooms as $r): ?>
    <article class="card">
      <h3><?= e($r['Room_Name']) ?> <span class="muted">(<?= e($r['Room_Code']) ?>)</span></h3>
      <p><?= e($r['Room_Type']) ?></p>
      <p>Up to <?= e($r['Room_Capacity']) ?> people · <?= e($r['Room_Location']) ?></p>
      <p><a href="<?= e(url('staff/room_availability.php?id=' . $r['Room_ID'])) ?>">Check availability</a></p>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
