<?php
// UC-05 Quản lý môn học
require 'includes/init.php';

$user = require_page('student');
$title = 'Quản lý môn học';
$active = 'mon-hoc';
$script = 'mon-hoc';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <h1 class="page-title" style="margin-bottom:16px;">Quản lý môn học</h1>

    <div class="toolbar">
      <div class="search-box">
        <svg class="search-box__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="7" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          type="search"
          id="subject-search"
          class="search-box__input"
          placeholder="Tìm kiếm môn học"
          aria-label="Tìm kiếm môn học theo mã hoặc tên"
        />
      </div>

      <div class="btn-group">
        <button type="button" id="btn-add-subject" class="btn btn-primary">Thêm môn học</button>
        <button type="button" id="btn-edit-subject" class="btn btn-amber">Sửa môn học</button>
        <button type="button" id="btn-delete-subject" class="btn btn-danger">Xóa môn học</button>
      </div>
    </div>

    <h2 class="section-subtitle">Danh sách môn học</h2>

    <div class="table-wrap">
      <table class="data-table" aria-label="Danh sách môn học">
        <thead>
          <tr>
            <th style="width:180px;">Mã môn học</th>
            <th>Tên môn học</th>
            <th style="width:160px;">Số tín chỉ</th>
          </tr>
        </thead>
        <tbody id="subject-tbody"></tbody>
      </table>
    </div>

    <div class="page-footer-bar page-footer-bar--end">
      <button type="button" class="btn btn-back" data-back-home>
        <span aria-hidden="true">&#9664;</span> Về trang chủ
      </button>
    </div>
  </main>

  <!-- Modal Thêm / Sửa môn học (UC-05.1 & UC-05.2) -->
  <div id="subject-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="subject-modal-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="subject-modal-title">Thêm môn học</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <form id="subject-form" novalidate>
        <div class="modal-body">
          <div id="subject-form-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="sub-code">Mã môn học <span class="req">*</span></label>
            <input type="text" id="sub-code" name="code" class="form-control" placeholder="VD: MH008" maxlength="20" />
          </div>

          <div class="form-group">
            <label class="form-label" for="sub-name">Tên môn học <span class="req">*</span></label>
            <input type="text" id="sub-name" name="name" class="form-control" placeholder="Nhập tên môn học" maxlength="100" />
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="sub-credits">Số tín chỉ <span class="req">*</span></label>
            <input type="number" id="sub-credits" name="credits" class="form-control" placeholder="VD: 3" min="1" max="15" />
          </div>
        </div>

        <div class="modal-footer">
          <span class="modal-required-note">* Thông tin bắt buộc</span>
          <div class="btn-group">
            <button type="button" class="btn btn-neutral" data-close>Hủy</button>
            <button type="submit" class="btn btn-primary">Lưu</button>
          </div>
        </div>
      </form>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
