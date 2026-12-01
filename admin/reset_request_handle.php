<?php
/*
 * admin/reset_request_handle.php — handle a reset request (Admin, POST).
 *
 * IN:     POST id, action ('reset' or 'dismiss'), password (for reset), csrf
 * CHECKS: CSRF; action is one of the two; the request exists and is still
 *         Pending; a temporary password has at least 8 characters
 * TABLE:  reset:   UPDATE User (new bcrypt hash) + UPDATE Password_Reset_Request
 *                  (Done, who, when) — in ONE transaction, so the password
 *                  never changes without the request being marked done
 *         dismiss: UPDATE Password_Reset_Request (Dismissed, who, when)
 * OUT:    reset_requests.php with a message
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Admin');
check_csrf();

$id       = int_param($_POST, 'id');
$action   = post_str('action');
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';

if ($action !== 'reset' && $action !== 'dismiss') {
    flash('error', 'Unknown action.');
    redirect('admin/reset_requests.php');
}
if ($action === 'reset' && strlen($password) < 8) {
    flash('error', 'The temporary password must be at least 8 characters.');
    redirect('admin/reset_requests.php');
}

$conn->begin_transaction();
try {
    // FOR UPDATE locks the row, so two admins can't handle it at the same time.
    $stmt = $conn->prepare(
        'SELECT q.Reset_Request_User_ID, q.Reset_Request_Status, u.User_Full_Name
           FROM Password_Reset_Request q JOIN `User` u ON u.User_ID = q.Reset_Request_User_ID
          WHERE q.Reset_Request_ID = ? FOR UPDATE'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();

    if (!$req || $req['Reset_Request_Status'] !== 'Pending') {
        $conn->rollback();
        flash('error', 'That request was already handled or no longer exists.');
        redirect('admin/reset_requests.php');
    }

    if ($action === 'reset') {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $userId = (int)$req['Reset_Request_User_ID'];
        $stmt = $conn->prepare('UPDATE `User` SET User_Password = ? WHERE User_ID = ?');
        $stmt->bind_param('si', $hash, $userId);
        $stmt->execute();
    }

    $status = $action === 'reset' ? 'Done' : 'Dismissed';
    $stmt = $conn->prepare(
        'UPDATE Password_Reset_Request
            SET Reset_Request_Status = ?, Reset_Request_Handled_By = ?, Reset_Request_Handled_At = NOW()
          WHERE Reset_Request_ID = ?'
    );
    $stmt->bind_param('sii', $status, $me['id'], $id);
    $stmt->execute();

    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    error_log('Reset request failed: ' . $e->getMessage());
    flash('error', 'Something went wrong. Nothing was changed.');
    redirect('admin/reset_requests.php');
}

flash('success', $action === 'reset'
    ? 'Temporary password set for ' . $req['User_Full_Name'] . '. Give it to them in person or by phone.'
    : 'Request from ' . $req['User_Full_Name'] . ' dismissed.');
redirect('admin/reset_requests.php');
