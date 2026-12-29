<?php
require_once 'includes/functions.php';
if (current_user()) { redirect('dashboard.php'); }
$depts = q_all("SELECT * FROM departments ORDER BY name");
$errs = []; $name = $email = ''; $dept = 0; $done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $dept = (int)($_POST['department_id'] ?? 0); $pw = $_POST['password'] ?? '';
    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) { $errs[] = 'Enter your full name.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) { $errs[] = 'Enter a valid email address.'; }
    if (strlen($pw) < 8) { $errs[] = 'The password must have at least 8 characters.'; }
    if ($pw !== ($_POST['confirm'] ?? '')) { $errs[] = 'The passwords do not match.'; }
    if (!q_val("SELECT COUNT(*) FROM departments WHERE id = ?", [$dept])) { $errs[] = 'Choose a department.'; }
    if (!$errs && q_val("SELECT COUNT(*) FROM users WHERE email = ? OR personal_email = ?", [$email, $email])) { $errs[] = 'That email address is already registered.'; }
    if (!$errs) {
        // role is fixed here: only an administrator can give higher access
        q_run("INSERT INTO users (full_name, email, personal_email, password_hash, role, department_id, status) VALUES (?,?,?,?, 'employee', ?, 'Pending')",
            [$name, $email, $email, password_hash($pw, PASSWORD_DEFAULT), $dept]);
        foreach (q_all("SELECT id FROM users WHERE role = 'admin' AND status = 'Active'") as $a) { notify($a['id'], 'New sign-up waiting for approval: ' . $name, 'users.php'); }
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign up | <?= e(APP_NAME) ?></title><link rel="stylesheet" href="assets/css/style.css"></head>
<body><main style="max-width:420px;margin:40px auto;padding:0 16px">
<h2>Create your account</h2>
<?php foreach ($errs as $x): ?><div class="alert alert-error" role="alert"><?= e($x) ?></div><?php endforeach; ?>
<?php if ($done): ?><div class="alert alert-success">Account created. You can sign in after an administrator approves it.</div>
<?php else: ?><form method="post"><?= csrf_field() ?>
<div class="field"><label for="n">Full name</label><input type="text" id="n" name="full_name" value="<?= e($name) ?>" required></div>
<div class="field"><label for="m">Personal email</label><input type="email" id="m" name="email" value="<?= e($email) ?>" required></div>
<div class="field"><label for="d">Department</label><select id="d" name="department_id"><?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $dept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="p">Password</label><input type="password" id="p" name="password" minlength="8" required></div>
<div class="field"><label for="c">Confirm password</label><input type="password" id="c" name="confirm" minlength="8" required></div>
<button class="btn" type="submit" style="width:100%">Sign up</button></form><?php endif; ?>
<p><a href="login.php">Back to sign in</a></p>
</main></body></html>
