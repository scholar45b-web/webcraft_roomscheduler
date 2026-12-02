<?php
/*
 * staff/booking_cancel.php — cancel one of your own bookings (Staff, POST).
 * This is the "delete" of bookings: a soft delete. The row stays with
 * status 'Cancelled', so the request history is never lost (schema notes).
 *
 * IN:     POST id, show (which My bookings tab to go back to), csrf
 * CHECKS: CSRF; the booking belongs to the logged-in user; it is still
 *         Pending or Approved; it has not started yet
 * TABLE:  READ Booking, UPDATE Booking (Booking_Status -> 'Cancelled')
 * OUT:    my_bookings.php with a message
 *
 * Cancelling an Approved booking frees the slot at once, because only
 * Approved bookings block a room (see api/free_rooms.php).
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Staff');
check_csrf();

$id   = int_param($_POST, 'id');
$show = in_array($_POST['show'] ?? '', ['upcoming', 'past', 'all'], true) ? $_POST['show'] : 'upcoming';
$back = 'staff/my_bookings.php?show=' . $show;

// "AND Booking_Requester_ID = ?" means another user's booking id simply
// isn't found, so nobody can cancel someone else's booking.
$stmt = $conn->prepare(
    'SELECT Booking_Title, Booking_Status,
            TIMESTAMP(Booking_Date, Booking_Start_Time) > NOW() AS Not_Started
       FROM Booking
      WHERE Booking_ID = ? AND Booking_Requester_ID = ?'
);
$stmt->bind_param('ii', $id, $me['id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc() ?: not_found();

if (!in_array($booking['Booking_Status'], ['Pending', 'Approved'], true)) {
    flash('error', $booking['Booking_Status'] === 'Cancelled'
        ? 'This booking is already cancelled.'
        : 'This booking was rejected, so there is nothing to cancel.');
    redirect($back);
}
if (!(int)$booking['Not_Started']) {
    flash('error', 'This booking has already started or finished, so it cannot be cancelled.');
    redirect($back);
}

// The same conditions are repeated in the UPDATE, so if an admin changes
// the booking between the SELECT above and this line, nothing is
// overwritten (affected_rows is then 0).
$stmt = $conn->prepare(
    "UPDATE Booking
        SET Booking_Status = 'Cancelled'
      WHERE Booking_ID = ? AND Booking_Requester_ID = ?
        AND Booking_Status IN ('Pending', 'Approved')
        AND TIMESTAMP(Booking_Date, Booking_Start_Time) > NOW()"
);
$stmt->bind_param('ii', $id, $me['id']);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    flash('success', 'Booking "' . $booking['Booking_Title'] . '" cancelled.');
} else {
    flash('error', 'The booking changed while you were cancelling it. Please check its status and try again.');
}
redirect($back);
