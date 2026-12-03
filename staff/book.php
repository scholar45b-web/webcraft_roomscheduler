<?php
/*
 * staff/book.php — the new-booking form (Staff).
 *
 * IN:     GET room_id (required), and optionally date, start_time,
 *         end_time, attendee_count — filled in by Find a room (a "Book
 *         this" card or a green room clicked on the 3D map)
 * TABLE:  READ Room (the chosen room must exist and be active; the list
 *         of active rooms for the dropdown comes from active_rooms())
 * OUT:    the shared form (includes/booking_form.php) with those values
 *         filled in. It posts to staff/booking_save.php. A bad room_id or
 *         an attendee count above the room's capacity stops with a short
 *         message instead of the form.
 */
// Login + Staff check (uses the shared login system in includes/auth.php)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';

require_role('Staff');

// 3. Get selected room ID
$roomId = filter_input(INPUT_GET, 'room_id', FILTER_VALIDATE_INT);

$date = $_GET['date'] ?? '';
$startTime = $_GET['start_time'] ?? '';
$endTime = $_GET['end_time'] ?? '';
$attendeeCount = $_GET['attendee_count'] ?? '';

if (!$roomId || $roomId < 1) {
    exit('Please select a valid room.');
}

// 4. Get active room
$stmt = $conn->prepare("
    SELECT Room_ID, Room_Code, Room_Name, Room_Capacity
    FROM Room
    WHERE Room_ID = ?
      AND Room_Is_Active = 1
");

$stmt->bind_param('i', $roomId);
$stmt->execute();

$stmt->bind_result(
    $dbRoomId,
    $dbRoomCode,
    $dbRoomName,
    $dbRoomCapacity
);

$room = null;

if ($stmt->fetch()) {
    $room = [
        'Room_ID' => $dbRoomId,
        'Room_Code' => $dbRoomCode,
        'Room_Name' => $dbRoomName,
        'Room_Capacity' => $dbRoomCapacity
    ];
}

$stmt->close();

if (!$room) {
    exit('Room not found or inactive.');
}

// 5. Check optional attendee count
if ($attendeeCount !== '') {
    if (
        !ctype_digit((string)$attendeeCount) ||
        (int)$attendeeCount < 1 ||
        (int)$attendeeCount > (int)$room['Room_Capacity']
    ) {
        exit('Invalid attendee count for this room.');
    }
}

// 6. Escape output
function h($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// 7. Load shared booking form
$mode = 'new';

// Every active room in the dropdown, with the one picked on the search
// page pre-selected, so the user can still switch room here.
$rooms = active_rooms($conn);

$oldInput = [
    'room_id' => $roomId,
    'date' => $date,
    'start_time' => $startTime,
    'end_time' => $endTime,
    'attendee_count' => $attendeeCount !== ''
        ? $attendeeCount
        : 1
];

$errors = [];

$actionUrl = 'booking_save.php';

// Shared <head>, CSS link and nav bar
$page_title = 'Book a Room';
require __DIR__ . '/../includes/header.php';
?>

<?php // .page-center: heading, form and link in one column in the middle of the page ?>
<div class="page-center">
<h1>Room Booking</h1>

<?php require __DIR__ . '/../includes/booking_form.php'; ?>

<p>
    <a href="free_rooms.php">Back to room search</a>
</p>
</div>

<?php require __DIR__ . '/../includes/footer.php';