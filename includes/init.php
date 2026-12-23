<?php
/**
 * Lõi dùng chung: kết nối CSDL, phiên đăng nhập, phân quyền, trả JSON, kiểm tra dữ liệu.
 * Mọi trang và mọi file trong thư mục api/ đều nạp file này đầu tiên.
 */
declare(strict_types=1);

require __DIR__ . '/../config/config.php';

ini_set('display_errors', '0'); // không để lộ lỗi PHP ra màn hình người dùng
define('IS_API', basename(dirname($_SERVER['SCRIPT_NAME'])) === 'api');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('SSTMS');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Lỗi ngoài dự kiến: ghi log, báo người dùng một câu dễ hiểu.
set_exception_handler(function (Throwable $e): void {
    error_log('[SSTMS] ' . $e);
    $message = $e instanceof PDOException && $e->getCode() === 'DB_CONNECT'
        ? $e->getMessage()
        : 'Hệ thống gặp lỗi, vui lòng thử lại.';
    if (IS_API) {
        json_error($message, [], 500);
    }
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="UTF-8"><title>Lỗi – SSTMS</title>'
        . '<p style="font:16px sans-serif;max-width:640px;margin:60px auto">' . e($message) . '</p>';
});

// ---------------------------------------------------------------- CSDL
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('[SSTMS] ' . $e->getMessage());
            throw new class extends PDOException {
                protected $code = 'DB_CONNECT';
                protected $message = 'Không kết nối được cơ sở dữ liệu. Hãy bật MySQL trong XAMPP, '
                    . 'nhập file database/sstms.sql và kiểm tra lại config/config.php.';
            };
        }
    }
    return $pdo;
}

/** Chạy câu SQL có tham số (chống SQL Injection). */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// ---------------------------------------------------------------- Phiên đăng nhập và phân quyền
/** Người dùng đang đăng nhập; đọc lại từ CSDL mỗi lần nên tài khoản vừa bị khóa sẽ mất quyền ngay. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = query('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    $passwordChanged = $user && ($_SESSION['pw_mark'] ?? '') !== substr($user['password_hash'], -12);
    if (!$user || $user['locked'] || $passwordChanged) {
        unset($_SESSION['user_id'], $_SESSION['pw_mark']);
        return null;
    }
    return $user;
}

function home_url(array $user): string
{
    return $user['role'] === 'admin' ? 'quan-tri.php' : 'index.php';
}

/** Dùng ở đầu mỗi trang: chưa đăng nhập -> về Đăng nhập; sai vai trò -> về trang chủ của vai trò đó. */
function require_page(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        header('Location: dang-nhap.php');
        exit;
    }
    if (!in_array($user['role'], $roles, true)) {
        header('Location: ' . home_url($user));
        exit;
    }
    return $user;
}

/** Dùng ở đầu mỗi API cần đăng nhập. */
function require_api(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        json_error('Phiên đăng nhập đã hết hoặc tài khoản đã bị khóa. Vui lòng đăng nhập lại.', [], 401);
    }
    if (!in_array($user['role'], $roles, true)) {
        json_error('Bạn không có quyền thực hiện chức năng này', [], 403);
    }
    return $user;
}

// ---------------------------------------------------------------- Nhận và trả JSON
/** Đọc dữ liệu POST dạng JSON và kiểm tra mã CSRF. Trả về null nếu là yêu cầu GET. */
function post_data(): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }
    if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        json_error('Phiên làm việc không hợp lệ. Vui lòng tải lại trang.', [], 419);
    }
    $data = json_decode((string) file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function json_ok(array $data = []): never
{
    send_json(['ok' => true] + $data, 200);
}

/** $fields: tên các ô nhập bị sai để JavaScript tô viền đỏ. */
function json_error(string $message, array $fields = [], int $status = 422): never
{
    send_json(['ok' => false, 'message' => $message, 'fields' => $fields], $status);
}

function send_json(array $body, int $status): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------- Kiểm tra dữ liệu
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Lấy một ô chữ, bỏ khoảng trắng hai đầu, báo lỗi nếu quá dài. */
function text_field(array $data, string $key, int $max): string
{
    $value = is_scalar($data[$key] ?? null) ? trim((string) $data[$key]) : '';
    if (mb_strlen($value) > $max) {
        json_error("Nội dung quá dài (tối đa $max ký tự)", [$key]);
    }
    return $value;
}

/** Báo lỗi chung nếu có ô bắt buộc bị bỏ trống. */
function require_fields(array $values, string $message): void
{
    $empty = array_keys(array_filter($values, fn($v) => $v === ''));
    if ($empty) {
        json_error($message, $empty);
    }
}

function is_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

function is_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
}

function is_email(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function today(): string
{
    return date('Y-m-d');
}

function format_date_vn(string $iso): string
{
    return date('d/m/Y', strtotime($iso));
}

/** Đọc khoảng ngày ?from=...&to=... trên địa chỉ. */
function date_range(): array
{
    $from = (string) ($_GET['from'] ?? '');
    $to = (string) ($_GET['to'] ?? '');
    if (!is_date($from) || !is_date($to)) {
        json_error('Khoảng thời gian không hợp lệ');
    }
    return [$from, $to];
}

// ---------------------------------------------------------------- Truy vấn dùng lại nhiều nơi
/** Lấy một dòng CỦA CHÍNH người dùng; không cho xem/sửa/xóa dữ liệu người khác. */
function own_row(string $table, mixed $id, int $userId): array
{
    // $table luôn là hằng viết sẵn trong code, không lấy từ người dùng.
    $row = query("SELECT * FROM $table WHERE id = ? AND user_id = ?", [(int) $id, $userId])->fetch();
    if (!$row) {
        json_error('Không tìm thấy dữ liệu, có thể đã bị xóa. Vui lòng tải lại trang.', [], 404);
    }
    return $row;
}

/** Tìm môn học theo tên (không phân biệt hoa/thường, có phân biệt dấu). */
function find_subject_id(int $userId, string $name): ?int
{
    $id = query(
        'SELECT id FROM subjects WHERE user_id = ? AND LOWER(name) COLLATE utf8mb4_bin = LOWER(?) LIMIT 1',
        [$userId, $name]
    )->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** Danh sách công việc, hạn gần nhất trước. $dueOnly: chỉ việc chưa xong, quá hạn hoặc còn <= 3 ngày (UC-13). */
function get_tasks(int $userId, bool $dueOnly = false): array
{
    $sql = 'SELECT t.id, t.title, COALESCE(s.name, t.subject_name) AS subjectName, t.description,
                   t.due_date AS dueDate, t.priority, t.status
            FROM tasks t LEFT JOIN subjects s ON s.id = t.subject_id
            WHERE t.user_id = ?';
    $params = [$userId];
    if ($dueOnly) {
        $sql .= " AND t.status <> 'Đã hoàn thành' AND t.due_date <= ?";
        $params[] = date('Y-m-d', strtotime('+3 days'));
    }
    $tasks = query($sql . ' ORDER BY t.due_date, t.id', $params)->fetchAll();
    foreach ($tasks as &$t) {
        $t['code'] = sprintf('CV%03d', $t['id']);
        $t['isOverdue'] = $t['status'] !== 'Đã hoàn thành' && $t['dueDate'] < today();
    }
    return $tasks;
}

/** Năm học và học kỳ đang áp dụng của người dùng. */
function get_applied_term(int $userId): array
{
    return query(
        'SELECT ut.year_id, ut.semester_id, y.name AS year_name, s.name AS semester_name
         FROM user_terms ut
         LEFT JOIN academic_years y ON y.id = ut.year_id
         LEFT JOIN semesters s ON s.id = ut.semester_id
         WHERE ut.user_id = ?',
        [$userId]
    )->fetch() ?: ['year_id' => null, 'semester_id' => null, 'year_name' => null, 'semester_name' => null];
}
