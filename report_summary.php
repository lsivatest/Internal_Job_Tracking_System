<?php
require_once 'includes/functions.php';
require_role(['hr', 'admin']);
$pageTitle = 'Report summary';
$from = valid_date($_GET['from'] ?? '') ? $_GET['from'] : date('Y-01-01');
$to = valid_date($_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
$p = [$from . ' 00:00:00', $to . ' 23:59:59'];
function n($table, $col, $p, $extra = '') { return (int)q_val("SELECT COUNT(*) FROM $table WHERE $col BETWEEN ? AND ? $extra", $p); }
$totals = [
    'Vacancy requests' => n('vacancies', 'created_at', $p),
    'Vacancies published' => n('vacancies', 'published_at', $p),
    'Applications received' => n('applications', 'applied_at', $p),
    'Candidates selected' => n('hiring_decisions', 'decided_at', $p, "AND decision = 'Selected'"),
    'Candidates rejected' => n('hiring_decisions', 'decided_at', $p, "AND decision = 'Rejected'"),
];
$depts = q_all("SELECT d.name,
  (SELECT COUNT(*) FROM vacancies v WHERE v.department_id = d.id AND v.created_at BETWEEN ? AND ?) AS requests,
  (SELECT COUNT(*) FROM applications a JOIN vacancies v ON v.id = a.vacancy_id WHERE v.department_id = d.id AND a.applied_at BETWEEN ? AND ?) AS apps,
  (SELECT COUNT(*) FROM hiring_decisions h JOIN applications a ON a.id = h.application_id JOIN vacancies v ON v.id = a.vacancy_id WHERE v.department_id = d.id AND h.decision = 'Selected' AND h.decided_at BETWEEN ? AND ?) AS hired
  FROM departments d ORDER BY d.name", array_merge($p, $p, $p));
$top = $depts; usort($top, function ($a, $b) { return $b['apps'] - $a['apps']; });
$text = "Between " . fmt_date($from) . " and " . fmt_date($to) . ", departments raised {$totals['Vacancy requests']} vacancy request(s) and HR published {$totals['Vacancies published']}. "
  . "{$totals['Applications received']} application(s) were received; {$totals['Candidates selected']} candidate(s) were selected and {$totals['Candidates rejected']} rejected."
  . ($top && $top[0]['apps'] > 0 ? " {$top[0]['name']} received the most applications ({$top[0]['apps']})." : '');
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"report_{$from}_{$to}.csv\"");
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Summary', $text]);
    foreach ($totals as $k => $v) { fputcsv($o, [$k, $v]); }
    fputcsv($o, ['Department', 'Requests', 'Applications', 'Selected']);
    foreach ($depts as $d) { fputcsv($o, $d); }
    exit;
}
include 'includes/header.php';
?>
<form class="filters" method="get">
<div class="field"><label for="f">From</label><input type="date" id="f" name="from" value="<?= e($from) ?>"></div>
<div class="field"><label for="t">To</label><input type="date" id="t" name="to" value="<?= e($to) ?>"></div>
<button class="btn" type="submit">Generate</button>
<a class="btn ghost" href="?from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;export=csv">Download CSV</a>
<button class="btn ghost" type="button" onclick="window.print()">Print / PDF</button></form>
<section class="panel"><h2>Summary</h2><p><?= e($text) ?></p>
<div class="table-wrap"><table><tbody><?php foreach ($totals as $k => $v): ?><tr><td><?= e($k) ?></td><td class="num"><?= $v ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel"><h2>By department</h2><div class="table-wrap"><table><thead><tr><th>Department</th><th class="num">Requests</th><th class="num">Applications</th><th class="num">Selected</th></tr></thead><tbody>
<?php foreach ($depts as $d): ?><tr><td><?= e($d['name']) ?></td><td class="num"><?= (int)$d['requests'] ?></td><td class="num"><?= (int)$d['apps'] ?></td><td class="num"><?= (int)$d['hired'] ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php include 'includes/footer.php'; ?>
