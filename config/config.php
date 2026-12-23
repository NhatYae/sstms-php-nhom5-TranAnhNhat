<?php
// Cấu hình kết nối MySQL – giá trị dưới đây đúng với XAMPP mặc định.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'sstms';
const DB_USER = 'root';
const DB_PASS = '';

// Địa chỉ gốc của trang web, dùng để tạo liên kết trong email đặt lại mật khẩu.
const APP_URL = 'http://localhost/sstms';
const MAIL_FROM = 'no-reply@sstms.local';

// true  = chạy trên máy cá nhân: hiện liên kết đặt lại mật khẩu ngay trên màn hình
//         (chỉ khi mở web từ chính máy này), vì XAMPP không gửi được email.
// false = gửi email thật bằng hàm mail() của PHP.
const DEMO_MODE = true;

date_default_timezone_set('Asia/Ho_Chi_Minh');
