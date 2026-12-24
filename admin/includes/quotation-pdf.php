<?php

require_once __DIR__.'/../../app/pdf.php';
$pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
$pdf->SetCreator($site['business_name']);
$pdf->SetTitle($row['reference']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(true);
$pdf->SetFooterMargin(10);
$pdf->SetMargins(13,14,13);
$pdf->SetAutoPageBreak(true,17);
$pdf->SetFont('dejavusans','',9.5);
$pdf->AddPage();
ob_start();
?><table width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid <?php echo e($site['colors']['primary'] ?? '#0F3D3E'); ?>;padding-bottom:8px;margin-bottom:10px;"><tr><td><div style="font-size:17px;font-weight:bold;color:<?php echo e($site['colors']['primary'] ?? '#0F3D3E'); ?>;"><?php echo e($site['business_name']); ?></div></td><td align="right"><div style="font-size:13px;font-weight:bold;">QUOTATION</div></td></tr></table><?php
if ($row['status']==='draft'): ?><p><strong>Draft for review</strong></p><?php endif;
require __DIR__.'/quotation-content.php';
$pdf->writeHTML(ob_get_clean(),true,false,true,false,'');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$row['reference'].'.pdf"');
echo $pdf->Output('','S');
