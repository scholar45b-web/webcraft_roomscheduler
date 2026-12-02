<?php
/**
 * booking_rules.php
 *
 * Shared booking validation and room clash rules.
 */

/**
 * Validate booking date and time.
 *
 * Returns an array of error messages.
 * Empty array means all checks passed.
 */
function validate_booking($date, $startTime, $endTime, $attendeeCount = null)
{
    $errors = [];

    // 1. Validate date format
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        $errors[] = 'Please enter a valid booking date.';
    } else {
        // 2. Date cannot be in the past
        $today = new DateTime('today');

        if ($dateObject < $today) {
            $errors[] = 'Booking date cannot be in the past.';
        }
    }

    // 3. Validate time format
    $validStart = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime);
    $validEnd = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $endTime);

    if (!$validStart || !$validEnd) {
        $errors[] = 'Please enter valid start and end times.';
    } else {
        // 4. Start time must be before end time
        if ($startTime >= $endTime) {
            $errors[] = 'Start time must be earlier than end time.';
        }

        // 5. Working hours: 08:00 - 17:00
        if ($startTime < '08:00' || $endTime > '17:00') {
            $errors[] = 'Booking time must be between 08:00 and 17:00.';
        }
    }

    // 6. Attendee count must be positive
    if ($attendeeCount !== null && (!is_numeric($attendeeCount) || (int)$attendeeCount < 1)) {
        $errors[] = 'Attendee count must be at least 1.';
    }

    return $errors;
}


// Working hours and the step between times in the time dropdowns.
const BOOKING_DAY_START = '08:00';
const BOOKING_DAY_END   = '17:00';
const SLOT_MINUTES      = 30;


/**
 * <option> tags for a 24-hour time dropdown, one every SLOT_MINUTES.
 *
 *   time_options('09:30', '08:00', '16:30')  ->  08:00, 08:30 ... 16:30
 *                                                with 09:30 selected
 *
 * A dropdown is used instead of <input type="time"> because the browser
 * shows that one as 12-hour AM/PM on many computers (easy to pick 12:00 AM
 * by mistake) and lets people type times outside working hours.
 * A saved time that isn't on the grid (e.g. 09:15) is still added, so
 * editing an old booking doesn't lose it.
 */
function time_options(string $selected, string $from, string $to): string
{
    $toMinutes = static function (string $hhmm): int {
        return (int)substr($hhmm, 0, 2) * 60 + (int)substr($hhmm, 3, 2);
    };

    $times = [];
    for ($m = $toMinutes($from); $m <= $toMinutes($to); $m += SLOT_MINUTES) {
        $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }

    $selected = substr($selected, 0, 5);   // '09:30:00' from the database -> '09:30'
    if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $selected)
        && $selected >= $from && $selected <= $to
        && !in_array($selected, $times, true)) {
        $times[] = $selected;
        sort($times);
    }

    $html = '';
    foreach ($times as $t) {
        $html .= '<option value="' . $t . '"' . ($t === $selected ? ' selected' : '') . '>' . $t . "</option>\n";
    }
    return $html;
}


/**
 * All bookable rooms, for the room dropdown in booking_form.php.
 * Smallest first, so the user can easily step up to a bigger room.
 */
function active_rooms(mysqli $conn): array
{
    return $conn->query(
        'SELECT Room_ID, Room_Code, Room_Name, Room_Capacity
           FROM Room
          WHERE Room_Is_Active = 1
          ORDER BY Room_Capacity, Room_Code'
    )->fetch_all(MYSQLI_ASSOC);
}


/**
 * Check whether a room has an overlapping APPROVED booking.
 *
 * True overlap:
 * Existing start < New end
 * AND
 * Existing end > New start
 *
 * Back-to-back bookings are allowed.
 *
 * $excludeBookingId is used when editing an existing booking.
 */
function room_has_clash(
    mysqli $conn,
    int $roomId,
    string $date,
    string $startTime,
    string $endTime,
    ?int $excludeBookingId = null
) {
    $sql = "
        SELECT Booking_ID
        FROM Booking
        WHERE Booking_Room_ID = ?
          AND Booking_Date = ?
          AND Booking_Status = 'Approved'
          AND Booking_Start_Time < ?
          AND Booking_End_Time > ?
    ";

    if ($excludeBookingId !== null) {
        $sql .= " AND Booking_ID != ?";
    }

    $stmt = $conn->prepare($sql);

    if ($excludeBookingId !== null) {
        $stmt->bind_param(
            'isssi',
            $roomId,
            $date,
            $endTime,
            $startTime,
            $excludeBookingId
        );
    } else {
        $stmt->bind_param(
            'isss',
            $roomId,
            $date,
            $endTime,
            $startTime
        );
    }

    $stmt->execute();
    $stmt->store_result();

    $hasClash = ($stmt->num_rows > 0);

    $stmt->close();

    return $hasClash;
}


/**
 * Check for overlapping PENDING bookings.
 *
 * Pending bookings do not block a room.
 * This function is only used to display a waitlist warning.
 */
function room_has_pending_overlap(
    mysqli $conn,
    int $roomId,
    string $date,
    string $startTime,
    string $endTime
) {
    $sql = "
        SELECT Booking_ID
        FROM Booking
        WHERE Booking_Room_ID = ?
          AND Booking_Date = ?
          AND Booking_Status = 'Pending'
          AND Booking_Start_Time < ?
          AND Booking_End_Time > ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        'isss',
        $roomId,
        $date,
        $endTime,
        $startTime
    );

    $stmt->execute();
    $stmt->store_result();

    $hasPending = ($stmt->num_rows > 0);

    $stmt->close();

    return $hasPending;
}