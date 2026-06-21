<?php
$cafeName = get_setting($pdo, 'cafe_name', 'Cafe Name');
$cafePhone = get_setting($pdo, 'cafe_phone', '+977-9800000000');
$cafeAddress = get_setting($pdo, 'cafe_address', 'Thamel, Kathmandu');
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand"><span class="mark">☕</span> <?= htmlspecialchars($cafeName) ?></div>
        <p style="max-width:280px;margin-top:10px;">Slow coffee, honest food, and a table that's always warm.</p>
      </div>
      <div>
        <p style="color:#fff;font-weight:600;margin-bottom:6px;">Visit</p>
        <p><?= htmlspecialchars($cafeAddress) ?></p>
        <p><?= htmlspecialchars($cafePhone) ?></p>
      </div>
      <div>
        <p style="color:#fff;font-weight:600;margin-bottom:6px;">Hours</p>
        <p>Everyday — 7:00 AM to 9:00 PM</p>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($cafeName) ?>. All rights reserved.</span>
    </div>
  </div>
</footer>
</body>
</html>
