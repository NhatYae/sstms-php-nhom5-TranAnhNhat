<?php
// UC-14 Thống kê công việc
require 'includes/init.php';

$user = require_page('student');
$subjectNames = query(
    'SELECT name FROM subjects WHERE user_id = ?
     UNION SELECT COALESCE(s.name, t.subject_name) FROM tasks t LEFT JOIN subjects s ON s.id = t.subject_id WHERE t.user_id = ?
     ORDER BY name',
    [$user['id'], $user['id']]
)->fetchAll(PDO::FETCH_COLUMN);
$title = 'Thống kê tiến độ công việc';
$active = 'thong-ke';
$script = 'thong-ke';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <h1 class="page-title">Thống kê tiến độ công việc</h1>

      <!-- Bộ lọc UC-14.1 (Môn học) & UC-14.2 (Tuần / Tháng) -->
      <div class="btn-group">
        <select id="stat-subject" class="filter-select" aria-label="Lọc thống kê theo môn học">
          <option value="">Môn học: Tất cả</option>
          <?php foreach ($subjectNames as $name): ?>
            <option value="<?= e($name) ?>"><?= e($name) ?></option>
          <?php endforeach ?>
        </select>

        <select id="stat-range" class="filter-select" aria-label="Lọc thống kê theo khoảng thời gian">
          <option value="all">Thời gian: Tất cả</option>
          <option value="week">Theo tuần</option>
          <option value="month">Theo tháng</option>
        </select>
      </div>
    </div>

    <!-- Điều hướng kỳ thống kê (UC-14.2) -->
    <div id="stat-period" class="stat-period" role="group" aria-label="Điều hướng kỳ thống kê">
      <button type="button" class="period-btn" id="stat-prev" aria-label="Kỳ trước">&#9664;</button>
      <span class="stat-period__label" id="stat-period-label" aria-live="polite">Toàn bộ thời gian</span>
      <button type="button" class="period-btn" id="stat-next" aria-label="Kỳ sau">&#9654;</button>
    </div>

    <div id="stat-empty" class="form-error-box" style="background:#f8fafc; border-color:#cbd5e1; color:#475569; text-align:center;" role="status">
      Chưa có dữ liệu thống kê
    </div>

    <div id="stat-content">
      <section class="kpi-grid kpi-grid--5" aria-label="Số liệu tổng hợp công việc">
        <div class="kpi-card">
          <div class="kpi-card__label">Tổng số công việc</div>
          <div class="kpi-card__value" id="stat-total">0</div>
        </div>
        <div class="kpi-card kpi-card--success">
          <div class="kpi-card__label">Đã hoàn thành</div>
          <div class="kpi-card__value" id="stat-done">0</div>
        </div>
        <div class="kpi-card kpi-card--primary">
          <div class="kpi-card__label">Đang thực hiện</div>
          <div class="kpi-card__value" id="stat-progress">0</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-card__label">Chưa thực hiện</div>
          <div class="kpi-card__value" id="stat-pending">0</div>
        </div>
        <div class="kpi-card kpi-card--danger">
          <div class="kpi-card__label">Quá hạn</div>
          <div class="kpi-card__value" id="stat-overdue">0</div>
        </div>
      </section>

      <section class="panel-card" style="margin-bottom:24px;" aria-labelledby="chart-heading">
        <div class="panel-card__header">
          <span id="chart-heading">Số công việc theo trạng thái</span>
        </div>
        <div class="panel-card__body">
          <div class="bar-chart" role="img" aria-label="Biểu đồ cột số công việc theo trạng thái">
            <div class="bar-row">
              <span class="bar-row__label">Đã hoàn thành</span>
              <div class="bar-row__track"><div class="bar-row__fill bar-row__fill--done" id="bar-done" style="width:0%;"></div></div>
              <span class="bar-row__value" id="bar-done-val">0</span>
            </div>
            <div class="bar-row">
              <span class="bar-row__label">Đang thực hiện</span>
              <div class="bar-row__track"><div class="bar-row__fill bar-row__fill--progress" id="bar-progress" style="width:0%;"></div></div>
              <span class="bar-row__value" id="bar-progress-val">0</span>
            </div>
            <div class="bar-row">
              <span class="bar-row__label">Chưa thực hiện</span>
              <div class="bar-row__track"><div class="bar-row__fill bar-row__fill--pending" id="bar-pending" style="width:0%;"></div></div>
              <span class="bar-row__value" id="bar-pending-val">0</span>
            </div>
          </div>
        </div>
      </section>

      <section class="panel-card" style="margin-bottom:24px;" aria-labelledby="rate-heading">
        <div class="panel-card__header">
          <span id="rate-heading">Tỷ lệ hoàn thành chung</span>
          <span id="stat-rate-label">0%</span>
        </div>
        <div class="panel-card__body">
          <div class="progress-bar" role="progressbar" id="stat-progress-bar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <div class="progress-bar__fill" id="stat-progress-fill" style="width:0%;"></div>
          </div>
          <p id="stat-summary-note" style="margin:10px 0 0; font-size:14px; color:#4b5563;"></p>
        </div>
      </section>

      <h2 class="section-subtitle">Chi tiết tiến độ theo từng môn học</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Môn học</th>
              <th style="width:110px;">Tổng số</th>
              <th style="width:130px;">Đã hoàn thành</th>
              <th style="width:130px;">Đang thực hiện</th>
              <th style="width:130px;">Chưa thực hiện</th>
              <th style="width:130px;">Tỷ lệ hoàn thành</th>
            </tr>
          </thead>
          <tbody id="stat-subject-tbody"></tbody>
        </table>
      </div>
    </div>

    <div class="page-footer-bar page-footer-bar--end">
      <button type="button" class="btn btn-back" data-back-home>
        <span aria-hidden="true">&#9664;</span> Về trang chủ
      </button>
    </div>
  </main>

<?php include 'includes/footer.php' ?>
