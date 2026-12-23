// UC-06 Thêm buổi học, UC-07 Xem thời khóa biểu, UC-08 Sửa / xóa buổi học
(function () {
  "use strict";
  const { api, run, esc, addDays, mondayOf, formatDate, formatShortDate, weekdayName } = SSTMS;
  const { showToast, confirmBox, setupFormModal, selectableRows, emptyRow } = SSTMS;
  const $ = (id) => document.getElementById(id);
  const URL = "api/buoi-hoc.php";

  // Buổi học được xếp vào hàng theo giờ bắt đầu. Hàng buổi tối chỉ hiện khi tuần đó có lịch tối.
  const SHIFTS = [
    { from: "00:00", label: "07:00<br>– 09:30" },
    { from: "09:30", label: "09:30<br>– 12:00" },
    { from: "12:30", label: "13:00<br>– 15:30" },
    { from: "15:30", label: "15:30<br>– 18:00" },
    { from: "18:00", label: "Buổi tối", optional: true },
  ];
  const shiftOf = (time) => SHIFTS.reduce((found, shift, i) => (time >= shift.from ? i : found), 0);

  let mode = "week"; // "week" | "day"
  let current = SSTMS.today; // ngày đang xem; chế độ tuần thì xem tuần chứa ngày này
  let sessions = [];
  let subjects = [];
  let selectedId = null;
  let editingId = 0;
  let loadCount = 0;

  const getSelected = () => sessions.find((s) => s.id === selectedId);

  async function load() {
    const from = mode === "week" ? mondayOf(current) : current;
    const to = mode === "week" ? addDays(from, 6) : current;
    const turn = ++loadCount;
    const result = await api(`${URL}?from=${from}&to=${to}`);
    if (turn !== loadCount) return; // người dùng đã bấm sang tuần khác trong lúc chờ
    sessions = result.sessions;
    if (!getSelected()) selectedId = null;
    render();
  }

  function render() {
    const isWeek = mode === "week";
    [["tab-view-week", isWeek], ["tab-view-day", !isWeek]].forEach(([id, on]) => {
      $(id).classList.toggle("is-active", on);
      $(id).setAttribute("aria-selected", String(on));
    });
    $("week-view-wrap").style.display = isWeek ? "block" : "none";
    $("day-view-wrap").style.display = isWeek ? "none" : "block";
    $("day-picker").style.display = isWeek ? "none" : "inline-block";
    $("day-picker").value = current;
    $("prev-label").textContent = isWeek ? "Tuần trước" : "Ngày trước";
    $("next-label").textContent = isWeek ? "Tuần sau" : "Ngày sau";
    $("tt-empty-banner").classList.toggle("is-visible", isWeek && sessions.length === 0);
    if (isWeek) renderWeek();
    else renderDay();
  }

  function renderWeek() {
    const monday = mondayOf(current);
    const days = Array.from({ length: 7 }, (_, i) => addDays(monday, i));
    $("period-label").textContent = `Tuần ${formatDate(days[0])} – ${formatDate(days[6])}`;
    $("week-thead-row").innerHTML =
      '<th class="col-time">Giờ</th>' +
      days
        .map((d) => `<th>${weekdayName(d)}<div style="font-size:12px; font-weight:500; color:#4b5563;">${formatShortDate(d)}</div></th>`)
        .join("");

    const card = (s) => `
      <button type="button" class="session-card ${s.id === selectedId ? "is-selected" : ""}" data-session="${s.id}" aria-pressed="${s.id === selectedId}">
        <span class="session-card__subject">${esc(s.subjectName)}</span>
        <span class="session-card__time">${s.startTime}–${s.endTime}</span>
        ${s.room ? `<span class="session-card__room">${esc(s.room)}</span>` : ""}
      </button>`;

    $("week-tbody").innerHTML = SHIFTS.map((shift, index) => {
      const inShift = sessions.filter((s) => shiftOf(s.startTime) === index);
      if (shift.optional && inShift.length === 0) return "";
      const cells = days.map((d) => `<td>${inShift.filter((s) => s.date === d).map(card).join("")}</td>`).join("");
      return `<tr><td class="cell-time">${shift.label}</td>${cells}</tr>`;
    }).join("");
  }

  function renderDay() {
    $("period-label").textContent = `${weekdayName(current)}, ${formatDate(current)}`;
    $("day-tbody").innerHTML =
      sessions
        .map(
          (s) => `
          <tr class="${s.id === selectedId ? "is-selected" : ""}" data-id="${s.id}" tabindex="0">
            <td><strong>${s.startTime} – ${s.endTime}</strong></td>
            <td>${esc(s.subjectName)}</td>
            <td style="color:#1d4ed8; font-weight:600;">${esc(s.room || "—")}</td>
          </tr>`
        )
        .join("") || emptyRow(3, "Không có buổi học trong khoảng thời gian này");
  }

  // ---- Chuyển chế độ xem và chuyển kỳ (UC-07, UC-07.1)
  function go(changes) {
    ({ mode, current } = { mode, current, ...changes });
    run(load);
  }
  const step = (direction) => go({ current: addDays(current, direction * (mode === "week" ? 7 : 1)) });

  $("tab-view-week").addEventListener("click", () => go({ mode: "week" }));
  $("tab-view-day").addEventListener("click", () => go({ mode: "day" }));
  $("btn-prev-period").addEventListener("click", () => step(-1));
  $("btn-next-period").addEventListener("click", () => step(1));
  $("day-picker").addEventListener("change", (e) => e.target.value && go({ current: e.target.value }));

  function select(id) {
    selectedId = id;
    render();
  }
  $("week-tbody").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-session]");
    if (!btn) return;
    select(Number(btn.dataset.session));
    $("week-tbody").querySelector(`[data-session="${selectedId}"]`).focus();
  });
  selectableRows($("day-tbody"), select);

  // ---- Thêm / Sửa (UC-06, UC-08.1)
  const modal = setupFormModal($("session-modal"), async (data, close) => {
    const isNew = !editingId;
    const { id } = await api(URL, { action: "save", id: editingId, ...data });
    selectedId = id;
    current = data.date;
    close();
    await load();
    showToast(isNew ? "Thêm buổi học thành công" : "Cập nhật buổi học thành công");
  });

  function showWeekday() {
    const date = $("ses-date").value;
    $("ses-date-weekday").textContent = date ? `${weekdayName(date)} (${formatDate(date)})` : "";
  }
  $("ses-date").addEventListener("change", showWeekday);

  function openModal(session) {
    editingId = session ? session.id : 0;
    $("session-modal-title").textContent = session ? "Sửa buổi học" : "Thêm buổi học";
    $("ses-subject").innerHTML =
      '<option value="">-- Chọn môn học --</option>' +
      subjects.map((s) => `<option value="${s.id}">${esc(s.name)} (${esc(s.code)})</option>`).join("");
    modal.open(session || { date: current, startTime: "07:00", endTime: "09:30" });
    showWeekday();
  }

  $("btn-add-session").addEventListener("click", () => {
    if (subjects.length === 0) {
      return showToast("Bạn cần thêm ít nhất một môn học trước khi tạo buổi học", "error");
    }
    openModal(null);
  });

  $("btn-edit-session").addEventListener("click", () => {
    if (!getSelected()) return showToast("Vui lòng chọn buổi học cần thao tác", "error");
    openModal(getSelected());
  });

  // ---- Xóa (UC-08.2)
  $("btn-delete-session").addEventListener("click", () =>
    run(async () => {
      const s = getSelected();
      if (!s) return showToast("Vui lòng chọn buổi học cần thao tác", "error");
      const agreed = await confirmBox({
        title: "Xác nhận xóa buổi học",
        message: "Bạn có chắc muốn xóa buổi học này?",
        detail: [s.subjectName, `${weekdayName(s.date)} ${formatDate(s.date)}`, `${s.startTime}–${s.endTime}`, s.room].filter(Boolean).join(" • "),
        cancelText: "Hủy bỏ",
      });
      if (!agreed) return;
      await api(URL, { action: "delete", id: s.id });
      await load();
      showToast("Đã xóa buổi học khỏi thời khóa biểu");
    })
  );

  run(async () => {
    subjects = (await api("api/mon-hoc.php")).subjects;
    await load();
  });
})();
