<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../app/database.php';

// Upgrade the old 24-team demo without deleting any assignment or history.
try {
    $removed = transaction(function (): int {
        $removed = 0;
        for ($number = 6; $number <= 24; $number++) {
            $email = "responder{$number}@example.test";
            $account = query("SELECT user_id FROM user_account WHERE email = ? AND role = 'Responder' FOR UPDATE", [$email])->fetch();
            if (!$account) {
                continue;
            }
            $id = (int) $account['user_id'];
            $linked = query('SELECT
                (SELECT COUNT(*) FROM report_assignment WHERE responder_id = ? OR assigned_by = ?) +
                (SELECT COUNT(*) FROM report_history WHERE updated_by = ?) +
                (SELECT COUNT(*) FROM incident_report WHERE reporter_id = ? OR reviewed_by = ?)',
                [$id, $id, $id, $id, $id])->fetchColumn();
            if ((int) $linked > 0) {
                throw new RuntimeException("$email has linked records. No accounts or passwords were changed.");
            }
            query("DELETE FROM user_account WHERE user_id = ? AND role = 'Responder'", [$id]);
            $removed++;
        }
        query("UPDATE user_account SET password_hash = ? WHERE role = 'Responder'",
            [password_hash('Drainwatch', PASSWORD_DEFAULT)]);
        return $removed;
    });
    echo "Removed $removed unused surplus demo teams. All responder passwords are now Drainwatch.\n";
    echo count(responder_accounts()) . " responder accounts available.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Roster update failed: " . $error->getMessage() . "\n");
    exit(1);
}
