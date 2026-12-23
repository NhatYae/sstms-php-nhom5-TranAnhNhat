<?php
// UC-14 Thống kê công việc, UC-14.1 theo môn học, UC-14.2 theo tuần / tháng (tính theo ngày đến hạn)
require __DIR__ . '/../includes/init.php';

$user = require_api('student');

$where = 't.user_id = ?';
$params = [today(), $user['id']]; // tham số đầu dùng cho cột overdue trong SELECT
if (($_GET['from'] ?? '') !== '') {
    $where .= ' AND t.due_date BETWEEN ? AND ?';
    array_push($params, ...date_range());
}
$having = '';
if (($_GET['subject'] ?? '') !== '') {
    $having = 'HAVING LOWER(name) COLLATE utf8mb4_bin = LOWER(?)';
    $params[] = (string) $_GET['subject'];
}

$rows = query(
    "SELECT COALESCE(s.name, t.subject_name) AS name,
            COUNT(*) AS total,
            CAST(SUM(t.status = 'Đã hoàn thành') AS SIGNED) AS done,
            CAST(SUM(t.status = 'Đang thực hiện') AS SIGNED) AS progress,
            CAST(SUM(t.status = 'Chưa thực hiện') AS SIGNED) AS pending,
            CAST(SUM(t.status <> 'Đã hoàn thành' AND t.due_date < ?) AS SIGNED) AS overdue
     FROM tasks t LEFT JOIN subjects s ON s.id = t.subject_id
     WHERE $where GROUP BY COALESCE(s.name, t.subject_name) $having ORDER BY name",
    $params
)->fetchAll();

$summary = [];
foreach (['total', 'done', 'progress', 'pending', 'overdue'] as $key) {
    $summary[$key] = array_sum(array_column($rows, $key));
}
json_ok(['summary' => $summary, 'bySubject' => $rows]);
