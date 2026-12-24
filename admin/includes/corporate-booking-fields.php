<fieldset class="adm-field mod-span-2" data-corporate-booking <?php echo !$corporateFixed?'hidden':''; ?>><legend class="adm-label">Corporate Billing Details</legend>
<p>Passenger contact details remain separate. Billing identity is saved with the booking; use an existing discount or accepted quotation for agreed corporate pricing.</p>
<div class="mod-form-grid mod-form-grid--3">
<?php foreach (corporate_booking_fields() as $key=>$label) {billing_field($key,$label,$corporateInput,$key==='corp_billing_email'?'email':'text');} ?>
<label class="adm-field"><span class="adm-label">Authorized booking contact</span><select class="adm-input" name="corporate_contact_id"><option value="">Select (optional)</option>
<?php foreach ($corporateContacts as $contact): if ($contact['status']!=='active') {continue;} ?><option data-customer="<?php echo (int)$contact['customer_id']; ?>" value="<?php echo (int)$contact['id']; ?>" <?php echo (int)($corporateInput['corporate_contact_id'] ?? 0)===(int)$contact['id']?'selected':''; ?>><?php echo e($contact['name']); ?></option><?php endforeach; ?></select></label>
<?php billing_field('payment_arrangement','Payment arrangement',$corporateInput+['payment_arrangement'=>'immediate'],'select',true,['immediate'=>'Immediate payment','partial'=>'Partial advance + corporate credit','credit'=>'Full corporate credit']); ?>
<div data-corporate-advance><?php billing_field('corporate_advance','Required verified advance',$corporateInput,'number',true); ?></div>
</div></fieldset>
