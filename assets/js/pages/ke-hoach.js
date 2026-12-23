// UC-11 Kế hoạch theo ngày, UC-11.1 Liên kết công việc, UC-12 Kế hoạch theo tuần
(function () {
  "use strict";
  const { api, run, esc, addDays, mondayOf, formatDate, formatShortDate, weekdayName } = SSTMS;
  const { showToast, confirmBox, createModal, setupForm, watchUnsaved, emptyRow } = SSTMS;
  const $ = (id) => document.getElementById(id);
  const URL = "api/ke-hoach.php";

  let mode = "week"; // "week" | "day"
  let monday = mondayOf(SSTMS.today); // tuần đang xem
  let day = SSTMS.today; // ngày đang lập kế hoạch
  let plans = [];
  let subjects = [];
  let selectedId = null; // mục đang chọn trên lịch tuần
  let editingId = 0; // mục đang sửa trong biểu mẫu ngày, 0 = thêm mới
  let linkedTask = null; // { id, title }
  let originalLink = null; // để biết liên kết có bị đổi mà chưa lưu hay không
  let loadCount = 0;

  const linkId = () => (linkedTask ? linkedTask.id : null);
  const find = (id) => plans.find((p) => p.id === id);

  /** Tải kế hoạch của cả tuần; chế độ ngày chỉ lọc lại từ dữ liệu tuần này. */
  async function load() {
    const turn = ++loadCount;
    const result = await api(`${URL}?from=${monday}&to=${addDays(monday, 6)}`);
    if (turn !== loadCount) return;
    plans = result.plans;
    if (!find(selectedId)) selectedId = null;
    render();
  }

  function render() {
    const isWeek = mode === "week";
    [["plan-tab-week", isWeek], ["plan-tab-day", !isWeek]].forEach(([id, on]) => {
      $(id).classList.toggle("is-active", on);
      $(id).setAttribute("aria-selected", String(on));
    });
    $("plan-week-section").style.display = isWeek ? "block" : "none";
    $("plan-day-section").style.display = isWeek ? "none" : "block";
    if (isWeek) renderWeek();
    else renderDay();
  }

  // ---------------------------------------------------------------- Theo tuần (UC-12)
  function renderWeek() {
    const sunday = addDays(monday, 6);
    $("plan-week-sub").textContent = `Tuần: ${formatDate(monday)} – ${formatDate(sunday)}`;
    $("plan-week-range").textContent = `${formatShortDate(monday)} – ${formatDate(sunday)}`;

    const item = (p) => `
      <button type="button" class="plan-item ${p.id === selectedId ? "is-selected" : ""}" data-plan="${p.id}" aria-pressed="${p.id === selectedId}">
        <div class="plan-item__time">${p.startTime ? `${p.startTime}–${p.endTime}` : "Cả ngày"}</div>
        <div class="plan-item__text">${esc(p.content)}</div>
        ${p.subjectName ? `<div class="plan-item__meta">${esc(p.subjectName)}</div>` : ""}
        ${p.linkedTaskTitle ? `<div class="plan-item__meta" style="color:#674ea7; font-weight:600;">Việc: ${esc(p.linkedTaskTitle)}</div>` : ""}
      </button>`;

    $("plan-week-grid").innerHTML = Array.from({ length: 7 }, (_, i) => addDays(monday, i))
      .map((d) => {
        const items = plans.filter((p) => p.date === d);
        return `
          <div class="plan-day-col">
            <button type="button" class="plan-day-col__head ${d === SSTMS.today ? "is-today" : ""}" style="border:0;" data-day="${d}" title="Lập kế hoạch cho ngày này">
              <div>${weekdayName(d)}</div>
              <div style="font-weight:500; font-size:12.5px;">${formatShortDate(d)}</div>
            </button>
            <div class="plan-day-col__body">
              ${items.map(item).join("") || '<div style="font-size:12px; color:#6b7280; text-align:center; padding:18px 4px;">Trống</div>'}
            </div>
          </div>`;
      })
      .join("");
  }

  $("plan-week-grid").addEventListener("click", (e) => {
    const head = e.target.closest("[data-day]");
    const plan = e.target.closest("[data-plan]");
    if (head) {
      day = head.dataset.day;
      openDayForm(null);
    } else if (plan) {
      selectedId = Number(plan.dataset.plan);
      day = find(selectedId).date;
      render();
      $("plan-week-grid").querySelector(`[data-plan="${selectedId}"]`).focus();
    }
  });

  // UC-12.1: ngày đang chọn đi theo tuần, để “Thêm mục” mở đúng tuần đang xem
  function changeWeek(days) {
    monday = addDays(monday, days);
    day = addDays(day, days);
    selectedId = null;
    run(load);
  }
  $("plan-prev-week").addEventListener("click", () => changeWeek(-7));
  $("plan-next-week").addEventListener("click", () => changeWeek(7));

  $("btn-plan-add").addEventListener("click", () => openDayForm(null));
  $("btn-plan-edit").addEventListener("click", () => {
    if (!find(selectedId)) return showToast("Vui lòng chọn một mục kế hoạch trên lịch để sửa", "error");
    openDayForm(find(selectedId));
  });
  $("btn-plan-delete").addEventListener("click", () => remove(find(selectedId)));

  // ---------------------------------------------------------------- Theo ngày (UC-11)
  const form = setupForm($("plan-day-form"), $("plan-form-error"), async (data) => {
    const isNew = !editingId;
    const { id } = await api(URL, { action: "save", id: editingId, ...data, linkedTaskId: linkId() });
    selectedId = id;
    day = data.date;
    monday = mondayOf(day);
    fillForm(null);
    await load();
    showToast(isNew ? "Lưu kế hoạch học tập thành công" : "Cập nhật mục kế hoạch thành công");
  });

  const isDirty = () => mode === "day" && (form.isDirty() || linkId() !== originalLink);
  watchUnsaved(isDirty);

  async function confirmDiscard() {
    return (
      !isDirty() ||
      confirmBox({
        title: "Dữ liệu chưa lưu",
        message: "Mục kế hoạch đang nhập chưa được lưu. Bạn có muốn bỏ không?",
        okText: "Bỏ thay đổi",
        cancelText: "Ở lại",
      })
    );
  }

  function setLink(task) {
    linkedTask = task;
    $("plan-linked-task").value = task ? task.title : "";
    $("btn-clear-link").disabled = !task;
  }

  function fillForm(plan) {
    editingId = plan ? plan.id : 0;
    $("plan-day-mode-badge").textContent = plan ? "Đang sửa" : "Thêm mới";
    form.fill(plan || { date: day, startTime: "14:00", endTime: "16:00" });
    setLink(plan && plan.linkedTaskId ? { id: plan.linkedTaskId, title: plan.linkedTaskTitle } : null);
    originalLink = linkId();
  }

  function openDayForm(plan) {
    if (plan) day = plan.date;
    mode = "day";
    fillForm(plan);
    render();
    $("plan-content").focus();
  }

  function renderDay() {
    $("plan-day-selected-label").textContent = `Ngày được chọn: ${weekdayName(day)}, ${formatDate(day)}`;
    $("day-plan-tbody").innerHTML =
      plans
        .filter((p) => p.date === day)
        .map(
          (p) => `
          <tr class="${p.id === editingId ? "is-selected" : ""}" style="cursor:default;">
            <td><strong>${p.startTime ? `${p.startTime} – ${p.endTime}` : "Cả ngày"}</strong></td>
            <td>
              <div style="font-weight:700;">${esc(p.content)}</div>
              ${p.subjectName ? `<div style="font-size:12.5px; color:#4b5563;">Môn: ${esc(p.subjectName)}</div>` : ""}
              ${p.linkedTaskTitle ? `<div style="font-size:12.5px; color:#674ea7; font-weight:600;">Công việc liên kết: ${esc(p.linkedTaskTitle)}</div>` : ""}
            </td>
            <td>
              <div class="btn-group" style="gap:6px;">
                <button type="button" class="btn btn-amber" style="min-height:32px; padding:4px 10px; font-size:13px;" data-edit="${p.id}">Sửa</button>
                <button type="button" class="btn btn-danger" style="min-height:32px; padding:4px 10px; font-size:13px;" data-delete="${p.id}">Xóa</button>
              </div>
            </td>
          </tr>`
        )
        .join("") || emptyRow(3, `Chưa có mục kế hoạch nào cho ngày ${formatDate(day)}`);
  }

  $("day-plan-tbody").addEventListener("click", async (e) => {
    const { edit, delete: del } = e.target.dataset;
    if (edit && (await confirmDiscard())) openDayForm(find(Number(edit)));
    if (del) remove(find(Number(del)));
  });

  $("plan-date").addEventListener("change", (e) => {
    if (!e.target.value) return;
    day = e.target.value;
    monday = mondayOf(day);
    if (!editingId && !$("plan-content").value) form.markSaved(); // mới chỉ đổi ngày để xem, chưa nhập gì
    run(load);
  });

  $("plan-tab-day").addEventListener("click", () => mode === "week" && openDayForm(null));
  $("plan-tab-week").addEventListener("click", backToWeek);
  $("btn-plan-cancel").addEventListener("click", () => {
    mode = "week"; // bấm Hủy là chủ động bỏ, không hỏi lại
    render();
  });

  async function backToWeek() {
    if (mode === "week" || !(await confirmDiscard())) return;
    mode = "week";
    render();
  }

  function remove(plan) {
    return run(async () => {
      if (!plan) return showToast("Vui lòng chọn một mục kế hoạch trên lịch để xóa", "error");
      const agreed = await confirmBox({
        title: "Xác nhận xóa mục kế hoạch",
        message: "Bạn có chắc muốn xóa mục kế hoạch này?",
        detail: `${plan.content} (${formatDate(plan.date)})`,
      });
      if (!agreed) return;
      await api(URL, { action: "delete", id: plan.id });
      if (editingId === plan.id) fillForm(null);
      await load();
      showToast("Đã xóa mục kế hoạch thành công");
    });
  }

  // ---------------------------------------------------------------- Liên kết công việc (UC-11.1)
  const linkModal = createModal($("link-task-modal"));
  let openTasks = [];

  $("btn-clear-link").addEventListener("click", () => setLink(null));

  $("btn-open-link-modal").addEventListener("click", () =>
    run(async () => {
      openTasks = (await api("api/cong-viec.php")).tasks.filter((t) => t.status !== "Đã hoàn thành");
      if (openTasks.length === 0) return showToast("Chưa có công việc để liên kết", "error");
      $("link-task-tbody").innerHTML = openTasks
        .map(
          (t) => `
          <tr>
            <td style="text-align:center;"><input type="radio" name="linkTask" id="link-${t.id}" value="${t.id}"${t.id === linkId() ? " checked" : ""} /></td>
            <td><label for="link-${t.id}" style="cursor:pointer;"><strong>${esc(t.title)}</strong></label></td>
            <td>${esc(t.subjectName)}</td>
            <td>${formatDate(t.dueDate)}</td>
          </tr>`
        )
        .join("");
      linkModal.open();
    })
  );

  $("link-task-tbody").addEventListener("click", (e) => {
    const radio = e.target.closest("tr")?.querySelector("input");
    if (radio) radio.checked = true;
  });

  $("btn-confirm-link").addEventListener("click", () => {
    const picked = document.querySelector('input[name="linkTask"]:checked');
    if (!picked) return showToast("Vui lòng chọn một công việc", "error");
    const task = openTasks.find((t) => t.id === Number(picked.value));
    setLink({ id: task.id, title: task.title });
    // Chưa chọn môn thì điền luôn môn của công việc
    const subject = subjects.find((s) => s.name === task.subjectName);
    if (subject && !$("plan-subject").value) $("plan-subject").value = subject.id;
    linkModal.close();
  });

  run(async () => {
    subjects = (await api("api/mon-hoc.php")).subjects;
    $("plan-subject").innerHTML =
      '<option value="">-- Không chọn môn học --</option>' +
      subjects.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join("");
    await load();
  });
})();
