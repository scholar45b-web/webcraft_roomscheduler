<?php
/*
 * admin/feedback_update.php — change a facility report's status and reply (Admin, POST).
 *
 * IN:     POST id, status, response, show (which tab to return to), csrf
 * CHECKS: CSRF; the report exists; status is one of the four;
 *         reply up to 255 characters
 * TABLE:  READ + UPDATE Facility_Feedback (status, reply, who, when)
 * OUT:    feedback.php (same tab) with a message
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Admin');
check_csrf();

$id       = int_param($_POST, 'id');
$status   = post_str('status');
$response = post_str('response');
$show     = in_array($_POST['show'] ?? '', ['todo', 'Resolved', 'Noted', 'all'], true) ? $_POST['show'] : 'todo';
$back     = 'admin/feedback.php?show=' . urlencode($show);

$stmt = $conn->prepare('SELECT Feedback_ID FROM Facility_Feedback WHERE Feedback_ID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->get_result()->fetch_row() ?: not_found();
$stmt->close();

if (!in_array($status, ['Open', 'In progress', 'Resolved', 'Noted'], true)) {
    flash('error', 'Choose a status from the list.');
    redirect($back);
}
if (mb_strlen($response) > 255) {
    flash('error', 'Please keep the reply under 255 characters.');
    redirect($back);
}

$responseOrNull = $response === '' ? null : $response;
$stmt = $conn->prepare(
    'UPDATE Facility_Feedback
        SET Feedback_Status = ?, Feedback_Admin_Response = ?,
            Feedback_Handled_By = ?, Feedback_Handled_At = NOW()
      WHERE Feedback_ID = ?'
);
$stmt->bind_param('ssii', $status, $responseOrNull, $me['id'], $id);
$stmt->execute();
$stmt->close();

flash('success', 'Report #' . $id . ' saved as ' . $status . '.');
redirect($back);
