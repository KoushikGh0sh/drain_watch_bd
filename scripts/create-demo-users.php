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
    ['Demo Resident', 'resident@example.test', 'Resident'],
    ['Demo Staff', 'staff@example.test', 'Staff'],
];

// Fictional Dhaka demo roster. Keep the first two addresses for existing demos.
$responseTeams = [
    ['Drain Clearing Crew Alpha', 'Mirpur Drain Clearing Crew', 'Tanvir Ahmed', 'Demo Responder'],
    ['Drainage Response Team Alpha', 'Uttara Drainage Response Team', 'Nusrat Jahan', 'Second Responder'],
    ['Drain Maintenance Crew Alpha', 'Mohammadpur Drain Maintenance Crew', 'Mahmudul Hasan'],
    ['Pump Operations Team Alpha', 'Dhanmondi Pump Operations Team', 'Farzana Akter'],
    ['Canal Maintenance Crew', 'Tejgaon Canal Maintenance Crew', 'Arif Hossain'],
    ['Waterlogging Response Team Alpha', 'Badda Waterlogging Response Team', 'Sadika Rahman'],
    ['Stormwater Maintenance Crew', 'Banani Stormwater Maintenance Crew', 'Imran Hossain'],
    ['Drain Inspection Team Alpha', 'Gulshan Drain Inspection Team', 'Sharmeen Sultana'],
    ['Drain Clearing Crew Bravo', 'Khilgaon Drain Clearing Crew', 'Jahidul Islam'],
    ['Pump Operations Team Bravo', 'Rampura Pump Operations Team', 'Maliha Chowdhury'],
    ['Stormwater Response Team', 'Bashundhara Stormwater Response Team', 'Rashed Karim'],
    ['Drain Maintenance Crew Bravo', 'Khilkhet Drain Maintenance Crew', 'Samia Yasmin'],
    ['Drain Inspection Team Bravo', 'Motijheel Drain Inspection Team', 'Mehedi Hasan'],
    ['Road Drainage Crew', 'Shahbagh Road Drainage Crew', 'Nabila Haque'],
    ['Drain Clearing Crew Charlie', 'Lalbagh Drain Clearing Crew', 'Saiful Islam'],
    ['Waterlogging Response Team Bravo', 'Sutrapur Waterlogging Response Team', 'Tahmina Begum'],
    ['Drain Repair Crew', 'Jatrabari Drain Repair Crew', 'Abdullah Al Mamun'],
    ['Canal Clearance Team', 'Demra Canal Clearance Team', 'Sharmin Akter'],
    ['Drain Maintenance Crew Charlie', 'Basabo Drain Maintenance Crew', 'Fahim Rahman'],
    ['Drainage Response Team Bravo', 'Kamrangirchar Drainage Response Team', 'Ishrat Jahan'],
    ['ClearFlow Drainage Services', 'Buriganga Drainage Services', 'Mizanur Rahman'],
    ['Shapla Civil Works', 'Sumaiya Khatun'],
    ['Flowline Pump and Drain Services', 'Turag Pump and Drain Services', 'Kamrul Hasan'],
    ['UrbanWorks Maintenance', 'Meghna Urban Maintenance', 'Sadia Sultana'],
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
        [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    echo "Created $email ($role)\n";
}
