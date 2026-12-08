<?php
if (!is_admin($user)) {
    http_response_code(403);
    return;
}
if (isset($_GET['delete_account'])) {
    require __DIR__ . '/member-delete.php';
    return;
}
$createdEmployee = $_SESSION['created_employee'] ?? null;
unset($_SESSION['created_employee']);
$deleted = $_SESSION['deleted_employee'] ?? false;
unset($_SESSION['deleted_employee']);
$employees = query("SELECT user_id, full_name, email FROM user_account WHERE role = 'Staff' ORDER BY full_name, user_id")->fetchAll();
?>
<h1>Authority employees</h1>
<?php if ($deleted): ?><p class="panel" role="status">Employee account deleted.</p><?php endif ?>
<?php if ($createdEmployee): ?>
    <p class="panel" role="status">Employee account created. Their employee ID is <strong><?= e($createdEmployee) ?></strong>.</p>
<?php endif ?>
<section class="panel">
    <h2>Create employee account</h2>
    <p>Each account receives a unique employee ID. The employee can use it to sign in with their own password.</p>
    <form method="post" class="stack">
        <?= csrf() ?>
        <label>Full name <input name="name" maxlength="100" required value="<?= e(post('name')) ?>"></label>
        <label>Email <input name="email" type="email" maxlength="254" required value="<?= e(post('email')) ?>"></label>
        <label>Password (at least 8 characters) <input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
        <button>Create employee</button>
    </form>
</section>
<section class="panel">
    <h2>Employee directory</h2>
    <p>Accounts linked to reports, assignments, or history cannot be deleted.</p>
    <div class="table-wrap"><table>
        <thead><tr><th>Employee ID</th><th>Name</th><th>Email</th><th>Access</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($employees as $employee): ?>
            <tr><td><?= e($employee['user_id']) ?></td><td><?= e($employee['full_name']) ?></td><td><?= e($employee['email']) ?></td><td><?= is_admin($employee + ['role' => 'Staff']) ? 'Administrator' : 'Authority employee' ?></td>
                <td><?php if (is_admin($employee + ['role' => 'Staff'])): ?>Protected<?php else: ?><a href="?page=employees&amp;delete_account=<?= e($employee['user_id']) ?>">Delete</a><?php endif ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
