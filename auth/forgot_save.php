<?php
/*
 * auth/forgot_save.php — save a "forgot password" request (public, POST).
 *
 * IN:     POST email, note, csrf
 * CHECKS: CSRF; email format; note up to 255 characters.
 *         A request is saved only if the email belongs to an account and
 *         that account has no Pending request yet (stops duplicates).
 * TABLE:  READ User, READ + INSERT Password_Reset_Request
 * OUT:    ALWAYS the same "request sent" message, whether or not the email
 *         exists — so this form can't be used to find out who has an account
 */
require_once __DIR__ . '/../includes/auth.php';
check_csrf();

$email = post_str('email');
$note  = post_str('note');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($note) > 255) {
    keep_old(['email' => $email, 'note' => $note]);
    flash('error', 'Enter a valid email address (and keep the note under 255 characters).');
    redirect('forgot_password.php');
}

$stmt = $conn->prepare('SELECT User_ID FROM `User` WHERE User_Email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    $userId = (int)$row['User_ID'];
    $stmt = $conn->prepare(
        "SELECT 1 FROM Password_Reset_Request WHERE Reset_Request_User_ID = ? AND Reset_Request_Status = 'Pending'"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $alreadyPending = (bool)$stmt->get_result()->fetch_row();

    if (!$alreadyPending) {
        $noteOrNull = $note === '' ? null : $note;
        $stmt = $conn->prepare('INSERT INTO Password_Reset_Request (Reset_Request_User_ID, Reset_Request_Note) VALUES (?, ?)');
        $stmt->bind_param('is', $userId, $noteOrNull);
        $stmt->execute();
    }
}

flash('success', 'Request sent. If an account uses that email, an admin will set a temporary password and contact you.');
redirect('index.php');
