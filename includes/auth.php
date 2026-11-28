<?php
/*
 * auth.php — sessions and the role guard (RBAC).
 *
 * IN:     the session cookie; $_SESSION['user'] set by auth/login.php
 * TABLE:  none (login.php reads User + Role)
 * OUT:    current_user(), require_role(), home_for()
 *
 * Every page and API file starts with:
 *   require_once __DIR__ . '/../includes/auth.php';
 *   require_role('Admin');          // or 'Staff', or ['Admin', 'Staff']
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    // HTTPS check: InfinityFree sits behind a proxy, so also trust its header.
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,          // cookie ends when the browser closes
        'path'     => '/',
        'httponly' => true,       // JavaScript can't read the cookie (limits XSS damage)
        'samesite' => 'Lax',      // other sites can't send POSTs with this cookie
        'secure'   => $https,     // only sent over HTTPS when the site uses HTTPS
    ]);
    session_start();
}

// The logged-in user as ['id' => 1001, 'name' => '...', 'role' => 'Admin'], or null.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Where each role lands after logging in.
function home_for(string $role): string
{
    return $role === 'Admin' ? 'admin/requests.php' : 'staff/free_rooms.php';
}

// Is this request for a JSON file in /api/? Those get JSON errors, not pages.
function is_api_request(): bool
{
    return strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false;
}

// The guard. Runs on the server, so typing an admin URL directly is blocked
// even if the link is hidden from the menu.
function require_role($roles): array
{
    $roles = (array)$roles;
    $user  = current_user();

    if ($user === null) {                       // not logged in
        if (is_api_request()) {
            http_response_code(401);
            header('Content-Type: application/json');
            exit(json_encode(['ok' => false, 'error' => 'Not logged in']));
        }
        redirect('index.php?msg=login');
    }

    if (!in_array($user['role'], $roles, true)) {   // logged in, wrong role
        http_response_code(403);
        if (is_api_request()) {
            header('Content-Type: application/json');
            exit(json_encode(['ok' => false, 'error' => "You don't have access"]));
        }
        exit("403 — You don't have access to this page.");
    }

    return $user;
}
