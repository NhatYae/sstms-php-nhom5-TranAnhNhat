<?php
// UC-11, UC-12 Kế hoạch học tập
require 'includes/init.php';

$user = require_page('student');
$title = 'Kế hoạch học tập';
$active = 'ke-hoach';
$script = 'ke-hoach';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <h1 class="page-title">Kế hoạch học tập</h1>

      <div class="view-tabs" role="tablist" aria-label="Chế độ lập kế hoạch học tập">
        <button type="button" class="view-tabs__btn is-active" id="plan-tab-week" role="tab" aria-selected="true">
          Kế hoạch theo tuần
        </button>
        <button type="button" class="view-tabs__btn" id="plan-tab-day" role="tab" aria-selected="false">
          Kế hoạch theo ngày
        </button>
      </div>
    </div>

    <!-- ================================================================
         CHẾ ĐỘ THEO TUẦN (SST-IF-012 — UC-12, UC-12.1)
         ================================================================ -->
    <section id="plan-week-section" class="panel-card" aria-labelledby="plan-week-heading">
      <div class="panel-card__header">
        <span id="plan-week-heading">Kế hoạch học tập theo tuần</span>
        <span id="plan-week-sub" style="font-size:13.5px; font-weight:500; opacity:0.9;"></span>
      </div>

      <div class="panel-card__body">
        <div class="week-nav">
          <button type="button" id="plan-prev-week" class="btn btn-blue">&lsaquo; Tuần trước</button>
          <div class="week-nav__label" id="plan-week-range"></div>
          <button type="button" id="plan-next-week" class="btn btn-blue">Tuần sau &rsaquo;</button>
        </div>

        <div class="plan-week-grid" id="plan-week-grid" aria-label="Lịch kế hoạch 7 ngày trong tuần"></div>

        <div class="page-footer-bar">
          <div id="plan-week-hint" style="font-size:13.5px; color:#4b5563;">
            Bấm vào một ngày hoặc một mục kế hoạch để thao tác Thêm / Sửa / Xóa.
          </div>
          <div class="btn-group">
            <button type="button" id="btn-plan-add" class="btn btn-blue">Thêm mục</button>
            <button type="button" id="btn-plan-edit" class="btn btn-amber">Sửa mục</button>
            <button type="button" id="btn-plan-delete" class="btn btn-danger">Xóa</button>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================================
         CHẾ ĐỘ THEO NGÀY (SST-IF-011 — UC-11, UC-11.1)
         ================================================================ -->
    <section id="plan-day-section" style="display:none;" aria-labelledby="plan-day-heading">
      <div class="split-2">
        <!-- Form nhập mục kế hoạch theo ngày (SST-IF-011) -->
        <div class="panel-card">
          <div class="panel-card__header">
            <span id="plan-day-heading">Kế hoạch học tập theo ngày</span>
            <span id="plan-day-mode-badge" style="font-size:13px; opacity:0.9;">Thêm mới</span>
          </div>

          <div class="panel-card__body">
            <p id="plan-day-selected-label" style="margin:0 0 14px; font-size:14px; color:#4b5563; font-weight:600;"></p>
            <div id="plan-form-error" class="form-error-box" role="alert"></div>

            <form id="plan-day-form" novalidate>
              <div class="form-group">
                <label class="form-label" for="plan-date">Ngày kế hoạch <span class="req">*</span></label>
                <input type="date" id="plan-date" name="date" class="form-control" />
              </div>

              <div class="form-group">
                <label class="form-label" for="plan-content">Nội dung kế hoạch <span class="req">*</span></label>
                <input type="text" id="plan-content" name="content" class="form-control" placeholder="VD: Ôn chương 3 môn Cơ sở dữ liệu" maxlength="255" />
              </div>

              <div class="form-group">
                <label class="form-label" for="plan-subject">Môn học</label>
                <select id="plan-subject" name="subjectId" class="form-control"></select>
              </div>

              <div class="form-row-2">
                <div class="form-group">
                  <label class="form-label" for="plan-start">Giờ bắt đầu</label>
                  <input type="time" id="plan-start" name="startTime" class="form-control" value="14:00" />
                </div>
                <div class="form-group">
                  <label class="form-label" for="plan-end">Giờ kết thúc</label>
                  <input type="time" id="plan-end" name="endTime" class="form-control" value="16:00" />
                </div>
              </div>

              <div class="form-group">
                <label class="form-label" for="plan-linked-task">Công việc liên kết</label>
                <div style="display:flex; gap:8px;">
                  <input type="text" id="plan-linked-task" class="form-control" placeholder="Chưa liên kết công việc" readonly />
                  <button type="button" id="btn-clear-link" class="btn btn-outline" style="padding:0 12px;" title="Gỡ liên kết" aria-label="Gỡ công việc liên kết">&times;</button>
                </div>
              </div>

              <div class="page-footer-bar page-footer-bar--end" style="margin-top:16px;">
                <button type="button" id="btn-open-link-modal" class="btn btn-blue">Liên kết việc</button>
                <button type="submit" class="btn btn-primary" style="min-width:90px;">Lưu</button>
                <button type="button" id="btn-plan-cancel" class="btn btn-neutral" style="min-width:90px;">Hủy</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Danh sách mục kế hoạch trong ngày đã chọn -->
        <div class="panel-card">
          <div class="panel-card__header">
            <span>Danh sách kế hoạch trong ngày</span>
          </div>
          <div class="panel-card__body">
            <div class="table-wrap">
              <table class="data-table data-table--navy">
                <thead>
                  <tr>
                    <th style="width:110px;">Khung giờ</th>
                    <th>Nội dung &amp; Môn học</th>
                    <th style="width:140px;">Thao tác</th>
                  </tr>
                </thead>
                <tbody id="day-plan-tbody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div class="page-footer-bar page-footer-bar--end">
      <button type="button" class="btn btn-back" data-back-home>
        <span aria-hidden="true">&#9664;</span> Về trang chủ
      </button>
    </div>
  </main>

  <!-- Modal Liên kết công việc (SST-IF-011-L — UC-11.1) -->
  <div id="link-task-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="link-task-title">
    <div class="modal-dialog modal-dialog--navy modal-dialog--lg">
      <div class="modal-header">
        <h2 class="modal-title" id="link-task-title">Liên kết công việc</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>

      <div class="modal-body">
        <p style="margin:0 0 14px; font-size:14px; color:#4b5563;">
          Chọn công việc chưa hoàn thành để gắn vào kế hoạch
        </p>

        <div class="table-wrap">
          <table class="data-table data-table--navy">
            <thead>
              <tr>
                <th style="width:68px;">Chọn</th>
                <th>Tên công việc</th>
                <th>Môn học</th>
                <th style="width:120px;">Ngày đến hạn</th>
              </tr>
            </thead>
            <tbody id="link-task-tbody"></tbody>
          </table>
        </div>
      </div>

      <div class="modal-footer modal-footer--end">
        <button type="button" id="btn-confirm-link" class="btn btn-blue" style="min-width:100px;">Liên kết</button>
        <button type="button" class="btn btn-neutral" data-close style="min-width:90px;">Hủy</button>
      </div>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
