<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$subject || !$message) $errors[] = 'All fields are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $subject, $message]);
            $success = true;
        } catch (Throwable $ex) {
            $errors[] = 'Could not send message. Please try again later.';
        }
    }
}

$pageTitle = 'Contact Us';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">GET IN TOUCH</p><h1>Contact Us</h1></div>
</div>

<div class="panel" style="max-width: 600px; margin: 0 auto; padding: 40px;">
    <?php if ($success): ?>
        <div class="alert success">Thank you! Your message has been sent successfully.</div>
    <?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="alert error"><?= e($e) ?></div><?php endforeach; ?>

    <div style="margin-bottom: 24px;">
        <p class="muted">Have a question about a custom cake or a bulk order? Send us a message and we'll get back to you shortly.</p>
        <p style="margin-top: 12px; font-weight: 600;">📞 0917 123 4567</p>
        <p style="font-weight: 600;">✉️ hello@avmarbakery.com</p>
    </div>

    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Your Name<input type="text" name="name" required></label>
        <label>Your Email<input type="email" name="email" required></label>
        <label>Subject<input type="text" name="subject" required></label>
        <label>Message<textarea name="message" rows="4" required></textarea></label>
        <button class="button full">Send Message</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
