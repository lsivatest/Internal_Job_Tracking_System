<?php
require_once __DIR__ . '/../config/mail.php';
foreach (['Exception', 'PHPMailer', 'SMTP'] as $c) { require_once __DIR__ . "/PHPMailer/$c.php"; }

// Saves the email in email_log, then sends everything queued when the request ends.
function queue_email($userId, $message, $link = null) {
    static $registered = false;
    $u = q_one("SELECT full_name, email, personal_email FROM users WHERE id = ?", [$userId]);
    if (!$u) { return; }
    $to = $u['personal_email'] ?: $u['email'];
    if (substr($to, -6) === '.local') { return; }   // demo addresses cannot receive mail
    $body = "Hello {$u['full_name']},\n\n$message\n\n" . APP_URL . ($link ?: '') . "\n\n" . APP_FULL_NAME;
    q_run("INSERT INTO email_log (user_id, recipient, body, status) VALUES (?,?,?,?)", [$userId, $to, $body, MAIL_ENABLED ? 'Queued' : 'Disabled']);
    if (MAIL_ENABLED && !$registered) { register_shutdown_function('send_queued'); $registered = true; }
}
function send_queued() {
    session_write_close();
    set_time_limit(300);
    $m = new PHPMailer\PHPMailer\PHPMailer(true);
    $m->isSMTP(); $m->Host = MAIL_HOST; $m->Port = MAIL_PORT; $m->CharSet = 'UTF-8';
    $m->SMTPSecure = MAIL_SECURE; $m->SMTPAuth = MAIL_PASS !== ''; $m->Username = MAIL_USER; $m->Password = MAIL_PASS;
    $m->SMTPKeepAlive = true; $m->Timeout = 15;
    foreach (q_all("SELECT * FROM email_log WHERE status = 'Queued' ORDER BY id LIMIT 200") as $r) {
        // claim the row first so two requests never send it twice
        if (!q_run("UPDATE email_log SET status = 'Sending' WHERE id = ? AND status = 'Queued'", [$r['id']])) { continue; }
        try {
            $m->clearAddresses(); $m->setFrom(MAIL_USER, APP_NAME); $m->addAddress($r['recipient']);
            $m->Subject = APP_NAME . ' notification'; $m->Body = $r['body']; $m->send();
            q_run("UPDATE email_log SET status = 'Sent' WHERE id = ?", [$r['id']]);
        } catch (Exception $ex) {
            q_run("UPDATE email_log SET status = 'Failed', error = ? WHERE id = ?", [substr($ex->getMessage(), 0, 250), $r['id']]);
        }
    }
    $m->smtpClose();
}
