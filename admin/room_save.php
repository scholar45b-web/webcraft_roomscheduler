<?php
/*
 * admin/room_save.php — add or update a room (Admin, POST).
 *
 * IN:     POST id (0 = add), code, name, type, capacity, location, csrf
 * CHECKS: CSRF; every field filled; type is in ROOM_TYPES; capacity is a
 *         whole number 1-500 (checked here too, because the HTML min/max
 *         can be removed in DevTools); code and name not used by another room
 * TABLE:  READ Room (duplicates), INSERT or UPDATE Room
 * OUT:    success -> rooms.php with a message
 *         errors  -> back to the form with the typed values kept
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
check_csrf();

$id       = int_param($_POST, 'id');
$code     = post_str('code');
$name     = post_str('name');
$type     = post_str('type');
$location = post_str('location');
$capRaw   = post_str('capacity');

if ($id) {
    $stmt = $conn->prepare('SELECT Room_ID FROM Room WHERE Room_ID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->get_result()->fetch_row() ?: not_found();
}

$errors = [];
if ($code === '' || mb_strlen($code) > 20) {
    $errors[] = 'Room code is required (up to 20 characters).';
}
if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Room name is required (up to 100 characters).';
}
if (!in_array($type, ROOM_TYPES, true)) {
    $errors[] = 'Choose a room type from the list.';
}
if ($location === '' || mb_strlen($location) > 100) {
    $errors[] = 'Location is required (up to 100 characters).';
}
$capacity = filter_var($capRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
if ($capacity === false) {
    $errors[] = 'Capacity must be a whole number from 1 to 500.';
}

// Friendly message instead of a database "Duplicate entry" error.
$stmt = $conn->prepare('SELECT Room_ID FROM Room WHERE (Room_Code = ? OR Room_Name = ?) AND Room_ID <> ?');
$stmt->bind_param('ssi', $code, $name, $id);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
    $errors[] = 'That room code or name is already used.';
}

if ($errors) {
    foreach ($errors as $err) {
        flash('error', $err);
    }
    keep_old(['code' => $code, 'name' => $name, 'type' => $type, 'capacity' => $capRaw, 'location' => $location]);
    redirect('admin/room_form.php' . ($id ? '?id=' . $id : ''));
}

if (!$id) {
    $stmt = $conn->prepare(
        'INSERT INTO Room (Room_Code, Room_Name, Room_Type, Room_Capacity, Room_Location) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sssis', $code, $name, $type, $capacity, $location);
    $stmt->execute();
    flash('success', 'Room ' . $code . ' added.');
} else {
    $stmt = $conn->prepare(
        'UPDATE Room SET Room_Code = ?, Room_Name = ?, Room_Type = ?, Room_Capacity = ?, Room_Location = ?
          WHERE Room_ID = ?'
    );
    $stmt->bind_param('sssisi', $code, $name, $type, $capacity, $location, $id);
    $stmt->execute();
    flash('success', 'Room ' . $code . ' updated.');
}

redirect('admin/rooms.php');
