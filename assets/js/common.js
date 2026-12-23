/**
 * Hàm JavaScript dùng chung cho mọi trang: gọi API, hộp thoại, thông báo, ngày tháng,
 * và cảnh báo dữ liệu chưa lưu khi rời trang (UC-04.2, UC-21).
 */
const SSTMS = (function () {
  "use strict";

  const today = document.body.dataset.today || "";

  // ------------------------------------------------------------------ Gọi API
  /**
   * api("api/mon-hoc.php")            -> GET
   * api("api/mon-hoc.php", { ... })   -> POST dạng JSON, kèm mã CSRF
   * Nếu server báo lỗi thì ném ra Error có thêm thuộc tính fields (các ô nhập bị sai).
   */
  async function api(url, body) {
    const options = { headers: { Accept: "application/json" } };
    if (body) {
      options.method = "POST";
      options.headers["Content-Type"] = "application/json";
      options.headers["X-CSRF-Token"] = document.querySelector('meta[name="csrf-token"]').content;
      options.body = JSON.stringify(body);
    }

    let result;
    try {
      const response = await fetch(url, options);
      result = await response.json();
      if (response.status === 401) {
        window.location.href = "dang-nhap.php";
      }
    } catch (_e) {
      throw new Error("Không kết nối được máy chủ, vui lòng thử lại");
    }
    if (!result.ok) {
      const error = new Error(result.message);
      error.fields = result.fields || [];
      throw error;
    }
    return result;
  }

  /** Chạy một việc bất đồng bộ, có lỗi thì hiện thông báo đỏ. */
  function run(task) {
    return task().catch((err) => showToast(err.message, "error"));
  }

  // ------------------------------------------------------------------ Chữ và ngày tháng
  /** Bắt buộc dùng khi chèn dữ liệu người dùng vào HTML (chống XSS). */
  function esc(value) {
    const map = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" };
    return String(value ?? "").replace(/[&<>"']/g, (c) => map[c]);
  }

  function toDate(iso) {
    const [y, m, d] = iso.split("-").map(Number);
    return new Date(y, m - 1, d);
  }

  function toISO(date) {
    const pad = (n) => String(n).padStart(2, "0");
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  }

  function addDays(iso, days) {
    const date = toDate(iso);
    date.setDate(date.getDate() + days);
    return toISO(date);
  }

  /** Ngày Thứ 2 của tuần chứa ngày đã cho. */
  function mondayOf(iso) {
    return addDays(iso, -((toDate(iso).getDay() + 6) % 7));
  }

  function formatDate(iso) {
    return iso ? iso.split("-").reverse().join("/") : "";
  }

  function formatShortDate(iso) {
    return formatDate(iso).slice(0, 5);
  }

  function weekdayName(iso) {
    return ["Chủ nhật", "Thứ 2", "Thứ 3", "Thứ 4", "Thứ 5", "Thứ 6", "Thứ 7"][toDate(iso).getDay()];
  }

  // ------------------------------------------------------------------ Thông báo góc màn hình
  let toastTimer = null;

  function showToast(message, type = "success") {
    let el = document.getElementById("sstms-toast");
    if (!el) {
      el = document.createElement("div");
      el.id = "sstms-toast";
      el.className = "toast-bar toast-floating";
      el.setAttribute("role", "status");
      document.body.appendChild(el);
    }
    const mark = type === "error" ? "M15 9l-6 6M9 9l6 6" : "M8 12.5l2.5 2.5L16 9.5";
    el.classList.toggle("toast-bar--error", type === "error");
    el.innerHTML = `
      <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <circle cx="12" cy="12" r="10" /><path d="${mark}" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" />
      </svg><span>${esc(message)}</span>`;
    el.classList.add("is-visible");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove("is-visible"), 4000);
  }

  // ------------------------------------------------------------------ Hộp thoại
  /** Mở / đóng một hộp thoại có sẵn trong trang. Nút có thuộc tính data-close sẽ đóng nó. */
  function createModal(el, { canDismiss = () => true, onClose = () => {} } = {}) {
    let opener = null;

    function open() {
      opener = document.activeElement;
      el.classList.add("is-open");
    }
    function close() {
      if (!el.classList.contains("is-open")) return;
      el.classList.remove("is-open");
      onClose();
      if (opener && opener.isConnected) opener.focus();
    }

    el.querySelectorAll("[data-close]").forEach((btn) => btn.addEventListener("click", close));
    // Bấm ra ngoài hoặc phím Esc: chỉ đóng khi không làm mất dữ liệu đang nhập.
    el.addEventListener("mousedown", (e) => {
      if (e.target === el && canDismiss()) close();
    });
    document.addEventListener("keydown", (e) => {
      const openModals = document.querySelectorAll(".modal-backdrop.is-open");
      if (e.key === "Escape" && openModals[openModals.length - 1] === el && canDismiss()) close();
    });

    return { open, close, isOpen: () => el.classList.contains("is-open") };
  }

  /** Hộp thoại nhỏ tự tạo, dùng cho xác nhận (UC-05.5) và thông báo thành công. */
  function dialog(html, className) {
    const el = document.createElement("div");
    el.className = "modal-backdrop";
    el.setAttribute("role", "dialog");
    el.setAttribute("aria-modal", "true");
    el.innerHTML = `<div class="modal-dialog modal-dialog--sm ${className}">${html}</div>`;
    document.body.appendChild(el);
    return el;
  }

  /** Hỏi xác nhận; trả về true nếu người dùng đồng ý. */
  function confirmBox({ title, message, detail = "", okText = "Đồng ý", cancelText = "Hủy", danger = true }) {
    return new Promise((resolve) => {
      const el = dialog(
        `<div class="modal-header">
           <h2 class="modal-title">${esc(title)}</h2>
           <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
         </div>
         <div class="modal-body">
           <p style="margin:0 0 8px; font-weight:700; font-size:15.5px;">${esc(message)}</p>
           <p style="margin:0; color:#4b5563; font-size:14px;">${esc(detail)}</p>
         </div>
         <div class="modal-footer modal-footer--end">
           <button type="button" class="btn ${danger ? "btn-danger" : "btn-primary"}" data-ok>${esc(okText)}</button>
           <button type="button" class="btn btn-neutral" data-close>${esc(cancelText)}</button>
         </div>`,
        "modal-dialog--navy"
      );
      let agreed = false;
      const modal = createModal(el, {
        onClose: () => {
          el.remove();
          resolve(agreed);
        },
      });
      const okBtn = el.querySelector("[data-ok]");
      okBtn.addEventListener("click", () => {
        agreed = true;
        modal.close();
      });
      modal.open();
      okBtn.focus();
    });
  }

  /** Popup “… thành công!” (SST-IF-001 Popup). */
  function successPopup(heading, text) {
    return new Promise((resolve) => {
      const el = dialog(
        `<div class="modal-header">
           <h2 class="modal-title">Thông báo</h2>
           <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
         </div>
         <div class="success-popup__body">
           <div class="success-popup__icon" aria-hidden="true">
             <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12" /></svg>
           </div>
           <h3 class="success-popup__heading">${esc(heading)}</h3>
           <p class="success-popup__text">${esc(text)}</p>
           <button type="button" class="btn btn-primary" data-close style="min-width:120px;">Đóng</button>
         </div>`,
        ""
      );
      const modal = createModal(el, {
        onClose: () => {
          el.remove();
          resolve();
        },
      });
      modal.open();
      el.querySelector(".btn-primary").focus();
    });
  }

  // ------------------------------------------------------------------ Biểu mẫu
  /**
   * Gắn xử lý cho một biểu mẫu: gửi dữ liệu, hiện lỗi, tô viền đỏ ô sai.
   * onSubmit nhận object { tên ô: giá trị } và trả về Promise.
   */
  function setupForm(form, errorBox, onSubmit) {
    let original = "";

    const values = () => {
      const data = Object.fromEntries(new FormData(form));
      form.querySelectorAll('input[type="checkbox"]').forEach((cb) => (data[cb.name] = cb.checked));
      return data;
    };
    const snapshot = () => JSON.stringify(values());

    function clearError() {
      errorBox.textContent = "";
      errorBox.classList.remove("is-visible");
      form.querySelectorAll(".is-invalid").forEach((el) => el.classList.remove("is-invalid"));
    }

    function showError(err) {
      errorBox.textContent = err.message;
      errorBox.classList.add("is-visible");
      const inputs = (err.fields || []).map((name) => form.querySelector(`[name="${name}"]`)).filter(Boolean);
      inputs.forEach((el) => el.classList.add("is-invalid"));
      if (inputs[0]) inputs[0].focus();
    }

    /** Đưa dữ liệu vào biểu mẫu và ghi nhớ làm mốc để biết có thay đổi chưa lưu hay không. */
    function fill(data = {}) {
      form.reset();
      clearError();
      Object.entries(data).forEach(([name, value]) => {
        const el = form.elements[name];
        if (!el) return;
        if (el.type === "checkbox") el.checked = Boolean(value);
        else el.value = value ?? "";
      });
      original = snapshot();
    }

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const buttons = form.querySelectorAll('button[type="submit"]');
      clearError();
      buttons.forEach((b) => (b.disabled = true)); // tránh bấm Lưu hai lần
      try {
        await onSubmit(values());
      } catch (err) {
        showError(err);
      } finally {
        buttons.forEach((b) => (b.disabled = false));
      }
    });

    return { fill, showError, markSaved: () => (original = snapshot()), isDirty: () => snapshot() !== original };
  }

  /** Biểu mẫu nằm trong hộp thoại (Thêm / Sửa). */
  function setupFormModal(modalEl, onSubmit) {
    const form = setupForm(modalEl.querySelector("form"), modalEl.querySelector(".form-error-box"), async (data) => {
      await onSubmit(data, modal.close);
    });
    const modal = createModal(modalEl, { canDismiss: () => !form.isDirty() });
    const isDirty = () => modal.isOpen() && form.isDirty();
    watchUnsaved(isDirty);
    return {
      open(data) {
        form.fill(data);
        modal.open();
        const first = modalEl.querySelector("input:not([type=hidden]), select, textarea");
        if (first) first.focus();
      },
      close: modal.close,
      markSaved: form.markSaved,
    };
  }

  // ------------------------------------------------------------------ Bảng chọn dòng
  /** Cho phép chọn dòng bằng chuột hoặc phím Enter / dấu cách. Mỗi dòng cần có data-id. */
  function selectableRows(tbody, onSelect, onOpen) {
    tbody.addEventListener("click", (e) => {
      const row = e.target.closest("tr[data-id]");
      if (!row || e.target.closest("select, input, label, button, a")) return;
      const id = Number(row.dataset.id);
      onSelect(id);
      // e.detail = số lần nhấp liên tiếp. Không dùng sự kiện dblclick vì bảng được vẽ lại sau lần nhấp đầu.
      if (onOpen && e.detail === 2) onOpen(id);
    });
    tbody.addEventListener("keydown", (e) => {
      if (e.target.matches("tr[data-id]") && (e.key === "Enter" || e.key === " ")) {
        e.preventDefault();
        const id = Number(e.target.dataset.id);
        onSelect(id);
        tbody.querySelector(`tr[data-id="${id}"]`)?.focus();
      }
    });
  }

  function emptyRow(colspan, message) {
    return `<tr><td colspan="${colspan}" class="empty-cell">${esc(message)}</td></tr>`;
  }

  // ------------------------------------------------------------------ Dữ liệu chưa lưu (UC-04.2, UC-21)
  const unsavedCheckers = [];

  function watchUnsaved(checker) {
    unsavedCheckers.push(checker);
  }

  function hasUnsaved() {
    return unsavedCheckers.some((check) => check());
  }

  async function leaveTo(url) {
    if (hasUnsaved()) {
      const leave = await confirmBox({
        title: "Xác nhận rời khỏi màn hình",
        message: "Bạn có dữ liệu đang nhập chưa lưu. Bạn có chắc muốn rời khỏi không?",
        okText: "Rời khỏi",
        cancelText: "Ở lại",
      });
      if (!leave) return;
    }
    window.location.href = url;
  }

  document.querySelectorAll("a[data-guard]").forEach((link) => {
    link.addEventListener("click", (e) => {
      if (hasUnsaved()) {
        e.preventDefault();
        leaveTo(link.href);
      }
    });
  });

  document.querySelectorAll("[data-back-home]").forEach((btn) => {
    btn.addEventListener("click", () => leaveTo(document.body.dataset.home));
  });

  const logoutBtn = document.getElementById("logout-btn");
  if (logoutBtn) {
    logoutBtn.addEventListener("click", async () => {
      if (hasUnsaved()) {
        const leave = await confirmBox({
          title: "Xác nhận đăng xuất",
          message: "Bạn có dữ liệu chưa lưu, có chắc chắn muốn đăng xuất không?",
        });
        if (!leave) return;
      }
      run(async () => {
        await api("api/xac-thuc.php", { action: "logout" });
        window.location.href = "dang-nhap.php";
      });
    });
  }

  /** UC-02.1: cập nhật số việc cần chú ý trên menu. */
  function setAlertCount(count) {
    const badge = document.getElementById("nav-alert-badge");
    if (badge) {
      badge.textContent = count;
      badge.hidden = count === 0;
    }
  }

  // ------------------------------------------------------------------ Nút hiện / ẩn mật khẩu
  document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.setAttribute("aria-label", show ? "Ẩn mật khẩu" : "Hiện mật khẩu");
      btn.setAttribute("aria-pressed", String(show));
    });
  });

  return {
    today, api, run, esc, addDays, mondayOf, formatDate, formatShortDate, weekdayName,
    showToast, confirmBox, successPopup, createModal, setupForm, setupFormModal,
    selectableRows, emptyRow, watchUnsaved, hasUnsaved, setAlertCount,
  };
})();
