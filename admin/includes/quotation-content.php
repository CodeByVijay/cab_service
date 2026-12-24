<?php

$offered = billing_minor($row['offered_fare']);
$standard = billing_minor($row['standard_fare']);
$advance = billing_minor($row['advance']);
$currency = $row['currency'];
$contact = $details['contact'];
$route = $details['labels'];
$special=$details['special'] ?? [];
$quantity=(int)($special['vehicle_count'] ?? 1)*count($special['dates'] ?? ['']);
?>
<h2><?php echo e('Quotation '.$row['reference']); ?></h2>
<p><?php echo e(ucfirst($row['status']==='issued' && $row['valid_until']<=gmdate('Y-m-d H:i:s') ? 'expired' : $row['status']).' · Valid until '.crm_local($row['valid_until'])); ?></p>
<table cellpadding="5">
  <tr><td width="44%">Customer</td><td width="56%"><?php echo e($contact['name']); ?></td></tr>
  <?php if (!empty($details['corporate_billing'])): $billing=$details['corporate_billing']; ?>
  <?php foreach (['company_legal_name'=>'Company legal name','gstin'=>'GSTIN','pan'=>'PAN','billing_address'=>'Billing address','accounts_email'=>'Accounts email','corporate_code'=>'Corporate code'] as $key=>$label): if (!empty($billing[$key])): ?><tr><td><?php echo e($label); ?></td><td><?php echo nl2br(e($billing[$key])); ?></td></tr><?php endif; endforeach; ?>
  <?php endif; ?>
  <tr><td>Service and vehicle</td><td><?php echo e($route['service'].' · '.$route['vehicle']); ?></td></tr>
  <tr><td>Pickup</td><td><?php echo e(str_replace('T',' ',$details['quote']['pickup_at']).' · '.$route['pickup']); ?></td></tr>
  <?php if (!empty($route['drop'])): ?><tr><td>Drop-off</td><td><?php echo e($route['drop']); ?></td></tr><?php endif; ?>
  <?php if (!empty($details['quote']['return_at'])): ?><tr><td>Return</td><td><?php echo e(str_replace('T',' ',$details['quote']['return_at'])); ?></td></tr><?php endif; ?>
  <?php if ($details['stops']): ?><tr><td>Itinerary stops</td><td><?php echo nl2br(e(implode("
",$details['stops']))); ?></td></tr><?php endif; ?>
  <tr><td>Standard fare</td><td><?php echo ($details['has_standard'] ?? true) ? e(billing_amount($standard,$currency)) : 'Custom quote required'; ?></td></tr>
  <?php if (($details['has_standard'] ?? true) && $standard!==$offered): ?><tr><td>Price difference</td><td><?php echo e(billing_amount($offered-$standard,$currency)); ?></td></tr><?php endif; ?>
  <?php if ($special): ?><tr><td>Special service</td><td><?php echo e($special['label']); ?></td></tr>
  <tr><td>Trip requirements</td><td><?php echo nl2br(e($special['requirements'])); ?></td></tr>
  <?php if ($special['train']): ?><tr><td>Train reference</td><td><?php echo e($special['train']); ?></td></tr><?php endif; ?>
  <?php if ($special['school_requirements']): ?><tr><td>School transport requirements</td><td><?php echo nl2br(e($special['school_requirements'])); ?></td></tr><?php endif; ?>
  <?php if ($special['type']==='emergency'): ?><tr><td>Availability</td><td>Subject to confirmation and dispatch availability.</td></tr><?php endif; ?>
  <?php endif; ?>
  <tr><td><strong><?php echo $quantity>1 ? 'Offered fare per linked booking' : 'Offered fare'; ?></strong></td><td><strong><?php echo e(billing_amount($offered,$currency)); ?></strong></td></tr>
  <tr><td>Required advance</td><td><?php echo e(billing_amount($advance,$currency)); ?></td></tr>
  <tr><td>Estimated balance after advance</td><td><?php echo e(billing_amount($offered-$advance,$currency)); ?></td></tr>
  <?php if ($quantity>1): ?>
    <tr><td>Linked bookings</td><td><?php echo e($quantity.' · '.implode(', ',$special['dates'])); ?></td></tr>
    <tr><td>Total offered fare</td><td><?php echo e(billing_amount($offered*$quantity,$currency)); ?></td></tr>
    <tr><td>Total advance</td><td><?php echo e(billing_amount($advance*$quantity,$currency)); ?></td></tr>
  <?php endif; ?>
</table>
<h3>Terms and inclusions</h3>
<p><?php echo nl2br(e($details['terms'])); ?></p>
<?php $included=array_filter($details['estimate']['charges'] ?? [],static function (array $line): bool {return ($line['treatment'] ?? '')==='included';});
if ($included): ?><p>Included in quote <?php echo e(implode(' · ',array_column($included,'name'))); ?></p><?php endif; ?>
<?php if (!empty($details['estimate']['expense_responsibility'])): ?>
  <h3>Expense responsibilities</h3>
  <ul><?php foreach ($details['estimate']['expense_responsibility'] as $expense): ?>
    <li><?php echo e($expense['name'].' · '.(['included'=>'Included','direct'=>'Customer pays directly',
      'actual'=>'Operator bills approved actual expense','fixed'=>'Fixed charge included in quoted total','na'=>'Not applicable'][$expense['treatment']])); ?></li>
  <?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!empty($details['estimate']['separate_charges'])): ?>
  <h3>Separate or after-trip charges</h3>
  <ul><?php foreach ($details['estimate']['separate_charges'] as $charge): ?>
    <li><?php echo e($charge['name'].($charge['amount']!==null ? ' · '.$currency.' '.$charge['amount'] : '')); ?></li>
  <?php endforeach; ?></ul>
<?php endif; ?>
<?php if (isset($details['financial_terms'])): $termsAdvance=$details['financial_terms']['advance']; ?>
  <?php if ($termsAdvance['required']): ?><p><?php echo e($termsAdvance['window_hours']
      ? 'Advance due within '.$termsAdvance['window_hours'].' hours of acceptance or before pickup, whichever comes first.'
      : 'Advance due before pickup.'); ?></p><?php endif; ?>
  <p><?php echo e(booking_policy_terms($details['financial_terms']['cancellation'],$currency)); ?></p>
<?php endif; ?>
