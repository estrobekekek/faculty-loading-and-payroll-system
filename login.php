<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'ERROR','message'=>'Method not allowed.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    echo json_encode(['status'=>'ERROR','message'=>'Please enter a valid email and password.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, fullname, email, password, is_verified, approved FROM users WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(['status'=>'ERROR','message'=>'Invalid email or password.']);
    exit;
}

if ((int)$user['approved'] !== 1) {
    echo json_encode(['status'=>'ERROR','message'=>'Your account is waiting for administrator approval. You will be able to sign in once it is approved.']);
    exit;
}

$otp = (string) random_int(100000, 999999);

$update = $pdo->prepare("
    UPDATE users
    SET otp_code = :otp, otp_expiry = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
    WHERE id = :id
");
$update->execute(['otp'=>$otp, 'id'=>$user['id']]);

if (!sendOtpEmail($user['email'], $user['fullname'], $otp)) {
    echo json_encode(['status'=>'ERROR','message'=>'The verification email could not be sent. Check SMTP settings and try again.']);
    exit;
}

$_SESSION['pending_user_id'] = (int)$user['id'];

echo json_encode([
    'status' => 'OTP_SENT',
    'email' => $user['email']
]);