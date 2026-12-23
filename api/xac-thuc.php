<?php
// UC-03 Đăng ký, UC-04 Đăng nhập, UC-04.2 Đăng xuất, UC-15 Đăng nhập quản trị, UC-22 Quên mật khẩu
require __DIR__ . '/../includes/init.php';

$data = post_data();
if ($data === null) {
    json_error('Yêu cầu không hợp lệ', [], 405);
}

switch ($data['action'] ?? '') {
    case 'login':
        $email = mb_strtolower(text_field($data, 'email', 150));
        $password = (string) ($data['password'] ?? '');
        require_fields(compact('email', 'password'), 'Vui lòng nhập đầy đủ email và mật khẩu');

        $user = query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_error('Email hoặc mật khẩu không đúng');
        }
        if ($user['locked']) { // UC-04.1
            json_error('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ người quản trị để được hỗ trợ.', [], 403);
        }
        session_regenerate_id(true); // chống chiếm phiên đăng nhập
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['pw_mark'] = substr($user['password_hash'], -12);
        json_ok(['redirect' => home_url($user)]);

    case 'logout':
        $_SESSION = [];
        session_regenerate_id(true);
        json_ok();

    case 'register':
        $fullName = text_field($data, 'fullName', 100);
        $email = mb_strtolower(text_field($data, 'email', 150));
        $password = (string) ($data['password'] ?? '');
        $confirm = (string) ($data['confirm'] ?? '');
        require_fields(compact('fullName', 'email', 'password', 'confirm'), 'Vui lòng nhập đầy đủ thông tin');

        // UC-03.1
        if (!is_email($email)) {
            json_error('Email không hợp lệ', ['email']);
        }
        if (query('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
            json_error('Email đã được sử dụng', ['email']);
        }
        check_new_password($password, $confirm);

        db()->beginTransaction();
        query(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            [$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        $id = (int) db()->lastInsertId();
        // Tài khoản mới áp dụng sẵn năm học / học kỳ mà Khoa đang áp dụng.
        query(
            "INSERT INTO user_terms (user_id, year_id, semester_id)
             SELECT ?, MAX(x.year_id), MAX(x.semester_id) FROM (
                 SELECT ut.year_id, ut.semester_id FROM user_terms ut
                 JOIN users u ON u.id = ut.user_id AND u.role = 'admin'
                 JOIN academic_years y ON y.id = ut.year_id AND y.user_id IS NULL
                 ORDER BY u.can_manage_shared_info DESC, u.id LIMIT 1
             ) AS x",
            [$id]
        );
        db()->commit();
        json_ok();

    case 'forgot':
        $email = mb_strtolower(text_field($data, 'email', 150));
        if (!is_email($email)) {
            json_error('Email không hợp lệ', ['email']);
        }
        $user = query('SELECT id, email FROM users WHERE email = ?', [$email])->fetch();
        if (!$user) {
            json_error('Email chưa được đăng ký', ['email']);
        }

        // Mã ngẫu nhiên 64 ký tự, hiệu lực 15 phút, dùng một lần; CSDL chỉ giữ mã băm.
        $token = bin2hex(random_bytes(32));
        query('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
        query(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + 15 * 60)]
        );

        $fromThisMachine = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        if (DEMO_MODE && $fromThisMachine) {
            json_ok(['email' => $user['email'], 'demoLink' => "dat-lai-mat-khau.php?token=$token"]);
        }
        $link = APP_URL . "/dat-lai-mat-khau.php?token=$token";
        $sent = @mail(
            $user['email'],
            mb_encode_mimeheader('SSTMS - Đặt lại mật khẩu', 'UTF-8'),
            "Bạn vừa yêu cầu đặt lại mật khẩu SSTMS.\n\nMở liên kết sau trong vòng 15 phút:\n$link\n\n"
                . 'Nếu không phải bạn yêu cầu, hãy bỏ qua email này.',
            'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8"
        );
        if (!$sent) {
            json_error('Chưa gửi được email. Vui lòng thử lại sau.', [], 500);
        }
        json_ok(['email' => $user['email']]);

    case 'reset':
        $password = (string) ($data['password'] ?? '');
        $confirm = (string) ($data['confirm'] ?? '');
        require_fields(compact('password', 'confirm'), 'Vui lòng nhập đầy đủ thông tin');
        check_new_password($password, $confirm);

        db()->beginTransaction();
        $hash = hash('sha256', (string) ($data['token'] ?? ''));
        $reset = query('SELECT * FROM password_resets WHERE token_hash = ? FOR UPDATE', [$hash])->fetch();
        if (!$reset || $reset['used_at'] || $reset['expires_at'] < date('Y-m-d H:i:s')) {
            db()->rollBack();
            json_error('Liên kết không còn hiệu lực. Vui lòng gửi lại yêu cầu đặt lại mật khẩu.', [], 410);
        }
        query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        query('UPDATE password_resets SET used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $reset['id']]);
        db()->commit();
        json_ok();
}
json_error('Yêu cầu không hợp lệ', [], 400);

function check_new_password(string $password, string $confirm): void
{
    if (mb_strlen($password) < 6) {
        json_error('Mật khẩu phải từ 6 ký tự trở lên', ['password']);
    }
    if (strlen($password) > 72) { // giới hạn của thuật toán bcrypt
        json_error('Mật khẩu quá dài (tối đa 72 ký tự)', ['password']);
    }
    if ($password !== $confirm) {
        json_error('Mật khẩu xác nhận không khớp', ['confirm']);
    }
}
