<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

function sendOtpEmail(string $recipient, string $name, string $otp): bool {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($recipient, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Your verification code';
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
        <div style='font-family:Arial,sans-serif;background:#f4f7f6;padding:30px'>
          <div style='max-width:520px;margin:auto;background:#fff;border-radius:18px;padding:30px'>
            <h2 style='color:#173f35;margin-top:0'>Faculty Loading & Payroll</h2>
            <p>Hello {$safeName},</p>
            <p>Use the verification code below to complete your sign-in:</p>
            <div style='font-size:34px;letter-spacing:8px;font-weight:700;color:#173f35;text-align:center;padding:18px 0'>{$otp}</div>
            <p style='color:#66706d'>This code expires in 10 minutes. If you did not request this code, you can ignore this email.</p>
          </div>
        </div>";

        $mail->AltBody = "Your verification code is {$otp}. It expires in 10 minutes.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("OTP email error: " . $mail->ErrorInfo);
        return false;
    }
}
