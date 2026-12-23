<?php
// UC-13 Công việc sắp đến hạn và quá hạn
require 'includes/init.php';

$user = require_page('student');
$title = 'Công việc sắp đến hạn';
$active = 'sap-den-han';
$script = 'sap-den-han';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <section class="panel-card" aria-labelledby="due-heading">
      <div class="panel-card__header">
        <h1 class="modal-title" id="due-heading" style="font-size:21px;">Công việc sắp đến hạn</h1>
      </div>

      <div class="panel-card__body">
        <p style="margin:0 0 14px; font-size:14.5px; color:#4b5563;">
          Công việc chưa hoàn thành • Hạn trong 3 ngày tới hoặc đã quá hạn
        </p>

        <!-- Tabs: Sắp đến hạn (#73) & Quá hạn (#74) — SST-IF-013 -->
        <div class="pill-tabs" role="tablist" aria-label="Bộ lọc trạng thái hạn công việc">
          <button type="button" id="tab-upcoming" class="pill-tab pill-tab--upcoming is-active" role="tab" aria-selected="true">
            Sắp đến hạn (<span id="count-upcoming">0</span>)
          </button>
          <button type="button" id="tab-overdue" class="pill-tab pill-tab--overdue" role="tab" aria-selected="false">
            Quá hạn (<span id="count-overdue">0</span>)
          </button>
        </div>

        <div class="table-wrap">
          <table class="data-table data-table--navy" aria-label="Bảng công việc sắp đến hạn và quá hạn">
            <thead>
              <tr>
                <th>Tên công việc</th>
                <th style="width:200px;">Môn học</th>
                <th style="width:140px;">Ngày đến hạn</th>
                <th style="width:210px;">Ưu tiên / Trạng thái</th>
              </tr>
            </thead>
            <tbody id="due-tbody"></tbody>
          </table>
        </div>

        <div class="overdue-legend">
          <p class="overdue-legend__alert">&bull; Công việc quá hạn được tô nền cảnh báo và chữ đỏ.</p>
          <p class="overdue-legend__note">Danh sách sắp xếp theo ngày đến hạn gần nhất.</p>
        </div>

        <div class="page-footer-bar">
          <button type="button" class="btn btn-back" data-back-home>
            <span aria-hidden="true">&#9664;</span> Về trang chủ
          </button>
          <button type="button" id="btn-view-detail" class="btn btn-blue" style="min-width:130px;">
            Xem chi tiết
          </button>
        </div>
      </div>
    </section>
  </main>

  <!-- Modal Xem chi tiết công việc (#77) -->
  <div id="detail-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
    <div class="modal-dialog modal-dialog--navy">
      <div class="modal-header">
        <h2 class="modal-title" id="detail-modal-title">Chi tiết công việc</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>
      <div class="modal-body" id="detail-modal-body"></div>
      <div class="modal-footer modal-footer--end">
        <button type="button" id="detail-mark-done-btn" class="btn btn-primary">Đánh dấu đã hoàn thành</button>
        <a id="detail-edit-link" href="cong-viec.php" class="btn btn-amber">Mở trang sửa</a>
        <button type="button" class="btn btn-neutral" data-close>Đóng</button>
      </div>
    </div>
  </div>

<?php include 'includes/footer.php' ?>
