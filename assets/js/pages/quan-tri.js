// UC-16 đến UC-18 Quản lý tài khoản, UC-19 Thông báo dùng chung.
// Trang chỉ hiện một trong hai mục (tùy menu), nên mỗi phần chỉ chạy khi có bảng tương ứng.
(function () {
  "use strict";
  const { api, run, esc, formatDate, showToast, confirmBox, createModal, setupFormModal, selectableRows, emptyRow } = SSTMS;
  const $ = (id) => document.getElementById(id);

  const USERS = "api/tai-khoan.php";
  const ANNOUNCEMENTS = "api/thong-bao.php";

  function showKpis(kpi) {
    ["total", "active", "locked", "announcements"].forEach((key) => ($(`adm-kpi-${key}`).textContent = kpi[key]));
  }

  if ($("user-tbody")) setupUsers();
  else run(async () => showKpis((await api(USERS)).kpi));
  if ($("ann-tbody")) setupAnnouncements();

  // ================================================================ Tài khoản
  function setupUsers() {
    const ROLE = { admin: "Khoa / Quản trị", student: "Sinh viên" };
    let users = [];
    let page = 1;
    let selectedId = null;
    let editingId = null;
    let loadCount = 0;
    const getSelected = () => users.find((u) => u.id === selectedId);
    const statusOf = (u) => (u.locked ? '<span class="status-overdue">Đã khóa</span>' : '<span class="status-done">Đang hoạt động</span>');

    async function load() {
      const turn = ++loadCount;
      const params = new URLSearchParams({
        q: $("user-search").value,
        role: $("user-filter-role").value,
        status: $("user-filter-status").value,
        page,
      });
      const data = await api(`${USERS}?${params}`);
      if (turn !== loadCount) return;
      users = data.users;
      page = data.page;
      showKpis(data.kpi);
      $("btn-page-prev").disabled = page <= 1;
      $("btn-page-next").disabled = page >= data.pages;
      $("user-page-info").textContent = data.total
        ? `Hiển thị ${data.offset + 1}–${data.offset + users.length} / ${data.total} tài khoản (Trang ${page}/${data.pages})`
        : "0 tài khoản";
      render();
    }

    function render() {
      $("user-tbody").innerHTML =
        users
          .map(
            (u) => `
            <tr class="${u.id === selectedId ? "is-selected" : ""}" data-id="${u.id}" tabindex="0">
              <td><strong>${u.code}</strong></td>
              <td>${esc(u.fullName)}</td>
              <td>${esc(u.email)}</td>
              <td>${ROLE[u.role]}</td>
              <td>${statusOf(u)}</td>
            </tr>`
          )
          .join("") || emptyRow(5, "Không tìm thấy tài khoản phù hợp");
      const u = getSelected();
      $("btn-user-toggle-lock").textContent = !u ? "Khóa / Mở khóa" : u.locked ? "Mở khóa" : "Khóa";
    }

    let typing = null;
    $("user-search").addEventListener("input", () => {
      clearTimeout(typing);
      typing = setTimeout(reload, 250); // chờ gõ xong mới gửi yêu cầu
    });
    $("user-filter-role").addEventListener("change", reload);
    $("user-filter-status").addEventListener("change", reload);
    function reload() {
      page = 1;
      run(load);
    }
    $("btn-page-prev").addEventListener("click", () => {
      page--;
      run(load);
    });
    $("btn-page-next").addEventListener("click", () => {
      page++;
      run(load);
    });

    const needSelection = () => showToast("Vui lòng chọn một tài khoản trong danh sách", "error");

    // ---- UC-16: xem chi tiết
    const detailModal = createModal($("user-detail-modal"));
    function openDetail() {
      const u = getSelected();
      if (!u) return needSelection();
      const line = (label, value) => `<dt style="font-weight:700; color:#4b5563;">${label}</dt><dd style="margin:0;">${value}</dd>`;
      $("user-detail-body").innerHTML = `
        <dl style="margin:0; display:grid; grid-template-columns:130px 1fr; gap:10px 12px; font-size:14.5px;">
          ${line("Mã tài khoản", u.code)}
          ${line("Họ tên", `<strong>${esc(u.fullName)}</strong>`)}
          ${line("Email", esc(u.email))}
          ${line("Vai trò", ROLE[u.role])}
          ${u.role === "admin" ? line("Thông tin dùng chung", u.canManageSharedInfo ? "Được quản lý" : "Không có quyền") : ""}
          ${line("Trạng thái", statusOf(u))}
        </dl>`;
      detailModal.open();
    }
    $("btn-user-detail").addEventListener("click", openDetail);
    $("detail-open-edit-btn").addEventListener("click", () => {
      detailModal.close();
      openEdit();
    });

    // ---- UC-17: cập nhật thông tin
    const editModal = setupFormModal($("user-edit-modal"), async (data, close) => {
      // Ô bị khóa không có trong FormData nên lấy trực tiếp từ điều khiển
      await api(USERS, { action: "save", id: editingId, ...data, role: $("u-edit-role").value });
      const self = getSelected()?.isSelf;
      close();
      if (self) return window.location.reload(); // cập nhật lại tên trên thanh menu
      await load();
      showToast("Cập nhật thông tin tài khoản thành công");
    });
    const syncShared = () => ($("u-edit-shared-group").hidden = $("u-edit-role").value !== "admin");
    $("u-edit-role").addEventListener("change", syncShared);

    function openEdit() {
      const u = getSelected();
      if (!u) return needSelection();
      editingId = u.id;
      $("u-edit-role").disabled = u.isSelf; // không tự đổi vai trò, quyền của mình
      document.querySelector("#u-edit-shared-group input").disabled = u.isSelf;
      editModal.open(u);
      syncShared();
    }
    $("btn-user-edit").addEventListener("click", openEdit);

    // ---- UC-18: khóa / mở khóa
    $("btn-user-toggle-lock").addEventListener("click", () =>
      run(async () => {
        const u = getSelected();
        if (!u) return needSelection();
        if (u.isSelf) return showToast("Không thể tự khóa tài khoản đang đăng nhập", "error");
        const lock = !u.locked;
        const verb = lock ? "khóa" : "mở khóa";
        const agreed = await confirmBox({
          title: `Xác nhận ${verb} tài khoản`,
          message: `Bạn có chắc muốn ${verb} tài khoản “${u.fullName}” không?`,
          detail: lock ? `${u.email} sẽ không thể đăng nhập cho đến khi được mở khóa.` : `${u.email} sẽ đăng nhập lại được bình thường.`,
          okText: lock ? "Khóa tài khoản" : "Mở khóa",
          danger: lock,
        });
        if (!agreed) return;
        await api(USERS, { action: "lock", id: u.id, locked: lock });
        await load();
        showToast(lock ? "Đã khóa tài khoản" : "Đã mở khóa tài khoản");
      })
    );

    selectableRows(
      $("user-tbody"),
      (id) => {
        selectedId = id;
        render();
      },
      openDetail
    );
    run(load);
  }

  // ================================================================ Thông báo dùng chung
  function setupAnnouncements() {
    let list = [];
    let selectedId = null;
    let editingId = 0;
    const getSelected = () => list.find((a) => a.id === selectedId);

    async function load() {
      list = (await api(ANNOUNCEMENTS)).announcements;
      $("adm-kpi-announcements").textContent = list.length;
      render();
    }

    function render() {
      $("ann-tbody").innerHTML =
        list
          .map(
            (a) => `
            <tr class="${a.id === selectedId ? "is-selected" : ""}" data-id="${a.id}" tabindex="0">
              <td><strong>${a.code}</strong></td>
              <td><strong>${esc(a.title)}</strong></td>
              <td>${esc(a.content)}</td>
              <td>${formatDate(a.date)}</td>
              <td>${a.active ? '<span class="status-done">Đang hiển thị</span>' : '<span style="color:#6b7280;">Đã ẩn</span>'}</td>
            </tr>`
          )
          .join("") || emptyRow(5, "Chưa có thông báo dùng chung nào");
    }

    selectableRows($("ann-tbody"), (id) => {
      selectedId = id;
      render();
    });

    const modal = setupFormModal($("ann-modal"), async (data, close) => {
      const { id } = await api(ANNOUNCEMENTS, { action: "save", id: editingId, ...data });
      selectedId = id;
      close();
      await load();
      showToast("Đã lưu thông báo");
    });

    function openModal(ann) {
      editingId = ann ? ann.id : 0;
      $("ann-modal-title").textContent = ann ? "Sửa thông báo chung" : "Thêm thông báo chung";
      modal.open(ann || { active: true });
    }

    $("btn-add-ann").addEventListener("click", () => openModal(null));
    $("btn-edit-ann").addEventListener("click", () => {
      if (!getSelected()) return showToast("Vui lòng chọn một thông báo để sửa", "error");
      openModal(getSelected());
    });
    $("btn-del-ann").addEventListener("click", () =>
      run(async () => {
        const ann = getSelected();
        if (!ann) return showToast("Vui lòng chọn một thông báo để xóa", "error");
        const agreed = await confirmBox({
          title: "Xác nhận xóa thông báo",
          message: "Bạn có chắc muốn xóa thông báo dùng chung này?",
          detail: ann.title,
        });
        if (!agreed) return;
        await api(ANNOUNCEMENTS, { action: "delete", id: ann.id });
        selectedId = null;
        await load();
        showToast("Đã xóa thông báo");
      })
    );
    run(load);
  }
})();
