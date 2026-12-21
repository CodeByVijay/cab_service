<div class="service-booking-layout">
  <?php $default_service = $srv['key']; include __DIR__ . '/booking-form.php'; ?>
  <?php if (!empty($srv['image'])): ?>
    <div class="service-booking-image">
      <img src="<?php echo e(asset_url($srv['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
    </div>
  <?php endif; ?>
</div>
