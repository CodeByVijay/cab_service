<?php

$bookingId=(int)$booking['id'];
$snapshot=booking_snapshot_latest($db,$bookingId);
$summary=billing_summary($db,$booking,$snapshot);
$advance=booking_advance_state($db,$booking,$summary,$snapshot);
$terms=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR)['financial_terms'] ?? [];
$settings=company_settings($db,'payments');
$methods=payment_proof_methods($settings,true);
$published=array_intersect_key(billing_enabled_methods($settings),array_flip($settings['published_methods'] ?? []));
$history=booking_payment_history($db,$bookingId);
$proofPage=payment_proof_list($db,[],max(1,(int)pricing_text($_GET['proof_page'] ?? null)),$bookingId);
$request=json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
$cancel=json_decode($booking['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
$currency=$summary['currency'];
$target=page_url('track-booking.php?booking='.$bookingId);
$documentLink=static function (string $kind,int $id) use ($target): string {
    return $target.'&document='.$kind.'&id='.$id;
};
$money=static function (int $amount) use ($currency): string {return $currency.' '.pricing_money($amount);};
$proofInput=($action ?? '')==='submit-proof' ? array_filter($_POST,'is_string') : [];
$status=['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];
?>
<section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <h2 class="text-xl font-bold">Payments for <?php echo e($booking['reference']); ?></h2>
  <?php if ($notice): ?><p role="status"><?php echo e($notice); ?></p><?php endif; ?>
  <p><?php echo e($status[$booking['status']].' · '.$advance['status']); ?></p>
  <dl class="grid sm:grid-cols-2 gap-3 text-sm">
    <?php foreach (['Agreed fare'=>$money($summary['estimated']),'Required advance'=>$money($advance['required']),
        'Verified payments'=>$money($summary['received']),'Processed refunds'=>$money($summary['refunded']),
        'Advance remaining'=>$money($advance['remaining']),
        ($booking['status']==='cancelled' ? 'Cancellation balance' : ($summary['final']===null?'Estimated balance':'Final balance'))=>$money($summary['outstanding']),
        'Advance deadline'=>!empty($advance['deadline']) ? crm_local($advance['deadline']) : null,
        'Cancellation charge'=>$cancel ? $money($cancel['fee']) : null,'Excess payment'=>$summary['excess'] ? $money($summary['excess']) : null] as $label=>$value):
        if ($value===null) {continue;} ?>
      <div><dt><?php echo e($label); ?></dt><dd class="font-semibold"><?php echo e($value); ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php if ($advance['policy']): ?><p><?php echo e($advance['policy']['label']); ?></p><?php endif; ?>
  <p><?php echo e(booking_policy_terms($terms['cancellation'] ?? null,$currency)); ?></p>
  <?php if ($summary['invoice_id']): ?><a class="underline" href="<?php echo e($documentLink('invoice',(int)$summary['invoice_id'])); ?>">Download invoice</a><?php endif; ?>
</section>
<section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-xl font-bold">Documents &amp; Receipts</h2>
    <span class="text-xs text-slate-500">Official verified records only</span>
  </div>
  <?php
  $verifiedReceipts = array_filter($history['payments'] ?? [], static function (array $p): bool {
      return empty($p['reversed_at']);
  });
  $processedRefunds = array_filter($history['refunds'] ?? [], static function (array $r): bool {
      return ($r['status'] ?? '') === 'processed';
  });
  $hasAnyDoc = !empty($summary['invoice_id']) || !empty($verifiedReceipts) || !empty($processedRefunds);
  ?>
  <?php if (!$hasAnyDoc): ?>
    <p class="text-sm text-slate-600">No official invoices, receipts or refund acknowledgments have been issued yet. Payment receipts appear here automatically once verified.</p>
  <?php else: ?>
    <div class="grid sm:grid-cols-2 gap-3">
      <?php if (!empty($summary['invoice_id'])): ?>
        <article class="rounded-xl border border-slate-200 p-4 space-y-2">
          <div class="flex items-start justify-between gap-2">
            <div><h3 class="font-bold">Final Invoice</h3><p class="text-xs text-slate-500">Booking <?php echo e($booking['reference']); ?></p></div>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Issued</span>
          </div>
          <div class="flex flex-wrap gap-2 pt-1">
            <a class="btn-accent text-sm" href="<?php echo e($documentLink('invoice',(int)$summary['invoice_id'])); ?>">Download PDF</a>
            <button type="button" class="btn-primary text-sm opacity-60 cursor-not-allowed" disabled title="Automated email delivery pending E4">Send to Email</button>
          </div>
        </article>
      <?php endif; ?>
      <?php foreach ($verifiedReceipts as $payment): ?>
        <article class="rounded-xl border border-slate-200 p-4 space-y-2">
          <div class="flex items-start justify-between gap-2">
            <div><h3 class="font-bold"><?php echo e(ucfirst($payment['purpose'] ?? 'Payment')); ?> Receipt #<?php echo (int)$payment['id']; ?></h3><p class="text-xs text-slate-500"><?php echo e($payment['currency'].' '.$payment['amount'].' · '.crm_local($payment['paid_at'])); ?></p></div>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Verified</span>
          </div>
          <div class="flex flex-wrap gap-2 pt-1">
            <a class="btn-accent text-sm" href="<?php echo e($documentLink('payment',(int)$payment['id'])); ?>">Download PDF</a>
            <button type="button" class="btn-primary text-sm opacity-60 cursor-not-allowed" disabled title="Automated email delivery pending E4">Resend Email</button>
          </div>
        </article>
      <?php endforeach; ?>
      <?php foreach ($processedRefunds as $refund): ?>
        <article class="rounded-xl border border-slate-200 p-4 space-y-2">
          <div class="flex items-start justify-between gap-2">
            <div><h3 class="font-bold">Refund Acknowledgment #<?php echo (int)$refund['id']; ?></h3><p class="text-xs text-slate-500"><?php echo e($currency.' '.$refund['amount']); ?></p></div>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">Processed</span>
          </div>
          <div class="flex flex-wrap gap-2 pt-1">
            <a class="btn-accent text-sm" href="<?php echo e($documentLink('refund',(int)$refund['id'])); ?>">Download PDF</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <details class="rounded-xl border border-slate-200 p-4">
    <summary class="font-semibold cursor-pointer">Need an invoice for your company?</summary>
    <div class="pt-3 space-y-3 text-sm text-slate-600">
      <p>Corporate billing update and issued-invoice correction requests are prepared here. Online submission is awaiting backend approval workflow (Codex E3/E4). Issued invoices cannot be overwritten directly.</p>
      <div class="grid sm:grid-cols-2 gap-3">
        <label class="field-label">Company Legal Name<input class="form-input" type="text" disabled placeholder="Company name"></label>
        <label class="field-label">Company GSTIN (optional)<input class="form-input" type="text" disabled placeholder="GSTIN"></label>
        <label class="field-label">Employee Name<input class="form-input" type="text" disabled placeholder="Employee name"></label>
        <label class="field-label">Employee ID / Cost Centre (optional)<input class="form-input" type="text" disabled placeholder="ID / Cost centre"></label>
        <label class="field-label">Billing Email<input class="form-input" type="email" disabled placeholder="accounts@company.com"></label>
        <label class="field-label">Correction Reason<input class="form-input" type="text" disabled placeholder="Reason for request"></label>
      </div>
      <button type="button" class="btn-primary opacity-60 cursor-not-allowed" disabled>Submit Billing Request (Pending E4)</button>
    </div>
  </details>
</section>
<?php if ($published && $booking['status']!=='cancelled' && $summary['outstanding']>0): ?>
<section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <h2 class="text-xl font-bold">Available payment methods</h2>
  <?php
  $paymentAmount=$advance['remaining'] ?: $summary['outstanding'];
  $upi=$settings['upi'] ?? [];
  $bank=$settings['bank'] ?? [];
  $qr=isset($published['upi-qr']) && !empty($upi['qr_id']) ? cms_media_row($db,(int)$upi['qr_id']) : null;
  ?>
  <?php if (isset($published['upi']) || isset($published['upi-qr'])): ?>
  <div class="space-y-2">
    <h3 class="font-bold">UPI</h3>
    <?php if ($qr): ?><img width="<?php echo min(200,(int)$qr['width']); ?>" class="max-w-full" src="<?php echo e(page_url(cms_media_url($qr))); ?>" alt="Merchant UPI QR code"><?php endif; ?>
    <?php if (isset($published['upi']) && !empty($upi['id'])): ?>
      <p><?php echo e($upi['holder'].' · '.$upi['id']); ?></p>
      <button type="button" class="underline" data-payment-copy="<?php echo e($upi['id']); ?>">Copy UPI ID</button>
    <?php endif; ?>
    <?php if ($currency==='INR' && !empty($upi['id']) && !empty($upi['intent'])):
        $intent='upi://pay?'.http_build_query(['pa'=>$upi['id'],'pn'=>$upi['holder'],'am'=>pricing_money($paymentAmount),'cu'=>'INR',
            'tn'=>$booking['reference']], '', '&', PHP_QUERY_RFC3986); ?>
      <a class="btn-accent inline-flex" href="<?php echo e($intent); ?>">Open UPI app to pay <?php echo e($money($paymentAmount)); ?></a>
    <?php endif; ?>
    <?php if (!empty($upi['instructions'])): ?><p><?php echo nl2br(e($upi['instructions'])); ?></p><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php $bankMethods=array_intersect_key($published,array_flip(['bank','imps','neft','rtgs'])); ?>
  <?php if ($bankMethods): ?>
    <div class="space-y-2"><h3 class="font-bold"><?php echo e(implode(' / ',$bankMethods)); ?></h3>
      <p><?php echo e($bank['name'].' · '.$bank['holder'].(!empty($bank['branch'])?' · '.$bank['branch']:'')); ?><br>
        Account <?php echo e($bank['account']); ?><br>IFSC <?php echo e($bank['ifsc']); ?></p>
      <button type="button" class="underline" data-payment-copy="<?php echo e($bank['name']."\n".$bank['holder']."\n".$bank['account']."\n".$bank['ifsc']); ?>">Copy bank details</button>
      <?php if (!empty($bank['instructions'])): ?><p><?php echo nl2br(e($bank['instructions'])); ?></p><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php foreach (array_intersect_key($published,array_flip(['cash','card','cheque','other'])) as $code=>$label): ?>
    <div><h3 class="font-bold"><?php echo e($label); ?></h3><p><?php echo nl2br(e($settings['proof'][$code]['instructions'] ?? 'Contact booking support for payment instructions.')); ?></p></div>
  <?php endforeach; ?>
  <p data-payment-copy-status role="status"></p>
</section>
<?php endif; ?>
<?php if ($methods): ?>
<section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <h2 class="text-xl font-bold">Submit payment proof</h2>
  <p>Staff verify the funds before posting the payment. Cover card numbers, PINs and other credentials in uploaded evidence.</p>
  <form method="post" action="<?php echo e($target); ?>" enctype="multipart/form-data" class="space-y-4" data-payment-proof>
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <input type="hidden" name="operation" value="submit-proof">
    <input type="hidden" name="request_key" value="<?php echo e($proofInput['request_key'] ?? bin2hex(random_bytes(32))); ?>">
    <div class="grid sm:grid-cols-2 gap-3">
      <label class="field-label">Payment method<select class="form-input" name="method" required><option value="">Choose a method</option>
        <?php foreach ($methods as $code=>$name): $rule=payment_proof_destination($settings,$code); ?>
        <option value="<?php echo e($code); ?>" data-reference="<?php echo !empty($rule['reference_required']) || $code==='cheque'?'1':'0'; ?>"
          data-image="<?php echo !empty($rule['screenshot_required'])?'1':'0'; ?>"
          <?php echo ($proofInput['method'] ?? '')===$code?'selected':''; ?>><?php echo e($name); ?></option>
        <?php endforeach; ?></select></label>
      <label class="field-label">Purpose<select class="form-input" name="purpose" required>
        <?php $purposes=['partial'=>'Partial payment','full'=>'Full payment'];
          if (in_array($booking['status'],['new','confirmed'],true)) {$purposes=['advance'=>'Advance']+$purposes;}
          if ($booking['status']==='completed') {$purposes['final']='Final balance';}
          foreach ($purposes as $code=>$label): ?>
          <option value="<?php echo e($code); ?>" <?php echo ($proofInput['purpose'] ?? 'partial')===$code?'selected':''; ?>><?php echo e($label); ?></option>
        <?php endforeach; ?>
      </select></label>
      <label class="field-label">Amount paid<input class="form-input" name="amount" type="number" step="0.01" min="0.01" value="<?php echo e($proofInput['amount'] ?? ''); ?>" required></label>
      <label class="field-label">Payment date and time<input class="form-input" name="paid_at" type="datetime-local" value="<?php echo e($proofInput['paid_at'] ?? ''); ?>" required></label>
      <label class="field-label">Transaction reference, UTR or cheque number<span data-required-mark aria-hidden="true" hidden> *</span><input class="form-input" name="reference" value="<?php echo e($proofInput['reference'] ?? ''); ?>" maxlength="120"></label>
      <label class="field-label">Payer name<input class="form-input" name="payer" value="<?php echo e($proofInput['payer'] ?? ''); ?>" maxlength="120" required></label>
      <label class="field-label">Third-party payer details if applicable<input class="form-input" name="third_party" value="<?php echo e($proofInput['third_party'] ?? ''); ?>" maxlength="200"></label>
      <label class="field-label">Screenshot or receipt image<span data-required-mark aria-hidden="true" hidden> *</span><input class="form-input" type="file" name="proof" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <label class="field-label">Remarks<textarea class="form-input" name="remarks" maxlength="400"><?php echo e($proofInput['remarks'] ?? ''); ?></textarea></label>
    <button class="btn-accent" type="submit">Send for Verification</button>
  </form>
</section>
<?php endif; ?>
<?php if ($history['payments'] || $history['refunds'] || $proofPage['rows']): ?>
<section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
  <h2 class="text-xl font-bold">Payment and refund history</h2>
  <ul class="space-y-2">
    <?php foreach ($proofPage['rows'] as $proof): ?>
      <li><?php echo e('Payment proof · '.$proof['currency'].' '.$proof['amount'].' · '.ucfirst($proof['status']).' · '.crm_local($proof['submitted_at'])); ?>
        <?php if (in_array($proof['status'],['correction','rejected'],true)): ?><p><?php echo e($proof['decision_reason']); ?> You can submit corrected evidence above.</p><?php endif; ?>
      </li>
    <?php endforeach; ?>
    <?php foreach ($history['payments'] as $payment): ?>
      <li><?php echo e(($payment['reversed_at']?'Reversed payment':'Verified payment').' · '.$payment['currency'].' '.$payment['amount'].' · '.crm_local($payment['paid_at'])); ?>
        <?php if (!$payment['reversed_at']): ?><a class="underline" href="<?php echo e($documentLink('payment',(int)$payment['id'])); ?>">Receipt</a><?php endif; ?>
      </li>
    <?php endforeach; ?>
    <?php foreach ($history['refunds'] as $refund): ?>
      <li><?php echo e('Refund · '.$currency.' '.$refund['amount'].' · '.ucfirst($refund['status'])); ?>
        <?php if ($refund['status']==='processed'): ?><a class="underline" href="<?php echo e($documentLink('refund',(int)$refund['id'])); ?>">Acknowledgment</a><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($proofPage['page']<$proofPage['pages']): ?><a class="underline" href="<?php echo e($target.'&proof_page='.($proofPage['page']+1)); ?>">Earlier submitted proofs</a><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($booking['status']!=='cancelled' && ($request['status'] ?? '')==='pending'): ?>
  <p>Your cancellation request is awaiting review.
    <?php if (isset($request['fee'])): ?>The charge assessed when requested was <?php echo e($money($request['fee'])); ?>.<?php endif; ?>
  </p>
<?php elseif (in_array($booking['status'],['new','confirmed','ongoing'],true)): ?>
  <?php if (($request['status'] ?? '')==='declined'): ?><p><?php echo e('Cancellation request declined · '.$request['review']['reason']); ?></p><?php endif; ?>
  <form method="post" action="<?php echo e($target); ?>" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <input type="hidden" name="operation" value="request-cancellation">
    <p>Cancellation charge if requested now <?php echo e($money(booking_cancellation_fee($terms['cancellation'] ?? null,
        $summary['estimated'],$booking['starts_at'],$booking['status'],'customer-cancel',time()))); ?>.</p>
    <label class="field-label">Cancellation reason<textarea class="form-input" name="reason" maxlength="400" required></textarea></label>
    <button type="submit" class="btn-primary">Request Cancellation</button>
  </form>
<?php endif; ?>
<script src="<?php echo e(asset_url('assets/js/booking-payments.js')); ?>" defer></script>
