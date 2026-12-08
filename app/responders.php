<?php
if (!is_admin($user)) {
    http_response_code(403);
    return;
}
if (isset($_GET['delete_account'])) {
    require __DIR__ . '/member-delete.php';
    return;
}
$created = $_SESSION['created_responder'] ?? null;
unset($_SESSION['created_responder']);
$deleted = $_SESSION['deleted_responder'] ?? false;
unset($_SESSION['deleted_responder']);
$responders = responder_accounts();
?>
<h1>Response teams</h1>
<?php if ($deleted): ?><p class="panel" role="status">Responder account deleted.</p><?php endif ?>
<?php if ($created): ?>
    <p class="panel" role="status">Responder account created. Team ID <?= e($created) ?>.</p>
<?php endif ?>
<section class="panel narrow">
    <h2>Create responder account</h2>
    <form method="post" class="stack">
        <?= csrf() ?>
        <label>Team or company name <input name="name" required maxlength="100" value="<?= e(post('name')) ?>"></label>
        <label>Email <input type="email" name="email" required maxlength="254" value="<?= e(post('email')) ?>"></label>
        <label>Password (at least 8 characters) <input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
        <button>Create responder</button>
    </form>
</section>
<section class="panel">
    <h2>Responder directory</h2>
    <p><?= count($responders) ?> response teams</p>
    <p>Accounts linked to reports, assignments, or history cannot be deleted.</p>
    <div class="table-wrap"><table>
        <thead><tr><th>Team ID</th><th>Team or company</th><th>Email</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($responders as $responder): ?>
            <tr><td><?= e($responder['user_id']) ?></td><td><?= e($responder['full_name']) ?></td><td><?= e($responder['email']) ?></td><td><a href="?page=responders&amp;delete_account=<?= e($responder['user_id']) ?>">Delete</a></td></tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
