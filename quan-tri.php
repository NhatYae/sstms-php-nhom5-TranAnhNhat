<?php
// UC-15 đến UC-19 Quản trị
require 'includes/init.php';

$user = require_page('admin');
$title = 'Quản trị Khoa';
$active = ($_GET['muc'] ?? '') === 'dung-chung' ? 'dung-chung' : 'tai-khoan';
$script = 'quan-tri';
include 'includes/header.php';
?>
  <main class="sstms-main">
    <div class="page-top">
      <div>
        <h1 class="page-title">Bảng điều khiển Quản trị Khoa</h1>
        <p style="margin:4px 0 0; color:#4b5563; font-size:14.5px;">Quản lý tài khoản người dùng và thông tin dùng chung của hệ thống.</p>
      </div>
    </div>

    <!-- KPI tổng quan quản trị -->
    <section class="kpi-grid" aria-label="Thống kê tài khoản hệ thống">
      <div class="kpi-card">
        <div class="kpi-card__label">Tổng số tài khoản</div>
        <div class="kpi-card__value" id="adm-kpi-total">0</div>
      </div>
      <div class="kpi-card kpi-card--success">
        <div class="kpi-card__label">Đang hoạt động</div>
        <div class="kpi-card__value" id="adm-kpi-active">0</div>
      </div>
      <div class="kpi-card kpi-card--danger">
        <div class="kpi-card__label">Đang bị khóa</div>
        <div class="kpi-card__value" id="adm-kpi-locked">0</div>
      </div>
      <div class="kpi-card kpi-card--primary">
        <div class="kpi-card__label">Thông báo chung</div>
        <div class="kpi-card__value" id="adm-kpi-announcements">0</div>
      </div>
    </section>

    <!-- ================================================================
         MỤC 1: QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG (UC-16, UC-16.1, UC-17, UC-18)
         ================================================================ -->
    <?php if ($active === 'tai-khoan'): ?>
    <section id="section-users" aria-labelledby="users-heading">
      <div class="toolbar">
        <div class="toolbar__filters">
          <div class="search-box">
            <svg class="search-box__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="11" cy="11" r="7" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              type="search"
              id="user-search"
              class="search-box__input"
              placeholder="Tìm theo họ tên hoặc email..."
              aria-label="Tìm kiếm tài khoản theo họ tên hoặc email"
            />
          </div>

          <select id="user-filter-role" class="filter-select" aria-label="Lọc theo vai trò">
            <option value="">Vai trò: Tất cả</option>
            <option value="student">Sinh viên</option>
            <option value="admin">Khoa / Quản trị</option>
          </select>

          <select id="user-filter-status" class="filter-select" aria-label="Lọc theo trạng thái tài khoản">
            <option value="">Trạng thái: Tất cả</option>
            <option value="active">Đang hoạt động</option>
            <option value="locked">Đã khóa</option>
          </select>
        </div>

        <div class="btn-group">
          <button type="button" id="btn-user-detail" class="btn btn-blue">Xem chi tiết</button>
          <button type="button" id="btn-user-edit" class="btn btn-amber">Sửa thông tin</button>
          <button type="button" id="btn-user-toggle-lock" class="btn btn-danger">Khóa / Mở khóa</button>
        </div>
      </div>

      <h2 class="section-subtitle" id="users-heading">Danh sách tài khoản người dùng</h2>

      <div class="table-wrap">
        <table class="data-table" aria-label="Danh sách tài khoản người dùng">
          <thead>
            <tr>
              <th style="width:90px;">Mã TK</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th style="width:160px;">Vai trò</th>
              <th style="width:160px;">Trạng thái</th>
            </tr>
          </thead>
          <tbody id="user-tbody"></tbody>
        </table>
      </div>

      <!-- Phân trang (UC-16 Bước 2) -->
      <div class="page-footer-bar">
        <div id="user-page-info" style="font-size:14px; color:#4b5563;"></div>
        <div class="btn-group">
          <button type="button" id="btn-page-prev" class="btn btn-outline">&lsaquo; Trang trước</button>
          <button type="button" id="btn-page-next" class="btn btn-outline">Trang sau &rsaquo;</button>
        </div>
      </div>
    </section>

    <?php elseif (!$user['can_manage_shared_info']): // UC-19.1 ?>
      <div class="form-error-box is-visible" role="alert">Bạn không có quyền thực hiện chức năng này</div>
    <?php else: ?>
    <!-- ================================================================
         MỤC 2: THÔNG TIN DÙNG CHUNG (UC-19, UC-19.1)
         ================================================================ -->
    <section id="section-shared" aria-labelledby="shared-heading">
      <div>
        <div class="toolbar">
          <h2 class="section-subtitle" id="shared-heading" style="margin:0;">Thông báo dùng chung toàn hệ thống</h2>
          <div class="btn-group">
            <button type="button" id="btn-add-ann" class="btn btn-primary">Thêm thông báo</button>
            <button type="button" id="btn-edit-ann" class="btn btn-amber">Sửa</button>
            <button type="button" id="btn-del-ann" class="btn btn-danger">Xóa</button>
            <a href="nam-hoc-hoc-ky.php" class="btn btn-outline">Quản lý Năm học – Học kỳ</a>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" aria-label="Danh sách thông tin dùng chung">
            <thead>
              <tr>
                <th style="width:90px;">Mã</th>
                <th style="width:260px;">Tiêu đề thông báo</th>
                <th>Nội dung</th>
                <th style="width:120px;">Ngày đăng</th>
                <th style="width:130px;">Hiển thị</th>
              </tr>
            </thead>
            <tbody id="ann-tbody"></tbody>
          </table>
        </div>
      </div>
    </section>
    <?php endif ?>
  </main>

  <!-- Modal Xem chi tiết tài khoản (UC-16) -->
  <div id="user-detail-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="user-detail-title">
    <div class="modal-dialog modal-dialog--navy">
      <div class="modal-header">
        <h2 class="modal-title" id="user-detail-title">Chi tiết tài khoản</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>
      <div class="modal-body" id="user-detail-body"></div>
      <div class="modal-footer modal-footer--end">
        <button type="button" id="detail-open-edit-btn" class="btn btn-amber">Sửa thông tin</button>
        <button type="button" class="btn btn-neutral" data-close>Đóng</button>
      </div>
    </div>
  </div>

  <!-- Modal Sửa thông tin tài khoản (UC-17 & UC-03.1) -->
  <div id="user-edit-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="user-edit-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="user-edit-title">Cập nhật thông tin tài khoản</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>
      <form id="user-edit-form" novalidate>
        <div class="modal-body">
          <div id="user-edit-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="u-edit-name">Họ tên <span class="req">*</span></label>
            <input type="text" id="u-edit-name" name="fullName" class="form-control" />
          </div>

          <div class="form-group">
            <label class="form-label" for="u-edit-email">Email <span class="req">*</span></label>
            <input type="email" id="u-edit-email" name="email" class="form-control" />
          </div>

          <div class="form-group">
            <label class="form-label" for="u-edit-role">Vai trò <span class="req">*</span></label>
            <select id="u-edit-role" name="role" class="form-control">
              <option value="student">Sinh viên</option>
              <option value="admin">Khoa / Quản trị</option>
            </select>
          </div>

          <div class="form-group" id="u-edit-shared-group" style="margin-bottom:0;">
            <label class="status-checkbox-label">
              <input type="checkbox" name="canManageSharedInfo" />
              <span>Được quản lý thông tin dùng chung</span>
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

  <!-- Modal Thêm / Sửa Thông báo chung (UC-19) -->
  <div id="ann-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ann-modal-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="ann-modal-title">Thêm thông báo chung</h2>
        <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
      </div>
      <form id="ann-form" novalidate>
        <div class="modal-body">
          <div id="ann-form-error" class="form-error-box" role="alert"></div>

          <div class="form-group">
            <label class="form-label" for="ann-title">Tiêu đề <span class="req">*</span></label>
            <input type="text" id="ann-title" name="title" class="form-control" maxlength="200" placeholder="Nhập tiêu đề thông báo" />
          </div>

          <div class="form-group">
            <label class="form-label" for="ann-content">Nội dung <span class="req">*</span></label>
            <textarea id="ann-content" name="content" class="form-control" placeholder="Nhập nội dung thông báo chung cho sinh viên"></textarea>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="status-checkbox-label">
              <input type="checkbox" id="ann-active" name="active" checked />
              <span>Hiển thị trên trang chủ sinh viên</span>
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
