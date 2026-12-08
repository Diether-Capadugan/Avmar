<?php

function send_contact_email(string $name, string $email, string $subject, string $message): void
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Email delivery is unavailable. Install the project dependencies with Composer.');
    }

    require_once $autoload;

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        throw new RuntimeException('The email library is unavailable. Install the project dependencies with Composer.');
    }

    $config = require __DIR__ . '/../config/mail.php';
    if (!$config['username'] || !$config['password']) {
        throw new RuntimeException('Gmail SMTP credentials are not configured on the server.');
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) $config['port'];
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['username'], 'AVmar Bakery Contact Form');
    $mail->addAddress('diether.capadugan@hcdc.edu.ph');
    $mail->addReplyTo($email, $name);
    $mail->Subject = 'Website inquiry: ' . $subject;

    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $mail->isHTML(true);
    $mail->Body = '<div style="font-family:Arial,sans-serif;color:#292524;max-width:640px;">'
        . '<h2 style="margin:0 0 16px;color:#795548;">New website contact message</h2>'
        . '<table role="presentation" style="border-collapse:collapse;width:100%;margin-bottom:20px;">'
        . '<tr><th align="left" style="padding:8px 12px 8px 0;">Name</th><td style="padding:8px 0;">' . $safeName . '</td></tr>'
        . '<tr><th align="left" style="padding:8px 12px 8px 0;">Email</th><td style="padding:8px 0;"><a href="mailto:' . $safeEmail . '">' . $safeEmail . '</a></td></tr>'
        . '</table>'
        . '<h3 style="margin:0 0 8px;">Message</h3>'
        . '<div style="padding:16px;background:#f7f4f2;border-radius:8px;line-height:1.6;">'
        . nl2br($safeMessage, false)
        . '</div></div>';
    $mail->AltBody = "New website contact message\r\n\r\n"
        . "Name: {$name}\r\nEmail: {$email}\r\n\r\n"
        . "Message:\r\n{$message}";
    $mail->send();
}
