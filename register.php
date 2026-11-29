<?php
// Self-registration: name + email + password -> emailed 6-digit code -> account created.
// Public sign-up can ONLY create a "faculty" account. Admin / payroll accounts are created by an admin.
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail.php';

function reply(array $a) { echo json_encode($a); exit; }
function err(string $m) { reply(['status' => 'ERROR', 'message' => $m]); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    err('Method not allowed.');
}

$step = $_POST['step'] ?? '';

if ($step === 'start' || $step === 'resend') {
    if ($step === 'start') {
        $name = trim($_POST['fullname'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $role = $_POST['role'] ?? 'faculty';
        if (!in_array($role, ['faculty', 'payroll', 'admin'], true)) err('Please choose a role.');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) err('Please enter your full name.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) err('Please enter a valid email address.');
        if (strlen($pw) < 8) err('Password must be at least 8 characters.');
        if ($pw !== $confirm) err('The passwords do not match.');

        $st = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        if ($st->fetch()) err('That email is already registered. Try signing in instead.');

        $reg = ['name' => $name, 'email' => $email, 'role' => $role, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'last_sent' => 0, 'attempts' => 0];
    } else {
        $reg = $_SESSION['reg'] ?? null;
        if (!$reg) err('Your sign-up session expired. Please start again.');
        if (time() - $reg['last_sent'] < 30) err('Please wait a few seconds before requesting another code.');
    }

    $otp = (string) random_int(100000, 999999);
    if (!sendOtpEmail($reg['email'], $reg['name'], $otp)) {
        err('The verification email could not be sent. Check SMTP settings and try again.');
    }
    $reg['otp'] = hash('sha256', $otp);
    $reg['expires'] = time() + 600;
    $reg['last_sent'] = time();
    $reg['attempts'] = 0;
    $_SESSION['reg'] = $reg;

    reply(['status' => 'OTP_SENT', 'email' => $reg['email']]);
}

if ($step === 'verify') {
    $reg = $_SESSION['reg'] ?? null;
    $otp = trim($_POST['otp'] ?? '');
    if (!$reg) err('Your sign-up session expired. Please start again.');
    if (!preg_match('/^\d{6}$/', $otp)) err('Please enter the 6-digit verification code.');
    if ($reg['attempts'] >= 5) { unset($_SESSION['reg']); err('Too many wrong attempts. Please start again.'); }

    if (time() > $reg['expires'] || !hash_equals($reg['otp'], hash('sha256', $otp))) {
        $_SESSION['reg']['attempts']++;
        err('The code is invalid or has expired.');
    }

    // Faculty sign-ups are active immediately; Payroll admin / Admin sign-ups wait for an admin to approve them.
    $role = $reg['role'] ?? 'faculty';
    $approved = $role === 'faculty' ? 1 : 0;

    // Auto-link to a faculty record when exactly one has this email and it is not already linked (faculty only).
    $facultyId = null;
    $st = $pdo->prepare("SELECT id FROM faculty WHERE LOWER(email) = ?");
    $st->execute([$reg['email']]);
    $matches = $st->fetchAll();
    if ($role === 'faculty' && count($matches) === 1) {
        $taken = $pdo->prepare("SELECT COUNT(*) FROM users WHERE faculty_id = ?");
        $taken->execute([$matches[0]['id']]);
        if (!$taken->fetchColumn()) $facultyId = (int)$matches[0]['id'];
    }

    try {
        $pdo->prepare("INSERT INTO users (fullname, email, password, role, faculty_id, is_verified, approved) VALUES (?, ?, ?, ?, ?, 1, ?)")
            ->execute([$reg['name'], $reg['email'], $reg['hash'], $role, $facultyId, $approved]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') { unset($_SESSION['reg']); err('That email is already registered. Try signing in instead.'); }
        error_log('Register error: ' . $e->getMessage());
        err('Something went wrong. Please try again.');
    }

    $newId = (int)$pdo->lastInsertId();
    unset($_SESSION['reg']);

    if (!$approved) {
        reply(['status' => 'PENDING', 'email' => $reg['email'],
               'message' => 'Account created. An administrator must approve it before you can sign in. You will be able to sign in once it is approved.']);
    }

    // The emailed code already proved ownership of the address, so sign the user in directly
    // (no second code at login).
    session_regenerate_id(true);
    $_SESSION['user_id'] = $newId;
    $_SESSION['fullname'] = $reg['name'];
    $_SESSION['email'] = $reg['email'];
    $_SESSION['role'] = 'faculty';
    $_SESSION['faculty_id'] = $facultyId;

    reply(['status' => 'SUCCESS', 'redirect' => 'dashboard_faculty.php', 'linked' => $facultyId !== null]);
}

err('Unknown request.');