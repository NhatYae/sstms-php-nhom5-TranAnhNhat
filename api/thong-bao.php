<?php
// UC-19 Quản lý thông tin dùng chung (thông báo của Khoa), UC-19.1 Kiểm tra quyền quản trị
require __DIR__ . '/../includes/init.php';

$admin = require_api('admin');
if (!$admin['can_manage_shared_info']) {
    json_error('Bạn không có quyền thực hiện chức năng này', [], 403);
}
$data = post_data();

if ($data === null) {
    $list = query(
        'SELECT id, title, content, posted_date AS date, active FROM announcements ORDER BY posted_date DESC, id DESC'
    )->fetchAll();
    foreach ($list as &$a) {
        $a['code'] = sprintf('TB%03d', $a['id']);
    }
    json_ok(['announcements' => $list]);
}

$id = (int) ($data['id'] ?? 0);

switch ($data['action'] ?? '') {
    case 'save':
        $title = text_field($data, 'title', 200);
        $content = text_field($data, 'content', 2000);
        $active = empty($data['active']) ? 0 : 1;
        require_fields(compact('title', 'content'), 'Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo');
        if ($id) {
            query('UPDATE announcements SET title = ?, content = ?, active = ? WHERE id = ?', [$title, $content, $active, $id]);
        } else {
            query(
                'INSERT INTO announcements (title, content, active, posted_date) VALUES (?, ?, ?, ?)',
                [$title, $content, $active, today()]
            );
            $id = (int) db()->lastInsertId();
        }
        json_ok(['id' => $id]);

    case 'delete':
        query('DELETE FROM announcements WHERE id = ?', [$id]);
        json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
