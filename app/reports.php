<?php
declare(strict_types=1);

const STATUSES = ['Pending Review', 'Assigned', 'In Progress', 'Resolved', 'Rejected'];
const SEVERITIES = ['Low', 'Medium', 'High'];
const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];

function history(int $id, int $actor, ?string $old, string $new, ?string $note): void
{
    query('INSERT INTO report_history (report_id,updated_by,old_status,new_status,update_note) VALUES (?,?,?,?,?)',
        [$id, $actor, $old, $new, $note]);
}

function submit_report(array $user, array $fields, array $images = []): int
{
    return transaction(function () use ($user, $fields, $images) {
        query('INSERT INTO incident_report
            (reporter_id,category_id,description,address,incident_at,severity) VALUES (?,?,?,?,?,?)',
            [$user['user_id'], ...$fields]);
        $id = (int) db()->lastInsertId();
        foreach ($images as $image) {
            query('INSERT INTO report_image (report_id, image_reference) VALUES (?,?)', [$id, $image]);
        }
        history($id, (int) $user['user_id'], null, 'Pending Review', 'Report submitted.');
        return $id;
    });
}

function report_photos(int $id): array
{
    try {
        return query('SELECT image_id, image_reference FROM report_image WHERE report_id = ? ORDER BY image_id', [$id])->fetchAll();
    } catch (PDOException $error) {
        // Keep older installations readable until the image migration is imported.
        if (($error->errorInfo[1] ?? null) === 1146) {
            return [];
        }
        throw $error;
    }
}

function report_scope(array $user): array
{
    return match ($user['role']) {
        'Resident' => ['r.reporter_id = ?', [$user['user_id']]],
        'Responder' => ['EXISTS (SELECT 1 FROM report_assignment a
            WHERE a.report_id = r.report_id AND a.responder_id = ?)', [$user['user_id']]],
        'Staff' => ['1 = 1', []],
        default => ['1 = 0', []],
    };
}

function resident_can_change_report(array $user, array $report): bool
{
    return $user['role'] === 'Resident'
        && (int) $report['reporter_id'] === (int) $user['user_id']
        && $report['current_status'] === 'Pending Review'
        && $report['reviewed_at'] === null
        && $report['reviewed_by'] === null;
}

function lock_resident_report(int $id, array $user): array
{
    $report = query('SELECT * FROM incident_report WHERE report_id = ? FOR UPDATE', [$id])->fetch();
    if (!$report || !resident_can_change_report($user, $report)) {
        throw new DomainException('Only the resident who submitted this report can change it before authority review.');
    }
    return $report;
}

function edit_resident_report(int $id, array $user, array $fields, array $images, array $remove): array
{
    return transaction(function () use ($id, $user, $fields, $images, $remove) {
        $report = lock_resident_report($id, $user);
        $photos = report_photos($id);
        $removed = [];
        $remaining = count($photos) + ($report['image_reference'] ? 1 : 0);
        if ($report['image_reference'] && in_array('legacy', $remove, true)) {
            $removed[] = $report['image_reference'];
            $report['image_reference'] = null;
            $remaining--;
        }
        foreach ($photos as $photo) {
            if (in_array((string) $photo['image_id'], $remove, true)) {
                query('DELETE FROM report_image WHERE report_id = ? AND image_id = ?', [$id, $photo['image_id']]);
                $removed[] = $photo['image_reference'];
                $remaining--;
            }
        }
        if ($remaining + count($images) > 5) {
            throw new DomainException('Keep or attach up to five photos per report.');
        }
        query('UPDATE incident_report SET category_id = ?, description = ?, address = ?, incident_at = ?, severity = ?, image_reference = ? WHERE report_id = ?',
            [...$fields, $report['image_reference'], $id]);
        foreach ($images as $image) {
            query('INSERT INTO report_image (report_id, image_reference) VALUES (?,?)', [$id, $image]);
        }
        history($id, (int) $user['user_id'], 'Pending Review', 'Pending Review', 'Resident edited the report.');
        return $removed;
    });
}

function delete_resident_report(int $id, array $user): array
{
    return transaction(function () use ($id, $user) {
        $report = lock_resident_report($id, $user);
        $images = array_column(report_photos($id), 'image_reference');
        if ($images) {
            query('DELETE FROM report_image WHERE report_id = ?', [$id]);
        }
        if ($report['image_reference']) {
            $images[] = $report['image_reference'];
        }
        query('DELETE FROM report_history WHERE report_id = ?', [$id]);
        query('DELETE FROM incident_report WHERE report_id = ?', [$id]);
        return $images;
    });
}

function update_report(int $id, array $user, string $action, string $priority, array $selected, string $note): void
{
    transaction(function () use ($id, $user, $action, $priority, $selected, $note) {
        $report = query('SELECT * FROM incident_report WHERE report_id = ? FOR UPDATE', [$id])->fetch();
        if (!$report || in_array($report['current_status'], ['Resolved', 'Rejected'], true)) {
            throw new DomainException('This report is unavailable or already closed.');
        }
        $actor = (int) $user['user_id'];
        $old = $new = $report['current_status'];
        $active = array_map('intval', query('SELECT responder_id FROM report_assignment WHERE report_id = ? AND ended_at IS NULL', [$id])->fetchAll(PDO::FETCH_COLUMN));

        if ($user['role'] === 'Staff' && in_array($action, ['review', 'assign', 'reject'], true)) {
            if ($action === 'reject') {
                if ($note === '') {
                    throw new DomainException('Enter a rejection reason.');
                }
                $new = 'Rejected';
                $priority = $report['priority'];
            } else {
                if (!in_array($priority, PRIORITIES, true)) {
                    throw new DomainException('Select a valid priority.');
                }
                $note = 'Priority: ' . $priority . ($note === '' ? '.' : '. ' . $note);
            }

            if ($action === 'assign') {
                $selected = array_values(array_unique(array_map('intval', $selected)));
                if (!$selected) {
                    throw new DomainException('Select at least one response team.');
                }
                $changes = [];
                foreach (array_diff($selected, $active) as $responder) {
                    $name = query("SELECT full_name FROM user_account WHERE user_id = ? AND role = 'Responder'", [$responder])->fetchColumn();
                    if ($name === false) {
                        throw new DomainException('Select valid response teams.');
                    }
                    query('INSERT INTO report_assignment (report_id,responder_id,assigned_by) VALUES (?,?,?)', [$id,$responder,$actor]);
                    $changes[] = "Assigned $name.";
                }
                foreach (array_diff($active, $selected) as $responder) {
                    query('UPDATE report_assignment SET ended_at = NOW() WHERE report_id = ? AND responder_id = ? AND ended_at IS NULL', [$id,$responder]);
                    $name = query('SELECT full_name FROM user_account WHERE user_id = ?', [$responder])->fetchColumn();
                    $changes[] = "Ended assignment for $name.";
                }
                $new = $old === 'Pending Review' ? 'Assigned' : $old;
                $note .= ' ' . ($changes ? implode(' ', $changes) : 'Assignments unchanged.');
            }
            query('UPDATE incident_report SET current_status = ?, priority = ?, reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ?',
                [$new,$priority,$actor,$id]);
        } elseif (($user['role'] === 'Staff' && in_array($action, ['start', 'resolve'], true))
            || ($user['role'] === 'Responder' && in_array($actor, $active, true))) {
            if ($action === 'start' && $old === 'Assigned') {
                $new = 'In Progress';
                $note = $note ?: 'Work started.';
            } elseif ($action === 'resolve' && $old === 'In Progress' && $note !== '') {
                $new = 'Resolved';
            } elseif (!($action === 'note' && $note !== '')) {
                throw new DomainException('Choose a valid action and provide a note for progress or resolution.');
            }
            query('UPDATE incident_report SET current_status = ? WHERE report_id = ?', [$new,$id]);
        } else {
            throw new DomainException('You cannot perform this action.');
        }

        if (in_array($new, ['Resolved', 'Rejected'], true)) {
            query('UPDATE report_assignment SET ended_at = NOW() WHERE report_id = ? AND ended_at IS NULL', [$id]);
        }
        history($id,$actor,$old,$new,$note);
    });
}
