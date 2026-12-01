
<?php
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking_rules.php';

// --------------------------------------------------
// 1. Check login
// --------------------------------------------------

if (empty($_SESSION['User_ID'])) {
    http_response_code(401);
    exit('Please log in first.');
}

// --------------------------------------------------
// 2. Verify Staff role
// --------------------------------------------------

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

// --------------------------------------------------
// 3. Only accept POST requests
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// --------------------------------------------------
// 4. Get submitted values
// --------------------------------------------------

$mode = $_POST['mode'] ?? 'new';

if (!in_array($mode, ['new', 'again'], true)) {
    exit('Unsupported booking mode. Edit mode requires Part 4 integration.');
}

$roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);

$title = trim($_POST['title'] ?? '');
$date = trim($_POST['date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$attendeeCount = $_POST['attendee_count'] ?? '';
$specialRequests = trim($_POST['special_requests'] ?? '');

$errors = [];

// --------------------------------------------------
// 5. Validate required fields
// --------------------------------------------------

if (!$roomId || $roomId < 1) {
    $errors[] = 'Please select a valid room.';
}

if ($title === '' || strlen($title) > 255) {
    $errors[] = 'Booking title is required (maximum 255 characters).';
}

if (!is_string($attendeeCount) ||
    !ctype_digit($attendeeCount) ||
    (int)$attendeeCount < 1) {
    $errors[] = 'Please enter a valid attendee count.';
}

// --------------------------------------------------
// 6. Shared date and time validation
// --------------------------------------------------

if (is_string($date) && is_string($startTime) && is_string($endTime)) {
    $validationErrors = validate_booking(
        $date,
        $startTime,
        $endTime,
        $attendeeCount
    );

    $errors = array_merge($errors, $validationErrors);
}

// --------------------------------------------------
// 7. Check room exists and is active
// --------------------------------------------------

$room = null;

if ($roomId && $roomId > 0) {

    $stmt = $conn->prepare("
        SELECT Room_ID, Room_Name, Room_Capacity
        FROM Room
        WHERE Room_ID = ?
          AND Room_Is_Active = 1
    ");

    $stmt->bind_param('i', $roomId);
    $stmt->execute();

    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$room) {
        $errors[] = 'Room does not exist or is inactive.';
    } elseif (
        ctype_digit((string)$attendeeCount) &&
        (int)$attendeeCount > (int)$room['Room_Capacity']
    ) {
        $errors[] = 'Attendee count exceeds room capacity.';
    }
}

// --------------------------------------------------
// 8. Check approved booking clash
// --------------------------------------------------

if (
    empty($errors) &&
    room_has_clash(
        $conn,
        $roomId,
        $date,
        $startTime,
        $endTime
    )
) {
    $errors[] = 'This room is already booked for the selected time.';
}

// --------------------------------------------------
// 9. Check pending overlap (warning only)
// --------------------------------------------------

$hasPending = false;

if (empty($errors)) {
    $hasPending = room_has_pending_overlap(
        $conn,
        $roomId,
        $date,
        $startTime,
        $endTime
    );
}

// --------------------------------------------------
// 10. Insert new booking
// --------------------------------------------------

if (empty($errors)) {

    try {

        $conn->begin_transaction();

        // Recheck approved booking inside transaction
        if (room_has_clash(
            $conn,
            $roomId,
            $date,
            $startTime,
            $endTime
        )) {
            throw new Exception(
                'This room has just been approved for another booking.'
            );
        }

        $sql = "
            INSERT INTO Booking (
                Booking_Room_ID,
                Booking_Requester_ID,
                Booking_Title,
                Booking_Date,
                Booking_Start_Time,
                Booking_End_Time,
                Booking_Attendee_Count,
                Booking_Special_Requests,
                Booking_Status,
                Booking_Queued_At
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
        ";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            'iissssis',
            $roomId,
            $userId,
            $title,
            $date,
            $startTime,
            $endTime,
            $attendeeCount,
            $specialRequests
        );

        $stmt->execute();
        $stmt->close();

        $conn->commit();

        // Redirect after successful submission
        if ($hasPending) {
            header('Location: my_bookings.php?msg=waitlisted');
        } else {
            header('Location: my_bookings.php?msg=submitted');
        }

        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        error_log('Booking save failed: ' . $e->getMessage());

        $errors[] = 'Unable to save booking. Please try again.';
    }
}

// --------------------------------------------------
// 11. Display errors and preserve form values
// --------------------------------------------------

$rooms = [];

if ($room) {
    $rooms[] = $room;
}

$mode = $mode === 'again' ? 'again' : 'new';

$oldInput = [
    'room_id' => $roomId,
    'title' => $title,
    'date' => $date,
    'start_time' => $startTime,
    'end_time' => $endTime,
    'attendee_count' => $attendeeCount,
    'special_requests' => $specialRequests
];

$actionUrl = 'booking_save.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Error</title>
</head>
<body>

    <h1>Booking Not Submitted</h1>

    <?php
    require __DIR__ . '/../includes/booking_form.php';
    ?>

    <p>
        <a href="free_rooms.php">Back to room search</a>
    </p>

</body>
</html>