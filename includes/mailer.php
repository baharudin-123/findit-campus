<?php
// Kirim email lewat SMTP (PHPMailer). Dipakai fitur lupa kata sandi.
// Setelan (SMTP_USER, SMTP_PASS, dll.) diisi di config/config.local.php.
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../lib/phpmailer/Exception.php';
require_once __DIR__ . '/../lib/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../lib/phpmailer/SMTP.php';

function kirim_email(string $to, string $subject, string $body): bool
{
    try {
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host       = SMTP_HOST;
        $m->SMTPAuth   = true;
        $m->Username   = SMTP_USER;
        $m->Password   = SMTP_PASS;
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   // port 587 (satu-satunya yang dibuka InfinityFree)
        $m->Port       = SMTP_PORT;
        $m->Timeout    = 15;
        $m->CharSet    = 'UTF-8';
        $m->setFrom(SMTP_USER, SMTP_NAMA);
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->Body    = $body;
        $m->isHTML(false);
        $m->send();
        return true;
    } catch (MailException $e) {
        error_log('Gagal kirim email: ' . $e->getMessage());
        return false;
    } catch (Throwable $e) {
        error_log('Gagal kirim email: ' . $e->getMessage());
        return false;
    }
}
