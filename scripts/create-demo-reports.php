<?php
declare(strict_types=1);

require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/reports.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

function demo_account(string $email, string $role): array
{
    $account = query('SELECT user_id, role FROM user_account WHERE email = ? AND role = ?', [$email, $role])->fetch();
    if (!$account) {
        throw new RuntimeException("Missing $role demo account ($email). Run scripts/create-demo-users.php first.");
    }
    return $account;
}

try {
    $resident = demo_account('resident@example.test', 'Resident');
    $staff = demo_account('staff@example.test', 'Staff');
    $first = demo_account('responder@example.test', 'Responder');
    $second = demo_account('responder2@example.test', 'Responder');

    $categories = query('SELECT category_name, category_id FROM report_category')->fetchAll(PDO::FETCH_KEY_PAIR);
    $scenarios = [
        ['Waterlogged Road', 'Mirpur Road, Dhaka', 'Water covers part of the road after rainfall.', 'Medium', 'Pending Review'],
        ['Blocked Drain', 'Mohammadpur, Dhaka', 'Leaves are blocking a roadside drain.', 'Low', 'Pending Review'],
        ['Overflowing Drain', 'Badda, Dhaka', 'Water is spilling onto the footpath.', 'High', 'Assigned'],
        ['Drainage Damage', 'Uttara, Dhaka', 'A damaged drain cover needs inspection.', 'High', 'Assigned'],
        ['Blocked Drain', 'Bashundhara, Dhaka', 'Debris has blocked the entrance to a drain.', 'High', 'In Progress'],
        ['Waterlogged Road', 'Banani, Dhaka', 'A pool of water is blocking a lane.', 'Medium', 'In Progress'],
        ['Blocked Drain', 'Dhanmondi, Dhaka', 'Plastic waste has accumulated at an inlet.', 'High', 'Resolved'],
        ['Overflowing Drain', 'Khilgaon, Dhaka', 'Drain water has reached the pavement.', 'Medium', 'Resolved'],
        ['Waterlogged Road', 'Gulshan, Dhaka', 'Water was reported near a crossing.', 'Low', 'Rejected'],
        ['Drainage Damage', 'Rampura, Dhaka', 'A broken cover was reported near a junction.', 'Low', 'Rejected'],
    ];
    foreach (array_unique(array_column($scenarios, 0)) as $category) {
        if (!isset($categories[$category])) {
            throw new RuntimeException("Missing demo category: $category. Use the original category seed data.");
        }
    }

    foreach ($scenarios as $index => [$category, $address, $description, $severity, $status]) {
        $number = $index + 1;
        $address = "[Demo $number] $address";
        if (query('SELECT 1 FROM incident_report WHERE reporter_id = ? AND address = ?', [$resident['user_id'], $address])->fetchColumn()) {
            echo "Skipped existing demo report $number.\n";
            continue;
        }
        $incidentAt = (new DateTimeImmutable("-$number days"))->format('Y-m-d H:i:s');
        $id = submit_report($resident, [$categories[$category], $description, $address, $incidentAt, $severity]);
        $priority = $severity === 'High' ? 'Critical' : 'Medium';
        if ($status === 'Rejected') {
            update_report($id, $staff, 'reject', '', [], 'Duplicate of another report in this demo.');
        } elseif ($status !== 'Pending Review') {
            $selected = $number === 3 ? [$first['user_id'], $second['user_id']] : [$first['user_id']];
            update_report($id, $staff, 'assign', $priority, $selected, 'Demo incident reviewed.');
            if ($number === 6) {
                update_report($id, $staff, 'assign', $priority, [$second['user_id']], 'Reassigned to the available responder.');
            }
            $actor = $number === 6 ? $second : $first;
            if (in_array($status, ['In Progress', 'Resolved'], true)) {
                update_report($id, $actor, 'start', '', [], 'Responder arrived and inspected the site.');
            }
            if ($status === 'Resolved') {
                update_report($id, $actor, 'resolve', '', [], 'Flow restored and site checked.');
            }
        }
        echo "Created report #$id ($status).\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
