<?php
require_once __DIR__.'/billing-fields.php';

$receiptNames = ['advance'=>'Advance Payment Receipt','partial'=>'Partial Payment Receipt',
    'full'=>'Full Payment Receipt','final'=>'Final Balance Receipt'];
if ($billingKind==='invoice') {
    $title = $document==='correction' ? 'Invoice Correction '.$row['number'] : $row['number'];
    $invoiceDetails = json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
} elseif ($billingKind==='refund') {
    $title='Refund Acknowledgment '.$row['id'];
} else {
    $title=($receiptNames[$row['purpose']] ?? 'Payment Receipt').' #'.$row['id'];
}
$receiptCorporate=null;$receiptReferences=[];
if ($billingKind==='payment') {
    $receiptBooking=booking_detail($db,(int)$row['booking_id']);
    $receiptCorporate=json_decode($receiptBooking['corporate_snapshot'] ?? 'null',true);
    $receiptReferences=json_decode($receiptBooking['corporate_details'] ?? 'null',true) ?: [];
    if ($receiptCorporate) {$row['customer_name']=$receiptCorporate['company_legal_name'] ?: $receiptCorporate['name'];}
}
$identity = company_settings($db,'identity');
$creator = $invoiceDetails['company']['brand'] ?? $identity['business_name'] ?? $site['business_name'];
$brandColor = $invoiceDetails['company']['color'] ?? ($site['colors']['primary'] ?? '#0F3D3E');
$companyLegal = $invoiceDetails['company']['name'] ?? ($identity['legal_name'] ?? $site['business_name']);
ob_start();
if ($billingKind==='invoice' && $document!=='correction') {
    require __DIR__.'/invoice-content.php';
} else {
    ?>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid <?php echo e($brandColor); ?>;padding-bottom:10px;margin-bottom:12px;">
      <tr>
        <td width="58%" valign="top">
          <div style="font-size:18px;font-weight:bold;color:<?php echo e($brandColor); ?>;"><?php echo e($creator ?: $companyLegal); ?></div>
          <div style="font-size:9px;color:#4f5f5e;"><?php echo e($companyLegal); ?></div>
        </td>
        <td width="42%" align="right" valign="top">
          <div style="font-size:14px;font-weight:bold;color:#182423;"><?php echo e($title); ?></div>
          <div style="font-size:9px;color:#4f5f5e;">Booking Ref: <?php echo e($row['booking_reference']); ?></div>
        </td>
      </tr>
    </table>
    <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;border:1px solid #d9e2e1;margin-bottom:12px;font-size:9.5px;">
      <tr style="background-color:#f6f9f9;"><td width="40%" style="border-bottom:1px solid #e6eceb;"><strong>Received From / Customer</strong></td><td width="60%" style="border-bottom:1px solid #e6eceb;"><?php echo e($billingKind==='invoice' ? $invoiceDetails['customer']['name'] : $row['customer_name']); ?></td></tr>
      <?php if ($receiptCorporate): foreach (['gstin'=>'GSTIN','billing_address'=>'Billing address','corporate_code'=>'Corporate code'] as $key=>$label): if (!empty($receiptCorporate[$key])): ?><tr><td><?php echo e($label); ?></td><td><?php echo nl2br(e($receiptCorporate[$key])); ?></td></tr><?php endif; endforeach; ?>
      <?php foreach (corporate_booking_fields() as $key=>$label): if (!empty($receiptReferences[$key])): ?><tr><td><?php echo e($label); ?></td><td><?php echo e($receiptReferences[$key]); ?></td></tr><?php endif; endforeach; endif; ?>
      <?php if ($billingKind==='invoice'): ?>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Original Invoice No.</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($row['number']); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Original Invoice Total</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($row['currency'].' '.$row['total']); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Cancelled At</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(crm_local($row['cancelled_at'])); ?></td></tr>
        <tr><td><strong>Reason</strong></td><td><?php echo e($row['cancellation_reason']); ?></td></tr>
      <?php elseif ($billingKind==='refund'): ?>
        <tr style="background-color:#edf3f2;"><td style="border-bottom:1px solid #e6eceb;"><strong>Refund Amount Processed</strong></td><td style="border-bottom:1px solid #e6eceb;"><strong><?php echo e($row['currency'].' '.$row['amount']); ?></strong></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Processed Date</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(crm_local($row['processed_at'])); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Original Payment</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($row['payment_reference'] ?: 'Receipt #'.$row['payment_id']); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Method</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(billing_methods()[$row['method']] ?? $row['method']); ?></td></tr>
        <?php $cancellation=json_decode($row['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR); ?>
        <?php if ($cancellation): ?><tr><td style="border-bottom:1px solid #e6eceb;"><strong>Cancellation Charge</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(billing_amount($cancellation['fee'],$row['currency'])); ?></td></tr><?php endif; ?>
        <?php if (!empty($row['reference'])): ?><tr><td><strong>Refund Reference</strong></td><td><?php echo e($row['reference']); ?></td></tr><?php endif; ?>
      <?php else: ?>
        <tr style="background-color:#edf3f2;"><td style="border-bottom:1px solid #e6eceb;"><strong>Verified Payment Amount</strong></td><td style="border-bottom:1px solid #e6eceb;"><strong><?php echo e($row['currency'].' '.$row['amount']); ?></strong></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Payment Purpose</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(ucfirst($row['purpose'])); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Payment Method</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(billing_methods()[$row['method']] ?? $row['method']); ?></td></tr>
        <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Verified / Received Date</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(crm_local($row['credited_at'] ?? $row['paid_at'])); ?></td></tr>
        <?php if (!empty($row['reference'])): ?><tr><td style="border-bottom:1px solid #e6eceb;"><strong>Transaction Reference</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($row['reference']); ?></td></tr><?php endif; ?>
        <tr><td><strong>Verification Status</strong></td><td><strong>Verified</strong></td></tr>
      <?php endif; ?>
    </table>
    <?php if ($billingKind==='payment'): ?>
      <p style="font-size:8.5px;color:#4f5f5e;border-top:1px solid #d9e2e1;padding-top:8px;">This payment receipt acknowledges receipt of verified payment only and is <strong>not a tax invoice</strong>. Please retain for reimbursement and accounting records.</p>
    <?php endif; ?>
    <?php
}
$content = ob_get_clean();
if (in_array($document,['pdf','correction'],true)) {
    require_once __DIR__.'/../../app/pdf.php';
    $pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->SetTitle($title);
    $pdf->SetCreator($creator ?: $companyLegal);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(true);
    $pdf->SetFooterMargin(10);
    $pdf->SetMargins(13,14,13);
    $pdf->SetAutoPageBreak(true,17);
    $pdf->SetFont('dejavusans','',9);
    $pdf->AddPage();
    if (($invoiceDetails['company']['logo']['mime'] ?? '')==='image/jpeg') {
        $pdf->Image('@'.base64_decode($invoiceDetails['company']['logo']['data']),13,14,32,0,'JPEG','','',false,150,'',false,false,0,'CM');
        $pdf->SetY(28);
    }
    $pdf->writeHTML($content,true,false,true,false,'');
    $pdfFilename = preg_replace('/[^A-Za-z0-9._-]/','-',$title).'.pdf';
    if (!empty($pdfReturnBytes)) {
        $pdfBytes = $pdf->Output('', 'S');
        return ['content' => $pdfBytes, 'filename' => $pdfFilename, 'mime' => 'application/pdf'];
    }
    cab_private_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$pdfFilename.'"');
    echo $pdf->Output('', 'S');
    return;
}
?>
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow"><title><?php echo e($title); ?></title>
  <link rel="stylesheet" href="<?php echo e(admin_asset_url('assets/css/billing.css')); ?>">
</head><body class="billing-paper billing-document">
  <div class="billing-print-actions"><button type="button" data-billing-print>Print</button></div>
  <?php echo $content; ?>
  <script src="<?php echo e(admin_shared_asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
  <script src="<?php echo e(admin_asset_url('assets/js/billing.js')); ?>"></script>
</body></html>
