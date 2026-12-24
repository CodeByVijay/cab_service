<div class="mod-stack">
 <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
 <?php if ($corporatePage==='accounts' && $can('crm.customer-directory.create') && $can('crm.corporate-accounts.edit')): ?><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('customers.php?action=add&customer_type=corporate')); ?>">Add Corporate Customer</a><?php endif; ?></div>
 <?php if ($error): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
 <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>
 <form class="adm-card adm-card__body mod-stack" method="get"><div class="mod-form-grid mod-form-grid--3">
 <label class="adm-field"><span class="adm-label">Corporate account *</span><select class="adm-input" name="customer" required><option value="">Select account</option><?php foreach ($accounts as $option): ?><option value="<?php echo (int)$option['id']; ?>" <?php echo $customer===(int)$option['id']?'selected':''; ?>><?php echo e($option['name'].' · '.$option['status']); ?></option><?php endforeach; ?></select></label>
 <?php if ($corporatePage!=='accounts'): ?><?php billing_field('from','Period from',['from'=>$from],'date',true);billing_field('to','Period through',['to'=>$to],'date',true); ?><?php endif; ?>
 </div><div><button class="adm-btn adm-btn--soft">View Account</button></div></form>
 <?php if ($account): ?>
 <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title"><?php echo e($account['company_legal_name'] ?: $account['name']); ?></h2>
 <div class="mod-form-actions">
 <?php foreach (['accounts'=>['crm.corporate-accounts.view','Corporate Accounts'],'billing'=>['payments.corporate-billing.view','Corporate Billing'],'statements'=>['payments.corporate-statements.view','Statements & Outstanding']] as $key=>[$permission,$label]): if ($corporatePage!==$key && $can($permission)): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('corporate-'.$key.'.php?customer='.$customer)); ?>"><?php echo e($label); ?></a><?php endif; endforeach; ?>
 <?php if ($can('crm.customer-directory.view')): ?><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('customers.php?id='.$customer)); ?>">Customer Profile & Credit Configuration</a><?php endif; ?>
 <?php if ($can('bookings.create-booking.create')): ?><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('booking-create.php?customer='.$customer)); ?>">Create Booking</a><?php endif; ?>
 </div></div></section>
 <?php if ($corporatePage==='accounts'): ?>
 <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Employees & Authorized Booking Contacts</h2>
 <?php foreach (corporate_contacts($db,$customer) as $contact): ?><details><summary class="adm-btn adm-btn--ghost"><?php echo e($contact['name'].' · '.$contact['status']); ?></summary>
 <?php if ($can('crm.corporate-accounts.edit')): $contactInput=$contact; $contactInput['contact_id']=$contact['id']; require __DIR__.'/corporate-contact-form.php'; else: ?><p><?php echo e(($contact['department'] ?? '').' · '.($contact['mobile'] ?? '').' · '.($contact['email'] ?? '')); ?></p><?php endif; ?></details><?php endforeach; ?>
 <?php if ($can('crm.corporate-accounts.edit')): ?><details><summary class="adm-btn adm-btn--soft">Add Contact</summary><?php $contactInput=[];require __DIR__.'/corporate-contact-form.php'; ?></details><?php endif; ?>
 </div></section>
 <?php elseif ($corporatePage==='statements'): $summary=corporate_summary($db,$customer); ?>
 <section class="adm-card"><div class="adm-card__body"><h2 class="adm-card__title">Current Outstanding & Credit · <?php echo e($account['credit_status']); ?></h2><dl class="mod-record-card__grid">
 <?php foreach (['limit'=>'Credit limit','used'=>'Used credit','available'=>'Available credit','unbilled'=>'Confirmed unbilled bookings','invoiced'=>'Total issued invoices','payments'=>'Verified net payments','unallocated'=>'Unallocated advances','outstanding'=>'Outstanding invoices','overdue'=>'Overdue invoices'] as $key=>$label): ?><div><dt><?php echo e($label); ?></dt><dd><?php echo e(billing_amount($summary[$key],$site['currency_code'])); ?></dd></div><?php endforeach; ?></dl>
 <h3>Invoice ageing</h3><dl class="mod-record-card__grid"><?php foreach ($summary['ageing'] as $label=>$amount): ?><div><dt><?php echo e($label); ?></dt><dd><?php echo e(billing_amount($amount,$site['currency_code'])); ?></dd></div><?php endforeach; ?></dl>
 <h3>Outstanding invoices</h3><?php foreach (corporate_invoices($db,$customer) as $invoice): $due=corporate_invoice_outstanding($db,$invoice);if (!$due) {continue;} ?><p><?php echo e($invoice['number'].' · Due '.$invoice['due_date'].' · '.billing_amount($due,$invoice['currency'])); ?><?php if ($can('payments.invoices.view')): ?> <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('invoice-view.php?id='.$invoice['id'])); ?>">View</a><?php endif; ?></p><?php endforeach; ?>
 </div></section>
 <?php if ($statement): ?><section class="adm-card"><div class="adm-card__body mod-stack"><?php require __DIR__.'/corporate-statement.php'; ?><div><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('corporate-statements.php?'.http_build_query(['customer'=>$customer,'from'=>$from,'to'=>$to,'document'=>'pdf']))); ?>">Download Statement PDF</a></div></div></section><?php endif; ?>
 <?php else: ?>
 <?php if ($can('payments.corporate-billing.issue') && $can('payments.invoices.issue')): ?>
 <form method="post" class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Individual / Consolidated Invoice</h2><?php billing_hidden(); ?><input type="hidden" name="operation" value="issue"><input type="hidden" name="request_key" value="<?php echo e(bin2hex(random_bytes(32))); ?>">
 <p>Select one trip for an individual invoice or multiple trips for a consolidated invoice. Only completed trips with approved final fares and no active invoice appear. Use Statements for trips already invoiced.</p>
 <?php billing_field('place','Approved place-of-supply state code',$_POST); ?>
 <?php foreach ($eligible as $trip): ?><div class="mod-checkbox-panel"><label class="adm-checkbox-label"><input type="checkbox" name="booking_ids[]" value="<?php echo (int)$trip['id']; ?>"> <?php echo e($trip['reference'].' · '.crm_local($trip['starts_at']).' · '.$trip['customer_name']); ?></label></div><?php endforeach; ?>
 <?php if (!$eligible): ?><p>No eligible completed trips in this period.</p><?php else: ?><div><button class="adm-btn adm-btn--primary">Issue Selected Trips</button></div><?php endif; ?></div></form><?php endif; ?>
 <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Corporate Payments & Invoice Allocations</h2>
 <p>Record a payment once in Payment Transactions using “Corporate account payment”. Verify it through the existing verification workflow, then allocate it here. Pending payments have no available balance.</p>
 <?php $bookings=corporate_bookings($db,$customer);if ($bookings && $can('payments.payment-transactions.record')): ?><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('payments.php?action=add&corporate=1&booking='.$bookings[0]['id'])); ?>">Record Corporate Account Payment</a><?php endif; ?>
 <?php if ($can('payments.corporate-billing.allocate')): ?>
 <form method="post" class="mod-stack" data-corporate-allocation><?php billing_hidden(); ?><input type="hidden" name="operation" value="allocate">
 <label class="adm-field"><span class="adm-label">Verified account payment *</span><select class="adm-input" name="payment_id" required><option value="">Select verified payment</option><?php foreach (corporate_payments($db,$customer) as $payment): if (!$payment['corporate_customer_id']) {continue;}$available=corporate_payment_available($db,$payment);if (!$available) {continue;} ?><option value="<?php echo (int)$payment['id']; ?>"><?php echo e('#'.$payment['id'].' · Available '.billing_amount($available,$payment['currency'])); ?></option><?php endforeach; ?></select></label>
 <?php billing_field('allocation_mode','Allocation method',$_POST+['allocation_mode'=>'oldest'],'select',true,['oldest'=>'Oldest outstanding first','manual'=>'Manual invoice amounts']); ?>
 <div data-manual-allocations class="mod-stack"><?php foreach (corporate_invoices($db,$customer) as $invoice): $due=corporate_invoice_outstanding($db,$invoice);if (!$due) {continue;} ?><label class="adm-field"><span class="adm-label"><?php echo e($invoice['number'].' · Due '.$invoice['due_date'].' · Outstanding '.billing_amount($due,$invoice['currency'])); ?></span><input class="adm-input" type="number" name="amounts[<?php echo (int)$invoice['id']; ?>]" min="0" step="0.01" max="<?php echo e(pricing_money($due)); ?>" value="0.00" placeholder="Enter allocation amount"></label><?php endforeach; ?></div>
 <div><button class="adm-btn adm-btn--primary">Allocate Verified Payment</button></div></form><?php endif; ?>
 <?php foreach (corporate_allocations($db,$customer) as $allocation): ?><details><summary class="adm-btn adm-btn--ghost"><?php echo e('Payment #'.$allocation['payment_id'].' → '.$allocation['number'].' · '.$allocation['amount'].($allocation['reversed_at']?' · Reversed':'')); ?></summary>
 <?php if (!$allocation['reversed_at'] && $can('payments.corporate-billing.reverse')): ?><form method="post" class="mod-stack"><?php billing_hidden(); ?><input type="hidden" name="operation" value="reverse-allocation"><input type="hidden" name="allocation_id" value="<?php echo (int)$allocation['id']; ?>"><?php billing_field('reason','Reason for allocation reversal',[],'textarea',true); ?><div><button class="adm-btn adm-btn--ghost">Reverse Allocation</button></div></form><?php endif; ?></details><?php endforeach; ?>
 </div></section>
 <?php endif; endif; ?>
</div>
