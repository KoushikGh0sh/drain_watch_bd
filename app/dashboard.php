<?php
[$scope, $parameters] = report_scope($user);
$counts = array_fill_keys(STATUSES, 0);
foreach (query("SELECT r.current_status,COUNT(*) FROM incident_report r WHERE $scope GROUP BY r.current_status", $parameters)->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $count) {
    $counts[$status] = (int) $count;
}
$urgent = query("SELECT COUNT(*) FROM incident_report r WHERE ($scope)
    AND r.priority IN ('High','Critical') AND r.current_status NOT IN ('Resolved','Rejected')", $parameters)->fetchColumn();

$filters = [];
foreach (['q','status','category','priority','queue'] as $key) {
    $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
$where = [$scope];
if ($filters['queue'] === 'urgent' && $user['role'] === 'Staff') {
    $where[] = "r.priority IN ('High','Critical') AND r.current_status NOT IN ('Resolved','Rejected')";
}
if ($filters['q'] !== '') {
    $where[] = '(r.report_id = ? OR r.address LIKE ? OR r.description LIKE ?)';
    $search = '%' . $filters['q'] . '%';
    array_push($parameters, ctype_digit($filters['q']) ? $filters['q'] : 0, $search, $search);
}
foreach (['status'=>'current_status','category'=>'category_id','priority'=>'priority'] as $filter => $column) {
    if ($filters[$filter] !== '') {
        $where[] = "r.$column = ?";
        $parameters[] = $filters[$filter];
    }
}
$condition = implode(' AND ', $where);
$total = (int) query("SELECT COUNT(*) FROM incident_report r WHERE $condition", $parameters)->fetchColumn();
$lastPage = max(1, (int) ceil($total / 20));
$number = min($lastPage, max(1, filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT) ?: 1));
$offset = ($number - 1) * 20;
$rows = query("SELECT r.*,c.category_name FROM incident_report r JOIN report_category c ON c.category_id = r.category_id
    WHERE $condition ORDER BY r.report_id DESC LIMIT 20 OFFSET $offset", $parameters);
?>
<section class="dashboard-hero">
<p class="eyebrow">Incident management</p>
<h1><?= match ($user['role']) { 'Resident' => 'My reports', 'Responder' => 'My assignments', default => 'Authority dashboard' } ?></h1>
<?php if ($user['role'] === 'Staff'): ?>
    <p>Open a report to review the incident, set its priority, assign response teams, or reject it with a reason.</p>
    <p class="actions">
        <a href="?page=reports&amp;status=Pending%20Review">Pending review queue</a>
        <a href="?page=reports&amp;queue=urgent">Open High/Critical reports</a>
        <a href="?page=reports">All incidents</a>
    </p>
<?php elseif ($user['role'] === 'Resident'): ?>
    <p>Track your reports from submission to resolution.</p>
    <a class="hero-link" href="?page=new">Submit a report</a>
<?php else: ?>
    <p>Open an assigned incident to record progress and update its status.</p>
<?php endif ?>
</section>
<div class="counts">
    <?php foreach ($counts as $status => $count): ?><div class="panel stat" data-status="<?= e($status) ?>"><strong><?= e($count) ?></strong><?= e($status) ?></div><?php endforeach ?>
    <div class="panel stat" data-status="Urgent"><strong><?= e($urgent) ?></strong>Open High/Critical</div>
</div>
<form method="get" class="panel filters">
    <input type="hidden" name="page" value="reports">
    <?php if ($filters['queue'] === 'urgent' && $user['role'] === 'Staff'): ?>
        <input type="hidden" name="queue" value="urgent">
        <p>Showing open High/Critical reports.</p>
    <?php endif ?>
    <label>Search <input name="q" placeholder="ID, address or description" value="<?= e($filters['q']) ?>"></label>
    <label>Status <select name="status"><option value="">All</option><?php options(array_combine(STATUSES,STATUSES), $filters['status']) ?></select></label>
    <label>Category <select name="category"><option value="">All</option><?php options(query('SELECT category_id,category_name FROM report_category ORDER BY category_name')->fetchAll(PDO::FETCH_KEY_PAIR), $filters['category']) ?></select></label>
    <label>Priority <select name="priority"><option value="">All</option><?php options(array_combine(PRIORITIES,PRIORITIES), $filters['priority']) ?></select></label>
    <button>Filter</button><a href="?page=reports">Clear</a>
</form>
<section class="panel">
    <div class="list-heading"><h2>Incident reports</h2><p><?= e($total) ?> matching reports</p></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Report</th><th>Category</th><th>Address</th><th>Priority</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><td><a href="?page=detail&amp;id=<?= e($row['report_id']) ?>">#<?= e($row['report_id']) ?></a></td>
                <td><?= e($row['category_name']) ?></td><td><?= e($row['address']) ?></td>
                <td><span class="badge" data-priority="<?= e($row['priority']) ?>"><?= e($row['priority'] ?? 'Not set') ?></span></td>
                <td><span class="badge" data-status="<?= e($row['current_status']) ?>"><?= e($row['current_status']) ?></span></td></tr>
        <?php endforeach ?>
        <?php if ($total === 0): ?><tr><td colspan="5" class="empty">No reports match these filters.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <?php if ($lastPage > 1): ?>
        <p>
        <?php if ($number > 1): ?><a href="?<?= e(http_build_query(['page'=>'reports','p'=>$number-1] + $filters)) ?>">Previous</a> · <?php endif ?>
        Page <?= e($number) ?> of <?= e($lastPage) ?>
        <?php if ($number < $lastPage): ?> · <a href="?<?= e(http_build_query(['page'=>'reports','p'=>$number+1] + $filters)) ?>">Next</a><?php endif ?>
        </p>
    <?php endif ?>
</section>
