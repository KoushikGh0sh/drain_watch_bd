<?php
// Included only from the two administrator account directories.
if (!is_admin($user)) {
    http_response_code(403);
    return;
}
$accountId = filter_var($_GET['delete_account'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$account = $accountId === false ? false : query('SELECT user_id,full_name,email,role FROM user_account WHERE user_id = ? AND role = ?',
    [$accountId, $page === 'responders' ? 'Responder' : 'Staff'])->fetch();
if (!$account) {
    http_response_code(404);
    echo '<h1>Account unavailable</h1><p><a href="?page=' . e($page) . '">Back to directory</a></p>';
    return;
}
if (is_admin($account) || (int) $account['user_id'] === (int) $user['user_id']) {
    http_response_code(403);
    echo '<h1>The administrator account cannot be deleted.</h1><p><a href="?page=' . e($page) . '">Back to directory</a></p>';
    return;
}
?>
<section class="panel narrow">
    <h1>Delete <?= $page === 'responders' ? 'responder' : 'employee' ?> account?</h1>
    <p><strong><?= e($account['full_name']) ?></strong><br><?= e($account['email']) ?></p>
    <p>This permanently removes the account and its sign-in access. Accounts linked to reports, assignments, or history cannot be deleted.</p>
    <form method="post" class="actions">
        <?= csrf() ?>
        <input type="hidden" name="account_id" value="<?= e($account['user_id']) ?>">
        <button class="secondary" name="action" value="delete">Delete account</button>
        <a href="?page=<?= e($page) ?>">Cancel</a>
    </form>
</section>
