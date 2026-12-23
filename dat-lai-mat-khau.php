<?php
// UC-22 Đặt lại mật khẩu
require 'includes/init.php';

// Kiểm tra liên kết trước khi hiện biểu mẫu
$token = (string) ($_GET['token'] ?? '');
$reset = query(
    'SELECT r.expires_at, r.used_at, u.email FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ?',
    [hash('sha256', $token)]
)->fetch();
$invalid = match (true) {
    !$reset                                        => 'Liên kết không hợp lệ hoặc không còn hiệu lực.',
    $reset['used_at'] !== null                     => 'Liên kết đã được sử dụng. Vui lòng gửi lại yêu cầu đặt lại mật khẩu.',
    $reset['expires_at'] < date('Y-m-d H:i:s')     => 'Liên kết đã hết hạn. Vui lòng gửi lại yêu cầu đặt lại mật khẩu.',
    default                                        => null,
};

$title = 'Đặt lại mật khẩu';
$script = 'dat-lai-mat-khau';
include 'includes/header-auth.php';
?>
  <main class="auth-shell">
    <section class="auth-card" aria-labelledby="reset-heading">
      <h1 class="auth-card__title" id="reset-heading">Đặt lại mật khẩu</h1>

      <div id="reset-error" class="form-error-box" role="alert"></div>

      <?php if ($invalid): ?>
        <p style="margin:0 0 16px; font-size:14.5px; color:#b91c1c; font-weight:600;"><?= e($invalid) ?></p>
        <a class="btn btn-primary btn-full" href="dang-nhap.php" style="min-height:44px;">Quay lại đăng nhập để gửi lại yêu cầu</a>
      <?php else: ?>
      <form id="reset-form" novalidate>
        <input type="hidden" name="token" value="<?= e($token) ?>" />
        <p style="margin:0 0 14px; font-size:13.5px; color:#15803d; font-weight:600;">Đặt mật khẩu mới cho tài khoản <?= e($reset['email']) ?>.</p>

        <div class="form-group">
          <label class="form-label" for="reset-new">Mật khẩu mới <span class="req">*</span></label>
          <div class="password-wrap">
            <input type="password" id="reset-new" name="password" class="form-control" placeholder="Nhập mật khẩu mới" autocomplete="new-password" />
            <button type="button" class="password-toggle" data-toggle-password="reset-new" aria-label="Hiện mật khẩu mới" aria-pressed="false">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="reset-new-confirm">Xác nhận mật khẩu mới <span class="req">*</span></label>
          <div class="password-wrap">
            <input type="password" id="reset-new-confirm" name="confirm" class="form-control" placeholder="Nhập lại mật khẩu mới" autocomplete="new-password" />
            <button type="button" class="password-toggle" data-toggle-password="reset-new-confirm" aria-label="Hiện mật khẩu xác nhận" aria-pressed="false">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
          <p class="form-hint">Mật khẩu từ 6 ký tự trở lên</p>
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:6px; min-height:44px; font-size:15.5px;">
          Lưu mật khẩu
        </button>
        <p class="form-hint" style="text-align:center; margin-top:14px;">
          Liên kết có hiệu lực một lần; nếu hết hạn, hãy gửi lại yêu cầu.
        </p>
      </form>
      <?php endif ?>

      <p class="auth-card__footer">
        Nhớ lại mật khẩu?<a href="dang-nhap.php">Đăng nhập</a>
      </p>
    </section>
  </main>

<?php include 'includes/footer.php' ?>
