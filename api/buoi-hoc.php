<?php
// UC-06 Thêm buổi học, UC-06.1 Kiểm tra trùng giờ, UC-07 Xem thời khóa biểu, UC-08 Sửa / xóa buổi học
require __DIR__ . '/../includes/init.php';

$user = require_api('student');
$uid = $user['id'];
$data = post_data();

if ($data === null) {
    [$from, $to] = date_range();
    json_ok(['sessions' => query(
        "SELECT c.id, c.subject_id AS subjectId, s.name AS subjectName, c.study_date AS date,
                TIME_FORMAT(c.start_time, '%H:%i') AS startTime, TIME_FORMAT(c.end_time, '%H:%i') AS endTime, c.room
         FROM class_sessions c JOIN subjects s ON s.id = c.subject_id
         WHERE c.user_id = ? AND c.study_date BETWEEN ? AND ?
         ORDER BY c.study_date, c.start_time",
        [$uid, $from, $to]
    )->fetchAll()]);
}

$action = $data['action'] ?? '';

if ($action === 'save') {
    $id = (int) ($data['id'] ?? 0);
    if ($id) {
        own_row('class_sessions', $id, $uid);
    }
    $subjectId = text_field($data, 'subjectId', 20);
    $date = text_field($data, 'date', 10);
    $startTime = text_field($data, 'startTime', 5);
    $endTime = text_field($data, 'endTime', 5);
    $room = text_field($data, 'room', 20);
    require_fields(compact('subjectId', 'date', 'startTime', 'endTime'), 'Vui lòng nhập đầy đủ thông tin bắt buộc');

    own_row('subjects', $subjectId, $uid);
    if (!is_date($date)) {
        json_error('Ngày học không hợp lệ', ['date']);
    }
    if (!is_time($startTime) || !is_time($endTime)) {
        json_error('Giờ học không hợp lệ', ['startTime', 'endTime']);
    }
    if ($endTime <= $startTime) {
        json_error('Giờ kết thúc phải sau giờ bắt đầu', ['endTime']);
    }

    // UC-06.1: hai khoảng giờ giao nhau khi buổi này bắt đầu trước lúc buổi kia kết thúc và ngược lại.
    $clash = query(
        "SELECT s.name, TIME_FORMAT(c.start_time, '%H:%i') AS st, TIME_FORMAT(c.end_time, '%H:%i') AS et
         FROM class_sessions c JOIN subjects s ON s.id = c.subject_id
         WHERE c.user_id = ? AND c.study_date = ? AND c.id <> ? AND c.start_time < ? AND c.end_time > ?
         ORDER BY c.start_time LIMIT 1",
        [$uid, $date, $id, $endTime, $startTime]
    )->fetch();
    if ($clash) {
        json_error(
            "Trùng giờ với buổi học “{$clash['name']}” ({$clash['st']}–{$clash['et']}). Vui lòng điều chỉnh lại khung giờ.",
            ['startTime', 'endTime']
        );
    }

    $values = [(int) $subjectId, $date, $startTime, $endTime, $room];
    if ($id) {
        query(
            'UPDATE class_sessions SET subject_id = ?, study_date = ?, start_time = ?, end_time = ?, room = ? WHERE id = ?',
            [...$values, $id]
        );
    } else {
        query(
            'INSERT INTO class_sessions (subject_id, study_date, start_time, end_time, room, user_id) VALUES (?, ?, ?, ?, ?, ?)',
            [...$values, $uid]
        );
        $id = (int) db()->lastInsertId();
    }
    json_ok(['id' => $id]);
}

if ($action === 'delete') {
    $row = own_row('class_sessions', $data['id'] ?? 0, $uid);
    query('DELETE FROM class_sessions WHERE id = ?', [$row['id']]);
    json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
