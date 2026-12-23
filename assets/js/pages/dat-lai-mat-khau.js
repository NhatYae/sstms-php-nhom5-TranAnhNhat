// UC-22 Đặt lại mật khẩu (trang mở từ liên kết)
(function () {
  "use strict";
  const { api, setupForm, successPopup } = SSTMS;
  const form = document.getElementById("reset-form");
  if (!form) return; // liên kết hết hạn: PHP không hiện biểu mẫu

  setupForm(form, document.getElementById("reset-error"), async (data) => {
    await api("api/xac-thuc.php", { action: "reset", ...data });
    await successPopup("Đặt lại mật khẩu thành công!", "Bạn có thể đăng nhập bằng mật khẩu mới.");
    window.location.href = "dang-nhap.php";
  });
})();
