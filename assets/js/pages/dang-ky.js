// UC-03 Đăng ký tài khoản
(function () {
  "use strict";
  const { api, setupForm, successPopup } = SSTMS;

  setupForm(document.getElementById("register-form"), document.getElementById("register-error"), async (data) => {
    await api("api/xac-thuc.php", { action: "register", ...data });
    await successPopup("Đăng ký tài khoản thành công!", "Bạn có thể đăng nhập bằng email và mật khẩu vừa tạo.");
    window.location.href = "dang-nhap.php";
  });
})();
