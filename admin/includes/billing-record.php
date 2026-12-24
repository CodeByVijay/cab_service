<?php
$displayStatus = $row['status'] ?? ($row['active_slot'] ? 'issued' : 'cancelled');
if ($billingKind==='payment' && $row['reversed_at']) {
    $displayStatus = 'reversed';
}
$detail = ['Booking'=>$row['booking_reference'],'Customer'=>$row['customer_name']];
if ($billingKind==='payment') {
    if (!empty($row['corporate_customer_id'])) {$detail['Allocation scope']='Corporate account payment / advance';}
    $detail += ['Amount'=>$row['currency'].' '.$row['amount'],'Purpose'=>ucfirst($row['purpose']),
        'Method'=>billing_methods()[$row['method']],'Source'=>['staff'=>'Staff entry','customer-proof'=>'Customer proof','offline-proof'=>'Offline proof'][$row['channel']],'Reference'=>$row['reference'],
        'Payment date'=>crm_local($row['paid_at']),'Recorded by'=>$row['recorder'],'Verified by'=>$row['verifier'],
        'Resolved at'=>$row['verified_at'] ? crm_local($row['verified_at']) : null,'Remarks'=>$row['remarks'],
        'Collected by'=>$row['collector'] ?? ($row['driver_collector'] ?? null),'Collection stage'=>$row['collection_stage'],
        'Credit or clearance date'=>$row['credited_at'] ? crm_local($row['credited_at']) : null,'Decision remarks'=>$row['decision_reason'],'Reversed by'=>$row['reverser'],'Reversed at'=>$row['reversed_at'] ? crm_local($row['reversed_at']) : null,
        'Reversal reason'=>$row['reversal_reason']];
    $available = $displayStatus==='pending' ? ['successful'=>'Verify receipt','failed'=>$row['method']==='cheque' ? 'Record bounced or rejected cheque' : 'Mark Failed','cancelled'=>'Cancel Payment']
        : ($displayStatus==='successful' ? ['reverse'=>'Reverse Recording Error'] : []);
} elseif ($billingKind==='refund') {
    $cancellation=json_decode($row['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    $detail += ['Amount'=>$row['currency'].' '.$row['amount'],'Original payment'=>$row['payment_reference'] ?: 'Receipt '.$row['payment_id'],
        'Reason'=>$row['reason'],'Cancellation charge'=>$cancellation ? billing_amount($cancellation['fee'],$row['currency']) : null,'Refund type'=>ucfirst($row['kind']),'Method'=>billing_methods()[$row['method']] ?? null,'Reference'=>$row['reference'],
        'Requested by'=>$row['requester'],'Approved by'=>$row['approver'],'Processed by'=>$row['processor'],
        'Requested at'=>crm_local($row['requested_at']),'Approved at'=>$row['approved_at'] ? crm_local($row['approved_at']) : null,
        'Processed at'=>$row['processed_at'] ? crm_local($row['processed_at']) : null];
    $available = ['requested'=>['approved'=>'Approve','rejected'=>'Reject','cancelled'=>'Cancel Request'],
        'approved'=>['processed'=>'Confirm Refund Sent','failed'=>'Mark Failed','cancelled'=>'Cancel Refund']][$displayStatus] ?? [];
} else {
    $detail += ['Invoice number'=>$row['number'],'Total'=>$row['currency'].' '.$row['total'],'Issued'=>crm_local($row['issued_at']),
        'Cancellation reason'=>$row['cancellation_reason']];
    $available = $displayStatus==='issued' ? ['cancel'=>'Cancel Invoice'] : [];
}
?>
<section class="adm-card"><div class="adm-card__body mod-stack">
  <div><?php billing_status($displayStatus); ?></div>
  <dl class="mod-form-grid mod-form-grid--3">
    <?php foreach ($detail as $label=>$value): if ($value!==null && $value!==''): ?><div><dt class="adm-label"><?php echo e($label); ?></dt><dd><?php echo e($value); ?></dd></div><?php endif; endforeach; ?>
  </dl>
  <?php if ($billingKind==='refund'): ?>
    <h2 class="adm-card__title">Refund history</h2><ul><?php foreach (json_decode($row['history'],true,512,JSON_THROW_ON_ERROR) as $event): ?>
    <li><?php echo e(crm_local($event['at']).' · '.ucfirst($event['status']).' · Administrator '.$event['actor'].(!empty($event['reason']) ? ' · '.$event['reason'] : '')); ?></li>
    <?php endforeach; ?></ul>
  <?php elseif ($billingKind==='invoice'):
      $invoiceDetails = json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
      $balance = billing_summary($db,booking_detail($db,(int)$row['booking_id']));
      if (!empty($row['corporate_customer_id'])) {
          $balance['net']=0;
          foreach (corporate_invoice_bookings($db,(int)$row['id']) as $tripBooking) {$balance['net']+=billing_summary($db,$tripBooking)['net'];}
          $balance['outstanding']=corporate_invoice_outstanding($db,$row);
      }
      ?><div class="billing-document"><?php require __DIR__.'/invoice-content.php'; ?></div>
      <p>Current net received <?php echo e(billing_amount($balance['net'],$row['currency'])); ?>
        · Current outstanding <?php echo e(billing_amount($balance['outstanding'],$row['currency'])); ?></p>
  <?php endif; ?>
  <div class="mod-form-actions">
    <?php if (cab_admin_can($db,$actor,'bookings.all-bookings.view')): ?>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$row['booking_id'])); ?>">View Booking</a>
    <?php endif; ?>
    <?php if ($billingKind==='invoice' && $can('download')): ?>
      <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=print')); ?>">Print Invoice</a>
      <a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=pdf')); ?>">Download PDF</a>
      <?php if ($row['cancelled_at']): ?>
        <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=correction')); ?>">Invoice correction PDF</a>
      <?php endif; ?>
    <?php elseif ($billingKind==='refund' && $displayStatus==='processed' && $can('download')): ?>
      <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=pdf')); ?>">Refund acknowledgment PDF</a>
      <?php if ($row['proof_mime']): ?><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=proof')); ?>">Refund proof</a><?php endif; ?>
    <?php elseif ($billingKind==='payment' && $displayStatus==='successful'): ?>
      <?php if ($can('receipt')): ?>
        <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=receipt')); ?>">Print Receipt</a>
        <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($viewPage.'?id='.$id.'&document=pdf')); ?>">Receipt PDF</a>
      <?php endif; ?>
      <?php if (cab_admin_can($db,$actor,'payments.refunds.view') && cab_admin_can($db,$actor,'payments.refunds.request') && billing_refundable($db,$id)>0): ?>
        <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('refunds.php?action=add&payment='.$id)); ?>">Request Refund</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div></section>

<?php if (($billingKind==='invoice' && $displayStatus==='issued' && $can('download')) || ($billingKind==='payment' && $displayStatus==='successful' && $can('receipt')) || ($billingKind==='refund' && $displayStatus==='processed' && $can('download'))):
  require_once __DIR__ . '/../../app/data/notifications.php';
  require_once __DIR__ . '/../../app/notification-delivery.php';
  $docBooking = booking_detail($db, (int) $row['booking_id']);
  $docCorpSnap = !empty($docBooking['corporate_snapshot']) ? json_decode((string) $docBooking['corporate_snapshot'], true) : null;
  $docCorpDet = !empty($docBooking['corporate_details']) ? json_decode((string) $docBooking['corporate_details'], true) : null;
  $docCorpEmail = (is_array($docCorpDet) && !empty($docCorpDet['corp_billing_email'])) ? (string) $docCorpDet['corp_billing_email'] : (is_array($docCorpSnap) ? (string) ($docCorpSnap['accounts_email'] ?? '') : '');
  $docDemoBlocked = notif_demo_blocked();
  $docHistory = notif_document_history($db, [$billingKind, 'doc_' . $billingKind], (int) $row['id'], 10);
?>
<details class="adm-card" data-send-document>
  <summary class="adm-card__body" style="cursor:pointer;font-weight:700;">Send / Resend Document &amp; Delivery History <?php if ($docDemoBlocked): ?><span class="adm-badge adm-badge--warning">Demo Blocked</span><?php endif; ?></summary>
  <form method="post" class="adm-card__body mod-stack" style="border-top:1px solid var(--adm-border-subtle);">
    <?php billing_hidden(); ?>
    <input type="hidden" name="operation" value="send-document">
    <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo $docDemoBlocked ? 'External email and WhatsApp delivery is blocked on this dedicated demo installation. Queued attempts will be logged as skipped.' : 'Queue this document for delivery via email (with PDF attachment) or WhatsApp using configured provider settings.'; ?></p>
    <fieldset class="adm-field">
      <legend class="adm-label">Recipient Email</legend>
      <div class="vc-radio-group">
        <label class="vc-radio-pill"><input type="radio" name="doc_recipient_type" value="registered" checked> Registered Customer Email<?php echo !empty($docBooking['customer_email']) ? ' (' . e($docBooking['customer_email']) . ')' : ''; ?></label>
        <label class="vc-radio-pill"><input type="radio" name="doc_recipient_type" value="corporate"> Company Billing Email<?php echo $docCorpEmail !== '' ? ' (' . e($docCorpEmail) . ')' : ''; ?></label>
        <label class="vc-radio-pill"><input type="radio" name="doc_recipient_type" value="alternate"> Alternate Email</label>
      </div>
    </fieldset>
    <div class="mod-form-grid mod-form-grid--3">
      <label class="adm-field" data-doc-email-field="corporate" hidden><span class="adm-label">Company Billing Email *</span><input type="email" class="adm-input" name="doc_corporate_email" value="<?php echo e($docCorpEmail); ?>" placeholder="Enter company billing email" disabled></label>
      <label class="adm-field" data-doc-email-field="alternate" hidden><span class="adm-label">Alternate Recipient Email *</span><input type="email" class="adm-input" name="doc_alternate_email" placeholder="Enter alternate email address" disabled></label>
      <label class="adm-field"><span class="adm-label">WhatsApp Mobile</span><input type="tel" class="adm-input" name="doc_whatsapp" value="<?php echo e($docBooking['customer_mobile'] ?? ''); ?>" placeholder="Enter WhatsApp mobile number"></label>
    </div>
    <div class="mod-form-actions">
      <button type="submit" name="doc_channel" value="email" class="adm-btn adm-btn--primary">Send via Email (PDF)</button>
      <button type="submit" name="doc_channel" value="whatsapp" class="adm-btn adm-btn--soft">Share via WhatsApp</button>
    </div>
    <div>
      <strong class="adm-label">Sending History</strong>
      <?php if (!$docHistory): ?>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">No sending history recorded for this document yet.</p>
      <?php else: ?>
        <ul><?php foreach ($docHistory as $dh): ?>
          <li style="font-size:0.8125rem;"><?php echo e(substr($dh['created_at'],0,16).' UTC · '.strtoupper($dh['channel']).' · '.$dh['recipient_contact'].' · '.ucfirst($dh['status']).($dh['failure_reason'] ? ' ('.$dh['failure_reason'].')' : '')); ?></li>
        <?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </form>
</details>
<?php endif; ?>
<?php foreach ($available as $action=>$label): if (!$can($actions[$action])) {continue;} ?>
  <details class="adm-card"><summary class="adm-card__body"><?php echo e($label); ?></summary>
    <form method="post" enctype="multipart/form-data" class="adm-card__body mod-stack" data-billing-transaction>
      <?php billing_hidden(); ?>
      <input type="hidden" name="operation" value="<?php echo e($action); ?>">
      <?php if ($action==='processed'): ?>
        <p>Confirm this after sending the refund through the selected method.</p>
        <?php billing_field('method','Refund method',$input,'select',true,[''=>'Select a method']+billing_methods()); ?>
        <?php billing_field('reference','Refund reference',$input);
        billing_field('processed_at','Actual refund time',$input+['processed_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')],'datetime-local',true); ?>
        <div class="adm-field">
          <label class="adm-label" for="refund-proof-upload">Private refund image</label>
          <div class="mod-upload-zone">
            <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
            <span class="mod-upload-zone__title">Upload refund confirmation (optional)</span>
            <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB</p>
            <input id="refund-proof-upload" type="file" name="proof" accept="image/jpeg,image/png,image/webp" data-image-preview="#refund-proof-preview">
            <span class="mod-upload-zone__selected" data-file-meta hidden></span>
            <div class="mod-upload-previews" id="refund-proof-preview"></div>
            <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
          </div>
        </div>
      <?php elseif ($billingKind==='payment' && in_array($action,['successful','failed'],true)): ?>
        <?php if ($action==='successful' && $row['method']!=='cash') {
            billing_field('credit_at','Actual credit or clearance date',$input+['credit_at'=>$row['method']==='cheque' ? '' : crm_local($row['paid_at'],'Y-m-d\TH:i')],'datetime-local',$row['method']==='cheque');
        }
        billing_field('reason','Verification remarks',$input,'textarea',in_array($row['method'],['cheque','cash'],true) && $action==='failed'); ?>
        <?php if ($action==='successful' && cab_admin_can($db,$actor,'payments.payment-transactions.excess')): ?>
          <label class="adm-checkbox-label"><input type="checkbox" name="excess" value="1"> Record verified excess with the reason above</label>
        <?php endif; ?>
      <?php elseif (in_array($action,['reverse','cancel'],true)): billing_field('reason','Required reason',$input,'textarea',true);
      elseif ($billingKind==='refund'):
          $required = in_array($action,['rejected','cancelled','failed'],true);
          ?><label class="adm-field"><span class="adm-label">Decision reason<?php echo $required ? ' <span class="mod-req">*</span>' : ''; ?></span>
            <textarea class="mod-textarea" name="transition_reason" maxlength="400" placeholder="Enter decision reason" <?php echo $required ? 'required' : ''; ?>><?php echo e($input['transition_reason'] ?? ''); ?></textarea>
          </label><?php
      endif; ?>
      <button class="adm-btn adm-btn--primary">Confirm <?php echo e($label); ?></button>
    </form>
  </details>
<?php endforeach; ?>
