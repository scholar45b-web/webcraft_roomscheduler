<?php
/*
 * admin/request_decide.php — approve or reject one booking request (Admin, POST).
 *
 * IN:     POST id (Booking_ID), decision ('approve' or 'reject'), remarks,
 *         back (the inbox filters to return to), csrf
 * CHECKS: CSRF; decision is one of the two; remarks up to 255 characters and
 *         REQUIRED when rejecting (so the staff member knows why);
 *         the booking exists and is still Pending.
 *         Approve only: it hasn't started yet, the room is still active, and
 *         no APPROVED booking overlaps it (the clash check BLOCKS here, while
 *         booking_save.php only warns).
 * TABLE:  READ Booking, READ Room (locked), UPDATE Booking (status),
 *         INSERT Booking_Approval (who decided, when, remarks)
 *         — both writes in ONE transaction: a booking never changes status
 *         without its decision record, or the other way round.
 * OUT:    requests.php (same filters as before) with a message
 *
 * Two admins at once: the booking row and its room row are locked with
 * FOR UPDATE. A second admin approving another request for the same room
 * waits until the first one commits, then sees that approval in the clash
 * check, so two overlapping bookings can never both end up Approved.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_rules.php';
$me = require_role('Admin');
check_csrf();

$id       = int_param($_POST, 'id');
$decision = post_str('decision');
$remarks  = post_str('remarks');

// Go back to the same inbox view. Only the known filter names are kept,
// so nothing unexpected can be slipped into the redirect.
parse_str(post_str('back'), $backIn);
$back = 'admin/requests.php';
$keep = array_intersect_key(array_filter($backIn, 'is_string'), array_flip(['status', 'q', 'room', 'date', 'sort']));
if ($keep) {
    $back .= '?' . http_build_query($keep);
}

// ---------- 1. Check the form ----------
if ($decision !== 'approve' && $decision !== 'reject') {
    flash('error', 'Choose Approve or Reject.');
    redirect($back);
}
if (mb_strlen($remarks) > 255) {
    flash('error', 'Remarks can be at most 255 characters.');
    redirect($back);
}
if ($decision === 'reject' && $remarks === '') {
    flash('error', 'Please write a reason in Remarks when rejecting, so the staff member knows why.');
    redirect($back);
}

// ---------- 2. Decide, inside one transaction ----------
$conn->begin_transaction();

// Undo everything and go back with a message.
$stop = function (string $message) use ($conn, $back): void {
    $conn->rollback();
    flash('error', $message);
    redirect($back);
};

try {
    // Lock the booking row: nobody else can change it until we commit.
    $stmt = $conn->prepare(
        'SELECT b.Booking_Room_ID, b.Booking_Date, b.Booking_Start_Time, b.Booking_End_Time,
                b.Booking_Status, b.Booking_Title,
                TIMESTAMP(b.Booking_Date, b.Booking_Start_Time) > NOW() AS Not_Started,
                u.User_Full_Name
           FROM Booking b
           JOIN `User` u ON u.User_ID = b.Booking_Requester_ID
          WHERE b.Booking_ID = ?
          FOR UPDATE'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        $stop('That booking no longer exists.');
    }
    if ($booking['Booking_Status'] !== 'Pending') {
        $stop('That booking is already ' . strtolower($booking['Booking_Status']) . ', so it can no longer be decided.');
    }

    $roomId = (int)$booking['Booking_Room_ID'];

    if ($decision === 'approve') {
        // Lock the room row too, so approvals for the same room happen one at a time.
        $stmt = $conn->prepare('SELECT Room_Code, Room_Is_Active FROM Room WHERE Room_ID = ? FOR UPDATE');
        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!(int)$booking['Not_Started']) {
            $stop('This booking\'s start time has already passed, so it can only be rejected.');
        }
        if (!$room || !(int)$room['Room_Is_Active']) {
            $stop('This room has been deactivated, so the booking can only be rejected.');
        }
        if (room_has_clash($conn, $roomId, $booking['Booking_Date'],
                           $booking['Booking_Start_Time'], $booking['Booking_End_Time'], $id)) {
            $stop('Not approved: another APPROVED booking already uses ' . $room['Room_Code']
                . ' at an overlapping time. Reject this one, or cancel the other booking first.');
        }
    }

    $newStatus = $decision === 'approve' ? 'Approved' : 'Rejected';

    // "AND Booking_Status = 'Pending'" is a second safety net on top of the lock.
    $stmt = $conn->prepare(
        "UPDATE Booking SET Booking_Status = ? WHERE Booking_ID = ? AND Booking_Status = 'Pending'"
    );
    $stmt->bind_param('si', $newStatus, $id);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        $stop('The booking changed while you were deciding. Please check it and try again.');
    }
    $stmt->close();

    // The decision record. UNIQUE(Booking_Approval_Booking_ID) allows only one per booking.
    $remarksOrNull = $remarks === '' ? null : $remarks;
    $stmt = $conn->prepare(
        'INSERT INTO Booking_Approval
           (Booking_Approval_Booking_ID, Booking_Approval_Admin_ID, Booking_Approval_Decision, Booking_Approval_Remarks)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->bind_param('iiss', $id, $me['id'], $newStatus, $remarksOrNull);
    $stmt->execute();
    $stmt->close();

    // After approving: how many other Pending requests wanted an overlapping time?
    // They stay Pending (a waitlist) and only get the room if this one is cancelled.
    $waiting = 0;
    if ($decision === 'approve') {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM Booking
              WHERE Booking_Room_ID = ? AND Booking_Date = ? AND Booking_Status = 'Pending'
                AND Booking_Start_Time < ? AND Booking_End_Time > ?"
        );
        $stmt->bind_param('isss', $roomId, $booking['Booking_Date'],
                          $booking['Booking_End_Time'], $booking['Booking_Start_Time']);
        $stmt->execute();
        $waiting = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();
    }

    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    error_log('Booking decision failed: ' . $e->getMessage());
    flash('error', 'Something went wrong. Nothing was changed.');
    redirect($back);
}

$who = '"' . $booking['Booking_Title'] . '" (' . $booking['User_Full_Name'] . ')';
if ($decision === 'approve') {
    flash('success', 'Approved ' . $who . '.' . ($waiting
        ? " $waiting other pending request(s) for an overlapping time stay in the queue; they now show as clashing."
        : ''));
} else {
    flash('success', 'Rejected ' . $who . '.');
}
redirect($back);
