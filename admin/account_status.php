<?php
/*
 * admin/account_status.php — deactivate or reactivate an account (Admin, POST).
 * This is the "delete" of accounts: a soft delete, the row always stays.
 *
 * IN:     POST id, csrf
 * CHECKS: CSRF; account exists; it is not your own account
 * TABLE:  UPDATE User (flips User_Account_Status Active <-> Inactive)
 * OUT:    accounts.php with a message
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Admin');
check_csrf();

$id = int_param($_POST, 'id');
if ($id === $me['id']) {
    flash('error', "You can't deactivate your own account.");
    redirect('admin/accounts.php');
}

$stmt = $conn->prepare('SELECT User_Full_Name, User_Account_Status FROM `User` WHERE User_ID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc() ?: not_found();

$stmt = $conn->prepare(
    "UPDATE `User`
        SET User_Account_Status = IF(User_Account_Status = 'Active', 'Inactive', 'Active')
      WHERE User_ID = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();

$now = $account['User_Account_Status'] === 'Active' ? 'deactivated' : 'activated';
flash('success', $account['User_Full_Name'] . ' was ' . $now . '.');
redirect('admin/accounts.php');
