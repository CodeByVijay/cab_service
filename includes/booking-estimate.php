<?php
// Presentation shared by customer estimate cards and checkout.
?>
<dl class="grid grid-cols-2 gap-2 text-sm text-slate-700">
  <div><dt>Base fare</dt><dd><?php echo e($estimate['currency'].' '.$estimate['base_fare']); ?></dd></div>
  <div><dt>Included distance</dt><dd><?php echo e($estimate['included_km']); ?> km</dd></div>
  <?php if ($estimate['included_minutes']): ?><div><dt>Included time</dt><dd><?php echo e($estimate['included_hours']); ?> h</dd></div><?php endif; ?>
  <?php if ($estimate['billable_km']!==null): ?><div><dt>Estimated billable distance</dt><dd><?php echo e($estimate['billable_km']); ?> km</dd></div><?php endif; ?>
  <?php foreach ($estimate['charges'] as $item): ?><div><dt><?php echo e($item['name']); ?></dt><dd><?php echo e($item['amount']===null?'Included':$estimate['currency'].' '.$item['amount']); ?></dd></div><?php endforeach; ?>
  <?php if ($estimate['discount']): ?><div><dt><?php echo e($estimate['discount']['name']); ?></dt><dd>−<?php echo e($estimate['currency'].' '.$estimate['discount']['amount']); ?></dd></div><?php endif; ?>
</dl>
<?php if ($estimate['separate_charges']): ?>
  <p class="text-xs font-semibold mt-3">Payable separately or calculated after the trip</p>
  <ul class="text-xs text-slate-600"><?php foreach ($estimate['separate_charges'] as $item): ?><li><?php echo e($item['name'].' · '.(($item['treatment'] ?? '')==='separate' && isset($estimate['expense_responsibility'][$item['code']]) ? 'customer pays directly' : ($item['amount'] ?? 'amount pending'))); ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php foreach ($estimate['warnings'] as $warning): ?><p class="text-xs text-slate-600 mt-2"><?php echo e($warning); ?></p><?php endforeach; ?>
<?php if (isset($estimate['financial_terms'])): $advanceTerms=$estimate['financial_terms']['advance']; ?>
  <p>Required advance <?php echo e($estimate['currency'].' '.pricing_money($advanceTerms['required'])); ?>
    <?php if ($advanceTerms['required']): ?> · <?php echo e($advanceTerms['window_hours'] ? 'Due within '.$advanceTerms['window_hours'].' hours of acceptance or before pickup, whichever comes first' : 'Due before pickup'); ?><?php endif; ?>
  </p>
  <p><?php echo e(booking_policy_terms($estimate['financial_terms']['cancellation'],$estimate['currency'])); ?></p>
<?php endif; ?>
