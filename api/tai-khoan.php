<?php
// UC-16 Xem, tìm kiếm tài khoản; UC-17 Cập nhật tài khoản; UC-18 Khóa / mở khóa
require __DIR__ . '/../includes/init.php';

const PAGE_SIZE = 5;

$admin = require_api('admin');
$data = post_data();

if ($data === null) {
    $where = ['1 = 1'];
    $params = [];
    $keyword = trim((string) ($_GET['q'] ?? ''));
    if ($keyword !== '') {
        $like = '%' . addcslashes($keyword, '%_\\') . '%';
        $where[] = '(full_name LIKE ? OR email LIKE ?)';
        array_push($params, $like, $like);
    }
    if (in_array($_GET['role'] ?? '', ['student', 'admin'], true)) {
        $where[] = 'role = ?';
        $params[] = $_GET['role'];
    }
    if (in_array($_GET['status'] ?? '', ['active', 'locked'], true)) {
        $where[] = 'locked = ?';
        $params[] = $_GET['status'] === 'locked' ? 1 : 0;
    }
    $where = implode(' AND ', $where);

    $total = (int) query("SELECT COUNT(*) FROM users WHERE $where", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    $offset = ($page - 1) * PAGE_SIZE;
    $users = query(
        "SELECT id, full_name AS fullName, email, role, locked, can_manage_shared_info AS canManageSharedInfo
         FROM users WHERE $where ORDER BY id LIMIT " . PAGE_SIZE . " OFFSET $offset",
        $params
    )->fetchAll();
    foreach ($users as &$u) {
        $u['code'] = sprintf('U%03d', $u['id']);
        $u['isSelf'] = $u['id'] === $admin['id'];
    }
    $kpi = query(
        'SELECT COUNT(*) AS total, CAST(SUM(locked = 0) AS SIGNED) AS active, CAST(SUM(locked = 1) AS SIGNED) AS locked,
                (SELECT COUNT(*) FROM announcements) AS announcements FROM users'
    )->fetch();
    json_ok(compact('users', 'total', 'page', 'pages', 'kpi') + ['offset' => $offset]);
}

$target = query('SELECT * FROM users WHERE id = ?', [(int) ($data['id'] ?? 0)])->fetch();
if (!$target) {
    json_error('Không tìm thấy tài khoản. Vui lòng tải lại trang.', [], 404);
}
$isSelf = $target['id'] === $admin['id'];
// Quản trị viên chưa được phân quyền không được đụng vào tài khoản quản trị khác hay cấp quyền.
$isFullAdmin = (bool) $admin['can_manage_shared_info'];
if ($target['role'] === 'admin' && !$isSelf && !$isFullAdmin) {
    json_error('Bạn không có quyền thay đổi tài khoản quản trị khác', [], 403);
}

switch ($data['action'] ?? '') {
    case 'save': // UC-17
        $fullName = text_field($data, 'fullName', 100);
        $email = mb_strtolower(text_field($data, 'email', 150));
        require_fields(compact('fullName', 'email'), 'Vui lòng nhập đầy đủ họ tên và email');
        if (!is_email($email)) {
            json_error('Email không hợp lệ', ['email']);
        }
        if (query('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $target['id']])->fetch()) {
            json_error('Email đã được sử dụng', ['email']);
        }

        $role = ($data['role'] ?? '') === 'admin' ? 'admin' : 'student';
        $canManage = $role === 'admin' && !empty($data['canManageSharedInfo']) ? 1 : 0;
        $roleChanged = $role !== $target['role'] || $canManage !== (int) $target['can_manage_shared_info'];
        if ($roleChanged && $isSelf) {
            json_error('Không thể tự đổi vai trò hoặc quyền của chính mình', ['role']);
        }
        if ($roleChanged && !$isFullAdmin) {
            json_error('Bạn không có quyền đổi vai trò tài khoản', ['role'], 403);
        }
        query(
            'UPDATE users SET full_name = ?, email = ?, role = ?, can_manage_shared_info = ? WHERE id = ?',
            [$fullName, $email, $role, $canManage, $target['id']]
        );
        json_ok();

    case 'lock': // UC-18
        if ($isSelf) {
            json_error('Không thể tự khóa tài khoản đang đăng nhập');
        }
        query('UPDATE users SET locked = ? WHERE id = ?', [empty($data['locked']) ? 0 : 1, $target['id']]);
        json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
