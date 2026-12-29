<?php
require_once 'includes/functions.php';
require_role(['hr', 'admin']);
$id = (int)($_GET['id'] ?? 0);
$v = q_one("SELECT * FROM vacancies WHERE id = ?", [$id]);
if (!$v || !in_array($v['status'], ['Approved', 'Published'], true)) {
    flash('error', 'Only approved or published vacancies can be edited.');
    redirect('hr_requests.php?status=All');
}
$f = $v;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['title', 'positions', 'closing_date', 'description', 'qualifications'] as $k) { $f[$k] = trim($_POST[$k] ?? ''); }
    $errs = [];
    if (mb_strlen($f['title']) < 3 || mb_strlen($f['title']) > 150) { $errs[] = 'The job title must have 3 to 150 characters.'; }
    if ((int)$f['positions'] < 1 || (int)$f['positions'] > 50) { $errs[] = 'Positions must be between 1 and 50.'; }
    if (!valid_date($f['closing_date']) || ($f['closing_date'] !== $v['closing_date'] && $f['closing_date'] < date('Y-m-d'))) { $errs[] = 'Choose a closing date that is today or later.'; }
    if ($f['description'] === '' || $f['qualifications'] === '') { $errs[] = 'Description and qualifications are required.'; }
    if (!$errs) {
        q_run("UPDATE vacancies SET title = ?, positions = ?, closing_date = ?, description = ?, qualifications = ? WHERE id = ?",
            [$f['title'], (int)$f['positions'], $f['closing_date'], $f['description'], $f['qualifications'], $id]);
        foreach (q_all("SELECT user_id FROM applications WHERE vacancy_id = ?", [$id]) as $a) {
            notify($a['user_id'], mb_substr('A vacancy you applied for was updated: ' . $f['title'], 0, 255), 'vacancy_view.php?id=' . $id);
        }
        log_action('Vacancy updated', 'Updated: ' . $f['title']);
        flash('success', 'The vacancy was updated.');
        redirect('vacancy_view.php?id=' . $id);
    }
    foreach ($errs as $er) { flash('error', $er); }
}
$pageTitle = 'Edit vacancy';
include 'includes/header.php';
?>
<section class="panel">
  <h2>Edit vacancy</h2>
  <form method="post" class="form-narrow"><?= csrf_field() ?>
    <div class="field"><label for="title">Job title</label><input type="text" id="title" name="title" maxlength="150" value="<?= e($f['title']) ?>" required></div>
    <div class="field"><label for="positions">Positions</label><input type="number" id="positions" name="positions" min="1" max="50" value="<?= e($f['positions']) ?>" required></div>
    <div class="field"><label for="closing_date">Closing date</label><input type="date" id="closing_date" name="closing_date" value="<?= e($f['closing_date']) ?>" required></div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description" required><?= e($f['description']) ?></textarea></div>
    <div class="field"><label for="qualifications">Qualifications</label><textarea id="qualifications" name="qualifications" required><?= e($f['qualifications']) ?></textarea></div>
    <div class="actions"><button class="btn" type="submit">Save changes</button><a class="btn ghost" href="vacancy_view.php?id=<?= $id ?>">Cancel</a></div>
  </form>
</section>
<?php include 'includes/footer.php'; ?>
