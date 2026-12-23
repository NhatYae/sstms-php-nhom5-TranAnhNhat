<?php
// UC-01 Thêm công việc, UC-02 Cập nhật trạng thái, UC-09 Xem danh sách, UC-10 Sửa / xóa, UC-13 Sắp đến hạn
require __DIR__ . '/../includes/init.php';

const PRIORITIES = ['Cao', 'Trung bình', 'Thấp'];
const STATUSES = ['Chưa thực hiện', 'Đang thực hiện', 'Đã hoàn thành'];

$user = require_api('student');
$uid = $user['id'];
$data = post_data();

if ($data === null) {
    json_ok(['tasks' => get_tasks($uid, isset($_GET['due']))]);
}

/** UC-02.1: sau mỗi thay đổi, trả về số việc cần chú ý để cập nhật huy hiệu trên menu. */
function done(int $uid, array $extra = []): never
{
    json_ok(['alertCount' => count(get_tasks($uid, true))] + $extra);
}

switch ($data['action'] ?? '') {
    case 'save':
        $id = (int) ($data['id'] ?? 0);
        $old = $id ? own_row('tasks', $id, $uid) : null;

        $title = text_field($data, 'title', 200);
        $subjectName = text_field($data, 'subjectName', 100);
        $description = text_field($data, 'description', 2000);
        $dueDate = text_field($data, 'dueDate', 10);
        $priority = text_field($data, 'priority', 20);
        $status = $old ? text_field($data, 'status', 20) : STATUSES[0]; // việc mới luôn là "Chưa thực hiện"
        require_fields(
            compact('title', 'subjectName', 'dueDate', 'priority', 'status'),
            'Vui lòng nhập đầy đủ thông tin bắt buộc'
        );

        if (!is_date($dueDate)) {
            json_error('Ngày đến hạn không hợp lệ', ['dueDate']);
        }
        // UC-01.1: khi sửa, chỉ kiểm tra nếu ngày bị đổi, để việc đã quá hạn vẫn sửa được các ô khác.
        if ($dueDate < today() && (!$old || $old['due_date'] !== $dueDate)) {
            json_error('Ngày đến hạn không được nhỏ hơn ngày hiện tại', ['dueDate']);
        }
        if (!in_array($priority, PRIORITIES, true) || !in_array($status, STATUSES, true)) {
            json_error('Mức độ ưu tiên hoặc trạng thái không hợp lệ');
        }

        $values = [find_subject_id($uid, $subjectName), $subjectName, $title, $description, $dueDate, $priority, $status];
        if ($old) {
            query(
                'UPDATE tasks SET subject_id = ?, subject_name = ?, title = ?, description = ?, due_date = ?, priority = ?, status = ?
                 WHERE id = ?',
                [...$values, $id]
            );
        } else {
            query(
                'INSERT INTO tasks (subject_id, subject_name, title, description, due_date, priority, status, user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [...$values, $uid]
            );
            $id = (int) db()->lastInsertId();
        }
        done($uid, ['id' => $id]);

    case 'status': // UC-02
        $row = own_row('tasks', $data['id'] ?? 0, $uid);
        $status = text_field($data, 'status', 20);
        if (!in_array($status, STATUSES, true)) {
            json_error('Trạng thái không hợp lệ');
        }
        query('UPDATE tasks SET status = ? WHERE id = ?', [$status, $row['id']]);
        done($uid);

    case 'delete': // UC-10.2
        $row = own_row('tasks', $data['id'] ?? 0, $uid);
        query('DELETE FROM tasks WHERE id = ?', [$row['id']]);
        done($uid);
}
json_error('Yêu cầu không hợp lệ', [], 400);
