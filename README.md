# Integrated Faculty Loading & Payroll System — Secure Email Auth

This starter system adapts the supplied BSIT Web Systems and Technologies lab guide to the requested system title.

## Authentication flow
1. User enters email + password.
2. PHP checks the account using PDO and `password_verify()`.
3. A cryptographically random 6-digit OTP is generated.
4. OTP is stored with a 10-minute expiry.
5. PHPMailer sends the OTP to the registered email.
6. User enters the OTP.
7. On success, the server creates a protected session and redirects to `dashboard.php`.
8. `logout.php` destroys the session.

## Requirements
- XAMPP (Apache + MySQL)
- PHP 8+
- Composer
- PHPMailer

## Installation
1. Copy this folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `schema.sql`.
4. Open a terminal in this folder and run:
   `composer require phpmailer/phpmailer`
5. Edit `config.php` with your database and SMTP settings.
6. Create a user in MySQL. Generate a secure password hash:
   `php -r "echo password_hash('Admin@12345', PASSWORD_DEFAULT), PHP_EOL;"`
   Insert the returned hash into `users.password` and set `is_verified` to 1.
7. Visit:
   `http://localhost/integrated_faculty_loading_payroll_system/`

## Gmail SMTP
Use a Gmail App Password if your account supports it. Do not put your normal Gmail password in the project.

## Important scope note
The supplied guide specifies the authentication schema and workflow but does not specify faculty, subjects, teaching-load, salary-rate, payroll-period, or payslip tables. Those should be designed from your project's actual requirements before implementing payroll calculations.

## Production hardening
For real deployment, use HTTPS, environment variables for secrets, CSRF protection, login rate limiting, audit logs, secure cookie flags, and a proper role/permission model.
