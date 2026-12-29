<?php
require_once 'includes/functions.php';
require_role(['hr', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('hr_requests.php?status=All'); }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$v = q_one("SELECT * FROM vacancies WHERE id = ?", [$id]);
if (!$v) { flash('error', 'That vacancy was not found.'); redirect('hr_requests.php?status=All'); }
$cvs = q_all("SELECT cv_file FROM applications WHERE vacancy_id = ? AND cv_file IS NOT NULL", [$id]);
$pdo = db();
try {
    $pdo->beginTransaction();
    q_run("DELETE h FROM hiring_decisions h JOIN applications a ON a.id = h.application_id WHERE a.vacancy_id = ?", [$id]);
    q_run("DELETE i FROM interviews i JOIN applications a ON a.id = i.application_id WHERE a.vacancy_id = ?", [$id]);
    q_run("DELETE FROM applications WHERE vacancy_id = ?", [$id]);
    q_run("DELETE FROM notifications WHERE link = ?", ['vacancy_view.php?id=' . $id]);
    q_run("DELETE FROM vacancies WHERE id = ?", [$id]);
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    flash('error', 'The vacancy could not be deleted.');
    redirect('hr_requests.php?status=All');
}
foreach ($cvs as $c) {
    $path = UPLOAD_DIR . basename($c['cv_file']);
    if (is_file($path)) { unlink($path); }
}
log_action('Vacancy deleted', 'Deleted: ' . $v['title']);
flash('success', '"' . $v['title'] . '" was deleted.');
redirect('hr_requests.php?status=All');
