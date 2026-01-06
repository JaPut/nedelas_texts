<?php
// Copy this file to config.php and fill credentials.

declare(strict_types=1);

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'nedelas_texts');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL (for email links)
define('BASE_URL_FALLBACK', 'http://localhost/progress/nedelas_texts');

// Footer fallback
define('FOOTER_TEXT_FALLBACK', '© lazdu.com');

// SMTP (Hostinger typically supports smtp.hostinger.com + 465 SSL or 587 STARTTLS)
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465); // 465 (SSL) or 587 (STARTTLS)
define('SMTP_ENCRYPTION', 'ssl'); // 'ssl' or 'starttls' or 'none'
define('SMTP_USER', 'lazdu@lazdu.com');
define('SMTP_PASS', 'Lazdu777!');
define('SMTP_FROM_EMAIL', 'lazdu@lazdu.com');
define('SMTP_FROM_NAME', 'Lazdu');

// Admin login
define('ADMIN_USERNAME', 'admin');
// Default password is ChangeMe123! (CHANGE IT):
define('ADMIN_PASSWORD_HASH', '$2y$10$CSk8DRHVinartYigxgQu6u8T8d7FMvypfyTlVQBQWtssk.Az45egm'); // password_hash('ChangeMe123!', PASSWORD_DEFAULT)

// Security
define('APP_SESSION_NAME', 'weeklymsg_session');
define('CSRF_KEY', 'weeklymsg_csrf');

// Timezone
date_default_timezone_set('Europe/Riga');
