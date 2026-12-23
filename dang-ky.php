<?php
// UC-03 Đăng ký tài khoản
require 'includes/init.php';

if ($user = current_user()) { // đã đăng nhập thì vào thẳng trang chủ
    header('Location: ' . home_url($user));
    exit;
}
$title = 'Đăng ký tài khoản';
$script = 'dang-ky';
include 'includes/header-auth.php';
?>
  <main class="auth-shell">
    <section class="auth-card" aria-labelledby="register-heading">
      <h1 class="auth-card__title" id="register-heading">Đăng ký tài khoản</h1>

      <div id="register-error" class="form-error-box" role="alert"></div>

      <form id="register-form" novalidate>
        <div class="form-group">
          <label class="form-label" for="reg-fullname">Họ tên <span class="req">*</span></label>
          <input
            type="text"
            id="reg-fullname"
            name="fullName"
            class="form-control"
            placeholder="Nhập họ và tên"
            autocomplete="name"
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-email">Email <span class="req">*</span></label>
          <input
            type="email"
            id="reg-email"
            name="email"
            class="form-control"
            placeholder="@gmail.com"
            autocomplete="email"
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-password">Mật khẩu <span class="req">*</span></label>
          <div class="password-wrap">
            <input
              type="password"
              id="reg-password"
              name="password"
              class="form-control"
              placeholder="Nhập mật khẩu"
              autocomplete="new-password"
            />
            <button
              type="button"
              class="password-toggle"
              data-toggle-password="reg-password"
              aria-label="Hiện mật khẩu"
              aria-pressed="false"
            >
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-confirm">Xác nhận mật khẩu <span class="req">*</span></label>
          <div class="password-wrap">
            <input
              type="password"
              id="reg-confirm"
              name="confirm"
              class="form-control"
              placeholder="Nhập lại mật khẩu"
              autocomplete="new-password"
            />
            <button
              type="button"
              class="password-toggle"
              data-toggle-password="reg-confirm"
              aria-label="Hiện mật khẩu xác nhận"
              aria-pressed="false"
            >
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
          <p class="form-hint">Mật khẩu từ 6 ký tự trở lên</p>
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:6px; min-height:44px; font-size:15.5px;">
          Đăng ký
        </button>
      </form>

      <p class="auth-card__footer">
        Đã có tài khoản?<a href="dang-nhap.php">Đăng nhập</a>
      </p>
    </section>
  </main>

<?php include 'includes/footer.php' ?>
