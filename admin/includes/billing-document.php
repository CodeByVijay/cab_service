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
    $title=($receiptNames[$row['purpose']] ?? 'Payment Receipt').' '.$row['id'];
}
$identity = company_settings($db,'identity');
$creator = $invoiceDetails['company']['brand'] ?? $identity['business_name'] ?? $site['business_name'];
ob_start();
if ($billingKind==='invoice' && $document!=='correction') {
    require __DIR__.'/invoice-content.php';
} else {
    ?>
    <h1><?php echo e($creator ?: ($invoiceDetails['company']['name'] ?? $site['business_name'])); ?></h1>
    <h2><?php echo e($title); ?></h2>
    <p>Booking <?php echo e($row['booking_reference']); ?><br>
      Customer <?php echo e($billingKind==='invoice' ? $invoiceDetails['customer']['name'] : $row['customer_name']); ?></p>
    <?php if ($billingKind==='invoice'): ?>
      <p>Original invoice <?php echo e($row['number']); ?><br>
         Original invoice total <?php echo e($row['currency'].' '.$row['total']); ?><br>
         Cancelled <?php echo e(crm_local($row['cancelled_at'])); ?><br>
         Reason <?php echo e($row['cancellation_reason']); ?></p>
    <?php elseif ($billingKind==='refund'): ?>
      <p>Refund sent <?php echo e($row['currency'].' '.$row['amount']); ?><br>
         Processed <?php echo e(crm_local($row['processed_at'])); ?><br>
         Original payment <?php echo e($row['payment_reference'] ?: 'Receipt '.$row['payment_id']); ?><br>
         Method <?php echo e(billing_methods()[$row['method']] ?? $row['method']); ?>
         <?php $cancellation=json_decode($row['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR); ?>
         <?php if ($cancellation): ?><br>Cancellation charge <?php echo e(billing_amount($cancellation['fee'],$row['currency'])); ?><?php endif; ?>
         <?php if ($row['reference']): ?><br>Reference <?php echo e($row['reference']); ?><?php endif; ?></p>
    <?php else: ?>
      <p><?php echo e($row['currency'].' '.$row['amount']); ?> · <?php echo e(billing_methods()[$row['method']] ?? $row['method']); ?><br>
        Received <?php echo e(crm_local($row['credited_at'] ?? $row['paid_at'])); ?>
        <?php if ($row['reference']): ?><br>Reference <?php echo e($row['reference']); ?><?php endif; ?>
      </p>
    <?php endif; ?>
    <?php
}
$content = ob_get_clean();
if (in_array($document,['pdf','correction'],true)) {
    require_once __DIR__.'/../../app/pdf.php';
    $pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->SetTitle($title);
    $pdf->SetCreator($creator ?: ($invoiceDetails['company']['name'] ?? $site['business_name']));
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(true);
    $pdf->SetMargins(13,14,13);
    $pdf->SetAutoPageBreak(true,17);
    $pdf->SetFont('dejavusans','',9);
    $pdf->AddPage();
    if (($invoiceDetails['company']['logo']['mime'] ?? '')==='image/jpeg') {
        $pdf->Image('@'.base64_decode($invoiceDetails['company']['logo']['data']),13,14,35,0,'JPEG','','',false,150,'',false,false,0,'CM');
        $pdf->SetY(30);
    }
    $pdf->writeHTML($content,true,false,true,false,'');
    cab_private_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$title.'.pdf"');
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
