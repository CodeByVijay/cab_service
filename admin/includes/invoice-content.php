<?php
$fare = $invoiceDetails['fare'];
$currency = $row['currency'];
$company = $invoiceDetails['company'];
$customer = $invoiceDetails['customer'];
$trip = $invoiceDetails['trip'];
$brandColor = $company['color'] ?? '#0F3D3E';
$isTax = !empty($invoiceDetails['tax_document']);
?>
<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid <?php echo e($brandColor); ?>;padding-bottom:10px;margin-bottom:12px;">
  <tr>
    <td width="58%" valign="top">
      <?php if (($document ?? '')==='print' && !empty($company['logo']['data'])): ?>
        <img style="max-width:150px;max-height:56px;display:block;margin-bottom:6px;" src="<?php echo e('data:'.$company['logo']['mime'].';base64,'.$company['logo']['data']); ?>" alt="<?php echo e($company['brand'] ?: $company['name']); ?>">
      <?php endif; ?>
      <div style="font-size:18px;font-weight:bold;color:<?php echo e($brandColor); ?>;"><?php echo e($company['brand'] ?: $company['name']); ?></div>
      <div style="font-size:10px;color:#4f5f5e;"><?php echo e($company['name']); ?></div>
    </td>
    <td width="42%" align="right" valign="top">
      <div style="font-size:16px;font-weight:bold;color:#182423;text-transform:uppercase;"><?php echo $isTax ? 'Tax Invoice' : 'Invoice'; ?></div>
      <div style="font-size:11px;font-weight:bold;color:<?php echo e($brandColor); ?>;"><?php echo e($row['number']); ?></div>
      <div style="font-size:9px;color:#4f5f5e;">Issued: <?php echo e($invoiceDetails['issue_date']); ?></div>
      <?php if (!empty($invoiceDetails['due_date'])): ?><div style="font-size:9px;">Payment due: <?php echo e($invoiceDetails['due_date']); ?></div><?php endif; ?>
      <?php if (!empty($row['cancelled_at'])): ?>
        <div style="font-size:9px;font-weight:bold;color:#8b1e1e;">STATUS: CANCELLED</div>
      <?php else: ?>
        <div style="font-size:9px;font-weight:bold;color:#1f5e3b;">STATUS: ISSUED</div>
      <?php endif; ?>
    </td>
  </tr>
</table>

<?php if (!empty($row['cancelled_at'])): ?>
  <table width="100%" cellpadding="6" cellspacing="0" style="background-color:#fdf2f2;border:1px solid #f2c6c6;margin-bottom:10px;">
    <tr><td style="font-size:9px;color:#7f1d1d;"><strong>Invoice Cancelled:</strong> <?php echo e($row['cancellation_reason']); ?> (<?php echo e(crm_local($row['cancelled_at'])); ?>)</td></tr>
  </table>
<?php endif; ?>

<table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #d9e2e1;margin-bottom:10px;">
  <tr>
    <td width="50%" valign="top" style="border-right:1px solid #d9e2e1;">
      <div style="font-size:8px;font-weight:bold;color:#5a6b6a;text-transform:uppercase;">Issued By</div>
      <div style="font-size:10px;font-weight:bold;color:#182423;"><?php echo e($company['name']); ?></div>
      <div style="font-size:9px;color:#334140;"><?php echo nl2br(e($company['address'])); ?></div>
      <?php foreach (['email'=>'Email','phone'=>'Phone','state'=>'State'] as $key=>$label): if (!empty($company[$key])): ?>
        <div style="font-size:9px;color:#334140;"><strong><?php echo e($label); ?>:</strong> <?php echo e($company[$key]); ?></div>
      <?php endif; endforeach; ?>
      <?php if (!empty($company['gstin'])): ?><div style="font-size:9px;color:#182423;"><strong>GSTIN:</strong> <?php echo e($company['gstin']); ?></div><?php endif; ?>
    </td>
    <td width="50%" valign="top">
      <div style="font-size:8px;font-weight:bold;color:#5a6b6a;text-transform:uppercase;">Bill To</div>
      <div style="font-size:10px;font-weight:bold;color:#182423;"><?php echo e($customer['name']); ?></div>
      <?php if (!empty($customer['company_name'])): ?><div style="font-size:9px;font-weight:bold;color:#182423;"><?php echo e($customer['company_name']); ?></div><?php endif; ?>
      <?php if (!empty($customer['address'])): ?><div style="font-size:9px;color:#334140;"><?php echo nl2br(e($customer['address'])); ?></div><?php endif; ?>
      <?php foreach (['email'=>'Email','phone'=>'Phone'] as $key=>$label): if (!empty($customer[$key])): ?>
        <div style="font-size:9px;color:#334140;"><strong><?php echo e($label); ?>:</strong> <?php echo e($customer[$key]); ?></div>
      <?php endif; endforeach; ?>
      <?php if (!empty($invoiceDetails['billing_state'])): ?><div style="font-size:9px;color:#334140;"><strong>Billing State:</strong> <?php echo e($invoiceDetails['billing_state']); ?></div><?php endif; ?>
      <?php if (!empty($customer['gstin'])): ?><div style="font-size:9px;color:#182423;"><strong>GSTIN:</strong> <?php echo e($customer['gstin']); ?></div><?php endif; ?>
      <?php foreach (['employee_name'=>'Employee','employee_id'=>'Employee ID','department'=>'Department','cost_centre'=>'Cost Centre','po_number'=>'PO / Ref','project_reference'=>'Project / Ref','booking_reference'=>'Corporate booking ref','authorized_contact'=>'Authorized contact'] as $key=>$label):
        if (!empty($customer[$key])): ?>
          <div style="font-size:9px;color:#334140;"><strong><?php echo e($label); ?>:</strong> <?php echo e($customer[$key]); ?></div>
      <?php endif; endforeach; ?>
    </td>
  </tr>
</table>

<table width="100%" cellpadding="5" cellspacing="0" style="background-color:#f6f9f9;border:1px solid #d9e2e1;margin-bottom:10px;font-size:9px;">
  <tr>
    <td width="50%"><strong>Booking Ref:</strong> <?php echo e($trip['reference']); ?><br><strong>Service:</strong> <?php echo e($trip['service']); ?>
      <?php if (!empty($trip['package'])): ?><br><strong>Package:</strong> <?php echo e($trip['package']); ?><?php endif; ?>
      <?php if (!empty($trip['quotation'])): ?><br><strong>Quotation Ref:</strong> <?php echo e($trip['quotation']); ?><?php endif; ?>
    </td>
    <td width="50%"><strong>Pickup:</strong> <?php echo e($trip['pickup_at']); ?><br><?php echo e($trip['pickup']); ?>
      <br><strong>Completed:</strong> <?php echo e($trip['ended_at'].(!empty($trip['drop']) ? ' · '.$trip['drop'] : '')); ?>
    </td>
  </tr>
  <?php if (!empty($invoiceDetails['place']) || !empty($company['sac']) || !empty($invoiceDetails['exemption'])): ?>
  <tr>
    <td colspan="2" style="border-top:1px solid #d9e2e1;">
      <?php if (!empty($invoiceDetails['place'])): ?><strong>Place of Supply:</strong> <?php echo e($invoiceDetails['place']); ?> &nbsp; <?php endif; ?>
      <?php if (!empty($company['sac'])): ?><strong>SAC:</strong> <?php echo e($company['sac']); ?> &nbsp; <?php endif; ?>
      <?php if (!empty($invoiceDetails['exemption'])): ?><strong>Exemption:</strong> <?php echo e($invoiceDetails['exemption']); ?><?php endif; ?>
    </td>
  </tr>
  <?php endif; ?>
</table>

<?php if (count($invoiceDetails['trips'] ?? [])>1): ?>
<h3 style="font-size:11px;">Consolidated Trip Breakdown</h3>
<p style="font-size:9px;">Billing period: <?php echo e(($invoiceDetails['period_start'] ?? '').' to '.($invoiceDetails['period_end'] ?? '')); ?></p>
<table width="100%" cellpadding="5" cellspacing="0" border="1" style="font-size:8px;"><thead><tr><th>Trip / Date / Route</th><th>Corporate References</th><th>Total / Included Tax</th></tr></thead><tbody>
<?php foreach ($invoiceDetails['trips'] as $item): ?><tr><td><?php echo e($item['reference'].' · '.$item['service']); ?><br><?php echo e($item['pickup_at'].' → '.$item['ended_at']); ?><br><?php echo e($item['pickup'].' → '.$item['drop']); ?></td><td>
<?php foreach (corporate_booking_fields() as $key=>$label): if (!empty($item['details'][$key])): ?><?php echo e($label.': '.$item['details'][$key]); ?><br><?php endif; endforeach; ?>
</td><td><?php echo e(billing_amount($item['fare']['total'],$currency)); ?><?php foreach ($item['fare']['tax'] as $label=>$amount): ?><br><?php echo e($label.': '.pricing_money($amount)); ?><?php endforeach; ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>

<table class="billing-items" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;border:1px solid #d9e2e1;margin-bottom:10px;">
  <thead>
    <tr style="background-color:#edf3f2;">
      <th width="72%" align="left" style="font-size:9px;border-bottom:1px solid #b9c9c7;">Description</th>
      <th width="28%" align="right" style="font-size:9px;border-bottom:1px solid #b9c9c7;">Amount (<?php echo e($currency); ?>)</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($fare['lines'] as $line): ?>
      <tr>
        <td style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e($line['label']); ?></td>
        <td align="right" style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e(pricing_money($line['amount'])); ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!empty($fare['discount'])): ?>
      <tr>
        <td style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e('Discount · '.$fare['discount_name']); ?></td>
        <td align="right" style="font-size:9px;border-bottom:1px solid #e6eceb;">−<?php echo e(pricing_money($fare['discount'])); ?></td>
      </tr>
    <?php endif; ?>
    <?php if (!empty($fare['tax'])): ?>
      <tr>
        <td style="font-size:9px;border-bottom:1px solid #e6eceb;">Taxable value (before included taxes)</td>
        <td align="right" style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e(pricing_money($fare['before_tax'])); ?></td>
      </tr>
      <?php foreach ($fare['tax'] as $label=>$amount): ?>
        <tr>
          <td style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e($label.' (included)'); ?></td>
          <td align="right" style="font-size:9px;border-bottom:1px solid #e6eceb;"><?php echo e(pricing_money($amount)); ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    <tr style="background-color:#edf3f2;">
      <td style="font-size:10px;font-weight:bold;border-top:1px solid #b9c9c7;">Invoice Total (<?php echo e($currency); ?>)</td>
      <td align="right" style="font-size:10px;font-weight:bold;border-top:1px solid #b9c9c7;"><?php echo e(pricing_money($fare['total'])); ?></td>
    </tr>
    <tr>
      <td style="font-size:9px;color:#4f5f5e;border-top:1px solid #e6eceb;">Net Verified Payments at Issue</td>
      <td align="right" style="font-size:9px;color:#4f5f5e;border-top:1px solid #e6eceb;"><?php echo e(pricing_money($invoiceDetails['summary']['net'])); ?></td>
    </tr>
    <tr>
      <td style="font-size:9px;font-weight:bold;color:#182423;">Outstanding Balance at Issue</td>
      <td align="right" style="font-size:9px;font-weight:bold;color:#182423;"><?php echo e(pricing_money($invoiceDetails['summary']['outstanding'])); ?></td>
    </tr>
  </tbody>
</table>

<?php if (!empty($invoiceDetails['terms'])): ?>
  <div style="font-size:8.5px;color:#4f5f5e;margin-bottom:8px;"><strong>Terms &amp; Conditions:</strong><br><?php echo nl2br(e($invoiceDetails['terms'])); ?></div>
<?php endif; ?>
<table width="100%" cellpadding="5" cellspacing="0" style="border-top:1px solid #d9e2e1;font-size:8px;color:#5a6b6a;">
  <tr>
    <td width="65%">Computer-generated <?php echo $isTax ? 'tax invoice' : 'invoice'; ?> issued by <?php echo e($company['name']); ?>.
      <?php if (!empty($company['phone']) || !empty($company['email'])): ?><br>Support: <?php echo e(trim(($company['phone'] ?? '').' '.($company['email'] ?? ''))); ?><?php endif; ?>
    </td>
    <td width="35%" align="right">Authorized document<br><em>Immutable snapshot record</em></td>
  </tr>
</table>
