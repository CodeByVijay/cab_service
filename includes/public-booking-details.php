<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <h2 class="text-xl font-bold"><?php echo e($record['reference']); ?></h2>
  <dl class="grid sm:grid-cols-2 gap-3 text-sm">
    <?php foreach ([
        'Service'=>booking_modes()[$record['service']],
        'Pickup'=>$record['pickup_label'] ?? $record['pickup_address'],
        'Destination'=>$record['drop_label'] ?? ($record['drop_address'] ?: 'As arranged'),
        'Schedule'=>crm_local($record['starts_at']),
        'Category'=>$record['category'],
        'Status'=>['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'][$record['status']],
        'Estimated Fare'=>$record['currency'].' '.$record['payable'],
    ] as $label=>$value): ?><div><dt class="text-slate-600"><?php echo e($label); ?></dt><dd class="font-semibold"><?php echo e($value); ?></dd></div><?php endforeach; ?>
    <?php if ($record['vehicle_name']): ?>
      <div><dt>Vehicle</dt><dd><?php echo e($record['vehicle_name'].' · '.$record['registration']); ?></dd></div>
      <div><dt>Driver</dt><dd><?php echo e($record['driver_name']); ?></dd></div>
    <?php endif; ?>
  </dl>
  <a class="text-sm underline" href="tel:<?php echo e($site['phone_raw']); ?>">Contact booking support</a>
</div>
