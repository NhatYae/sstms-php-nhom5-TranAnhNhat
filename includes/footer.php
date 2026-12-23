<?php /** Cuối trang dùng chung; $script = tên file JavaScript riêng của trang (có thể bỏ trống). */ ?>

  <script src="assets/js/common.js"></script>
  <?php if (!empty($script)): ?>
  <script src="assets/js/pages/<?= $script ?>.js"></script>
  <?php endif ?>
</body>
</html>
