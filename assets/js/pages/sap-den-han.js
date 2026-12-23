// UC-13 Công việc sắp đến hạn và quá hạn
(function () {
  "use strict";
  const { api, run, esc, formatDate, showToast, createModal, selectableRows, emptyRow, setAlertCount } = SSTMS;
  const $ = (id) => document.getElementById(id);

  let tasks = []; // việc chưa xong: quá hạn hoặc còn tối đa 3 ngày
  let tab = "upcoming"; // "upcoming" = tất cả việc cần chú ý, "overdue" = chỉ việc quá hạn
  let selectedId = null;

  async function load() {
    tasks = (await api("api/cong-viec.php?due=1")).tasks;
    setAlertCount(tasks.length);
    render();
  }

  function render() {
    const overdue = tasks.filter((t) => t.isOverdue);
    $("count-upcoming").textContent = tasks.length;
    $("count-overdue").textContent = overdue.length;
    ["upcoming", "overdue"].forEach((name) => {
      $(`tab-${name}`).classList.toggle("is-active", tab === name);
      $(`tab-${name}`).setAttribute("aria-selected", String(tab === name));
    });

    const rows = tab === "overdue" ? overdue : tasks;
    $("due-tbody").innerHTML =
      rows
        .map(
          (t) => `
          <tr class="${t.isOverdue ? "is-overdue" : ""} ${t.id === selectedId ? "is-selected" : ""}" data-id="${t.id}" tabindex="0">
            <td>${esc(t.title)}</td>
            <td>${esc(t.subjectName)}</td>
            <td>${formatDate(t.dueDate)}</td>
            <td>${t.isOverdue ? '<span class="status-overdue">QUÁ HẠN • Chưa xong</span>' : `${t.priority} • ${t.status}`}</td>
          </tr>`
        )
        .join("") || emptyRow(4, tab === "overdue" ? "Không có công việc nào bị quá hạn" : "Không có công việc sắp đến hạn");
  }

  function switchTab(name) {
    tab = name;
    selectedId = null;
    render();
  }
  $("tab-upcoming").addEventListener("click", () => switchTab("upcoming"));
  $("tab-overdue").addEventListener("click", () => switchTab("overdue"));

  // ---- Xem chi tiết
  const modal = createModal($("detail-modal"));

  function openDetail(id) {
    const t = tasks.find((x) => x.id === id);
    if (!t) return showToast("Vui lòng chọn một công việc", "error");
    const line = (label, value) => `<dt style="font-weight:700; color:#4b5563;">${label}</dt><dd style="margin:0; white-space:pre-line;">${value}</dd>`;
    $("detail-modal-body").innerHTML = `
      <dl style="margin:0; display:grid; grid-template-columns:130px 1fr; gap:10px 12px; font-size:14.5px;">
        ${line("Mã công việc", t.code)}
        ${line("Tên công việc", `<strong>${esc(t.title)}</strong>`)}
        ${line("Môn học", esc(t.subjectName))}
        ${line("Ngày đến hạn", formatDate(t.dueDate) + (t.isOverdue ? ' <span class="status-overdue">(quá hạn)</span>' : ""))}
        ${line("Mức độ ưu tiên", t.priority)}
        ${line("Trạng thái", t.status)}
        ${line("Mô tả", esc(t.description || "Không có mô tả"))}
      </dl>`;
    $("detail-edit-link").href = `cong-viec.php?edit=${t.id}`;
    selectedId = id;
    modal.open();
  }

  selectableRows(
    $("due-tbody"),
    (id) => {
      selectedId = id;
      render();
    },
    openDetail
  );
  $("btn-view-detail").addEventListener("click", () => openDetail(selectedId));

  $("detail-mark-done-btn").addEventListener("click", () =>
    run(async () => {
      await api("api/cong-viec.php", { action: "status", id: selectedId, status: "Đã hoàn thành" });
      modal.close();
      selectedId = null;
      await load();
      showToast("Đã đánh dấu hoàn thành");
    })
  );

  run(load);
})();
