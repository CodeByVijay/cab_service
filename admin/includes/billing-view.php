<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title"><?php echo e($mode==='add' ? $createLabel : $page_heading); ?></h1></div>
    <div class="mod-head__actions">
    <?php if ($billingKind==='pending' && cab_admin_can($db,$actor,'payments.payment-proofs.view')): ?>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php?status=pending')); ?>">Review Payment Proofs</a>
    <?php endif; ?>
    <?php if ($mode!=='list'): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Back to list</a>
    <?php elseif ($create && $can($create)): ?><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url($listPage.'?action=add')); ?>"><?php echo e($createLabel); ?></a><?php endif; ?>
    </div>
  </div>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <?php if ($mode==='list'): ?>
  <form class="adm-card mod-filters" method="get">
    <?php foreach (['booking','customer'] as $key): if ($filters[$key]): ?><input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e((string)$filters[$key]); ?>"><?php endif; endforeach; ?>
    <?php billing_field('q','Search',['q'=>$filters['query']]); ?>
    <?php billing_field('status','Status',$filters,'select',false,[''=>'All statuses']+array_combine($list['statuses'],array_map('ucfirst',$list['statuses']))); ?>
    <?php billing_field('sort','Sort by',$filters,'select',false,['newest'=>'Newest first','oldest'=>'Oldest first','amount'=>'Highest amount','name'=>'Customer']); ?>
    <?php billing_field('size','Rows per page',['size'=>$size],'select',false,[10=>'10',25=>'25',50=>'50',100=>'100']); ?>
    <div class="mod-filters__actions">
      <button class="adm-btn adm-btn--primary">Apply</button>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Clear filters</a>
    </div>
  </form>
  <?php if ($filters['query'] || $filters['status'] || $filters['booking'] || $filters['customer']): ?>
    <div class="mod-status-row"><?php foreach (['query','status','booking','customer'] as $key): if ($filters[$key]): ?>
      <span class="adm-badge adm-badge--info"><?php echo e(ucfirst($key).' · '.$filters[$key]); ?></span>
    <?php endif; endforeach; ?></div>
  <?php endif; ?>
  <?php if (!$list['rows']): ?><div class="adm-card mod-empty">
    <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="inbox"></i></span>
    <strong>No matching billing records</strong>
    <p class="mod-empty__hint">Try adjusting or clearing your search filters.</p>
  </div><?php else:
      $canBook = cab_admin_can($db,$actor,'bookings.all-bookings.view');
      $canRecord = cab_admin_can($db,$actor,'payments.payment-transactions.record') && cab_admin_can($db,$actor,'payments.payment-transactions.view');
      $links = static function (array $record) use ($viewPage,$billingKind,$canBook,$canRecord): void {
          if ($billingKind!=='pending') {
              ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url($viewPage.'?id='.$record['id'])); ?>">View record</a><?php
          } else {
              if ($canRecord): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('payments.php?action=add&booking='.$record['booking_id'])); ?>">Record Payment</a><?php endif;
              if ($canBook): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(admin_page_url('booking-view.php?id='.$record['booking_id'])); ?>">View Booking</a><?php endif;
              ?><a href="tel:<?php echo e($record['customer_mobile']); ?>">Call</a><?php
              if ($record['customer_email']): ?> <a href="mailto:<?php echo e($record['customer_email']); ?>">Email</a><?php endif;
          }
      };
      $description = static function (array $record) use ($billingKind): string {
          if ($billingKind==='pending') {
              return ucfirst($record['booking_status']).' · '.($record['final_payable']===null ? 'Estimate ' : 'Final ')
                  .$record['currency'].' '.$record['payable'].' · Net received '.$record['currency'].' '.$record['net'];
          }
          return $record['reference'] ?: '—';
      };
  ?>
  <div class="adm-card adm-table-wrap mod-desktop-view">
    <table class="adm-table"><thead><tr><th>Booking / Customer</th><th>Details</th><th><?php echo $billingKind==='pending' ? 'Outstanding' : 'Amount'; ?></th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($list['rows'] as $record): ?><tr>
      <td><strong><?php echo e($record['booking_reference']); ?></strong><br><?php echo e($record['customer_name']); ?></td>
      <td><?php echo e($description($record)); ?></td><td><?php echo e($record['currency'].' '.$record['amount']); ?></td>
      <td><?php billing_status($record['status']); ?></td><td><?php echo e(crm_local($record['date_value'])); ?></td><td><?php $links($record); ?></td>
    </tr><?php endforeach; ?></tbody></table>
  </div>
  <div class="mod-mobile-view mod-stack">
    <?php foreach ($list['rows'] as $record): ?><article class="adm-card"><div class="adm-card__body mod-stack">
      <strong><?php echo e($record['booking_reference'].' · '.$record['customer_name']); ?></strong>
      <div><?php echo e($description($record)); ?></div>
      <div><?php echo e($record['currency'].' '.$record['amount'].' · '.crm_local($record['date_value'])); ?> <?php billing_status($record['status']); ?></div>
      <div class="mod-form-actions"><?php $links($record); ?></div>
    </div></article><?php endforeach; ?>
  </div>
  <nav class="mod-pagination" aria-label="Billing pages">
    <span><?php echo (int)$list['count']; ?> records · Page <?php echo (int)$list['page']; ?> of <?php echo (int)ceil($list['count']/$size); ?></span>
    <div class="mod-pagination__btns">
      <?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
          $target = $list['page']+$step;
          if ($target<1 || $target>ceil($list['count']/$size)) {continue;}
          ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url($listPage.'?'.http_build_query($listQuery+['page'=>$target]))); ?>"><?php echo e($label); ?></a><?php endforeach; ?>
    </div>
  </nav>
  <?php endif; elseif ($mode==='add'): ?>
  <form method="post" class="adm-card" data-billing-transaction data-balance-url="<?php echo e(admin_page_url($listPage.'?action=add&balance=1')); ?>">
    <div class="adm-card__body mod-stack">
      <?php billing_hidden(); ?>
      <input type="hidden" name="request_key" value="<?php echo e($input['request_key']); ?>">
      <input type="hidden" name="operation" value="<?php echo e($create); ?>">

      <section class="mod-form-section">
        <div class="mod-form-section__head">
          <h2 class="mod-form-section__title"><?php echo $billingKind==='refund' ? 'Original Payment Selection' : 'Booking Selection'; ?></h2>
          <p class="mod-form-section__sub"><?php echo $billingKind==='refund' ? 'Search by customer or booking reference to select the payment being refunded.' : 'Search by customer name or booking reference to link this transaction.'; ?></p>
        </div>
        <div class="mod-form-grid">
          <label class="adm-field"><span class="adm-label">Find by customer or booking reference</span>
            <input type="search" class="adm-input" data-billing-lookup maxlength="100" placeholder="Search by customer name or booking reference">
          </label>
          <?php if ($billingKind==='refund'):
              $choices = [''=>'Select a payment'];
              foreach (billing_refund_choices($db,$selectedPayment) as $choice) {
                  $choices[$choice['id']] = $choice['booking_reference'].' · '.($choice['reference'] ?: 'Receipt '.$choice['id']).' · '.billing_amount((int)$choice['refundable'],$choice['currency']).' payment remaining';
              }
              billing_field('payment_id','Original payment',$input,'select',true,$choices);
          else:
              $choices = [''=>'Select a booking'];
              foreach (billing_booking_choices($db,$billingKind,$selectedBooking) as $choice) {
                  $choices[$choice['id']] = $choice['reference'].' · '.$choice['customer_name'];
              }
              billing_field('booking_id','Booking',$input,'select',true,$choices);
          endif; ?>
        </div>
        <p class="adm-alert adm-alert--info" data-billing-balance role="status" hidden></p>
      </section>

      <?php if ($billingKind==='payment'):
          $paymentSettings = company_settings($db,'payments');
          $methods = billing_enabled_methods($paymentSettings); ?>
        <section class="mod-form-section">
          <div class="mod-form-section__head">
            <h2 class="mod-form-section__title">Payment Details</h2>
            <p class="mod-form-section__sub">Choose the payment type, method, amount, and transaction date.</p>
          </div>
          <fieldset class="adm-field">
            <legend class="adm-label">Payment type <span class="mod-req">*</span></legend>
            <div class="vc-radio-group">
              <?php foreach (['advance'=>'Advance','partial'=>'Partial','full'=>'Full outstanding','final'=>'Final balance'] as $key=>$label): ?>
                <label class="vc-radio-pill"><input type="radio" name="purpose" value="<?php echo e($key); ?>" required <?php echo ($input['purpose'] ?? 'partial')===$key ? 'checked' : ''; ?>><?php echo e($label); ?></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <div class="mod-form-grid mod-form-grid--3">
            <?php
            billing_field('method','Payment method',$input,'select',true,[''=>'Select a method']+$methods);
            billing_field('amount','Payment amount',$input,'number',true,[],'Enter payment amount');
            billing_field('paid_at','Payment date and time',$input,'datetime-local',true);
            ?>
          </div>
          <div class="mod-form-grid">
            <?php billing_field('reference','External reference',$input,'text',false,[],'Enter UTR or transaction reference'); ?>
            <div class="mod-span-full">
              <?php billing_field('remarks','Payment remarks',$input,'textarea',false,[],'Enter payment remarks'); ?>
            </div>
          </div>
        </section>

        <?php if (isset($methods['cash']) && cab_admin_can($db,$actor,'payments.payment-transactions.cash-record')): ?>
          <section class="mod-form-section" data-payment-cash>
            <div class="mod-form-section__head">
              <h2 class="mod-form-section__title">Cash Collection Details</h2>
              <p class="mod-form-section__sub">Specify where and by whom cash was collected.</p>
            </div>
            <div class="mod-form-grid mod-form-grid--3">
              <?php billing_field('collection_stage','Cash collection stage',$input,'select',true,[
                  'office'=>'At office','booking'=>'During booking','before-trip'=>'Before trip','during-trip'=>'During trip','after-trip'=>'After trip']);
              $cashOptions=cash_options($db);
              billing_field('collector_type','Collector type',$input+['collector_type'=>'staff'],'select',true,['staff'=>'Staff / admin','driver'=>'Assigned driver']);
              ?><div data-collector-choice="staff"><?php
              billing_field('collected_by','Collector',$input+['collected_by'=>(string)$actor],'select',true,
                  [''=>'Select staff']+array_column($cashOptions['staff'],'name','id'));
              ?></div><div data-collector-choice="driver"><?php
              billing_field('collector_driver_id','Assigned driver',$input,'select',true,
                  [''=>'Select assigned driver']+array_column($cashOptions['driver'],'name','id'));
              ?></div>
            </div>
            <?php if (($paymentSettings['cash_policy'] ?? '')==='trusted' && cab_admin_can($db,$actor,'payments.payment-transactions.cash-direct')): ?>
              <div class="mod-checkbox-panel">
                <label class="adm-checkbox-label"><input name="cash_direct" type="checkbox" value="1"> Verify this cash receipt now</label>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <?php if (cab_admin_can($db,$actor,'payments.corporate-billing.allocate')): ?>
          <div class="mod-checkbox-panel" data-corporate-payment hidden>
            <label class="adm-checkbox-label"><input type="checkbox" name="corporate_payment" value="1" <?php echo ($input['corporate_payment'] ?? $_GET['corporate'] ?? '')==='1'?'checked':''; ?>> Corporate account payment / unallocated advance (requires a corporate booking)</label>
          </div>
        <?php endif; ?>

        <div class="adm-alert adm-alert--info" role="note">
          <i data-lucide="info" aria-hidden="true"></i>
          <span>Manual payments are recorded as pending until staff verify receipt.</span>
        </div>

      <?php elseif ($billingKind==='refund'): ?>
        <section class="mod-form-section">
          <div class="mod-form-section__head">
            <h2 class="mod-form-section__title">Refund Details</h2>
            <p class="mod-form-section__sub">Specify the refund category, amount, and reason.</p>
          </div>
          <div class="mod-form-grid">
            <?php
            billing_field('kind','Refund type',$input,'select',true,['other'=>'Other approved refund','cancellation'=>'Cancellation',
                'excess'=>'Excess payment','fare-reduction'=>'Fare reduction','duplicate'=>'Duplicate receipt']);
            billing_field('amount','Refund amount',$input,'number',true,[],'Enter refund amount');
            ?>
            <div class="mod-span-full">
              <?php billing_field('reason','Refund reason',$input,'textarea',true,[],'Enter reason for refund'); ?>
            </div>
          </div>
        </section>

      <?php else:
          $tax = company_settings($db,'tax'); ?>
        <section class="mod-form-section">
          <div class="mod-form-section__head">
            <h2 class="mod-form-section__title">Invoice Billing Details</h2>
            <p class="mod-form-section__sub">Confirm billing address, place of supply, and tax identifiers.</p>
          </div>
          <div class="mod-form-grid">
            <div class="mod-span-full">
              <?php billing_field('billing_address','Customer billing address',$input,'textarea',false,[],'Enter customer billing address'); ?>
            </div>
            <?php
            billing_field('place','Place of supply (blank uses agreed default)',$input,'text',false,[],'Enter place of supply state code');
            billing_field('billing_state','Customer billing state code',$input,'text',false,[],'Enter customer billing state code');
            billing_field('gstin','Customer GSTIN',$input,'text',false,[],'Enter customer GSTIN');
            if (cab_admin_can($db,$actor,'settings.tax-invoice-settings.edit')) {
                billing_field('exemption','Approved exemption reason (optional)',$input,'text',false,[],'Enter approved exemption reason');
            }
            ?>
          </div>
          <fieldset class="adm-field" data-booking-corporate-preview hidden>
            <legend class="adm-label">Corporate Billing</legend>
            <p class="adm-field__hint">Billing identity and employee references use the saved booking snapshot.</p>
            <div class="mod-form-grid mod-form-grid--3" data-corporate-billing-fields>
              <?php foreach (['corp_company_name'=>'Company legal name']+corporate_booking_fields() as $key=>$label): ?>
              <label class="adm-field"><span class="adm-label"><?php echo e($label); ?></span><input class="adm-input" data-corporate-preview="<?php echo e($key); ?>" placeholder="Auto-filled from booking" readonly disabled></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
        </section>
      <?php endif; ?>

      <div class="mod-form-actions">
        <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Cancel</a>
        <button class="adm-btn adm-btn--primary" type="submit"><?php echo e($createLabel); ?></button>
      </div>
    </div>
  </form>
  <?php else: require __DIR__.'/billing-record.php'; endif; ?>
</div>
