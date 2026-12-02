<?php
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

// Shared <head>, CSS link and nav bar
$page_title = 'Find Available Rooms';
require __DIR__ . '/../includes/header.php';
?>

<h1>Find Available Rooms</h1>

<p class="muted">Active rooms in the system: <?= $roomsCount ?></p>

<form id="freeRoomsForm" class="card filters">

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
        <label for="start_time">Start Time (Optional)</label>
        <input
            type="time"
            id="start_time"
            name="start_time"
            min="08:00"
            max="17:00"
        >
    </div>

    <div class="form-row">
        <label for="end_time">End Time (Optional)</label>
        <input
            type="time"
            id="end_time"
            name="end_time"
            min="08:00"
            max="17:00"
        >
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

    <div class="form-row actions">
        <button class="btn" type="submit">Search Rooms</button>
    </div>

</form>

<p id="searchMessage" class="muted" aria-live="polite"></p>

<div id="roomResults" class="grid" aria-live="polite">
    <p>Select a date and search for available rooms.</p>
</div>

<script src="<?= e(url('assets/js/free_rooms.js')) ?>" defer></script>

<?php require __DIR__ . '/../includes/footer.php';
