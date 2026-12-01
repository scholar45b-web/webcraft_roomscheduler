<?php
/*
 * auth/logout.php — ends the session.
 *
 * IN:     the session cookie
 * TABLE:  none
 * OUT:    session data, session cookie and server session all removed;
 *         redirect to index.php?msg=loggedout
 */
require_once __DIR__ . '/../includes/auth.php';

$_SESSION = [];

// Tell the browser to delete the cookie by giving it a date in the past.
$p = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $p['path'],
    'secure'   => $p['secure'],
    'httponly' => $p['httponly'],
    'samesite' => $p['samesite'],
]);

session_destroy();
redirect('index.php?msg=loggedout');
