<?php
/*
 * staff/free_rooms.php — "Find a room" (Staff home page).
 *
 * IN:     nothing (the search form is read by assets/js/free_rooms.js)
 * TABLE:  READ Room (count of active rooms, the floors for the Floor
 *         dropdown, the active rooms for the name suggestions and for the
 *         3D map's labels). The map viewer files in assets/ are read too,
 *         to learn which floor's map shows each room (data-room="...").
 * OUT:    the search form, the 3D floor map (an iframe) and an empty
 *         results list. The search itself happens without reloading:
 *         free_rooms.js calls api/free_rooms.php with fetch() and turns
 *         the free rooms green on the map and lists them as cards.
 *         Booking links go to staff/book.php; "See available times" to
 *         staff/room_availability.php.
 */
// Login + Staff check (uses the shared login system in includes/auth.php)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';

require_role('Staff');

$roomsCount = 0;
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM Room
     WHERE Room_Is_Active = 1"
);

if ($result) {
    $roomsCount = (int)$result->fetch_assoc()['total'];
}

// Floors for the Floor dropdown (every floor that has an active room)
$floors = array_column(
    $conn->query(
        'SELECT DISTINCT Room_Location FROM Room
          WHERE Room_Is_Active = 1 ORDER BY Room_Location'
    )->fetch_all(MYSQLI_ASSOC),
    'Room_Location'
);

// Active rooms: for the room-name suggestions, and given to the 3D map
// as Room_Code => Room_Name so it can match its labels to real rooms.
$activeRooms = active_rooms($conn);
$roomNames   = array_column($activeRooms, 'Room_Name', 'Room_Code');

// Floors that have a 3D model: floor name (same as Room_Location) => viewer file
// in assets/, listed bottom to top. To add another floor later, add its line here.
$floorFiles = [
    'Floor LG' => 'fcshd-floorLG-viewer.html',
    'Floor G'  => 'fcshd-floorG-viewer.html',
    'Floor 1'  => 'fcshd-floor1-viewer.html',
    'Floor 2'  => 'fcshd-floor2-viewer.html',
];
$firstMap = 'Floor G';   // the map shown when the page opens (ground floor)

// $floorMaps:  floor => link to its viewer page (embedded mode)
// $roomFloors: Room_Code => the floor whose MAP shows that room. Read from the
// data-room="..." labels in each viewer file, because a few Room_Location
// values in the database don't match the floor plans yet.
$floorMaps  = [];
$roomFloors = [];
foreach ($floorFiles as $floorName => $file) {
    $floorMaps[$floorName] = url('assets/' . $file . '?embed=1');
    $html = (string)@file_get_contents(__DIR__ . '/../assets/' . $file);
    preg_match_all('/data-room="([^"]+)"/', $html, $found);
    foreach ($found[1] as $code) {
        $roomFloors[$code] = $floorName;
    }
}

// Shared <head>, CSS link and nav bar
$page_title = 'Find Available Rooms';
require __DIR__ . '/../includes/header.php';
?>

<!-- Layout: the 3D map is the main part of the page. Top row of the
     form (always visible): Booking Date, Room Name and the buttons. The
     optional filters (times, attendees, floor) fold away behind "More
     filters". After a date is picked, rooms that are free turn green on
     the map; with a time picked too, clicking a green room name opens its
     booking form. The free rooms are also listed as cards under the map.
     Script: assets/js/free_rooms.js -->
<h1>Find a room</h1>

<form id="freeRoomsForm" class="card finder-form">

    <div class="finder-top">
        <div class="form-row">
            <label for="booking_date">Booking Date</label>
            <input
                type="date"
                id="booking_date"
                name="date"
                min="<?= date('Y-m-d') ?>"
                required
            >
        </div>

        <div class="form-row">
            <label for="room_name">Room Name (Optional)</label>
            <!-- list= shows the real room names as suggestions while typing -->
            <input
                type="search"
                id="room_name"
                name="room_name"
                maxlength="100"
                list="roomNameList"
                placeholder="e.g. Tutorial"
                autocomplete="off"
            >
            <datalist id="roomNameList">
                <?php foreach ($activeRooms as $r): ?>
                    <option value="<?= e($r['Room_Name']) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>

        <div class="form-row actions finder-buttons">
            <button class="btn" type="submit">Search Rooms</button>
            <button type="button" class="btn btn-secondary" id="filterToggle"
                    aria-controls="moreFilters" aria-expanded="false">More filters <span aria-hidden="true">&#9662;</span></button>
        </div>
    </div>

    <!-- Optional filters, hidden until "More filters" is pressed -->
    <div id="moreFilters" class="finder-more" hidden>
        <div class="form-row">
            <label for="start_time">Start Time (Optional)</label>
            <!-- 24-hour times inside working hours only (time_options() in booking_rules.php) -->
            <select id="start_time" name="start_time">
                <option value="">Any time</option>
                <?= time_options('', BOOKING_DAY_START, '16:30') ?>
            </select>
        </div>

        <div class="form-row">
            <label for="end_time">End Time (Optional)</label>
            <select id="end_time" name="end_time">
                <option value="">Any time</option>
                <?= time_options('', '08:30', BOOKING_DAY_END) ?>
            </select>
        </div>

        <div class="form-row">
            <label for="attendee_count">Attendees (Optional)</label>
            <input
                type="number"
                id="attendee_count"
                name="attendee_count"
                min="1"
                placeholder="e.g. 20"
            >
        </div>

        <div class="form-row">
            <label for="floor">Floor (Optional)</label>
            <select id="floor" name="floor">
                <option value="">All floors</option>
                <?php foreach ($floors as $f): ?>
                    <option value="<?= e($f) ?>"><?= e($f) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

</form>

<p id="filterSummary" class="finder-summary" aria-live="polite">Pick a date: the free rooms turn green on the map.
    Add a time under <strong>More filters</strong> to book straight from the map.</p>

<p id="searchMessage" class="muted" aria-live="polite"></p>

<!-- 3D floor maps. Before a search: clicking a room fills in "Room Name".
     After a search: green = free at that time, and clicking it books it. -->
<section class="card floor-map" aria-labelledby="floorMapTitle">
    <h2 id="floorMapTitle">Floor map</h2>
    <p class="muted" id="mapHelp">Rooms with a teal edge can be booked. Drag to turn the map, scroll or pinch to zoom.</p>

    <!-- One button per floor that has a 3D model -->
    <div class="floor-tabs" role="group" aria-label="Choose a floor map">
        <?php foreach ($floorMaps as $floorName => $mapUrl): ?>
            <button type="button" class="btn btn-small btn-secondary" data-map-floor="<?= e($floorName) ?>"
                    aria-pressed="<?= $floorName === $firstMap ? 'true' : 'false' ?>"><?= e($floorName) ?></button>
        <?php endforeach; ?>
    </div>

    <p id="mapPick" aria-live="polite"></p>
    <p id="mapNotice" class="muted" hidden></p>
    <iframe
        id="floorMap"
        src="<?= e($floorMaps[$firstMap]) ?>"
        title="3D map of <?= e($firstMap) ?>"
        data-floor="<?= e($firstMap) ?>"
        data-maps="<?= e(json_encode($floorMaps)) ?>"
        data-rooms="<?= e(json_encode($roomNames)) ?>"
        data-room-floors="<?= e(json_encode($roomFloors)) ?>"
    ></iframe>
</section>

<h2>Free rooms list</h2>
<div id="roomResults" class="grid" aria-live="polite">
    <p class="muted">After a search, the free rooms are listed here too.</p>
</div>

<p class="muted">Active rooms in the system: <?= $roomsCount ?></p>

<script src="<?= e(url('assets/js/free_rooms.js')) ?>" defer></script>

<?php require __DIR__ . '/../includes/footer.php';
