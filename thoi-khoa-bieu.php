<?php
// UC-06, UC-07, UC-08 Thời khóa biểu
require 'includes/init.php';

$user = require_page('student');
$title = 'Thời khóa biểu';
$active = 'thoi-khoa-bieu';
$script = 'thoi-khoa-bieu';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <h1 class="page-title">Thời khóa biểu</h1>

      <!-- UC-07.1: Chuyển chế độ xem Tuần / Ngày -->
      <div class="view-tabs" role="tablist" aria-label="Chế độ xem thời khóa biểu">
        <button type="button" class="view-tabs__btn is-active" id="tab-view-week" role="tab" aria-selected="true">
          Xem theo tuần
        </button>
        <button type="button" class="view-tabs__btn" id="tab-view-day" role="tab" aria-selected="false">
          Xem theo ngày
        </button>
      </div>
    </div>

    <!-- Navigation bar: Tuần trước / Nhãn tuần / Tuần sau -->
    <div class="week-nav" id="week-nav-bar">
      <button type="button" id="btn-prev-period" class="btn btn-outline">
        <span aria-hidden="true">&#9664;</span> <span id="prev-label">Tuần trước</span>
      </button>

      <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; justify-content:center;">
        <div class="week-nav__label" id="period-label">Tuần ...</div>
        <input type="date" id="day-picker" class="form-control" style="display:none; width:auto; min-height:36px;" aria-label="Chọn ngày xem thời khóa biểu" />
      </div>

      <button type="button" id="btn-next-period" class="btn btn-outline">
        <span id="next-label">Tuần sau</span> <span aria-hidden="true">&#9654;</span>
      </button>
    </div>

    <!-- Thông báo rỗng UC-07 Ext 4a -->
    <div id="tt-empty-banner" class="form-error-box" style="background:#f8fafc; border-color:#cbd5e1; color:#475569; text-align:center;" role="status">
      Không có buổi học trong khoảng thời gian này
    </div>

    <!-- Chế độ xem theo tuần (Grid 7 ngày x theo ca học) -->
    <div class="table-wrap" id="week-view-wrap">
      <table class="timetable-grid" aria-label="Bảng lưới thời khóa biểu tuần">
        <thead>
          <tr id="week-thead-row"></tr>
        </thead>
        <tbody id="week-tbody"></tbody>
      </table>
    </div>

    <!-- Chế độ xem theo ngày (UC-07.1) -->
    <div id="day-view-wrap" style="display:none;">
      <div class="table-wrap">
        <table class="data-table" aria-label="Danh sách buổi học trong ngày">
          <thead>
            <tr>
              <th style="width:160px;">Khung giờ</th>
              <th>Môn học</th>
              <th style="width:150px;">Phòng học</th>
            </tr>
          </thead>
          <tbody id="day-tbody"></tbody>
        </table>
      </div>
    </div>

    <div class="page-footer-bar">
      <div class="btn-group">
        <button type="button" id="btn-add-session" class="btn btn-primary">Thêm buổi học</button>
        <button type="button" id="btn-edit-session" class="btn btn-amber">Sửa buổi học</button>
        <button type="button" id="btn-delete-session" class="btn btn-danger">Xóa buổi học</button>
      </div>

      <button type="button" class="btn btn-back" data-back-home>
        <span aria-hidden="true">&#9664;</span> Về trang chủ
      </button>
    </div>
  </main>

  <!-- Modal Thêm / Sửa buổi học (SST-IF-002 Modal — UC-06, UC-06.1, UC-08.1) -->
  <div id="session-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="session-modal-title">
    <div class="modal-dialog modal-dialog--navy">
      <div class="modal-header">
        <h2 class="modal-title" id="session-modal-title">Thêm / Sửa buổi học</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <form id="session-form" novalidate>
        <div class="modal-body">
          <div id="session-form-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="ses-subject">Môn học <span class="req">*</span></label>
            <select id="ses-subject" name="subjectId" class="form-control"></select>
          </div>

          <div class="form-group">
            <label class="form-label" for="ses-date">Thứ / Ngày <span class="req">*</span></label>
            <input type="date" id="ses-date" name="date" class="form-control" />
            <div class="form-hint" id="ses-date-weekday"></div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="ses-start">Giờ bắt đầu <span class="req">*</span></label>
              <input type="time" id="ses-start" name="startTime" class="form-control" value="07:00" />
            </div>
            <div class="form-group">
              <label class="form-label" for="ses-end">Giờ kết thúc <span class="req">*</span></label>
              <input type="time" id="ses-end" name="endTime" class="form-control" value="09:30" />
            </div>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="ses-room">Phòng học</label>
            <input type="text" id="ses-room" name="room" class="form-control" placeholder="VD: P.305" maxlength="20" />
          </div>
        </div>

        <div class="modal-footer">
          <span class="modal-required-note">* Thông tin bắt buộc</span>
          <div class="btn-group">
            <button type="submit" class="btn btn-primary" style="min-width:96px;">Lưu</button>
            <button type="button" class="btn btn-neutral" data-close style="min-width:96px;">Hủy</button>
          </div>
        </div>
      </form>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
