<?php
/*
 * admin/room_status.php — deactivate or reactivate a room (Admin, POST).
 * This is the "delete" of rooms: a soft delete, the row always stays so
 * old bookings still point at it.
 *
 * IN:     POST id, csrf
 * CHECKS: CSRF; room exists; when deactivating, no upcoming Approved
 *         bookings use the room (those people were promised it)
 * TABLE:  READ Room, READ Booking (count), UPDATE Room (flip Room_Is_Active)
 * OUT:    rooms.php with a message
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
check_csrf();

$id = int_param($_POST, 'id');
$stmt = $conn->prepare('SELECT Room_Code, Room_Is_Active FROM Room WHERE Room_ID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc() ?: not_found();

$deactivating = (int)$room['Room_Is_Active'] === 1;

if ($deactivating) {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM Booking
          WHERE Booking_Room_ID = ? AND Booking_Status = 'Approved' AND Booking_Date >= CURDATE()"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $upcoming = (int)$stmt->get_result()->fetch_row()[0];
    if ($upcoming > 0) {
        flash('error', "Can't deactivate {$room['Room_Code']}: $upcoming upcoming approved booking(s) use this room. Cancel or move them first.");
        redirect('admin/rooms.php');
    }
}

// 1 - 1 = 0 and 1 - 0 = 1, so this flips active <-> inactive.
$stmt = $conn->prepare('UPDATE Room SET Room_Is_Active = 1 - Room_Is_Active WHERE Room_ID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();

flash('success', 'Room ' . $room['Room_Code'] . ($deactivating ? ' deactivated.' : ' reactivated.'));
redirect('admin/rooms.php');
