<?php
/*
 * admin/room_form.php — add or edit a room (Admin).
 *
 * IN:     GET ?id= (edit mode); no id = add mode
 * TABLE:  READ Room (the room being edited)
 * OUT:    a form posting to room_save.php, pre-filled in edit mode;
 *         unknown id -> 404
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$id = int_param($_GET, 'id');
$room = ['Room_Code' => '', 'Room_Name' => '', 'Room_Type' => '', 'Room_Capacity' => '', 'Room_Location' => ''];

if ($id) {
    $stmt = $conn->prepare('SELECT Room_Code, Room_Name, Room_Type, Room_Capacity, Room_Location FROM Room WHERE Room_ID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc() ?: not_found();
}

$code     = old('code', $room['Room_Code']);
$name     = old('name', $room['Room_Name']);
$type     = old('type', $room['Room_Type']);
$capacity = old('capacity', (string)$room['Room_Capacity']);
$location = old('location', $room['Room_Location']);

$page_title = $id ? 'Edit room' : 'Add room';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($page_title) ?></h1>
<form class="card" method="post" action="<?= e(url('admin/room_save.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($id) ?>">
  <div class="form-2col">
    <div class="form-row">
      <label for="code">Room code <span class="hint">(e.g. TR1)</span></label>
      <input id="code" name="code" required maxlength="20" value="<?= e($code) ?>">
    </div>
    <div class="form-row">
      <label for="name">Room name</label>
      <input id="name" name="name" required maxlength="100" value="<?= e($name) ?>">
    </div>
    <div class="form-row">
      <label for="type">Type</label>
      <select id="type" name="type" required>
        <option value="">Choose a type</option>
        <?php foreach (ROOM_TYPES as $t): ?>
          <option value="<?= e($t) ?>" <?= $t === $type ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label for="capacity">Capacity <span class="hint">(1 to 500 people)</span></label>
      <input id="capacity" name="capacity" type="number" required min="1" max="500" value="<?= e($capacity) ?>">
    </div>
    <div class="form-row">
      <label for="location">Location <span class="hint">(e.g. Floor G)</span></label>
      <input id="location" name="location" required maxlength="100" value="<?= e($location) ?>">
    </div>
  </div>
  <div class="actions">
    <button class="btn" type="submit"><?= $id ? 'Save changes' : 'Add room' ?></button>
    <a class="btn btn-secondary" href="<?= e(url('admin/rooms.php')) ?>">Cancel</a>
  </div>
</form>
<?php
clear_old();
require __DIR__ . '/../includes/footer.php';
