<?php
declare(strict_types=1);

require __DIR__ . '/../app/web.php';

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'reports';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$user = null;
$error = '';
$loginRole = match ($page) {
    'authority-login' => 'Staff',
    'responder-login' => 'Responder',
    default => null,
};

try {
    if (isset($_SESSION['user_id'])) {
        $user = query('SELECT user_id,full_name,email,role FROM user_account WHERE user_id = ?', [$_SESSION['user_id']])->fetch() ?: null;
    }
    if (!$user && !in_array($page, ['register', 'authority-login', 'responder-login'], true)) {
        $page = 'login';
    }
    if ($user && $loginRole !== null) {
        if ($user['role'] === $loginRole) {
            go('?page=reports');
        }
        http_response_code(403);
        $error = 'Log out of your current account before switching to another role.';
        $page = 'reports';
    }
    if ($user && in_array($page, ['employees', 'responders'], true) && !is_admin($user)) {
        http_response_code(403);
        $page = 'forbidden';
        throw new DomainException('Only the administrator can manage member accounts.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (in_array($page, ['new', 'edit'], true) && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new DomainException('The upload could not be read. Try fewer or smaller photos.');
        }
        if (!hash_equals($_SESSION['csrf'], post('csrf'))) {
            throw new DomainException('Refresh the page and try again.');
        }
        if (!$user && in_array($page, ['login', 'register', 'authority-login', 'responder-login'], true)) {
            $email = strtolower(field('email', 254));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($page === 'register') {
                $name = field('name', 100);
                $phone = field('phone', 30, false);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                    throw new DomainException('Enter a valid email and a password of 8–72 bytes.');
                }
                try {
                    query('INSERT INTO user_account (full_name,email,password_hash,phone) VALUES (?,?,?,?)',
                        [$name,$email,password_hash($password, PASSWORD_DEFAULT),$phone ?: null]);
                } catch (PDOException $exception) {
                    if (($exception->errorInfo[1] ?? null) === 1062) {
                        throw new DomainException('That email is already registered.');
                    }
                    throw $exception;
                }
                go('?page=login&registered=1');
            }
            $employeeId = $page === 'authority-login' && ctype_digit($email)
                ? filter_var($email, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
                : false;
            $account = $employeeId !== false
                ? query("SELECT user_id,password_hash,role FROM user_account WHERE user_id = ? AND role = 'Staff'", [$employeeId])->fetch()
                : query('SELECT user_id,password_hash,role FROM user_account WHERE email = ?', [$email])->fetch();
            if (!$account || $password === '' || strlen($password) > 72 || str_contains($password, "\0")
                || !password_verify($password, $account['password_hash'])
                || ($loginRole !== null && $account['role'] !== $loginRole)) {
                throw new DomainException(match ($page) {
                    'authority-login' => 'Employee ID, email, or password is incorrect.',
                    'responder-login' => 'Response team email or password is incorrect.',
                    default => 'Email or password is incorrect.',
                });
            }
            session_regenerate_id(true);
            $_SESSION = ['user_id' => $account['user_id'], 'csrf' => bin2hex(random_bytes(32))];
            go('?page=reports');
        }
        if ($user && $page === 'logout') {
            $_SESSION = [];
            session_destroy();
            go('?page=login');
        }
        if ($user && in_array($page, ['employees', 'responders'], true) && is_admin($user)) {
            if (post('action') === 'delete') {
                $accountId = filter_var(post('account_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($accountId === false) {
                    throw new DomainException('Select a valid account.');
                }
                delete_member_account($accountId, $page === 'responders' ? 'Responder' : 'Staff', $user);
                $_SESSION[$page === 'responders' ? 'deleted_responder' : 'deleted_employee'] = true;
                go('?page=' . $page);
            }
            if (!in_array(post('action'), ['', 'create'], true)) {
                throw new DomainException('This action is unavailable.');
            }
            $name = field('name', 100);
            $email = strtolower(field('email', 254));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                throw new DomainException('Enter a valid email and a password of 8–72 bytes.');
            }
            try {
                query("INSERT INTO user_account (full_name,email,password_hash,role) VALUES (?,?,?,?)",
                    [$name, $email, password_hash($password, PASSWORD_DEFAULT), $page === 'responders' ? 'Responder' : 'Staff']);
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    throw new DomainException('That email is already registered.');
                }
                throw $exception;
            }
            $_SESSION[$page === 'responders' ? 'created_responder' : 'created_employee'] = (int) db()->lastInsertId();
            go('?page=' . $page);
        }
        if ($user && $page === 'delete' && $user['role'] === 'Resident') {
            remove_report_files(delete_resident_report($id, $user));
            go('?page=reports&deleted=1');
        }
        if ($user && in_array($page, ['new', 'edit'], true) && $user['role'] === 'Resident') {
            $categoryId = positive_id(post('category'), 'category');
            $category = query('SELECT category_id FROM report_category WHERE category_id = ?', [$categoryId])->fetchColumn();
            $incidentAt = post('incident_at');
            $date = preg_match('/^[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $incidentAt)
                ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $incidentAt) : false;
            $severity = post('severity');
            if (!$category || !$date || $date->format('Y-m-d\TH:i') !== post('incident_at') || !in_array($severity, SEVERITIES, true)) {
                throw new DomainException('Select a valid category, date and severity.');
            }
            $fields = [$category, field('description', 4000), field('address', 255), $date->format('Y-m-d H:i:s'), $severity];
            $images = [];
            try {
                foreach (uploaded_photos($_FILES['images'] ?? null) as $file) {
                    $images[] = store_image($file);
                }
                if ($page === 'edit') {
                    $remove = $_POST['remove_photos'] ?? [];
                    if (!is_array($remove)) {
                        throw new DomainException('Choose valid photos to remove.');
                    }
                    remove_report_files(edit_resident_report($id, $user, $fields, $images, $remove));
                } else {
                    $id = submit_report($user, $fields, $images);
                }
            } catch (Throwable $exception) {
                remove_report_files($images);
                if ($images && $exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1146) {
                    throw new DomainException('Photo attachments need the report images database update. Ask the administrator to import the migration.');
                }
                throw $exception;
            }
            go('?page=detail&id=' . $id);
        }
        if ($user && $page === 'detail' && $user['role'] !== 'Resident') {
            $selected = $_POST['responders'] ?? [];
            if (!is_array($selected) || array_filter($selected, fn ($value) => !is_string($value) || !ctype_digit($value))) {
                throw new DomainException('Select valid response teams.');
            }
            update_report($id, $user, post('action'), post('priority'), $selected, field('note', 2000, false));
            go('?page=detail&id=' . $id);
        }
        if ($user && $page === 'categories' && $user['role'] === 'Staff') {
            $action = post('action');
            if (!in_array($action, ['save', 'delete'], true)) {
                throw new DomainException('This action is unavailable.');
            }
            $categoryId = $action === 'delete' || post('category_id') !== ''
                ? positive_id(post('category_id'), 'category') : null;
            try {
                if ($action === 'delete') {
                    query('DELETE FROM report_category WHERE category_id = ?', [$categoryId]);
                } elseif ($action === 'save') {
                    $name = field('name', 100);
                    $description = field('description', 1000, false) ?: null;
                    if ($categoryId !== null) {
                        query('UPDATE report_category SET category_name = ?, description = ? WHERE category_id = ?', [$name,$description,$categoryId]);
                    } else {
                        query('INSERT INTO report_category (category_name, description) VALUES (?,?)', [$name,$description]);
                    }
                }
            } catch (PDOException $exception) {
                $message = match ($exception->errorInfo[1] ?? null) {
                    1062 => 'That category name already exists.',
                    1217, 1451 => 'This category is used by an incident and cannot be deleted.',
                    default => null,
                };
                if ($message) {
                    throw new DomainException($message);
                }
                throw $exception;
            }
            go('?page=categories');
        }
        throw new DomainException('This action is unavailable.');
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = 'Unable to complete the request. Check the database setup and server log.';
}

try {
    require __DIR__ . '/../app/pages.php';
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo '<p>Unable to load this page. Check the setup instructions and server log.</p>';
}
