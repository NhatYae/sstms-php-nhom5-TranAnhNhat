<?php
// UC-05 Quản lý môn học (05.1 Thêm, 05.2 Sửa, 05.3 Xóa, 05.6 Cảnh báo đang được sử dụng)
require __DIR__ . '/../includes/init.php';

$user = require_api('student');
$uid = $user['id'];
$data = post_data();

if ($data === null) {
    if (isset($_GET['usage'])) { // UC-05.6: đếm dữ liệu liên quan trước khi xóa
        $s = own_row('subjects', $_GET['usage'], $uid);
        $usage = query(
            'SELECT (SELECT COUNT(*) FROM class_sessions WHERE subject_id = ?) AS sessions,
                    (SELECT COUNT(*) FROM tasks WHERE subject_id = ?) AS tasks,
                    (SELECT COUNT(*) FROM plans WHERE subject_id = ?) AS plans',
            [$s['id'], $s['id'], $s['id']]
        )->fetch();
        json_ok(['usage' => $usage]);
    }
    json_ok(['subjects' => query('SELECT id, code, name, credits FROM subjects WHERE user_id = ? ORDER BY code', [$uid])->fetchAll()]);
}

$action = $data['action'] ?? '';

if ($action === 'save') {
    $id = (int) ($data['id'] ?? 0); // 0 = thêm mới
    $old = $id ? own_row('subjects', $id, $uid) : null;

    $code = mb_strtoupper(text_field($data, 'code', 20));
    $name = text_field($data, 'name', 100);
    $credits = text_field($data, 'credits', 10);
    require_fields(compact('code', 'name', 'credits'), 'Vui lòng nhập đầy đủ thông tin môn học');

    if (!ctype_digit($credits) || (int) $credits < 1 || (int) $credits > 15) {
        json_error('Số tín chỉ phải là số nguyên từ 1 đến 15', ['credits']);
    }
    if (query('SELECT 1 FROM subjects WHERE user_id = ? AND code = ? AND id <> ?', [$uid, $code, $id])->fetch()) {
        json_error("Mã môn học “{$code}” đã tồn tại", ['code']);
    }
    // Công việc gắn với môn học theo tên, nên tên cũng không được trùng.
    $sameName = find_subject_id($uid, $name);
    if ($sameName !== null && $sameName !== $id) {
        json_error("Tên môn học “{$name}” đã tồn tại", ['name']);
    }

    if ($old) {
        query('UPDATE subjects SET code = ?, name = ?, credits = ? WHERE id = ?', [$code, $name, (int) $credits, $id]);
    } else {
        query('INSERT INTO subjects (user_id, code, name, credits) VALUES (?, ?, ?, ?)', [$uid, $code, $name, (int) $credits]);
        $id = (int) db()->lastInsertId();
    }
    json_ok(['id' => $id]);
}

if ($action === 'delete') {
    $s = own_row('subjects', $data['id'] ?? 0, $uid);
    db()->beginTransaction();
    // Công việc được giữ lại: ghi tên môn vào công việc trước khi xóa môn.
    query('UPDATE tasks SET subject_name = ? WHERE subject_id = ?', [$s['name'], $s['id']]);
    // Buổi học bị xóa theo, kế hoạch chỉ gỡ môn học (khóa ngoại trong CSDL tự xử lý).
    query('DELETE FROM subjects WHERE id = ?', [$s['id']]);
    db()->commit();
    json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
