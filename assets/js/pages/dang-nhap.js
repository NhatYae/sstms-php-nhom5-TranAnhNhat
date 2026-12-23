// UC-04 Đăng nhập, UC-22 Quên mật khẩu (bước nhập email)
(function () {
  "use strict";
  const { api, setupForm, createModal } = SSTMS;
  const $ = (id) => document.getElementById(id);

  setupForm($("login-form"), $("login-error"), async (data) => {
    const { redirect } = await api("api/xac-thuc.php", { action: "login", ...data });
    window.location.href = redirect;
  });

  const modal = createModal($("forgot-modal"));
  const step1 = $("forgot-step1-form");
  const sentBox = $("forgot-sent");

  const forgot = setupForm(step1, $("forgot-error"), async (data) => {
    const { email, demoLink } = await api("api/xac-thuc.php", { action: "forgot", ...data });
    $("forgot-sent-info").textContent = demoLink
      ? `Đã tạo liên kết đặt lại mật khẩu cho ${email}.`
      : `Đã gửi liên kết đặt lại mật khẩu đến ${email}.`;
    $("forgot-demo-note").hidden = !demoLink;
    $("forgot-open-link").hidden = !demoLink;
    $("forgot-open-link").href = demoLink || "#";
    step1.hidden = true;
    sentBox.style.display = "block";
  });

  $("open-forgot-btn").addEventListener("click", () => {
    forgot.fill({ email: $("login-email").value });
    step1.hidden = false;
    sentBox.style.display = "none";
    modal.open();
    $("forgot-email").focus();
  });
})();
