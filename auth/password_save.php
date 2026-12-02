<?php
/*
 * auth/password_save.php — save a new password for the logged-in user (POST).
 *
 * IN:     POST current_password, new_password, confirm_password, csrf
 * CHECKS: CSRF; logged in; the current password is correct (so someone
 *         using a computer you left logged in can't take over the account);
 *         new password 8-72 characters (bcrypt only uses the first 72
 *         bytes, so a longer one would be silently cut); both new boxes match;
 *         the new password differs from the current one
 * TABLE:  READ User (current hash), UPDATE User (new bcrypt hash)
 * OUT:    success -> new session id, home page with a message
 *         errors  -> back to change_password.php with a message
 *
 * Passwords are never put back into the form after an error (no keep_old),
 * so they are never stored in the session.
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role(['Staff', 'Admin']);
check_csrf();

// Read a password box exactly as typed (no trim: spaces may be part of it).
$pw = static function (string $key): string {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? $v : '';
};
$current = $pw('current_password');
$new     = $pw('new_password');
$confirm = $pw('confirm_password');

$back = function (string $message): void {
    flash('error', $message);
    redirect('change_password.php');
};

// ---------- 1. Check the current password ----------
$stmt = $conn->prepare('SELECT User_Password FROM `User` WHERE User_ID = ?');
$stmt->bind_param('i', $me['id']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || !password_verify($current, $row['User_Password'])) {
    $back('Your current password is wrong.');
}

// ---------- 2. Check the new password ----------
if (strlen($new) < 8 || strlen($new) > 72) {
    $back('The new password must be 8 to 72 characters long.');
}
if (!hash_equals($new, $confirm)) {
    $back('The two new passwords do not match.');
}
if (password_verify($new, $row['User_Password'])) {
    $back('The new password must be different from your current one.');
}

// ---------- 3. Save it (bcrypt hash only, never the plain text) ----------
$hash = password_hash($new, PASSWORD_BCRYPT);
$stmt = $conn->prepare('UPDATE `User` SET User_Password = ? WHERE User_ID = ?');
$stmt->bind_param('si', $hash, $me['id']);
$stmt->execute();
$stmt->close();

// A fresh session id, like after logging in: an old, possibly stolen
// session id stops working.
session_regenerate_id(true);

flash('success', 'Your password has been changed. Use the new one next time you log in.');
redirect(home_for($me['role']));
