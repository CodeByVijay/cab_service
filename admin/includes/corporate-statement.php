<?php $identity=company_settings($db,'identity'); ?>
<h1><?php echo e($identity['business_name'] ?? $site['business_name']); ?></h1>
<h2>Corporate Account Statement — Not a Tax Invoice</h2>
<p><?php echo e($account['company_legal_name'] ?: $account['name']); ?><br><?php echo nl2br(e($account['billing_address'] ?? '')); ?></p>
<p><?php echo e($from.' to '.$to.' · '.$site['currency_code']); ?></p>
<p>Opening balance: <?php echo e(billing_amount($statement['opening'],$site['currency_code'])); ?></p>
<div class="adm-table-wrap"><table class="adm-table" width="100%" cellpadding="6" cellspacing="0" border="1"><thead><tr><th>Date</th><th>Transaction</th><th>Debit / (Credit)</th><th>Balance</th></tr></thead><tbody>
<?php foreach ($statement['transactions'] as $event): ?><tr><td><?php echo e(crm_local($event['at'])); ?></td><td><?php echo e($event['label']); ?></td><td><?php echo e(billing_amount($event['amount'],$site['currency_code'])); ?></td><td><?php echo e(billing_amount($event['balance'],$site['currency_code'])); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p><strong>Closing balance: <?php echo e(billing_amount($statement['closing'],$site['currency_code'])); ?></strong></p>
<p>Payments post on verification dates; reversals and refunds post on their actual processing dates. Unallocated advances are included in the account balance. Confirmed unbilled bookings are shown separately in credit exposure.</p>
