
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking_rules.php';

session_start();

// Temporary integration check.
// Replace this with Part 1's require_role('Staff')
// when the login module is available.
if (
    empty($_SESSION['User_ID']) ||
    empty($_SESSION['User_Role_ID'])
) {
    http_response_code(403);
    exit('Please log in as Staff to access room booking.');
}

$roomsCount = 0;
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM Room
     WHERE Room_Is_Active = 1"
);

if ($result) {
    $roomsCount = (int)$result->fetch_assoc()['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Available Rooms</title>
</head>
<body>

    <h1>Find Available Rooms</h1>

    <p>Active rooms in the system: <?= $roomsCount ?></p>

    <form id="freeRoomsForm">

        <div>
            <label for="booking_date">Booking Date</label>
            <input
                type="date"
                id="booking_date"
                name="date"
                min="<?= date('Y-m-d') ?>"
                required
            >
        </div>

        <div>
            <label for="start_time">Start Time (Optional)</label>
            <input
                type="time"
                id="start_time"
                name="start_time"
                min="08:00"
                max="17:00"
            >
        </div>

        <div>
            <label for="end_time">End Time (Optional)</label>
            <input
                type="time"
                id="end_time"
                name="end_time"
                min="08:00"
                max="17:00"
            >
        </div>

        <div>
            <label for="attendee_count">
                Number of Attendees (Optional)
            </label>

            <input
                type="number"
                id="attendee_count"
                name="attendee_count"
                min="1"
                placeholder="Enter number of attendees"
            >
        </div>

        <button type="submit">Search Rooms</button>

    </form>

    <div id="searchMessage" aria-live="polite"></div>

    <div id="roomResults" aria-live="polite">
        <p>Select a date and search for available rooms.</p>
    </div>

    <script src="../assets/js/free_rooms.js" defer></script>

</body>
</html>