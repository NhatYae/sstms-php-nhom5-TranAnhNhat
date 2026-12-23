<?php
// UC-01, UC-02, UC-09, UC-10 Quản lý công việc
require 'includes/init.php';

$user = require_page('student');
$title = 'Quản lý công việc';
$active = 'cong-viec';
$script = 'cong-viec';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <h1 class="page-title" style="margin-bottom:16px;">Quản lý công việc</h1>

    <!-- Toolbar tìm kiếm, bộ lọc (UC-09, UC-09.1) & nút thao tác (SST-IF-004) -->
    <div class="toolbar">
      <div class="toolbar__filters">
        <div class="search-box">
          <svg class="search-box__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="search"
            id="task-search"
            class="search-box__input"
            placeholder="Tìm kiếm công việc..."
            maxlength="100"
            aria-label="Tìm kiếm công việc"
          />
        </div>

        <select id="filter-subject" class="filter-select" aria-label="Lọc theo môn học">
          <option value="">Môn học: Tất cả</option>
        </select>

        <select id="filter-status" class="filter-select" aria-label="Lọc theo trạng thái">
          <option value="">Trạng thái: Tất cả</option>
          <option value="Chưa thực hiện">Chưa thực hiện</option>
          <option value="Đang thực hiện">Đang thực hiện</option>
          <option value="Đã hoàn thành">Đã hoàn thành</option>
        </select>

        <select id="filter-priority" class="filter-select" aria-label="Lọc theo mức độ ưu tiên">
          <option value="">Ưu tiên: Tất cả</option>
          <option value="Cao">Cao</option>
          <option value="Trung bình">Trung bình</option>
          <option value="Thấp">Thấp</option>
        </select>
      </div>

      <div class="btn-group">
        <button type="button" id="btn-add-task" class="btn btn-primary">Thêm công việc</button>
        <button type="button" id="btn-edit-task" class="btn btn-amber">Sửa</button>
        <button type="button" id="btn-delete-task" class="btn btn-danger">Xóa</button>
      </div>
    </div>

    <h2 class="section-subtitle">Danh sách công việc</h2>

    <div class="table-wrap">
      <table class="data-table" aria-label="Danh sách công việc học tập">
        <thead>
          <tr>
            <th style="width:92px;">Mã CV</th>
            <th>Tiêu đề</th>
            <th style="width:190px;">Môn học</th>
            <th style="width:130px;">Ngày đến hạn</th>
            <th style="width:120px;">Ưu tiên</th>
            <th style="width:190px;">Trạng thái</th>
          </tr>
        </thead>
        <tbody id="task-tbody"></tbody>
      </table>
    </div>

    <div class="page-footer-bar page-footer-bar--end">
      <button type="button" class="btn btn-back-light" data-back-home>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M3 10.5L12 3l9 7.5" />
          <path d="M5 9.5V21h14V9.5" />
        </svg>
        Về trang chủ
      </button>
    </div>
  </main>

  <!-- Popup Thêm công việc (UC-01, UC-01.1 — Figma node-id=23-334) -->
  <div id="add-task-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="add-task-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="add-task-title">Thêm công việc</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <form id="add-task-form" novalidate>
        <div class="modal-body">
          <div id="add-task-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="add-title">Tiêu đề <span class="req">*</span></label>
            <input type="text" id="add-title" name="title" class="form-control" placeholder="Nhập tiêu đề công việc" maxlength="200" />
          </div>

          <div class="form-group">
            <label class="form-label" for="add-subject">Môn học <span class="req">*</span></label>
            <input type="text" id="add-subject" name="subjectName" class="form-control" list="subject-suggestions" placeholder="Nhập tên môn học" maxlength="100" />
            <datalist id="subject-suggestions"></datalist>
          </div>

          <div class="form-group">
            <label class="form-label" for="add-desc">Mô tả (tùy chọn)</label>
            <textarea id="add-desc" name="description" class="form-control" placeholder="Nhập mô tả công việc"></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="add-due">Ngày đến hạn <span class="req">*</span></label>
            <input type="date" id="add-due" name="dueDate" class="form-control" />
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <span class="form-label">Mức độ ưu tiên <span class="req">*</span></span>
            <div class="radio-pills" id="add-priority-group" role="radiogroup" aria-label="Mức độ ưu tiên">
              <label class="radio-pill">
                <input type="radio" name="priority" value="Cao" />
                <span>Cao</span>
              </label>
              <label class="radio-pill is-checked">
                <input type="radio" name="priority" value="Trung bình" checked />
                <span>Trung bình</span>
              </label>
              <label class="radio-pill">
                <input type="radio" name="priority" value="Thấp" />
                <span>Thấp</span>
              </label>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <span class="modal-required-note">* Thông tin bắt buộc</span>
          <div class="btn-group">
            <button type="button" class="btn btn-neutral" data-close style="min-width:92px;">Hủy</button>
            <button type="submit" class="btn btn-primary" style="min-width:92px;">Lưu</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Sửa công việc (SST-IF-010 — UC-10, UC-10.1) -->
  <div id="edit-task-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="edit-task-title">
    <div class="modal-dialog modal-dialog--navy">
      <div class="modal-header">
        <h2 class="modal-title" id="edit-task-title">Sửa công việc</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <form id="edit-task-form" novalidate>
        <div class="modal-body">
          <p style="margin:0 0 14px; font-size:13.5px; color:#4b5563;">
            Thông tin công việc • Các trường có dấu <strong style="color:#dc2626;">*</strong> là bắt buộc
          </p>
          <div id="edit-task-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="edit-title">Tiêu đề <span class="req">*</span></label>
            <input type="text" id="edit-title" name="title" class="form-control" maxlength="200" />
          </div>

          <div class="form-group">
            <label class="form-label" for="edit-subject">Môn học <span class="req">*</span></label>
            <select id="edit-subject" name="subjectName" class="form-control"></select>
          </div>

          <div class="form-group">
            <label class="form-label" for="edit-desc">Mô tả</label>
            <textarea id="edit-desc" name="description" class="form-control" style="min-height:76px;"></textarea>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="edit-due">Ngày đến hạn <span class="req">*</span></label>
              <input type="date" id="edit-due" name="dueDate" class="form-control" />
            </div>

            <div class="form-group">
              <label class="form-label" for="edit-priority">Mức độ ưu tiên <span class="req">*</span></label>
              <select id="edit-priority" name="priority" class="form-control">
                <option value="Cao">Cao</option>
                <option value="Trung bình">Trung bình</option>
                <option value="Thấp">Thấp</option>
              </select>
            </div>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="edit-status">Trạng thái <span class="req">*</span></label>
            <select id="edit-status" name="status" class="form-control">
              <option value="Chưa thực hiện">Chưa thực hiện</option>
              <option value="Đang thực hiện">Đang thực hiện</option>
              <option value="Đã hoàn thành">Đã hoàn thành</option>
            </select>
          </div>
        </div>

        <div class="modal-footer modal-footer--end">
          <button type="submit" class="btn btn-blue" style="min-width:90px;">Lưu</button>
          <button type="button" id="edit-modal-delete-btn" class="btn btn-danger" style="min-width:90px;">Xóa</button>
          <button type="button" class="btn btn-neutral" data-close style="min-width:90px;">Hủy</button>
        </div>
      </form>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
