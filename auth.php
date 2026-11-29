<?php
// Shared session + role helpers. Include at the top of every protected page.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

function home_for(string $role): string {
    return [
        'admin'   => 'dashboard.php',
        'payroll' => 'dashboard_payroll.php',
        'faculty' => 'dashboard_faculty.php',
    ][$role] ?? 'logout.php';
}

// Always re-reads role, faculty link and approval from the database, so changes made by an admin
// (linking an account, changing a role, revoking access) apply immediately - no re-login needed.
function current_role(): string {
    global $pdo;
    if (!isset($_SESSION['user_id'])) return '';
    $st = $pdo->prepare("SELECT role, faculty_id, approved FROM users WHERE id = ?");
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || (int)$u['approved'] !== 1) return '';
    $_SESSION['role'] = $u['role'];
    $_SESSION['faculty_id'] = $u['faculty_id'] !== null ? (int)$u['faculty_id'] : null;
    return $_SESSION['role'];
}

function require_role(string ...$roles): void {
    if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
    $r = current_role();
    if ($r === '') { header('Location: logout.php'); exit; }
    if (!in_array($r, $roles, true)) { header('Location: ' . home_for($r)); exit; }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}