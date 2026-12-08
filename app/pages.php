<?php
if ($user && in_array($page, ['detail', 'image', 'edit', 'delete'], true)) {
    [$scope, $parameters] = report_scope($user);
    $report = query("SELECT r.*, c.category_name, u.full_name AS reporter, reviewer.full_name AS reviewer
        FROM incident_report r JOIN report_category c ON c.category_id = r.category_id
        JOIN user_account u ON u.user_id = r.reporter_id LEFT JOIN user_account reviewer ON reviewer.user_id = r.reviewed_by
        WHERE r.report_id = ? AND ($scope)", [$id,...$parameters])->fetch();
    if (!$report) {
        http_response_code(404);
        $page = 'missing';
    } elseif (in_array($page, ['edit', 'delete'], true) && !resident_can_change_report($user, $report)) {
        http_response_code(403);
        $error = 'This report can only be edited or deleted before authority review by the resident who submitted it.';
        $page = 'detail';
    } elseif ($page === 'image') {
        $name = $report['image_reference'] ?? '';
        if (isset($_GET['photo'])) {
            $photoId = filter_input(INPUT_GET, 'photo', FILTER_VALIDATE_INT);
            $name = '';
            foreach (report_photos($id) as $photo) {
                if ((int) $photo['image_id'] === $photoId) {
                    $name = $photo['image_reference'];
                    break;
                }
            }
        }
        $path = __DIR__ . '/../storage/uploads/' . $name;
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png)$/D', $name) && is_file($path)) {
            header('Content-Type: ' . (str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg'));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            readfile($path);
            return;
        }
        http_response_code(404);
        $page = 'missing';
    }
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DrainWatch BD</title>
<link rel="stylesheet" href="style.css">
<header>
    <a class="brand" href="?page=reports"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11Z"/><path d="M9 15a3 3 0 0 0 3 3"/></svg></span>DrainWatch BD</a>
    <?php if ($user): ?>
    <nav aria-label="Main navigation">
        <a href="?page=reports"><?= $user['role'] === 'Staff' ? 'Authority dashboard' : 'Dashboard' ?></a>
        <?php if ($user['role'] === 'Resident'): ?><a href="?page=new">Submit report</a><?php endif ?>
        <?php if ($user['role'] === 'Staff'): ?><a href="?page=categories">Categories</a><?php endif ?>
        <?php if (is_admin($user)): ?><a href="?page=employees">Employees</a><a href="?page=responders">Responders</a><?php endif ?>
        <span class="account"><?= e($user['full_name']) ?> <small><?= is_admin($user) ? 'Administrator' : ($user['role'] === 'Staff' ? 'Authority' : e($user['role'])) ?></small></span>
        <form method="post" action="?page=logout"><?= csrf() ?><button>Log out</button></form>
    </nav>
    <?php endif ?>
</header>
<main>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($user && $user['role'] === 'Resident' && $page === 'reports' && ($_GET['deleted'] ?? '') === '1'): ?>
    <p class="panel" role="status">Report deleted.</p>
<?php endif ?>
<?php if (!$user): ?>
    <div class="auth-layout">
    <aside class="auth-intro">
        <p class="eyebrow">Community drainage reporting</p>
        <p class="auth-title">From first report<br> to resolution.</p>
        <p>Report waterlogging and drainage problems, coordinate a response, and follow the progress in one place.</p>
    </aside>
    <section class="panel auth-form">
        <p class="eyebrow">DrainWatch BD</p>
        <h1><?= match ($page) { 'register' => 'Resident registration', 'authority-login' => 'Authority sign-in', 'responder-login' => 'Responder sign-in', default => 'Log in' } ?></h1>
        <?php if ($page === 'authority-login'): ?><p>Use your employee ID or Authority account email to sign in.</p><?php endif ?>
        <?php if ($page === 'responder-login'): ?><p>Sign in with your response team's email to view assignments and update progress.</p><?php endif ?>
        <?php if (isset($_GET['registered'])): ?><p>Account created. Log in to continue.</p><?php endif ?>
        <form method="post" class="stack">
            <?= csrf() ?>
            <?php if ($page === 'register'): ?>
                <label>Name <input name="name" required maxlength="100" value="<?= e(post('name')) ?>"></label>
                <label>Phone (optional) <input name="phone" type="tel" maxlength="30" value="<?= e(post('phone')) ?>"></label>
            <?php endif ?>
            <label><?= $page === 'authority-login' ? 'Employee ID or email' : 'Email' ?>
                <input name="email" type="<?= $page === 'authority-login' ? 'text' : 'email' ?>" autocomplete="<?= $page === 'register' ? 'email' : 'username' ?>" required maxlength="254" value="<?= e(post('email')) ?>">
            </label>
            <label>Password <input name="password" type="password" required></label>
            <button><?= $page === 'register' ? 'Create account' : 'Log in' ?></button>
        </form>
        <?php if ($page === 'login'): ?>
            <p><a href="?page=register">Register as a resident</a> · <a href="?page=authority-login">Authority sign-in</a> · <a href="?page=responder-login">Responder sign-in</a></p>
        <?php else: ?>
            <p><a href="?page=login">Back to login</a></p>
        <?php endif ?>
    </section>
    </div>
<?php elseif (in_array($page, ['new', 'edit'], true) && $user['role'] === 'Resident'): ?>
    <?php
    $editing = $page === 'edit';
    $formValue = fn (string $key, string $fallback = '') => isset($_POST[$key]) ? post($key) : $fallback;
    $currentPhotos = $editing ? report_photos($id) : [];
    if ($editing && $report['image_reference']) {
        array_unshift($currentPhotos, ['image_id' => null]);
    }
    $removedPhotos = is_array($_POST['remove_photos'] ?? null) ? $_POST['remove_photos'] : [];
    ?>
    <section class="panel narrow">
        <h1><?= $editing ? 'Edit report #' . e($id) : 'Submit an incident' ?></h1>
        <form method="post" enctype="multipart/form-data" class="stack">
            <?= csrf() ?>
            <label>Category <select name="category" required><option value="">Choose a category</option>
                <?php options(query('SELECT category_id,category_name FROM report_category ORDER BY category_name')->fetchAll(PDO::FETCH_KEY_PAIR), $formValue('category', (string) ($report['category_id'] ?? ''))) ?>
            </select></label>
            <label>Address <input name="address" required maxlength="255" value="<?= e($formValue('address', $report['address'] ?? '')) ?>"></label>
            <label>Incident date and time (Bangladesh) <input type="datetime-local" name="incident_at" required value="<?= e($formValue('incident_at', $editing ? str_replace(' ', 'T', substr($report['incident_at'], 0, 16)) : '')) ?>"></label>
            <label>Observed severity <select name="severity"><?php options(array_combine(SEVERITIES,SEVERITIES), $formValue('severity', $report['severity'] ?? '')) ?></select></label>
            <label>Description <textarea name="description" required maxlength="4000"><?= e($formValue('description', $report['description'] ?? '')) ?></textarea></label>
            <fieldset class="photo-picker" data-photo-picker>
                <legend>Incident photos (optional)</legend>
                <p id="photo-help">Attach up to 5 JPEG or PNG photos, 2 MB each. You can choose several at once or add them in batches.</p>
                <?php if ($currentPhotos): ?>
                    <div class="photo-gallery">
                    <?php foreach ($currentPhotos as $index => $photo): ?>
                        <?php $photoUrl = '?' . http_build_query(['page' => 'image', 'id' => $id, 'photo' => $photo['image_id']]); ?>
                        <label class="checkbox">
                            <img class="incident-image" alt="Incident photo <?= $index + 1 ?>" src="<?= e($photoUrl) ?>">
                            <input type="checkbox" name="remove_photos[]" value="<?= e($photo['image_id'] ?? 'legacy') ?>" <?= in_array((string) ($photo['image_id'] ?? 'legacy'), $removedPhotos, true) ? 'checked' : '' ?> data-remove-photo> Remove photo <?= $index + 1 ?>
                        </label>
                    <?php endforeach ?>
                    </div>
                <?php endif ?>
                <div class="photo-fields" data-photo-fields>
                    <div class="photo-field">
                        <label>Choose photos <input type="file" name="images[]" multiple accept="image/jpeg,image/png" aria-describedby="photo-help"></label>
                    </div>
                </div>
                <div class="actions">
                    <button type="button" class="add-photos" data-add-photos hidden><span aria-hidden="true">+</span> Add photos</button>
                    <small data-photo-count aria-live="polite"></small>
                </div>
            </fieldset>
            <script src="photo-picker.js" defer></script>
            <div class="actions">
                <button><?= $editing ? 'Save changes' : 'Submit report' ?></button>
                <?php if ($editing): ?><a href="?page=detail&amp;id=<?= e($id) ?>">Cancel</a><?php endif ?>
            </div>
        </form>
    </section>
<?php elseif ($page === 'delete'): ?>
    <section class="panel narrow">
        <h1>Delete report #<?= e($id) ?>?</h1>
        <p>This will permanently remove your report and any attached photos.</p>
        <form method="post" class="actions">
            <?= csrf() ?>
            <button class="secondary">Delete report</button>
            <a href="?page=detail&amp;id=<?= e($id) ?>">Cancel</a>
        </form>
    </section>
<?php elseif ($page === 'detail'): ?>
    <?php require __DIR__ . '/detail.php' ?>
<?php elseif ($page === 'employees' && is_admin($user)): ?>
    <?php require __DIR__ . '/employees.php' ?>
<?php elseif ($page === 'responders' && is_admin($user)): ?>
    <?php require __DIR__ . '/responders.php' ?>
<?php elseif ($page === 'categories' && $user['role'] === 'Staff'): ?>
    <h1>Report categories</h1>
    <?php $categories = query('SELECT * FROM report_category ORDER BY category_name')->fetchAll(); ?>
    <?php foreach ([['category_id'=>'','category_name'=>'','description'=>''], ...$categories] as $category): ?>
        <form method="post" class="panel stack">
            <?= csrf() ?>
            <input type="hidden" name="category_id" value="<?= e($category['category_id']) ?>">
            <label><?= $category['category_id'] === '' ? 'New category' : 'Category name' ?> <input name="name" required maxlength="100" value="<?= e($category['category_name']) ?>"></label>
            <label>Description <input name="description" maxlength="1000" value="<?= e($category['description']) ?>"></label>
            <div><button name="action" value="save">Save</button>
            <?php if ($category['category_id'] !== ''): ?><button class="secondary" name="action" value="delete" formnovalidate>Delete if unused</button><?php endif ?></div>
        </form>
    <?php endforeach ?>
<?php elseif ($page === 'forbidden'): ?>
    <h1>Access restricted</h1><p><a href="?page=reports">Back to dashboard</a></p>
<?php elseif ($page === 'missing'): ?>
    <h1>Report unavailable</h1><p><a href="?page=reports">Back to dashboard</a></p>
<?php else: ?>
    <?php require __DIR__ . '/dashboard.php' ?>
<?php endif ?>
</main>
</html>
