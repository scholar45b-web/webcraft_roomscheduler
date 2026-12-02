<?php
/*
 * auth/login.php — login handler (POST only).
 *
 * IN:     POST email, password, csrf
 * CHECKS: CSRF token; both fields filled; user exists, is Active and
 *         password_verify() passes — every failure gives the SAME message,
 *         so nobody can find out which emails have accounts
 * TABLE:  READ User JOIN Role
 * OUT:    success -> new session id, user stored in session, role home page
 *         failure -> back to index.php with "Wrong email or password"
 */
require_once __DIR__ . '/../includes/auth.php';
check_csrf();

// Any login attempt first logs out whoever is logged in on this browser.
// Otherwise a FAILED attempt would leave the previous user logged in, and
// index.php would forward you into that other person's account.
unset($_SESSION['user']);

$email    = post_str('email');
$password = $_POST['password'] ?? '';

$fail = function () use ($email) {
    keep_old(['email' => $email]);          // refill the email, never the password
    flash('error', 'Wrong email or password.');
    redirect('index.php');
};

if ($email === '' || !is_string($password) || $password === '') {
    $fail();
}

$stmt = $conn->prepare(
    'SELECT u.User_ID, u.User_Full_Name, u.User_Password, u.User_Account_Status, r.Role_Name
       FROM `User` u
       JOIN Role r ON r.Role_ID = u.User_Role_ID
      WHERE u.User_Email = ?'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || $row['User_Account_Status'] !== 'Active' || !password_verify($password, $row['User_Password'])) {
    $fail();
}

// New session id after login, so an id someone planted or saw before
// login is useless (stops session fixation). true = delete the old one.
session_regenerate_id(true);
$_SESSION['user'] = [
    'id'   => (int)$row['User_ID'],
    'name' => $row['User_Full_Name'],
    'role' => $row['Role_Name'],
];
unset($_SESSION['old'], $_SESSION['timed_out']);
$_SESSION['last_activity'] = time();   // starts the inactivity clock (see auth.php)

redirect(home_for($row['Role_Name']));
