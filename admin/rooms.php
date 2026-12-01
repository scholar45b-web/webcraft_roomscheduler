<?php
/*
 * admin/rooms.php — list of all rooms (Admin).
 *
 * IN:     nothing
 * TABLE:  READ Room (active rooms first, inactive greyed at the bottom)
 * OUT:    a table of rooms with Edit and Deactivate/Reactivate actions
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$rooms = $conn->query(
    'SELECT Room_ID, Room_Code, Room_Name, Room_Type, Room_Capacity, Room_Location, Room_Is_Active
       FROM Room
      ORDER BY Room_Is_Active DESC, Room_Code'
)->fetch_all(MYSQLI_ASSOC);   // no user input in this query, so nothing to bind

$page_title = 'Rooms';
require __DIR__ . '/../includes/header.php';
?>
<h1>Rooms</h1>
<div class="toolbar">
  <input type="search" placeholder="Filter by code, name, type or floor" aria-label="Filter rooms"
         data-filter-table="rooms-table" data-filter-empty="rooms-empty" autocomplete="off" style="max-width: 320px">
  <a class="btn" href="<?= e(url('admin/room_form.php')) ?>">Add room</a>
</div>
<p class="muted"><?= count($rooms) ?> rooms. Inactive rooms can't be booked and are listed last.</p>
<p id="rooms-empty" class="muted" hidden>No rooms match that filter.</p>

<div class="table-wrap">
  <table id="rooms-table">
    <thead>
      <tr><th>Code</th><th>Name</th><th>Type</th><th>Capacity</th><th>Location</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rooms as $r):
        $active = (int)$r['Room_Is_Active'] === 1; ?>
      <tr class="<?= $active ? '' : 'inactive' ?>">
        <td><?= e($r['Room_Code']) ?></td>
        <td><?= e($r['Room_Name']) ?></td>
        <td><?= e($r['Room_Type']) ?></td>
        <td><?= e($r['Room_Capacity']) ?></td>
        <td><?= e($r['Room_Location']) ?></td>
        <td><span class="badge <?= $active ? 'badge-approved' : 'badge-cancelled' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
        <td class="actions">
          <a class="btn btn-secondary btn-small" href="<?= e(url('admin/room_form.php?id=' . $r['Room_ID'])) ?>">Edit</a>
          <form class="inline" method="post" action="<?= e(url('admin/room_status.php')) ?>"
                onsubmit="return confirm('<?= $active ? 'Deactivate' : 'Reactivate' ?> this room?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($r['Room_ID']) ?>">
            <button class="btn btn-small <?= $active ? 'btn-danger' : '' ?>" type="submit"><?= $active ? 'Deactivate' : 'Reactivate' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
