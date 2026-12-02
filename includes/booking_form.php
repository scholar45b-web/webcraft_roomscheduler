<?php
/**
 * booking_form.php
 *
 * Shared booking form.
 *
 * Supported modes:
 * new  = New booking
 * edit = Edit existing booking
 * again = Apply again
 */

$mode = $mode ?? 'new';

$allowedModes = ['new', 'edit', 'again'];

if (!in_array($mode, $allowedModes, true)) {
    $mode = 'new';
}

// Default form values
$formData = [
    'room_id' => '',
    'title' => '',
    'date' => '',
    'start_time' => '',
    'end_time' => '',
    'attendee_count' => 1,
    'special_requests' => ''
];

// Use supplied booking data when editing or applying again
if (isset($booking) && is_array($booking)) {
    $formData['room_id'] = $booking['Booking_Room_ID'] ?? '';
    $formData['title'] = $booking['Booking_Title'] ?? '';
    $formData['date'] = $booking['Booking_Date'] ?? '';
    $formData['start_time'] = isset($booking['Booking_Start_Time'])
        ? substr($booking['Booking_Start_Time'], 0, 5) : '';
    $formData['end_time'] = isset($booking['Booking_End_Time'])
        ? substr($booking['Booking_End_Time'], 0, 5) : '';
    $formData['attendee_count'] = $booking['Booking_Attendee_Count'] ?? 1;
    $formData['special_requests'] = $booking['Booking_Special_Requests'] ?? '';
}

// Preserve submitted values after validation errors
if (isset($oldInput) && is_array($oldInput)) {
    $formData = array_merge($formData, $oldInput);
}

$errors = $errors ?? [];

$escape = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

$formTitle = [
    'new' => 'New Room Booking',
    'edit' => 'Edit Booking',
    'again' => 'Apply for Another Booking'
][$mode];

$submitLabel = [
    'new' => 'Submit Booking',
    'edit' => 'Save Changes',
    'again' => 'Submit Booking Again'
][$mode];

$actionUrl = $actionUrl ?? 'booking_save.php';
?>

<section class="booking-form-section card form-narrow">

    <h2><?= $escape($formTitle) ?></h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= $escape($actionUrl) ?>">

        <input type="hidden" name="mode"
               value="<?= $escape($mode) ?>">

        <?php if ($mode === 'edit' && !empty($booking['Booking_ID'])): ?>
            <input type="hidden" name="booking_id"
                   value="<?= $escape($booking['Booking_ID']) ?>">
        <?php endif; ?>

        <div class="form-row">
            <label for="room_id">Select Room</label>

            <select name="room_id" id="room_id" required>
                <option value="">-- Select a room --</option>

                <?php
                // $opt, not $room: this file is included, so it shares
                // variables with the page and must not overwrite its $room.
                $selectedCapacity = null;
                foreach (($rooms ?? []) as $opt):
                    $isSelected = (string)$formData['room_id'] === (string)$opt['Room_ID'];
                    if ($isSelected) {
                        $selectedCapacity = (int)$opt['Room_Capacity'];
                    }
                ?>
                    <option
                        value="<?= $escape($opt['Room_ID']) ?>"
                        data-capacity="<?= $escape($opt['Room_Capacity']) ?>"
                        <?= $isSelected ? 'selected' : '' ?>>
                        <?= $escape($opt['Room_Code']) ?>
                        - <?= $escape($opt['Room_Name']) ?>
                        (Capacity: <?= $escape($opt['Room_Capacity']) ?>)
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="form-row">
            <label for="title">Booking Title / Purpose</label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="255"
                value="<?= $escape($formData['title']) ?>"
                required>
        </div>

        <div class="form-row">
            <label for="date">Booking Date</label>

            <input
                type="date"
                id="date"
                name="date"
                min="<?= date('Y-m-d') ?>"
                value="<?= $escape($formData['date']) ?>"
                required>
        </div>

        <div class="form-row">
            <label for="start_time">Start Time</label>

            <input
                type="time"
                id="start_time"
                name="start_time"
                min="08:00"
                max="17:00"
                value="<?= $escape($formData['start_time']) ?>"
                required>
        </div>

        <div class="form-row">
            <label for="end_time">End Time</label>

            <input
                type="time"
                id="end_time"
                name="end_time"
                min="08:00"
                max="17:00"
                value="<?= $escape($formData['end_time']) ?>"
                required>
        </div>

        <div class="form-row">
            <label for="attendee_count">
                Number of Attendees
                <span class="hint" id="capacityHint"><?= $selectedCapacity
                    ? '(maximum ' . $escape($selectedCapacity) . ' for this room)' : '' ?></span>
            </label>

            <!-- max = the selected room's capacity, so the browser stops a
                 too-big number before submitting; booking_save.php still
                 checks it on the server. booking_form.js updates max and the
                 hint when a different room is picked. -->
            <input
                type="number"
                id="attendee_count"
                name="attendee_count"
                min="1"
                <?= $selectedCapacity ? 'max="' . $escape($selectedCapacity) . '"' : '' ?>
                value="<?= $escape($formData['attendee_count']) ?>"
                required>
        </div>

        <div class="form-row">
            <label for="special_requests">Special Requests (Optional)</label>

            <textarea
                id="special_requests"
                name="special_requests"
                rows="4"><?= $escape($formData['special_requests']) ?></textarea>
        </div>

        <button class="btn" type="submit">
            <?= $escape($submitLabel) ?>
        </button>

    </form>
</section>

<script src="<?= $escape(url('assets/js/booking_form.js')) ?>" defer></script>