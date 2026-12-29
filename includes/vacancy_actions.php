<?php /* Edit and Delete buttons. Set $va (vacancy row) before including. HR and admin only. */ ?>
<?php if (is_hr()): ?>
<div class="actions" style="margin-top:12px">
  <?php if (in_array($va['status'], ['Approved', 'Published'], true)): ?><a class="btn ghost sm" href="vacancy_edit.php?id=<?= (int)$va['id'] ?>">Edit details</a><?php endif; ?>
  <form method="post" action="vacancy_delete.php" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$va['id'] ?>">
    <button class="btn danger sm" type="submit" data-confirm="Permanently delete this vacancy, with its applications, interviews and hiring records? This cannot be undone.">Delete vacancy</button></form>
</div>
<?php endif; ?>
