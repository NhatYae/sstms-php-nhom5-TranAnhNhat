// UC-05 Quản lý môn học
(function () {
  "use strict";
  const { api, run, esc, showToast, confirmBox, successPopup, setupFormModal, selectableRows, emptyRow } = SSTMS;
  const $ = (id) => document.getElementById(id);
  const URL = "api/mon-hoc.php";

  let subjects = [];
  let selectedId = null;
  let editingId = 0; // 0 = đang thêm mới

  const getSelected = () => subjects.find((s) => s.id === selectedId);

  async function load() {
    subjects = (await api(URL)).subjects;
    render();
  }

  // UC-05.4: lọc theo mã hoặc tên ngay khi gõ
  function render() {
    const keyword = $("subject-search").value.trim().toLowerCase();
    const rows = subjects.filter((s) => `${s.code} ${s.name}`.toLowerCase().includes(keyword));
    $("subject-tbody").innerHTML =
      rows
        .map(
          (s) => `
          <tr class="${s.id === selectedId ? "is-selected" : ""}" data-id="${s.id}" tabindex="0">
            <td>${esc(s.code)}</td>
            <td>${esc(s.name)}</td>
            <td>${s.credits}</td>
          </tr>`
        )
        .join("") ||
      emptyRow(3, keyword ? "Không tìm thấy môn học phù hợp" : "Chưa có môn học nào. Hãy bấm “Thêm môn học” để tạo mới.");
  }

  const modal = setupFormModal($("subject-modal"), async (data, close) => {
    const isNew = !editingId;
    const { id } = await api(URL, { action: "save", id: editingId, ...data });
    selectedId = id;
    close();
    await load();
    if (isNew) {
      successPopup("Thêm môn học thành công!", "Môn học mới đã được lưu vào danh sách.");
    } else {
      successPopup("Cập nhật môn học thành công!", "Thông tin môn học đã được lưu.");
    }
  });

  function openModal(subject) {
    editingId = subject ? subject.id : 0;
    $("subject-modal-title").textContent = subject ? "Sửa môn học" : "Thêm môn học";
    modal.open(subject || {});
  }

  $("subject-search").addEventListener("input", render);
  selectableRows($("subject-tbody"), (id) => {
    selectedId = id;
    render();
  });

  $("btn-add-subject").addEventListener("click", () => openModal(null));

  $("btn-edit-subject").addEventListener("click", () => {
    if (!getSelected()) return showToast("Vui lòng chọn một môn học trong danh sách", "error");
    openModal(getSelected());
  });

  // UC-05.3 Xóa, UC-05.6 Cảnh báo dữ liệu liên quan
  $("btn-delete-subject").addEventListener("click", () =>
    run(async () => {
      const subject = getSelected();
      if (!subject) return showToast("Vui lòng chọn một môn học trong danh sách", "error");

      const { usage } = await api(`${URL}?usage=${subject.id}`);
      const inUse = usage.sessions + usage.tasks + usage.plans > 0;
      const agreed = await confirmBox({
        title: inUse ? "Cảnh báo môn học đang được sử dụng" : "Xác nhận xóa môn học",
        message: `Bạn có chắc chắn muốn xóa môn học “${subject.name}” không?`,
        detail: inUse
          ? `Môn học đang có ${usage.sessions} buổi học, ${usage.tasks} công việc và ${usage.plans} mục kế hoạch. ` +
            "Nếu tiếp tục, các buổi học sẽ bị xóa theo; công việc và kế hoạch vẫn được giữ lại."
          : "",
        okText: inUse ? "Tiếp tục xóa" : "Đồng ý",
      });
      if (!agreed) return;
      await api(URL, { action: "delete", id: subject.id });
      selectedId = null;
      await load();
      showToast("Xóa môn học thành công");
    })
  );

  run(load);
})();
