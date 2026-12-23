<?php /** Phần đầu của các trang chưa đăng nhập (Đăng nhập, Đăng ký, Đặt lại mật khẩu). */ ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= e($_SESSION['csrf']) ?>" />
  <meta name="referrer" content="no-referrer" />
  <title><?= e($title) ?> – SSTMS</title>
  <link rel="icon" href="assets/img/icon.ico" />
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="page-auth">
  <header class="auth-header">
    <a class="sstms-brand" href="dang-nhap.php">
      <img class="sstms-brand__logo" src="assets/img/logo-sstms.svg" alt="Logo SSTMS" />
      <span class="sstms-brand__title">Student Study Time<br />Management System - SSTMS</span>
    </a>
  </header>

