// UC-01 Thêm công việc, UC-02 Cập nhật trạng thái, UC-09 Xem và lọc, UC-10 Sửa / xóa
(function () {
  "use strict";
  const { api, run, esc, formatDate, showToast, confirmBox, setupFormModal, selectableRows, emptyRow, setAlertCount } = SSTMS;
  const $ = (id) => document.getElementById(id);
  const URL = "api/cong-viec.php";

  const STATUSES = { "Chưa thực hiện": "", "Đang thực hiện": "is-progress", "Đã hoàn thành": "is-done" };
  const PRIORITY_CLASS = { Cao: "priority-high", "Trung bình": "priority-medium", Thấp: "priority-low" };

  let tasks = []; // server đã sắp theo hạn gần nhất
  let subjectNames = [];
  let selectedId = null;

  const getSelected = () => tasks.find((t) => t.id === selectedId);

  async function load() {
    const [taskData, subjectData] = await Promise.all([api(URL), api("api/mon-hoc.php")]);
    tasks = taskData.tasks;
    subjectNames = [...new Set([...subjectData.subjects.map((s) => s.name), ...tasks.map((t) => t.subjectName)])];
    if (!getSelected()) selectedId = null;

    const options = subjectNames.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join("");
    const filter = $("filter-subject");
    const oldValue = filter.value;
    filter.innerHTML = `<option value="">Môn học: Tất cả</option>${options}`;
    filter.value = subjectNames.includes(oldValue) ? oldValue : "";
    $("subject-suggestions").innerHTML = options;
    $("edit-subject").innerHTML = `<option value="">-- Chọn môn học --</option>${options}`;
    render();
  }

  function render() {
    const keyword = $("task-search").value.trim().toLowerCase();
    const subject = $("filter-subject").value;
    const status = $("filter-status").value;
    const priority = $("filter-priority").value;

    const rows = tasks.filter(
      (t) =>
        t.title.toLowerCase().includes(keyword) &&
        (!subject || t.subjectName === subject) &&
        (!status || t.status === status) &&
        (!priority || t.priority === priority)
    );

    $("task-tbody").innerHTML =
      rows
        .map(
          (t) => `
          <tr class="${t.id === selectedId ? "is-selected" : ""}" data-id="${t.id}" tabindex="0">
            <td><strong>${t.code}</strong></td>
            <td>${esc(t.title)}</td>
            <td>${esc(t.subjectName)}</td>
            <td>${formatDate(t.dueDate)}${t.isOverdue ? '<br><span class="status-overdue" style="font-size:12px;">Quá hạn</span>' : ""}</td>
            <td><span class="${PRIORITY_CLASS[t.priority]}">${t.priority}</span></td>
            <td>
              <select class="status-select ${STATUSES[t.status]}" data-status="${t.id}" aria-label="Trạng thái của ${esc(t.title)}">
                ${Object.keys(STATUSES).map((s) => `<option${s === t.status ? " selected" : ""}>${s}</option>`).join("")}
              </select>
            </td>
          </tr>`
        )
        .join("") || emptyRow(6, tasks.length ? "Không tìm thấy công việc phù hợp" : "Chưa có công việc");
  }

  ["task-search", "filter-subject", "filter-status", "filter-priority"].forEach((id) => $(id).addEventListener("input", render));

  selectableRows($("task-tbody"), (id) => {
    selectedId = id;
    render();
  });

  // ---- UC-02: đổi trạng thái ngay trên bảng; lưu lỗi thì trả về trạng thái cũ
  $("task-tbody").addEventListener("change", async (e) => {
    const select = e.target.closest("[data-status]");
    if (!select) return;
    selectedId = Number(select.dataset.status);
    try {
      const { alertCount } = await api(URL, { action: "status", id: selectedId, status: select.value });
      setAlertCount(alertCount);
      await load();
      showToast("Cập nhật trạng thái thành công");
    } catch (_err) {
      render();
      showToast("Cập nhật không thành công, vui lòng thử lại", "error");
    }
  });

  // ---- UC-01: Thêm công việc
  function syncPriorityPills() {
    document.querySelectorAll("#add-priority-group .radio-pill").forEach((pill) => {
      pill.classList.toggle("is-checked", pill.querySelector("input").checked);
    });
  }
  $("add-priority-group").addEventListener("change", syncPriorityPills);

  const addModal = setupFormModal($("add-task-modal"), async (data, close) => {
    const { id, alertCount } = await api(URL, { action: "save", ...data });
    selectedId = id;
    setAlertCount(alertCount);
    close();
    await load();
    showToast("Thêm công việc thành công");
  });

  $("btn-add-task").addEventListener("click", () => {
    addModal.open({ dueDate: SSTMS.today });
    syncPriorityPills();
  });

  // ---- UC-10.1: Sửa công việc
  let editingId = null;
  const editModal = setupFormModal($("edit-task-modal"), async (data, close) => {
    const { alertCount } = await api(URL, { action: "save", id: editingId, ...data });
    setAlertCount(alertCount);
    close();
    await load();
    showToast("Cập nhật công việc thành công");
  });

  function openEdit(task) {
    editingId = task.id;
    editModal.open(task);
  }

  $("btn-edit-task").addEventListener("click", () => {
    if (!getSelected()) return showToast("Vui lòng chọn một công việc", "error");
    openEdit(getSelected());
  });

  // ---- UC-10.2: Xóa công việc
  function remove(task) {
    return run(async () => {
      if (!task) return showToast("Vui lòng chọn một công việc", "error");
      const agreed = await confirmBox({
        title: "Xác nhận xóa",
        message: "Bạn có chắc muốn xóa công việc này?",
        detail: `${task.title} (${task.subjectName} • Hạn: ${formatDate(task.dueDate)})`,
      });
      if (!agreed) return;
      const { alertCount } = await api(URL, { action: "delete", id: task.id });
      setAlertCount(alertCount);
      editModal.close();
      await load();
      showToast("Đã xóa công việc thành công");
    });
  }
  $("btn-delete-task").addEventListener("click", () => remove(getSelected()));
  $("edit-modal-delete-btn").addEventListener("click", () => remove(tasks.find((t) => t.id === editingId)));

  // Mở thẳng biểu mẫu sửa khi đến từ trang Sắp đến hạn (cong-viec.php?edit=5)
  run(async () => {
    await load();
    const id = Number(new URLSearchParams(window.location.search).get("edit"));
    const task = tasks.find((t) => t.id === id);
    if (task) {
      selectedId = id;
      render();
      openEdit(task);
    }
  });
})();
