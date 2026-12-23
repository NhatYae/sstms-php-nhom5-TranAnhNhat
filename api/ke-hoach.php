<?php
// UC-11 Lập kế hoạch theo ngày, UC-11.1 Liên kết công việc, UC-12 Lập kế hoạch theo tuần
require __DIR__ . '/../includes/init.php';

$user = require_api('student');
$uid = $user['id'];
$data = post_data();

if ($data === null) {
    [$from, $to] = date_range();
    json_ok(['plans' => query(
        "SELECT p.id, p.plan_date AS date, p.content, p.subject_id AS subjectId, s.name AS subjectName,
                TIME_FORMAT(p.start_time, '%H:%i') AS startTime, TIME_FORMAT(p.end_time, '%H:%i') AS endTime,
                p.task_id AS linkedTaskId, t.title AS linkedTaskTitle
         FROM plans p
         LEFT JOIN subjects s ON s.id = p.subject_id
         LEFT JOIN tasks t ON t.id = p.task_id
         WHERE p.user_id = ? AND p.plan_date BETWEEN ? AND ?
         ORDER BY p.plan_date, p.start_time, p.id",
        [$uid, $from, $to]
    )->fetchAll()]);
}

$action = $data['action'] ?? '';

if ($action === 'save') {
    $id = (int) ($data['id'] ?? 0);
    if ($id) {
        own_row('plans', $id, $uid);
    }
    $date = text_field($data, 'date', 10);
    $content = text_field($data, 'content', 255);
    $startTime = text_field($data, 'startTime', 5);
    $endTime = text_field($data, 'endTime', 5);
    $subjectId = (int) ($data['subjectId'] ?? 0);
    $taskId = (int) ($data['linkedTaskId'] ?? 0);

    if (!is_date($date)) {
        json_error('Vui lòng chọn ngày lập kế hoạch', ['date']);
    }
    require_fields(['content' => $content], 'Vui lòng nhập nội dung kế hoạch');
    // Khung giờ không bắt buộc, nhưng đã nhập thì phải đủ cả hai ô.
    if ($startTime !== '' || $endTime !== '') {
        require_fields(compact('startTime', 'endTime'), 'Vui lòng nhập cả giờ bắt đầu và giờ kết thúc');
        if (!is_time($startTime) || !is_time($endTime) || $endTime <= $startTime) {
            json_error('Giờ kết thúc phải sau giờ bắt đầu', ['endTime']);
        }
    }
    if ($subjectId) {
        own_row('subjects', $subjectId, $uid);
    }
    if ($taskId) {
        own_row('tasks', $taskId, $uid);
    }

    $values = [$subjectId ?: null, $taskId ?: null, $date, $content, $startTime ?: null, $endTime ?: null];
    if ($id) {
        query(
            'UPDATE plans SET subject_id = ?, task_id = ?, plan_date = ?, content = ?, start_time = ?, end_time = ? WHERE id = ?',
            [...$values, $id]
        );
    } else {
        query(
            'INSERT INTO plans (subject_id, task_id, plan_date, content, start_time, end_time, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [...$values, $uid]
        );
        $id = (int) db()->lastInsertId();
    }
    json_ok(['id' => $id]);
}

if ($action === 'delete') {
    $row = own_row('plans', $data['id'] ?? 0, $uid);
    query('DELETE FROM plans WHERE id = ?', [$row['id']]);
    json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
