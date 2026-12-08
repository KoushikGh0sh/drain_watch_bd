<?php
require __DIR__ . '/../app/database.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$password = $argv[1] ?? '';
if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Usage: php scripts/create-demo-users.php DEMO_PASSWORD (8–72 bytes)\n");
    exit(1);
}

$accounts = [
    ['Administrator', 'admin@gmail.com', 'Staff'],
    ['Demo Resident', 'resident@example.test', 'Resident'],
    ['Demo Staff', 'staff@example.test', 'Staff'],
];

// Five fictional response teams. Keep existing demo emails and account IDs.
$responseTeams = [
    ['Drain Clearing Crew Alpha', 'Mirpur Drain Clearing Crew', 'Tanvir Ahmed', 'Demo Responder'],
    ['Drainage Response Team Alpha', 'Uttara Drainage Response Team', 'Nusrat Jahan', 'Second Responder'],
    ['Drain Maintenance Crew Alpha', 'Mohammadpur Drain Maintenance Crew', 'Mahmudul Hasan'],
    ['Pump Operations Team Alpha', 'Dhanmondi Pump Operations Team', 'Farzana Akter'],
    ['Canal Maintenance Crew', 'Tejgaon Canal Maintenance Crew', 'Arif Hossain'],
];
foreach ($responseTeams as $index => $team) {
    $name = $team[0];
    $suffix = $index === 0 ? '' : (string) ($index + 1);
    $email = "responder${suffix}@example.test";
    $accounts[] = [$name, $email, 'Responder'];
    foreach (array_slice($team, 1) as $oldName) {
        query("UPDATE user_account SET full_name = ? WHERE email = ? AND role = 'Responder' AND full_name = ?",
            [$name, $email, $oldName]);
    }
}

foreach ($accounts as [$name, $email, $role]) {
    if (query('SELECT user_id FROM user_account WHERE email = ?', [$email])->fetch()) {
        echo "Skipped existing account: $email\n";
        continue;
    }
    query('INSERT INTO user_account (full_name,email,password_hash,role) VALUES (?,?,?,?)',
        [$name, $email, password_hash($email === 'admin@gmail.com' ? 'admin' : ($role === 'Responder' ? 'Drainwatch' : $password), PASSWORD_DEFAULT), $role]);
    echo "Created $email ($role)\n";
}
