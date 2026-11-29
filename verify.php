<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'ERROR','message'=>'Method not allowed.']);
    exit;
}

$otp = trim($_POST['otp'] ?? '');
$userId = $_SESSION['pending_user_id'] ?? null;

if (!$userId || !preg_match('/^\d{6}$/', $otp)) {
    echo json_encode(['status'=>'ERROR','message'=>'Please enter the 6-digit verification code.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, fullname, email, otp_code, otp_expiry, role, faculty_id, approved
    FROM users
    WHERE id = :id
    LIMIT 1
");
$stmt->execute(['id'=>$userId]);
$user = $stmt->fetch();

if ($user && (int)$user['approved'] !== 1) {
    echo json_encode(['status'=>'ERROR','message'=>'Your account is waiting for administrator approval.']);
    exit;
}

if (!$user || $user['otp_code'] !== $otp || empty($user['otp_expiry']) || strtotime($user['otp_expiry']) < time()) {
    echo json_encode(['status'=>'ERROR','message'=>'The code is invalid or has expired. Please sign in again.']);
    exit;
}

$clear = $pdo->prepare("
    UPDATE users
    SET otp_code = NULL, otp_expiry = NULL, is_verified = 1
    WHERE id = :id
");
$clear->execute(['id'=>$user['id']]);

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['faculty_id'] = $user['faculty_id'] !== null ? (int)$user['faculty_id'] : null;
unset($_SESSION['pending_user_id']);

$homes = ['admin'=>'dashboard.php','payroll'=>'dashboard_payroll.php','faculty'=>'dashboard_faculty.php'];
echo json_encode(['status'=>'SUCCESS','redirect'=>$homes[$user['role']] ?? 'dashboard.php']);