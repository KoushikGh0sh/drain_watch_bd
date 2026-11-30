-- Run these after selecting the drainwatch_bd database.
-- 1. Reports with category, reporter and optional reviewer.
SELECT r.report_id, c.category_name, u.full_name AS reporter,
       s.full_name AS reviewer, r.current_status
FROM incident_report r
JOIN report_category c ON c.category_id = r.category_id
JOIN user_account u ON u.user_id = r.reporter_id
LEFT JOIN user_account s ON s.user_id = r.reviewed_by
ORDER BY r.report_id DESC;

-- 2. Summary by category and status.
SELECT c.category_name, r.current_status, COUNT(*) AS total
FROM incident_report r
JOIN report_category c ON c.category_id = r.category_id
GROUP BY c.category_name, r.current_status
ORDER BY c.category_name, r.current_status;

-- 3. Urgent open incidents, Critical first.
SELECT report_id, address, priority, current_status
FROM incident_report
WHERE priority IN ('High', 'Critical') AND current_status NOT IN ('Resolved', 'Rejected')
ORDER BY CASE priority WHEN 'Critical' THEN 0 ELSE 1 END, reported_at;

-- 4. Responders working on multiple incidents.
SELECT u.user_id, u.full_name, COUNT(DISTINCT a.report_id) AS active_incidents
FROM user_account u JOIN report_assignment a ON a.responder_id = u.user_id
WHERE a.ended_at IS NULL
GROUP BY u.user_id, u.full_name
HAVING COUNT(DISTINCT a.report_id) > 1;

-- 5. Chronological history. Change the ID to the report you want to inspect.
SELECT h.updated_at, u.full_name, h.old_status, h.new_status, h.update_note
FROM report_history h JOIN user_account u ON u.user_id = h.updated_by
WHERE h.report_id = 1
ORDER BY h.updated_at, h.history_id;
