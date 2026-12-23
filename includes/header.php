<?php
/**
 * Phần đầu trang + thanh menu dùng chung.
 * Trang gọi file này cần đặt sẵn: $user (người đăng nhập), $title (tên trang), $active (mục menu đang mở).
 */
if ($user['role'] === 'admin') {
    $menu = [
        'tai-khoan'      => ['Quản lý tài khoản', 'quan-tri.php'],
        'dung-chung'     => ['Thông tin dùng chung', 'quan-tri.php?muc=dung-chung'],
        'nam-hoc-hoc-ky' => ['Năm học – học kỳ', 'nam-hoc-hoc-ky.php'],
    ];
    $alertCount = 0;
} else {
    $menu = [
        'mon-hoc'        => ['Môn học', 'mon-hoc.php'],
        'thoi-khoa-bieu' => ['Thời khóa biểu', 'thoi-khoa-bieu.php'],
        'cong-viec'      => ['Công việc', 'cong-viec.php'],
        'ke-hoach'       => ['Kế hoạch', 'ke-hoach.php'],
        'sap-den-han'    => ['Sắp đến hạn', 'sap-den-han.php'],
        'thong-ke'       => ['Thống kê', 'thong-ke.php'],
        'nam-hoc-hoc-ky' => ['Năm học – học kỳ', 'nam-hoc-hoc-ky.php'],
    ];
    $alertCount = count(get_tasks($user['id'], true));
}
$home = home_url($user);
$words = preg_split('/\s+/u', trim($user['full_name']));
$initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= e($_SESSION['csrf']) ?>" />
  <title><?= e($title) ?> – SSTMS</title>
  <link rel="icon" href="assets/img/icon.ico" />
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body data-today="<?= today() ?>" data-home="<?= $home ?>">
  <header class="sstms-header">
    <div class="sstms-header__inner">
      <a class="sstms-brand" href="<?= $home ?>" data-guard title="Về trang chủ SSTMS">
        <img class="sstms-brand__logo" src="assets/img/logo-sstms.svg" alt="Logo SSTMS" />
        <span class="sstms-brand__title">Student Study Time<br />Management System - SSTMS</span>
      </a>

      <nav class="sstms-nav" aria-label="Điều hướng chính">
        <?php foreach ($menu as $key => [$label, $href]): ?>
          <a class="sstms-nav__link<?= $key === $active ? ' is-active' : '' ?>" href="<?= $href ?>" data-guard<?= $key === $active ? ' aria-current="page"' : '' ?>><?= $label ?><?php if ($key === 'sap-den-han'): ?><span class="sstms-nav__badge" id="nav-alert-badge"<?= $alertCount ? '' : ' hidden' ?>><?= $alertCount ?></span><?php endif ?></a>
        <?php endforeach ?>
      </nav>

      <div class="sstms-user">
        <div class="sstms-user__avatar" aria-hidden="true"><?= e($initials) ?></div>
        <div class="sstms-user__info">
          <span class="sstms-user__name" title="<?= e($user['full_name']) ?>"><?= e($user['full_name']) ?></span>
          <button type="button" class="sstms-user__logout" id="logout-btn">Đăng xuất</button>
        </div>
      </div>
    </div>
  </header>

