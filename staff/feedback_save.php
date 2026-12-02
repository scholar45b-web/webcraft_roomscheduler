<?php
/*
 * staff/feedback_save.php — save one facility report (Staff, POST).
 *
 * IN:     POST room_id, facility_id ('' = the room in general), condition,
 *         comment, csrf
 * CHECKS: CSRF; the room exists and is active; the facility (if chosen)
 *         really belongs to that room; condition is one of the three;
 *         comment up to 500 characters, and required unless the
 *         condition is 'Working well'
 * TABLE:  READ Room, READ Room_Facility, INSERT Facility_Feedback
 * OUT:    success -> feedback.php with a message
 *         errors  -> back to the form with the typed values kept
 *
 * A problem report starts as 'Open' (the admin's to-do list).
 * A 'Working well' report is saved as 'Noted': nothing to fix.
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Staff');
check_csrf();

$conditions = ['Working well', 'Needs maintenance', 'Not working'];

$roomId     = int_param($_POST, 'room_id');
$facilityId = int_param($_POST, 'facility_id');   // 0 = room in general
$condition  = post_str('condition');
$comment    = post_str('comment');

$errors = [];

// ---------- 1. The room must exist and be bookable ----------
$stmt = $conn->prepare('SELECT Room_ID FROM Room WHERE Room_ID = ? AND Room_Is_Active = 1');
$stmt->bind_param('i', $roomId);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    $errors[] = 'Choose a room from the list.';
}
$stmt->close();

// ---------- 2. The facility must be one this room has ----------
if ($facilityId) {
    $stmt = $conn->prepare('SELECT 1 FROM Room_Facility WHERE Room_ID = ? AND Facility_ID = ?');
    $stmt->bind_param('ii', $roomId, $facilityId);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        $errors[] = 'That facility is not listed for this room. Choose it again from the list.';
    }
    $stmt->close();
}

// ---------- 3. Condition and comment ----------
if (!in_array($condition, $conditions, true)) {
    $errors[] = 'Choose how it is working.';
}
if (mb_strlen($comment) > 500) {
    $errors[] = 'Please keep the comment under 500 characters.';
}
if ($condition !== 'Working well' && $comment === '') {
    $errors[] = 'Please describe the problem, so the technician knows what to fix.';
}

if ($errors) {
    foreach ($errors as $err) {
        flash('error', $err);
    }
    keep_old(['room_id' => $roomId, 'facility_id' => $facilityId, 'condition' => $condition, 'comment' => $comment]);
    redirect('staff/feedback.php');
}

// ---------- 4. Save ----------
$facilityOrNull = $facilityId ?: null;   // NULL = whole room (skips the room+facility foreign key)
$commentOrNull  = $comment === '' ? null : $comment;
$status         = $condition === 'Working well' ? 'Noted' : 'Open';

$stmt = $conn->prepare(
    'INSERT INTO Facility_Feedback
       (Feedback_User_ID, Feedback_Room_ID, Feedback_Facility_ID, Feedback_Condition, Feedback_Comment, Feedback_Status)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('iiisss', $me['id'], $roomId, $facilityOrNull, $condition, $commentOrNull, $status);
$stmt->execute();
$stmt->close();

flash('success', $status === 'Open'
    ? 'Thank you. Your report was sent to the faculty office; you can follow its status below.'
    : 'Thank you for the feedback.');
redirect('staff/feedback.php');
