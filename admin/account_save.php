<?php
/*
 * admin/account_save.php — create or update an account (Admin, POST).
 *
 * IN:     POST id (0 = create), full_name, email, phone, role_id, password, csrf
 * CHECKS: CSRF; name and valid email required; phone format if given;
 *         role exists; password >= 8 chars (required on create, optional
 *         on edit); email not used by another account; an admin can't
 *         change their own role (they would lock themselves out)
 * TABLE:  READ Role, READ User (duplicate email), INSERT or UPDATE User
 * OUT:    success -> accounts.php with a message
 *         errors  -> back to the form with the typed values kept
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Admin');
check_csrf();

$id       = int_param($_POST, 'id');
$name     = post_str('full_name');
$email    = post_str('email');
$phone    = post_str('phone');
$roleId   = int_param($_POST, 'role_id');
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';

// Edit mode: the account must exist.
$existing = null;
if ($id) {
    $stmt = $conn->prepare('SELECT User_ID, User_Role_ID FROM `User` WHERE User_ID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc() ?: not_found();
}

$errors = [];
if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Full name is required (up to 100 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'Enter a valid email address.';
}
if ($phone !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $phone)) {
    $errors[] = 'Phone may contain only digits, spaces, + and - (7 to 20 characters).';
}

$stmt = $conn->prepare('SELECT Role_ID FROM Role WHERE Role_ID = ?');
$stmt->bind_param('i', $roleId);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    $errors[] = 'Choose a valid role.';
}
if ($existing && $id === $me['id'] && $roleId !== (int)$existing['User_Role_ID']) {
    $errors[] = "You can't change your own role.";
}

if (!$id && strlen($password) < 8) {
    $errors[] = 'The temporary password must be at least 8 characters.';
} elseif ($id && $password !== '' && strlen($password) < 8) {
    $errors[] = 'A new password must be at least 8 characters.';
}

// Email must be unique. In create mode $id is 0, so no row is skipped.
$stmt = $conn->prepare('SELECT User_ID FROM `User` WHERE User_Email = ? AND User_ID <> ?');
$stmt->bind_param('si', $email, $id);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
    $errors[] = 'That email is already used by another account.';
}

if ($errors) {
    foreach ($errors as $err) {
        flash('error', $err);
    }
    keep_old(['full_name' => $name, 'email' => $email, 'phone' => $phone, 'role_id' => $roleId]);
    redirect('admin/account_form.php' . ($id ? '?id=' . $id : ''));
}

$phoneOrNull = $phone === '' ? null : $phone;

if (!$id) {
    // Never store the plain password: bcrypt hash only ($2y$...).
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare(
        'INSERT INTO `User` (User_Role_ID, User_Email, User_Full_Name, User_Password, User_Number_Phone)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('issss', $roleId, $email, $name, $hash, $phoneOrNull);
    $stmt->execute();
    flash('success', 'Account created for ' . $name . '.');
} elseif ($password === '') {
    // Blank password on edit = keep the old one, so the column isn't touched.
    $stmt = $conn->prepare(
        'UPDATE `User` SET User_Role_ID = ?, User_Email = ?, User_Full_Name = ?, User_Number_Phone = ?
          WHERE User_ID = ?'
    );
    $stmt->bind_param('isssi', $roleId, $email, $name, $phoneOrNull, $id);
    $stmt->execute();
    flash('success', 'Account updated.');
} else {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare(
        'UPDATE `User` SET User_Role_ID = ?, User_Email = ?, User_Full_Name = ?, User_Number_Phone = ?, User_Password = ?
          WHERE User_ID = ?'
    );
    $stmt->bind_param('issssi', $roleId, $email, $name, $phoneOrNull, $hash, $id);
    $stmt->execute();
    flash('success', 'Account updated, including the password.');
}

// Keep the name in the nav bar correct if admins edit themselves.
if ($id === $me['id']) {
    $_SESSION['user']['name'] = $name;
}

redirect('admin/accounts.php');
