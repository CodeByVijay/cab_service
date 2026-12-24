<?php

require_once __DIR__.'/../../app/pdf.php';
$pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
$pdf->SetCreator($site['business_name']);
$pdf->SetTitle($row['reference']);
$pdf->setPrintHeader(false);
$pdf->SetMargins(13,14,13);
$pdf->SetAutoPageBreak(true,17);
$pdf->SetFont('dejavusans','',10);
$pdf->AddPage();
ob_start();
?><h1><?php echo e($site['business_name']); ?></h1><?php
if ($row['status']==='draft'): ?><p><strong>Draft for review</strong></p><?php endif;
require __DIR__.'/quotation-content.php';
$pdf->writeHTML(ob_get_clean(),true,false,true,false,'');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$row['reference'].'.pdf"');
echo $pdf->Output('','S');
