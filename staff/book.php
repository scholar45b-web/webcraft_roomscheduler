
<?php
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking_rules.php';

// 1. Check login
if (empty($_SESSION['User_ID'])) {
    http_response_code(401);
    exit('Please log in first.');
}

// 2. Verify Staff role using database
$userId = (int) $_SESSION['User_ID'];

$stmt = $conn->prepare("
    SELECT r.Role_Name
    FROM `User` u
    JOIN Role r ON u.User_Role_ID = r.Role_ID
    WHERE u.User_ID = ?
      AND u.User_Account_Status = 'Active'
");

$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($roleName);

$isStaff = $stmt->fetch() && $roleName === 'Staff';
$stmt->close();

if (!$isStaff) {
    http_response_code(403);
    exit('Staff access only.');
}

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

$rooms = [$room];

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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Book a Room</title>
</head>

<body>

    <h1>Room Booking</h1>

    <h2>Selected Room Information</h2>

    <p>
        Room Name:
        <strong><?= h($room['Room_Name']) ?></strong>
    </p>

    <p>
        Room Code:
        <?= h($room['Room_Code']) ?>
    </p>

    <p>
        Maximum Capacity:
        <?= h($room['Room_Capacity']) ?>
    </p>

    <hr>

    <?php
    require __DIR__ . '/../includes/booking_form.php';
    ?>

    <p>
        <a href="free_rooms.php">
            Back to room search
        </a>
    </p>

</body>
</html>