<?php
require_once 'includes/functions.php';
require_role(['hr', 'admin']);
$pageTitle = 'Announcements';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $msg = trim($_POST['message'] ?? '');
    if ($msg === '' || mb_strlen($msg) > 255) { flash('error', 'Write a message of up to 255 characters.'); }
    else {
        notify_all($msg, 'notifications.php');
        log_action('Announcement', mb_substr($msg, 0, 200));
        flash('success', 'Sent to all active users. Check the email status below.');
    }
    redirect('announce.php');
}
$log = q_all("SELECT * FROM email_log ORDER BY id DESC LIMIT 50");
include 'includes/header.php';
?>
<section class="panel"><h2>Send to all users</h2>
<form method="post"><?= csrf_field() ?><div class="field"><label for="m">Message</label><textarea id="m" name="message" maxlength="255" required></textarea></div>
<button class="btn" type="submit">Send</button></form></section>
<section class="panel"><h2>Email status</h2><?php if (!MAIL_ENABLED): ?><p class="alert alert-info">Email is off. Set it up in config/mail.php.</p><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>When</th><th>To</th><th>Status</th><th>Error</th></tr></thead><tbody>
<?php foreach ($log as $r): ?><tr><td><?= e(fmt_datetime($r['created_at'])) ?></td><td><?= e($r['recipient']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['error']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php include 'includes/footer.php'; ?>
