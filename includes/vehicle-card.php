<?php
/**
 * Reusable vehicle card. Expects $vehicle from the configured fleet.
 */
?>
<article class="vehicle-card">
  <div class="vehicle-photo">
    <img src="<?php echo e(asset_url($vehicle['image'])); ?>"
         alt="<?php echo e('Illustrative ' . $vehicle['name']); ?>"
         width="1000" height="625" loading="lazy" decoding="async">
    <span class="vehicle-ac">
      <i data-lucide="snowflake" aria-hidden="true"></i> <?php echo !empty($vehicle['ac']) ? 'AC' : 'Non-AC'; ?>
    </span>
    <span class="vehicle-stage-tag"><?php echo e((string) $vehicle['passengers']); ?> Seater</span>
  </div>
  <div class="vehicle-content">
    <div class="vehicle-heading">
      <h3><?php echo e($vehicle['name']); ?></h3>
      <div class="vehicle-fare"><small>Sample fare from</small><strong><?php echo e(format_price($vehicle['starting_fare'])); ?></strong></div>
    </div>
    <p class="vehicle-models">Example models · <?php echo e($vehicle['models']); ?></p>
    <div class="vehicle-specs">
      <span><i data-lucide="users"></i><?php echo e((string) $vehicle['passengers']); ?> seats</span>
      <span><i data-lucide="briefcase"></i><?php echo e((string) $vehicle['luggage']); ?> bags</span>
    </div>
    <p class="vehicle-trips"><?php echo e(implode(' · ', array_slice($vehicle['trip_types'], 0, 3))); ?></p>
    <div class="vehicle-actions">
      <a class="btn-primary" href="<?php echo e(page_url('search-results.php?service=one_way&category=' . urlencode($vehicle['id']))); ?>">Book now <i data-lucide="arrow-right"></i></a>
      <a class="text-action" href="<?php echo e(page_url('vehicle-details.php?id=' . urlencode($vehicle['id']))); ?>">Details <i data-lucide="arrow-up-right"></i></a>
    </div>
  </div>
</article>
