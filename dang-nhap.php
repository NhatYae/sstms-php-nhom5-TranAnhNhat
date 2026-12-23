<?php
// UC-04 Đăng nhập, UC-15 Đăng nhập quản trị, UC-22 Quên mật khẩu
require 'includes/init.php';

if ($user = current_user()) { // đã đăng nhập thì vào thẳng trang chủ
    header('Location: ' . home_url($user));
    exit;
}
$title = 'Đăng nhập';
$script = 'dang-nhap';
include 'includes/header-auth.php';
?>
  <main class="auth-shell">
    <section class="auth-card" aria-labelledby="login-heading">
      <h1 class="auth-card__title" id="login-heading">Đăng nhập</h1>

      <div id="login-error" class="form-error-box" role="alert"></div>

      <form id="login-form" novalidate>
        <div class="form-group">
          <label class="form-label" for="login-email">Email <span class="req">*</span></label>
          <input
            type="email"
            id="login-email"
            name="email"
            class="form-control"
            placeholder="you@email.com"
            autocomplete="email"
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="login-password">Mật khẩu <span class="req">*</span></label>
          <div class="password-wrap">
            <input
              type="password"
              id="login-password"
              name="password"
              class="form-control"
              placeholder="Nhập mật khẩu"
              autocomplete="current-password"
            />
            <button
              type="button"
              class="password-toggle"
              data-toggle-password="login-password"
              aria-label="Hiện mật khẩu"
              aria-pressed="false"
            >
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
          <div style="text-align:right; margin-top:6px;">
            <button type="button" id="open-forgot-btn" class="sstms-user__logout" style="font-size:13px;">Quên mật khẩu?</button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:8px; min-height:44px; font-size:15.5px;">
          Đăng nhập
        </button>
      </form>

      <p class="auth-card__footer">
        Chưa có tài khoản?<a href="dang-ky.php">Đăng ký</a>
      </p>
    </section>

    <?php if (DEMO_MODE): ?>
    <aside class="auth-demo-note" aria-label="Tài khoản dùng thử">
      <strong>Tài khoản mẫu để kiểm thử (mật khẩu đều là 123456):</strong>
      <div>• Sinh viên: <code>sinhvien@sstms.com</code>, <code>sinhvien2@sstms.com</code></div>
      <div>• Khoa (quản trị): <code>khoa@sstms.com</code></div>
    </aside>
    <?php endif ?>
  </main>

  <!-- Modal Quên mật khẩu (UC-22) -->
  <div id="forgot-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="forgot-title">
    <div class="modal-dialog modal-dialog--sm">
      <div class="modal-header">
        <h2 class="modal-title" id="forgot-title">Quên mật khẩu</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>
      <div class="modal-body">
        <div id="forgot-error" class="form-error-box" role="alert"></div>

        <!-- Step 1: Nhập email -->
        <form id="forgot-step1-form" novalidate>
          <p style="margin:0 0 14px; font-size:14px; color:#4b5563;">
            Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.
          </p>
          <div class="form-group">
            <label class="form-label" for="forgot-email">Email đã đăng ký <span class="req">*</span></label>
            <input type="email" id="forgot-email" name="email" class="form-control" placeholder="you@email.com" />
          </div>
          <div class="modal-footer modal-footer--end" style="padding:8px 0 0;">
            <button type="button" class="btn btn-neutral" data-close>Hủy</button>
            <button type="submit" class="btn btn-primary">Gửi</button>
          </div>
        </form>

        <!-- Step 2: Đã gửi liên kết đặt lại mật khẩu -->
        <div id="forgot-sent" style="display:none;">
          <p id="forgot-sent-info" style="margin:0 0 10px; font-size:14px; color:#15803d; font-weight:600;"></p>
          <p style="margin:0 0 14px; font-size:13px; color:#4b5563;">
            Liên kết có hiệu lực 15 phút và chỉ dùng một lần.
            <span id="forgot-demo-note" hidden>Đang chạy trên máy cá nhân nên không gửi email thật; bấm nút bên dưới để mở liên kết.</span>
          </p>
          <div class="modal-footer modal-footer--end" style="padding:8px 0 0;">
            <button type="button" class="btn btn-neutral" data-close>Đóng</button>
            <a id="forgot-open-link" class="btn btn-primary" href="#" hidden>Mở liên kết đặt lại mật khẩu</a>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
