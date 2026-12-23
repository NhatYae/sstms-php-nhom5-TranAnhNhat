<?php
// UC-20 Năm học – học kỳ; phần dùng chung của Khoa thuộc UC-19
require 'includes/init.php';

$user = require_page('student', 'admin');
$title = 'Quản lý năm học – học kỳ';
$active = 'nam-hoc-hoc-ky';
$script = 'nam-hoc-hoc-ky';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <h1 class="page-title">Quản lý năm học – học kỳ</h1>

      <div class="btn-group">
        <button type="button" id="btn-add-term" class="btn btn-primary">Thêm năm học/học kỳ</button>
        <button type="button" id="btn-edit-term" class="btn btn-amber" style="min-width:96px;">Sửa</button>
        <button type="button" id="btn-delete-term" class="btn btn-danger" style="min-width:96px;">Xóa</button>
      </div>
    </div>

    <div class="split-2">
      <!-- Bảng Danh sách năm học -->
      <section aria-labelledby="year-list-heading">
        <h2 class="section-subtitle" id="year-list-heading" style="margin-top:0;">Danh sách năm học</h2>
        <div class="table-wrap">
          <table class="data-table" aria-label="Danh sách năm học">
            <thead>
              <tr>
                <th>Năm học</th>
                <th style="width:200px;">Trạng thái áp dụng</th>
              </tr>
            </thead>
            <tbody id="year-tbody"></tbody>
          </table>
        </div>
      </section>

      <!-- Bảng Danh sách học kỳ -->
      <section aria-labelledby="semester-list-heading">
        <h2 class="section-subtitle" id="semester-list-heading" style="margin-top:0;">Danh sách học kỳ</h2>
        <div class="table-wrap">
          <table class="data-table" aria-label="Danh sách học kỳ">
            <thead>
              <tr>
                <th>Học kỳ</th>
                <th>Năm học</th>
                <th style="width:190px;">Trạng thái áp dụng</th>
              </tr>
            </thead>
            <tbody id="semester-tbody"></tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="page-footer-bar page-footer-bar--end">
      <button type="button" class="btn btn-back" data-back-home>
        <span aria-hidden="true">&#9664;</span> Về trang chủ
      </button>
    </div>
  </main>

  <!-- Modal Thêm / Sửa Năm học hoặc Học kỳ (UC-20) -->
  <div id="term-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="term-modal-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="term-modal-title">Thêm năm học / học kỳ</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <form id="term-form" novalidate>
        <div class="modal-body">
          <div id="term-form-error" class="form-error-box" role="alert"></div>

          <div class="form-group" id="term-type-group">
            <label class="form-label" for="term-type">Loại dữ liệu <span class="req">*</span></label>
            <select id="term-type" name="kind" class="form-control">
              <option value="year">Năm học</option>
              <option value="semester">Học kỳ</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" id="term-name-label" for="term-name">Tên năm học <span class="req">*</span></label>
            <input type="text" id="term-name" name="name" class="form-control" placeholder="VD: 2027 – 2028" />
          </div>

          <div class="form-group" id="term-parent-year-group" style="display:none;">
            <label class="form-label" for="term-parent-year">Thuộc năm học <span class="req">*</span></label>
            <select id="term-parent-year" name="yearId" class="form-control"></select>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="status-checkbox-label">
              <input type="checkbox" id="term-active" name="active" />
              <span>Đặt làm trạng thái “Đang áp dụng”</span>
            </label>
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
