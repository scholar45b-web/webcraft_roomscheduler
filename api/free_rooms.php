<?php
/*
 * api/free_rooms.php — which rooms are free? (JSON, Staff only)
 *
 * IN:     GET date (required, YYYY-MM-DD)
 *         GET start_time + end_time (optional, HH:MM, give both or neither)
 *         GET attendee_count (optional, whole number >= 1)
 *         GET floor (optional, exact Room_Location, e.g. "Floor 1")
 *         GET room_name (optional, part of a Room_Name or Room_Code)
 * TABLE:  READ Room, READ Booking
 * OUT:    {"ok": true,  "data": [ {room...}, ... ]}
 *         {"ok": false, "error": "message"}   (with a 4xx status code)
 *
 * Rooms have no "booked" flag: a room is only busy at certain times on
 * certain days. So "free" is worked out here, every time, from Booking:
 *   - only APPROVED bookings block a room (Pending ones are a queue)
 *   - two time ranges overlap when  existing start < new end
 *                                AND existing end   > new start
 *     (so 09:00-10:00 and 10:00-11:00 do NOT clash)
 * With no times given, every active room is listed together with the
 * times it is already booked that day, so the user can pick a gap.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';

require_role('Staff');   // not logged in -> 401 JSON (see auth.php)

header('Content-Type: application/json');

// Send an error as JSON and stop.
function fail(string $message, int $status = 400): void
{
    http_response_code($status);
    exit(json_encode(['ok' => false, 'error' => $message]));
}

// ---------- 1. Read and check the inputs ----------
$date      = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : '';
$startTime = is_string($_GET['start_time'] ?? null) ? trim($_GET['start_time']) : '';
$endTime   = is_string($_GET['end_time'] ?? null) ? trim($_GET['end_time']) : '';
$attendees = is_string($_GET['attendee_count'] ?? null) ? trim($_GET['attendee_count']) : '';
$floor     = is_string($_GET['floor'] ?? null) ? trim($_GET['floor']) : '';
$roomName  = is_string($_GET['room_name'] ?? null) ? trim($_GET['room_name']) : '';

$hasTimes = ($startTime !== '' || $endTime !== '');

if ($hasTimes) {
    if ($startTime === '' || $endTime === '') {
        fail('Please enter both start time and end time.');
    }
    // Same rules as booking_save.php: valid date, not in the past,
    // start before end, inside 08:00-17:00.
    $errors = validate_booking($date, $startTime, $endTime);
    if ($errors) {
        fail($errors[0]);
    }
} else {
    // No times: only the date needs checking.
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        fail('Please enter a valid booking date.');
    }
    if ($d < new DateTime('today')) {
        fail('Booking date cannot be in the past.');
    }
}

if ($attendees !== '' && (!ctype_digit($attendees) || (int)$attendees < 1)) {
    fail('Attendee count must be a whole number of at least 1.');
}

if (mb_strlen($floor) > 100 || mb_strlen($roomName) > 100) {
    fail('Floor or room name is too long.');
}

// ---------- 2. Find the rooms ----------
// The WHERE clause grows one condition per filled-in filter; the values
// are bound with ?, so user input never goes into the SQL text.
$sql = 'SELECT r.Room_ID, r.Room_Code, r.Room_Name, r.Room_Type,
               r.Room_Capacity, r.Room_Location
          FROM Room r
         WHERE r.Room_Is_Active = 1';
$types  = '';
$params = [];

if ($attendees !== '') {
    $sql .= ' AND r.Room_Capacity >= ?';
    $types .= 'i';
    $params[] = (int)$attendees;
}

if ($floor !== '') {
    $sql .= ' AND r.Room_Location = ?';
    $types .= 's';
    $params[] = $floor;
}

if ($roomName !== '') {
    // "Part of the name" search. addcslashes() makes a typed % or _ count as
    // a normal letter instead of a LIKE wildcard.
    $like = '%' . addcslashes($roomName, '%_\\') . '%';
    $sql .= ' AND (r.Room_Name LIKE ? OR r.Room_Code LIKE ?)';
    $types .= 'ss';
    array_push($params, $like, $like);
}

if ($hasTimes) {
    // Leave out rooms with an APPROVED booking that overlaps the chosen time.
    $sql .= " AND NOT EXISTS (
                SELECT 1 FROM Booking b
                 WHERE b.Booking_Room_ID = r.Room_ID
                   AND b.Booking_Date = ?
                   AND b.Booking_Status = 'Approved'
                   AND b.Booking_Start_Time < ?
                   AND b.Booking_End_Time > ?
              )";
    $types .= 'sss';
    array_push($params, $date, $endTime, $startTime);
}

$sql .= ' ORDER BY r.Room_Capacity, r.Room_Code';

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---------- 3. Add each room's booked times for that day ----------
// One query for all rooms, then sorted into the right room in PHP.
$booked  = [];   // Room_ID => ['09:00-11:00', ...]
$pending = [];   // Room_ID => true when a Pending request overlaps the chosen time

$stmt = $conn->prepare(
    "SELECT Booking_Room_ID, Booking_Status,
            TIME_FORMAT(Booking_Start_Time, '%H:%i') AS s,
            TIME_FORMAT(Booking_End_Time,   '%H:%i') AS e
       FROM Booking
      WHERE Booking_Date = ?
        AND Booking_Status IN ('Approved', 'Pending')
      ORDER BY Booking_Start_Time"
);
$stmt->bind_param('s', $date);
$stmt->execute();
foreach ($stmt->get_result() as $b) {
    $id = (int)$b['Booking_Room_ID'];
    if ($b['Booking_Status'] === 'Approved') {
        $booked[$id][] = $b['s'] . '-' . $b['e'];
    } elseif ($hasTimes && $b['s'] < $endTime && $b['e'] > $startTime) {
        $pending[$id] = true;
    }
}
$stmt->close();

foreach ($rooms as &$room) {
    $id = (int)$room['Room_ID'];
    $room['Room_ID']       = $id;
    $room['Room_Capacity'] = (int)$room['Room_Capacity'];
    $room['Booked_Slots']  = $booked[$id] ?? [];
    $room['Has_Pending']   = isset($pending[$id]);   // others are already queued for this time
}
unset($room);   // break the & reference left by the loop

echo json_encode(['ok' => true, 'data' => $rooms]);
