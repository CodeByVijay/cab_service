<?php
/**
 * Reusable vehicle card. Expects $vehicle from the configured fleet.
 */
?>
<article class="vehicle-card">
  <div class="vehicle-photo">
    <?php if ($vehicle['image']): ?><img src="<?php echo e(asset_url($vehicle['image'])); ?>"
         alt="<?php echo e($vehicle['name']); ?>"
         width="1000" height="625" loading="lazy" decoding="async">
    <?php else: ?><div class="cms-vehicle-fallback" aria-hidden="true"><i data-lucide="car-front"></i></div><?php endif; ?>
    <span class="vehicle-stage-tag"><?php echo e((string) $vehicle['passengers']); ?> Seater</span>
  </div>
  <div class="vehicle-content">
    <div class="vehicle-heading">
      <h3><?php echo e($vehicle['name']); ?></h3>
    </div>
    <?php if ($vehicle['description']): ?><p class="vehicle-models"><?php echo e($vehicle['description']); ?></p><?php endif; ?>
    <div class="vehicle-specs">
      <span><i data-lucide="users"></i><?php echo e((string) $vehicle['passengers']); ?> seats</span>
      <span><i data-lucide="briefcase"></i><?php echo e((string) $vehicle['luggage']); ?> bags</span>
    </div>
    <div class="vehicle-actions">
      <a class="btn-primary" href="<?php echo e(page_url('index.php#booking-widget')); ?>">Check fares <i data-lucide="arrow-right"></i></a>
      <a class="text-action" href="<?php echo e(page_url('vehicle-details.php?id=' . urlencode($vehicle['id']))); ?>">Details <i data-lucide="arrow-up-right"></i></a>
    </div>
  </div>
</article>
