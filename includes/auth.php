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

// Log people out after this many minutes with no page visits, so a
// computer left logged in (e.g. in a lab) can't be used by someone else.
const SESSION_IDLE_MINUTES = 30;

if (session_status() === PHP_SESSION_NONE) {
    // Keep session files on the server a little longer than the limit, so
    // PHP's own cleanup never removes a session before our check below does.
    ini_set('session.gc_maxlifetime', (string)(SESSION_IDLE_MINUTES * 60 + 300));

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

// Inactivity timeout. auth/login.php sets 'last_activity' when you log in;
// every page you open after that moves it forward. If the gap is too long,
// everything in the session is thrown away (including the CSRF token) and
// require_role() sends you to the login page with a "timed out" message.
if (isset($_SESSION['user'])) {
    $idle = time() - (int)($_SESSION['last_activity'] ?? 0);
    if ($idle > SESSION_IDLE_MINUTES * 60) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['timed_out'] = true;      // read once by require_role()
    } else {
        $_SESSION['last_activity'] = time();
    }
}

// Don't let the browser keep copies of pages: after logging out (or
// switching account), Back must not show the previous person's page.
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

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
    global $conn;
    $roles = (array)$roles;
    $user  = current_user();

    // Re-read the account on every request, so an admin's changes apply
    // at once: a deactivated user is logged out, a changed role takes
    // effect, instead of waiting until that person logs out.
    if ($user !== null) {
        $stmt = $conn->prepare(
            'SELECT u.User_Full_Name, u.User_Account_Status, r.Role_Name
               FROM `User` u JOIN Role r ON r.Role_ID = u.User_Role_ID
              WHERE u.User_ID = ?'
        );
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row || $row['User_Account_Status'] !== 'Active') {
            unset($_SESSION['user']);
            $user = null;                       // treated as logged out below
        } else {
            $user['name'] = $row['User_Full_Name'];
            $user['role'] = $row['Role_Name'];
            $_SESSION['user'] = $user;
        }
    }

    if ($user === null) {                       // not logged in
        $timedOut = !empty($_SESSION['timed_out']);
        unset($_SESSION['timed_out']);
        if (is_api_request()) {
            http_response_code(401);
            header('Content-Type: application/json');
            exit(json_encode(['ok' => false, 'error' => $timedOut
                ? 'Your session timed out. Please refresh the page and log in again.'
                : 'Not logged in']));
        }
        redirect('index.php?msg=' . ($timedOut ? 'timeout' : 'login'));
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
