<?php
// UC-20 Quản lý năm học – học kỳ (sinh viên) và phần năm học, học kỳ dùng chung của UC-19 (Khoa)
//   - user_id NULL  : dùng chung, chỉ Khoa có quyền mới thêm / sửa / xóa.
//   - user_id = mình: sinh viên tự thêm, chỉ mình thấy.
//   - "Đang áp dụng" lưu riêng cho từng người; Khoa đổi thì áp dụng cho mọi người đang dùng năm học dùng chung.
require __DIR__ . '/../includes/init.php';

$user = require_api('student', 'admin');
$uid = $user['id'];
$isAdmin = $user['role'] === 'admin';
$data = post_data();

if ($data === null) {
    $applied = get_applied_term($uid);
    $years = query(
        'SELECT id, name, user_id IS NULL AS shared FROM academic_years WHERE user_id IS NULL OR user_id = ? ORDER BY name',
        [$uid]
    )->fetchAll();
    $semesters = query(
        'SELECT s.id, s.name, s.year_id AS yearId, y.name AS yearName, s.user_id IS NULL AS shared
         FROM semesters s JOIN academic_years y ON y.id = s.year_id
         WHERE s.user_id IS NULL OR s.user_id = ? ORDER BY y.name, s.name',
        [$uid]
    )->fetchAll();
    // Admin chỉ sửa dữ liệu dùng chung; sinh viên chỉ sửa dữ liệu của mình.
    foreach ($years as &$y) {
        $y['active'] = $y['id'] === $applied['year_id'];
        $y['editable'] = (bool) $y['shared'] === $isAdmin;
    }
    foreach ($semesters as &$s) {
        $s['active'] = $s['id'] === $applied['semester_id'];
        $s['editable'] = (bool) $s['shared'] === $isAdmin;
    }
    json_ok(['years' => $years, 'semesters' => $semesters]);
}

if ($isAdmin && !$user['can_manage_shared_info']) { // UC-19.1
    json_error('Bạn không có quyền thực hiện chức năng này', [], 403);
}

$kind = ($data['kind'] ?? '') === 'semester' ? 'semester' : 'year';
$table = $kind === 'semester' ? 'semesters' : 'academic_years';
$id = (int) ($data['id'] ?? 0);

/** Lấy năm học / học kỳ mà người dùng nhìn thấy; $toEdit = true thì phải có quyền sửa. */
function find_term(string $table, int $id, array $user, bool $toEdit): array
{
    $row = query("SELECT * FROM $table WHERE id = ? AND (user_id IS NULL OR user_id = ?)", [$id, $user['id']])->fetch();
    if (!$row) {
        json_error('Không tìm thấy năm học hoặc học kỳ. Vui lòng tải lại trang.', [], 404);
    }
    if ($toEdit && ($row['user_id'] === null) !== ($user['role'] === 'admin')) {
        json_error('Đây là dữ liệu dùng chung do Khoa quản lý, bạn chỉ có thể đổi trạng thái áp dụng.', [], 403);
    }
    return $row;
}

/** Ghi năm học / học kỳ đang áp dụng cho người dùng; với Khoa thì lan ra mọi người đang dùng năm học dùng chung. */
function apply_term(array $user, ?int $yearId, ?int $semesterId): void
{
    query(
        'INSERT INTO user_terms (user_id, year_id, semester_id) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE year_id = VALUES(year_id), semester_id = VALUES(semester_id)',
        [$user['id'], $yearId, $semesterId]
    );
    if ($user['role'] === 'admin') {
        query(
            'UPDATE user_terms ut LEFT JOIN academic_years y ON y.id = ut.year_id
             SET ut.year_id = ?, ut.semester_id = ? WHERE y.user_id IS NULL',
            [$yearId, $semesterId]
        );
    }
}

/** Bật / tắt "Đang áp dụng" (UC-20, luồng phụ bước 2). Học kỳ và năm học áp dụng luôn khớp nhau. */
function set_active(array $user, string $kind, int $id, bool $active): void
{
    $now = get_applied_term($user['id']);
    if ($kind === 'semester') {
        if ($active) {
            $yearId = (int) query('SELECT year_id FROM semesters WHERE id = ?', [$id])->fetchColumn();
            apply_term($user, $yearId, $id);
        } elseif ($now['semester_id'] === $id) {
            apply_term($user, $now['year_id'], null);
        }
    } elseif ($active) {
        if ($now['year_id'] !== $id) {
            apply_term($user, $id, null);
        }
    } elseif ($now['year_id'] === $id) {
        apply_term($user, null, null);
    }
}

switch ($data['action'] ?? '') {
    case 'apply':
        find_term($table, $id, $user, false);
        set_active($user, $kind, $id, !empty($data['active']));
        json_ok();

    case 'save':
        if ($id) {
            find_term($table, $id, $user, true);
        }
        $name = text_field($data, 'name', $kind === 'year' ? 30 : 50);
        require_fields(compact('name'), 'Vui lòng nhập đầy đủ thông tin bắt buộc');

        if ($kind === 'year') {
            if (!preg_match('/^(\d{4})\s*[-–]\s*(\d{4})$/u', $name, $m) || (int) $m[2] !== (int) $m[1] + 1) {
                json_error('Năm học phải có dạng “2026 – 2027” (hai năm liên tiếp)', ['name']);
            }
            $name = "{$m[1]} – {$m[2]}";
            $duplicate = query(
                'SELECT 1 FROM academic_years WHERE name = ? AND id <> ? AND (user_id IS NULL OR user_id = ?)',
                [$name, $id, $uid]
            )->fetch();
            if ($duplicate) {
                json_error('Năm học này đã tồn tại', ['name']);
            }
            $columns = ['name' => $name];
        } else {
            $yearId = (int) ($data['yearId'] ?? 0);
            if (!$yearId) {
                json_error('Vui lòng chọn năm học cho học kỳ', ['yearId']);
            }
            find_term('academic_years', $yearId, $user, false);
            $duplicate = query(
                'SELECT 1 FROM semesters WHERE name = ? AND year_id = ? AND id <> ? AND (user_id IS NULL OR user_id = ?)',
                [$name, $yearId, $id, $uid]
            )->fetch();
            if ($duplicate) {
                json_error('Học kỳ này trong năm học đã tồn tại', ['name']);
            }
            $columns = ['name' => $name, 'year_id' => $yearId];
        }

        db()->beginTransaction();
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($columns)));
            query("UPDATE $table SET $set WHERE id = ?", [...array_values($columns), $id]);
        } else {
            $columns['user_id'] = $isAdmin ? null : $uid;
            query(
                "INSERT INTO $table (" . implode(', ', array_keys($columns)) . ') VALUES ('
                    . implode(', ', array_fill(0, count($columns), '?')) . ')',
                array_values($columns)
            );
            $id = (int) db()->lastInsertId();
        }
        set_active($user, $kind, $id, !empty($data['active']));
        db()->commit();
        json_ok(['id' => $id]);

    case 'delete':
        find_term($table, $id, $user, true);
        query("DELETE FROM $table WHERE id = ?", [$id]); // xóa năm học thì các học kỳ bên trong bị xóa theo
        json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);
