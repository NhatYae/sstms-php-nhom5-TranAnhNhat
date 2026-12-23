<?php
// Trang chủ sinh viên (SST-IF-000): tổng quan, thông báo của Khoa (UC-19), việc sắp đến hạn (UC-13)
require 'includes/init.php';

$user = require_page('student');
$term = get_applied_term($user['id']);
$dueTasks = get_tasks($user['id'], true);
$announcements = query('SELECT * FROM announcements WHERE active = 1 ORDER BY posted_date DESC, id DESC')->fetchAll();

$subjectCount = query('SELECT COUNT(*) FROM subjects WHERE user_id = ?', [$user['id']])->fetchColumn();
$taskCount = query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Đã hoàn thành'), 0) AS done FROM tasks WHERE user_id = ?",
    [$user['id']]
)->fetch();
$rate = $taskCount['total'] ? round($taskCount['done'] / $taskCount['total'] * 100) : 0;

$modules = [
    ['mon-hoc.php', 'Quản lý môn học', 'Thêm, sửa, xóa, tìm kiếm môn học và số tín chỉ.'],
    ['thoi-khoa-bieu.php', 'Thời khóa biểu', 'Xem lịch theo tuần hoặc ngày, tự kiểm tra trùng giờ.'],
    ['cong-viec.php', 'Công việc học tập', 'Thêm, lọc công việc và cập nhật trạng thái nhanh.'],
    ['ke-hoach.php', 'Kế hoạch học tập', 'Lập kế hoạch theo ngày, theo tuần và gắn với công việc.'],
    ['thong-ke.php', 'Thống kê tiến độ', 'Tỷ lệ hoàn thành theo môn học, tuần và tháng.'],
    ['nam-hoc-hoc-ky.php', 'Năm học – học kỳ', 'Chọn năm học và học kỳ đang áp dụng.'],
];

$title = 'Trang chủ';
$active = '';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <div>
        <h1 class="page-title">Xin chào, <?= e($user['full_name']) ?>!</h1>
        <p style="margin:4px 0 0; color:#4b5563; font-size:14.5px;">
          <?= e($term['semester_name'] ?? 'Chưa chọn học kỳ') ?> • Năm học <?= e($term['year_name'] ?? 'chưa chọn') ?>
          • Hôm nay: <?= format_date_vn(today()) ?>
        </p>
      </div>
      <a href="cong-viec.php" class="btn btn-primary">Quản lý công việc</a>
    </div>

    <section class="kpi-grid" aria-label="Tổng quan học tập">
      <div class="kpi-card">
        <div class="kpi-card__label">Môn học đang theo dõi</div>
        <div class="kpi-card__value"><?= $subjectCount ?></div>
      </div>
      <div class="kpi-card kpi-card--primary">
        <div class="kpi-card__label">Công việc chưa hoàn thành</div>
        <div class="kpi-card__value"><?= $taskCount['total'] - $taskCount['done'] ?></div>
      </div>
      <div class="kpi-card kpi-card--danger">
        <div class="kpi-card__label">Sắp đến hạn / Quá hạn</div>
        <div class="kpi-card__value"><?= count($dueTasks) ?></div>
      </div>
      <div class="kpi-card kpi-card--success">
        <div class="kpi-card__label">Tỷ lệ hoàn thành</div>
        <div class="kpi-card__value"><?= $rate ?>%</div>
      </div>
    </section>

    <section class="panel-card" style="margin-bottom:24px;" aria-labelledby="dash-due-heading">
      <div class="panel-card__header">
        <span id="dash-due-heading">Công việc sắp đến hạn và quá hạn</span>
        <a href="sap-den-han.php" class="btn btn-primary" style="min-height:32px; padding:4px 12px; font-size:13px;">Xem tất cả</a>
      </div>
      <div class="panel-card__body">
        <div class="table-wrap">
          <table class="data-table data-table--navy">
            <thead>
              <tr><th>Tên công việc</th><th>Môn học</th><th>Ngày đến hạn</th><th>Ưu tiên / Trạng thái</th></tr>
            </thead>
            <tbody>
              <?php if (!$dueTasks): ?>
                <tr><td colspan="4" class="empty-cell">Không có công việc sắp đến hạn</td></tr>
              <?php endif ?>
              <?php foreach (array_slice($dueTasks, 0, 5) as $t): ?>
                <tr class="<?= $t['isOverdue'] ? 'is-overdue' : '' ?>" style="cursor:default;">
                  <td><?= e($t['title']) ?></td>
                  <td><?= e($t['subjectName']) ?></td>
                  <td><?= format_date_vn($t['dueDate']) ?></td>
                  <td>
                    <?php if ($t['isOverdue']): ?>
                      <span class="status-overdue">QUÁ HẠN • Chưa xong</span>
                    <?php else: ?>
                      <?= e($t['priority']) ?> • <?= e($t['status']) ?>
                    <?php endif ?>
                  </td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="panel-card" style="margin-bottom:24px;" aria-labelledby="dash-ann-heading">
      <div class="panel-card__header"><span id="dash-ann-heading">Thông báo chung từ Khoa</span></div>
      <div class="panel-card__body">
        <?php if (!$announcements): ?>
          <p style="margin:0; color:#6b7280; font-style:italic;">Hiện chưa có thông báo mới từ Khoa.</p>
        <?php endif ?>
        <?php foreach ($announcements as $a): ?>
          <article class="announcement">
            <div class="announcement__head">
              <strong><?= e($a['title']) ?></strong>
              <span><?= format_date_vn($a['posted_date']) ?></span>
            </div>
            <p><?= nl2br(e($a['content'])) ?></p>
          </article>
        <?php endforeach ?>
      </div>
    </section>

    <h2 class="section-subtitle">Chức năng</h2>
    <section class="module-grid" aria-label="Truy cập nhanh chức năng">
      <?php foreach ($modules as [$href, $name, $desc]): ?>
        <a class="module-card" href="<?= $href ?>">
          <span class="module-card__title"><?= $name ?></span>
          <span class="module-card__desc"><?= $desc ?></span>
        </a>
      <?php endforeach ?>
    </section>
  </main>

<?php include 'includes/footer.php' ?>
