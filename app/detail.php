<?php
$assignments = query('SELECT a.*, u.full_name, staff.full_name AS assigned_by_name FROM report_assignment a
    JOIN user_account u ON u.user_id = a.responder_id JOIN user_account staff ON staff.user_id = a.assigned_by
    WHERE a.report_id = ? ORDER BY a.assignment_id DESC', [$id])->fetchAll();
$active = array_column(array_filter($assignments, fn ($assignment) => $assignment['ended_at'] === null), 'responder_id');
$selectedResponders = $active;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'assign' && is_array($_POST['responders'] ?? null)) {
    $selectedResponders = array_map('intval', array_filter($_POST['responders'],
        fn ($value) => is_string($value) && ctype_digit($value)));
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'assign') {
    $selectedResponders = [];
}
$closed = in_array($report['current_status'], ['Resolved','Rejected'], true);
$photos = report_photos($id);
if ($report['image_reference']) {
    array_unshift($photos, ['image_id' => null]);
}
?>
<h1>Report #<?= e($id) ?> · <?= e($report['category_name']) ?></h1>
<?php if (resident_can_change_report($user, $report)): ?>
    <p class="actions">
        <a href="?page=edit&amp;id=<?= e($id) ?>">Edit report</a>
        <a href="?page=delete&amp;id=<?= e($id) ?>">Delete report</a>
    </p>
<?php elseif ($user['role'] === 'Resident'): ?>
    <p>This report can no longer be edited or deleted because it has been reviewed or closed.</p>
<?php endif ?>
<section class="panel">
    <p class="actions"><span class="badge" data-status="<?= e($report['current_status']) ?>"><?= e($report['current_status']) ?></span>
        <span>Severity <strong><?= e($report['severity']) ?></strong></span>
        <span>Priority <span class="badge" data-priority="<?= e($report['priority']) ?>"><?= e($report['priority'] ?? 'Not set') ?></span></span></p>
    <p><strong>Address</strong> <?= e($report['address']) ?></p>
    <p class="description"><?= e($report['description']) ?></p>
    <p>Incident at <?= e($report['incident_at']) ?> · Submitted at <?= e($report['reported_at']) ?> by <?= e($report['reporter']) ?></p>
    <?php if ($report['reviewer']): ?><p>Last reviewed by <?= e($report['reviewer']) ?> (Employee ID <?= e($report['reviewed_by']) ?>) at <?= e($report['reviewed_at']) ?></p><?php endif ?>
    <?php if ($photos): ?>
        <h2>Incident photos</h2>
        <div class="photo-gallery">
        <?php foreach ($photos as $index => $photo): ?>
            <?php $photoUrl = '?' . http_build_query(['page' => 'image', 'id' => $id, 'photo' => $photo['image_id']]); ?>
            <a href="<?= e($photoUrl) ?>"><img class="incident-image" alt="Incident photo <?= $index + 1 ?>" src="<?= e($photoUrl) ?>" loading="lazy"></a>
        <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?php if (!$closed && $user['role'] === 'Staff'): ?>
    <form method="post" class="panel stack">
        <h2>Review and assign</h2>
        <?= csrf() ?>
        <label>Priority <select name="priority"><option value="">Choose a priority</option>
            <?php options(array_combine(PRIORITIES,PRIORITIES), post('priority') ?: ($report['priority'] ?? '')) ?>
        </select></label>
        <fieldset><legend>Response teams and contractors</legend>
            <p>Select the teams that should handle this report, then save assignments.</p>
            <div class="responder-roster">
                <?php foreach (responder_accounts() as $responder): ?>
                    <label class="checkbox"><input type="checkbox" name="responders[]" value="<?= e($responder['user_id']) ?>" <?= in_array($responder['user_id'], $selectedResponders) ? 'checked' : '' ?>> <?= e($responder['full_name']) ?></label>
                <?php endforeach ?>
            </div>
        </fieldset>
        <label>Note (required for rejection) <textarea name="note" maxlength="2000"><?= e(post('note')) ?></textarea></label>
        <div class="actions">
            <button name="action" value="review">Save review</button>
            <button name="action" value="assign">Save assignments</button>
            <button class="secondary" name="action" value="reject">Reject report</button>
        </div>
    </form>
<?php endif ?>
<?php if (in_array($report['current_status'], ['Assigned', 'In Progress'], true)
    && ($user['role'] === 'Staff' || ($user['role'] === 'Responder' && in_array($user['user_id'], $active)))): ?>
    <form method="post" class="panel stack">
        <h2><?= $user['role'] === 'Staff' ? 'Update incident status' : 'Update progress' ?></h2>
        <?= csrf() ?>
        <label><?= $user['role'] === 'Staff' ? 'Status note (required for resolution)' : 'Note (required for progress or resolution)' ?> <textarea name="note" maxlength="2000"><?= e(post('note')) ?></textarea></label>
        <div class="actions">
            <?php if ($report['current_status'] === 'Assigned'): ?><button name="action" value="start"><?= $user['role'] === 'Staff' ? 'Mark in progress' : 'Start work' ?></button><?php endif ?>
            <?php if ($user['role'] === 'Responder'): ?><button name="action" value="note">Add progress note</button><?php endif ?>
            <?php if ($report['current_status'] === 'In Progress'): ?><button name="action" value="resolve"><?= $user['role'] === 'Staff' ? 'Mark resolved' : 'Resolve report' ?></button><?php endif ?>
        </div>
    </form>
<?php endif ?>
<section class="panel">
    <h2>Assignments</h2>
    <?php if (!$assignments): ?><p>No assignments yet.</p><?php endif ?>
    <ul>
    <?php foreach ($assignments as $assignment): ?>
        <li><?= e($assignment['full_name']) ?> · Assigned by <?= e($assignment['assigned_by_name']) ?> (Employee ID <?= e($assignment['assigned_by']) ?>) at <?= e($assignment['assigned_at']) ?> · <?= $assignment['ended_at'] ? 'Ended ' . e($assignment['ended_at']) : 'Active' ?></li>
    <?php endforeach ?>
    </ul>
</section>
<section class="panel">
    <h2>Report history</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Time</th><th>By</th><th>Status</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach (query('SELECT h.*,u.full_name,u.role FROM report_history h JOIN user_account u ON u.user_id = h.updated_by
            WHERE h.report_id = ? ORDER BY h.updated_at,h.history_id', [$id]) as $entry): ?>
            <tr><td><?= e($entry['updated_at']) ?></td><td><?= e($entry['full_name']) ?>
                <?php if ($entry['role'] === 'Staff'): ?><br><small>Employee ID <?= e($entry['updated_by']) ?></small><?php endif ?>
            </td>
                <td><?= e($entry['old_status'] && $entry['old_status'] !== $entry['new_status'] ? $entry['old_status'] . ' → ' . $entry['new_status'] : $entry['new_status']) ?></td>
                <td class="description"><?= e($entry['update_note']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
