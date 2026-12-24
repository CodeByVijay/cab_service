<?php
$fare = $invoiceDetails['fare'];
$currency = $row['currency'];
$company = $invoiceDetails['company'];
$customer = $invoiceDetails['customer'];
$trip = $invoiceDetails['trip'];
?>
<?php if (($document ?? '')==='print' && !empty($company['logo']['data'])): ?>
  <img style="max-width:160px;max-height:72px" src="<?php echo e('data:'.$company['logo']['mime'].';base64,'.$company['logo']['data']); ?>" alt="">
<?php endif; ?>
<h1 style="color:<?php echo e($company['color'] ?? '#0B2B2E'); ?>"><?php echo e($company['brand'] ?: $company['name']); ?></h1>
<h2><?php echo !empty($invoiceDetails['tax_document']) ? 'Tax Invoice' : 'Invoice'; ?> <?php echo e($row['number']); ?></h2>
<p>Issued <?php echo e($invoiceDetails['issue_date']); ?><?php if ($row['cancelled_at']): ?> · <strong>Cancelled</strong> · <?php echo e($row['cancellation_reason']); ?><?php endif; ?></p>
<table cellpadding="5"><tr>
  <td width="50%"><strong>Issued by</strong><br><?php echo e($company['name']); ?><br><?php echo nl2br(e($company['address'])); ?>
    <?php foreach (['email','phone','state'] as $key): if ($company[$key]): ?><br><?php echo e($company[$key]); ?><?php endif; endforeach; ?>
    <?php if ($company['gstin']): ?><br>GSTIN <?php echo e($company['gstin']); ?><?php endif; ?>
  </td>
  <td width="50%"><strong>Bill to</strong><br><?php echo e($customer['name']); ?><br><?php echo nl2br(e($customer['address'])); ?>
    <?php foreach (['email','phone'] as $key): if ($customer[$key]): ?><br><?php echo e($customer[$key]); ?><?php endif; endforeach; ?>
    <?php if (!empty($invoiceDetails['billing_state'])): ?><br>Billing state <?php echo e($invoiceDetails['billing_state']); ?><?php endif; ?>
    <?php if ($customer['gstin']): ?><br>GSTIN <?php echo e($customer['gstin']); ?><?php endif; ?>
  </td>
</tr></table>
<p><strong><?php echo e($trip['service'].' · '.$trip['reference']); ?></strong><br>
  Pickup <?php echo e($trip['pickup_at'].' · '.$trip['pickup']); ?><br>
  Completed <?php echo e($trip['ended_at'].($trip['drop'] ? ' · '.$trip['drop'] : '')); ?>
  <?php if (!empty($trip['package'])): ?><br>Package <?php echo e($trip['package']); ?><?php endif; ?>
  <?php if (!empty($trip['quotation'])): ?><br>Agreed quotation <?php echo e($trip['quotation']); ?><?php endif; ?>
  <?php if (isset($trip['agreed_fare'])): ?><br>Agreed fare <?php echo e($currency.' '.$trip['agreed_fare']); ?><?php endif; ?>
  <?php if (!empty($invoiceDetails['exemption'])): ?><br>Exemption <?php echo e($invoiceDetails['exemption']); ?><?php endif; ?>
  <?php if ($invoiceDetails['place']): ?><br>Place of supply <?php echo e($invoiceDetails['place']); ?><?php endif; ?>
  <?php if ($company['sac']): ?><br>Service classification <?php echo e($company['sac']); ?><?php endif; ?>
</p>
<table class="billing-items" cellpadding="5">
  <thead><tr style="background-color:#edf3f2;"><th width="72%" align="left">Description</th><th width="28%" align="right"><?php echo e($currency); ?></th></tr></thead>
  <tbody>
    <?php foreach ($fare['lines'] as $line): ?><tr><td><?php echo e($line['label']); ?></td><td align="right"><?php echo e(pricing_money($line['amount'])); ?></td></tr><?php endforeach; ?>
    <?php if ($fare['discount']): ?><tr><td><?php echo e('Discount · '.$fare['discount_name']); ?></td><td align="right">−<?php echo e(pricing_money($fare['discount'])); ?></td></tr><?php endif; ?>
    <?php if ($fare['tax']): ?>
      <tr><td>Subtotal before included taxes</td><td align="right"><?php echo e(pricing_money($fare['before_tax'])); ?></td></tr>
      <?php foreach ($fare['tax'] as $label=>$amount): ?><tr><td><?php echo e($label.' included'); ?></td><td align="right"><?php echo e(pricing_money($amount)); ?></td></tr><?php endforeach; ?>
    <?php endif; ?>
    <tr><td><strong>Invoice total</strong></td><td align="right"><strong><?php echo e(pricing_money($fare['total'])); ?></strong></td></tr>
    <tr><td>Net received at issue</td><td align="right"><?php echo e(pricing_money($invoiceDetails['summary']['net'])); ?></td></tr>
    <tr><td>Outstanding at issue</td><td align="right"><?php echo e(pricing_money($invoiceDetails['summary']['outstanding'])); ?></td></tr>
  </tbody>
</table>
<?php if ($invoiceDetails['terms']): ?><p><?php echo nl2br(e($invoiceDetails['terms'])); ?></p><?php endif; ?>
