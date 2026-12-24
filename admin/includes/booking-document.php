<?php
// Renders Booking Confirmation or Linked Quotation PDF using existing TCPDF & company branding.
// Expects $db, $booking (authorized booking array), $docKind ('confirmation' or 'quotation'),
// and $quotationRow (when $docKind === 'quotation').
require_once __DIR__.'/billing-fields.php';

$identity = company_settings($db, 'identity');
$contact = company_settings($db, 'contact');
$branding = company_settings($db, 'branding');
$creator = $identity['business_name'] ?? ($site['business_name'] ?? 'VeloCab');
$companyLegal = $identity['legal_name'] ?? $creator;
$brandColor = $branding['colors']['primary'] ?? ($site['colors']['primary'] ?? '#0F3D3E');
$companyAddress = $identity['billing_address'] ?? '';

$snapshot = booking_snapshot_latest($db, (int)$booking['id']);
$estimate = json_decode($snapshot['breakdown'], true, 512, JSON_THROW_ON_ERROR);
$corporate = json_decode($booking['corporate_snapshot'] ?? 'null', true);
$corpDetails = json_decode($booking['corporate_details'] ?? 'null', true) ?: [];
$modes = booking_modes(true);
$statusNames = ['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];

$logo = null;
if (!empty($branding['logo_dark_id'])) {
    require_once __DIR__.'/../../app/data/cms-media.php';
    $media = cms_media_row($db, (int)$branding['logo_dark_id'], true);
    if ($media && $media['size_bytes'] <= 524288) {
        $logo = ['mime' => $media['mime'], 'data' => base64_encode($media['image_data'])];
    }
}

$title = $docKind === 'quotation'
    ? 'Quotation ' . $quotationRow['reference']
    : 'Booking Confirmation ' . $booking['reference'];

ob_start();
?>
<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid <?php echo e($brandColor); ?>;padding-bottom:10px;margin-bottom:12px;">
  <tr>
    <td width="58%" valign="top">
      <div style="font-size:18px;font-weight:bold;color:<?php echo e($brandColor); ?>;"><?php echo e($creator); ?></div>
      <div style="font-size:9px;color:#4f5f5e;"><?php echo e($companyLegal); ?></div>
      <?php if ($companyAddress !== ''): ?><div style="font-size:8px;color:#4f5f5e;"><?php echo nl2br(e($companyAddress)); ?></div><?php endif; ?>
    </td>
    <td width="42%" align="right" valign="top">
      <div style="font-size:14px;font-weight:bold;color:#182423;"><?php echo e($docKind === 'quotation' ? 'QUOTATION' : 'BOOKING CONFIRMATION'); ?></div>
      <div style="font-size:9.5px;font-weight:bold;color:<?php echo e($brandColor); ?>;"><?php echo e($docKind === 'quotation' ? $quotationRow['reference'] : $booking['reference']); ?></div>
      <div style="font-size:8.5px;color:#4f5f5e;">Booking Ref: <?php echo e($booking['reference']); ?></div>
    </td>
  </tr>
</table>

<table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;border:1px solid #d9e2e1;margin-bottom:12px;font-size:9px;">
  <tr style="background-color:#f6f9f9;">
    <td width="50%" valign="top" style="border-right:1px solid #d9e2e1;">
      <strong><?php echo $corporate ? 'Corporate Customer' : 'Customer'; ?></strong><br>
      <?php echo e($corporate ? ($corporate['company_legal_name'] ?: $corporate['name']) : $booking['customer_name']); ?><br>
      <?php if ($corporate && !empty($corporate['billing_address'])): ?>
        <?php echo nl2br(e($corporate['billing_address'])); ?><br>
      <?php endif; ?>
      <?php if ($corporate && !empty($corporate['gstin'])): ?>
        <strong>GSTIN:</strong> <?php echo e($corporate['gstin']); ?><br>
      <?php endif; ?>
      <?php if (!$corporate && !empty($booking['customer_mobile'])): ?>
        <strong>Mobile:</strong> <?php echo e($booking['customer_mobile']); ?><br>
      <?php endif; ?>
      <?php if (!$corporate && !empty($booking['customer_email'])): ?>
        <strong>Email:</strong> <?php echo e($booking['customer_email']); ?><br>
      <?php endif; ?>
      <?php if ($corporate): foreach (corporate_booking_fields() as $key => $label): if (!empty($corpDetails[$key])): ?>
        <strong><?php echo e($label); ?>:</strong> <?php echo e($corpDetails[$key]); ?><br>
      <?php endif; endforeach; endif; ?>
    </td>
    <td width="50%" valign="top">
      <strong>Company Contact</strong><br>
      <?php if (!empty($contact['phone_display'])): ?><strong>Phone:</strong> <?php echo e($contact['phone_display']); ?><br><?php endif; ?>
      <?php if (!empty($contact['email'])): ?><strong>Email:</strong> <?php echo e($contact['email']); ?><br><?php endif; ?>
      <strong>Status:</strong> <?php echo e($docKind === 'quotation' ? ucfirst($quotationRow['status']) : ($statusNames[$booking['status']] ?? ucfirst($booking['status']))); ?>
    </td>
  </tr>
</table>

<table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;border:1px solid #d9e2e1;margin-bottom:12px;font-size:9px;">
  <tr style="background-color:#edf3f2;">
    <th colspan="2" align="left" style="border-bottom:1px solid #b9c9c7;">Trip Details</th>
  </tr>
  <tr><td width="35%" style="border-bottom:1px solid #e6eceb;"><strong>Service</strong></td><td width="65%" style="border-bottom:1px solid #e6eceb;"><?php echo e($modes[$booking['service']] ?? $booking['service']); ?></td></tr>
  <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Scheduled Pickup</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e(crm_local($booking['starts_at'])); ?></td></tr>
  <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Pickup Address</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($booking['pickup_address']); ?></td></tr>
  <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Destination</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($booking['drop_address'] ?: 'As arranged'); ?></td></tr>
  <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Passengers / Luggage</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo (int)$booking['passengers']; ?> pax / <?php echo (int)$booking['luggage']; ?> bags</td></tr>
  <?php if ($docKind === 'quotation'): ?>
    <tr style="background-color:#edf3f2;"><td style="border-bottom:1px solid #e6eceb;"><strong>Offered Fare</strong></td><td style="border-bottom:1px solid #e6eceb;"><strong><?php echo e($quotationRow['currency'] . ' ' . $quotationRow['offered_fare']); ?></strong></td></tr>
    <tr><td style="border-bottom:1px solid #e6eceb;"><strong>Agreed Advance</strong></td><td style="border-bottom:1px solid #e6eceb;"><?php echo e($quotationRow['currency'] . ' ' . $quotationRow['advance']); ?></td></tr>
    <tr><td><strong>Valid Until</strong></td><td><?php echo e(crm_local($quotationRow['valid_until'])); ?></td></tr>
  <?php else: ?>
    <tr style="background-color:#edf3f2;"><td style="border-bottom:1px solid #e6eceb;"><strong>Agreed Estimated Fare</strong></td><td style="border-bottom:1px solid #e6eceb;"><strong><?php echo e($snapshot['currency'] . ' ' . $snapshot['payable']); ?></strong></td></tr>
    <?php if (isset($estimate['financial_terms']['advance']['required'])): ?>
      <tr><td><strong>Required Advance</strong></td><td><?php echo e($snapshot['currency'] . ' ' . pricing_money((int)$estimate['financial_terms']['advance']['required'])); ?></td></tr>
    <?php endif; ?>
  <?php endif; ?>
</table>

<p style="font-size:8.5px;color:#4f5f5e;border-top:1px solid #d9e2e1;padding-top:8px;">
  This document is a <?php echo $docKind === 'quotation' ? 'quotation summary' : 'booking confirmation'; ?> only and is <strong>not a tax invoice</strong>.
</p>
<?php
$content = ob_get_clean();

require_once __DIR__.'/../../app/pdf.php';
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetTitle($title);
$pdf->SetCreator($creator ?: $companyLegal);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(true);
$pdf->SetFooterMargin(10);
$pdf->SetMargins(13, 14, 13);
$pdf->SetAutoPageBreak(true, 17);
$pdf->SetFont('dejavusans', '', 9);
$pdf->AddPage();
if ($logo && ($logo['mime'] ?? '') === 'image/jpeg') {
    $pdf->Image('@' . base64_decode($logo['data']), 13, 14, 32, 0, 'JPEG', '', '', false, 150, '', false, false, 0, 'CM');
    $pdf->SetY(28);
}
$pdf->writeHTML($content, true, false, true, false, '');
$pdfFilename = preg_replace('/[^A-Za-z0-9._-]/', '-', $title) . '.pdf';
if (!empty($pdfReturnBytes)) {
    $pdfBytes = $pdf->Output('', 'S');
    return ['content' => $pdfBytes, 'filename' => $pdfFilename, 'mime' => 'application/pdf'];
}
cab_private_headers();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $pdfFilename . '"');
echo $pdf->Output('', 'S');
return;
