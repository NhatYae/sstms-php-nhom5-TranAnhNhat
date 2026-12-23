// UC-20 Quản lý năm học – học kỳ
(function () {
  "use strict";
  const { api, run, esc, showToast, confirmBox, setupFormModal, selectableRows, emptyRow } = SSTMS;
  const $ = (id) => document.getElementById(id);
  const URL = "api/nam-hoc-hoc-ky.php";

  let years = [];
  let semesters = [];
  let selected = null; // { kind: "year" | "semester", id }
  let editing = null;

  const getSelected = () => selected && (selected.kind === "year" ? years : semesters).find((x) => x.id === selected.id);

  async function load() {
    ({ years, semesters } = await api(URL));
    render();
  }

  function render() {
    const rowClass = (kind, id) => (selected && selected.kind === kind && selected.id === id ? "is-selected" : "");
    const name = (x) => esc(x.name) + (x.shared ? '<span class="tag-shared">Dùng chung</span>' : "");
    const activeCell = (kind, x) => `
      <label class="status-checkbox-label">
        <input type="checkbox" data-kind="${kind}" data-apply="${x.id}"${x.active ? " checked" : ""} />
        <span>${x.active ? "Đang áp dụng" : "Không áp dụng"}</span>
      </label>`;

    $("year-tbody").innerHTML =
      years
        .map((y) => `<tr class="${rowClass("year", y.id)}" data-id="${y.id}" tabindex="0"><td>${name(y)}</td><td>${activeCell("year", y)}</td></tr>`)
        .join("") || emptyRow(2, "Chưa có năm học nào");
    $("semester-tbody").innerHTML =
      semesters
        .map(
          (s) => `<tr class="${rowClass("semester", s.id)}" data-id="${s.id}" tabindex="0">
            <td>${name(s)}</td><td>${esc(s.yearName)}</td><td>${activeCell("semester", s)}</td></tr>`
        )
        .join("") || emptyRow(3, "Chưa có học kỳ nào");
  }

  [["year-tbody", "year"], ["semester-tbody", "semester"]].forEach(([id, kind]) => {
    selectableRows($(id), (rowId) => {
      selected = { kind, id: rowId };
      render();
    });
    $(id).addEventListener("change", async (e) => {
      const box = e.target.closest("[data-apply]");
      if (!box) return;
      await run(async () => {
        await api(URL, { action: "apply", kind, id: Number(box.dataset.apply), active: box.checked });
        showToast("Đã cập nhật trạng thái áp dụng");
      });
      run(load); // lỗi thì tải lại để ô tích về đúng trạng thái
    });
  });

  const modal = setupFormModal($("term-modal"), async (data, close) => {
    await api(URL, { ...data, action: "save", kind: $("term-type").value, id: editing ? editing.id : 0 });
    close();
    await load();
    showToast("Lưu năm học – học kỳ thành công");
  });

  function syncKind() {
    const isSemester = $("term-type").value === "semester";
    $("term-name-label").innerHTML = `${isSemester ? "Tên học kỳ" : "Tên năm học"} <span class="req">*</span>`;
    $("term-name").placeholder = isSemester ? "VD: Học kỳ 1" : "VD: 2027 – 2028";
    $("term-parent-year-group").style.display = isSemester ? "block" : "none";
  }
  $("term-type").addEventListener("change", syncKind);

  function openModal(kind, item) {
    editing = item;
    $("term-modal-title").textContent = !item ? "Thêm năm học / học kỳ" : kind === "year" ? "Sửa năm học" : "Sửa học kỳ";
    $("term-type-group").hidden = Boolean(item);
    $("term-parent-year").innerHTML = years.map((y) => `<option value="${y.id}">${esc(y.name)}</option>`).join("");
    const applied = years.find((y) => y.active);
    modal.open({ kind, ...(item || { yearId: applied ? applied.id : years.length ? years[0].id : "" }) });
    syncKind();
  }

  $("btn-add-term").addEventListener("click", () => openModal("year", null));

  function checkEditable(verb) {
    const item = getSelected();
    if (!item) {
      showToast(`Vui lòng chọn một dòng năm học hoặc học kỳ để ${verb}`, "error");
      return null;
    }
    if (!item.editable) {
      showToast("Đây là dữ liệu dùng chung do Khoa quản lý, bạn chỉ có thể đổi trạng thái áp dụng", "error");
      return null;
    }
    return item;
  }

  $("btn-edit-term").addEventListener("click", () => {
    const item = checkEditable("sửa");
    if (item) openModal(selected.kind, item);
  });

  $("btn-delete-term").addEventListener("click", () =>
    run(async () => {
      const item = checkEditable("xóa");
      if (!item) return;
      const { kind, id } = selected;
      const inside = kind === "year" ? semesters.filter((s) => s.yearId === id).length : 0;
      const agreed = await confirmBox({
        title: "Xác nhận xóa",
        message: kind === "year" ? `Bạn có chắc muốn xóa năm học “${item.name}”?` : `Bạn có chắc muốn xóa “${item.name}” (${item.yearName})?`,
        detail: inside ? `Các học kỳ thuộc năm học này (${inside} học kỳ) cũng sẽ bị xóa.` : "",
      });
      if (!agreed) return;
      await api(URL, { action: "delete", kind, id });
      selected = null;
      await load();
      showToast("Xóa dữ liệu thành công");
    })
  );

  run(load);
})();
