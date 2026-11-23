<?php
// sends plain text email through Gmail SMTP with PHPMailer

use PHPMailer\PHPMailer\PHPMailer;

require_once ROOT_PATH . '/libs/PHPMailer/Exception.php';
require_once ROOT_PATH . '/libs/PHPMailer/PHPMailer.php';
require_once ROOT_PATH . '/libs/PHPMailer/SMTP.php';

// true when the email was handed to the mail server
function send_mail(string $to, string $subject, string $body): bool
{
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = config('smtp.host');
        $mail->SMTPAuth   = true;
        $mail->Username   = config('smtp.user');
        $mail->Password   = config('smtp.pass');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) config('smtp.port', 587);
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $mail->setFrom(config('smtp.from_email', config('smtp.user')), config('smtp.from_name', 'ElecVote'));
        $mail->addAddress($to);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();
        return true;
    } catch (Throwable $e) {
        // the user sees a normal message, the real reason goes to the error log
        log_error('Email failed: ' . $e->getMessage());
        return false;
    }
}
