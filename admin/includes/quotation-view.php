<div class="mod-stack">
  <div class="mod-head">
    <h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
    <?php if ($mode==='list' && $can('create')): ?>
      <a class="adm-btn adm-btn--primary" href="<?php echo e($pageUrl.'?action=add'); ?>">Create Quotation</a>
    <?php elseif ($mode!=='list'): ?>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e($pageUrl); ?>">Back to Quotations</a>
    <?php endif; ?>
  </div>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <?php if ($mode==='list'): ?>
    <form class="adm-card mod-filters" method="get">
      <?php billing_field('q','Customer or quotation reference',['q'=>$search]); ?>
      <?php billing_field('status','Status',['status'=>$status],'select',false,
        [''=>'All statuses','draft'=>'Draft','issued'=>'Issued','expired'=>'Expired','rejected'=>'Rejected','withdrawn'=>'Withdrawn',
         'superseded'=>'Superseded','converted'=>'Converted to booking']); ?>
      <?php billing_field('size','Rows per page',['size'=>$size],'select',false,[10=>'10',25=>'25',50=>'50',100=>'100']); ?>
    <div class="mod-filters__actions">
      <button class="adm-btn adm-btn--primary">Apply Filters</button>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e($pageUrl); ?>">Clear</a>
    </div>
    </form>
    <?php if (!$list['rows']): ?><div class="adm-card mod-empty">
      <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="file-text"></i></span>
      <strong>No matching quotations</strong>
      <p class="mod-empty__hint">Try adjusting or clearing your search filters.</p>
    </div><?php else: ?>
      <div class="adm-card adm-table-wrap mod-desktop-view">
        <table class="adm-table"><thead><tr><th>Quotation</th><th>Customer</th><th>Offered Fare</th><th>Status</th><th>Valid Until</th><th>Action</th></tr></thead>
          <tbody><?php foreach ($list['rows'] as $entry): ?><tr>
            <td><?php echo e($entry['reference']); ?></td><td><?php echo e($entry['name']); ?></td>
            <td><?php echo e($entry['currency'].' '.$entry['offered_fare']); ?></td>
            <td><?php billing_status($entry['display_status']); ?></td><td><?php echo e(crm_local($entry['valid_until'])); ?></td>
            <td><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl.'?id='.$entry['id']); ?>">View</a></td>
          </tr><?php endforeach; ?></tbody>
        </table>
      </div>
      <div class="mod-mobile-view mod-stack"><?php foreach ($list['rows'] as $entry): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack">
          <strong><?php echo e($entry['reference'].' · '.$entry['name']); ?></strong>
          <p><?php echo e($entry['currency'].' '.$entry['offered_fare'].' · '.crm_local($entry['valid_until'])); ?> <?php billing_status($entry['display_status']); ?></p>
          <div><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl.'?id='.$entry['id']); ?>">View</a></div>
        </div></article>
      <?php endforeach; ?></div>
      <nav class="mod-pagination" aria-label="Quotation pages">
        <span><?php echo (int)$list['count']; ?> quotations · Page <?php echo (int)$list['page']; ?></span>
        <div class="mod-pagination__btns"><?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
          $target=$list['page']+$step;
          if ($target<1 || $target>ceil($list['count']/$size)) {continue;}
          ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl.'?'.http_build_query([
              'q'=>$search,'status'=>$status,'size'=>$size,'page'=>$target])); ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?></div>
      </nav>
    <?php endif; ?>
  <?php elseif ($mode==='view'): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <div><?php billing_status($row['status']==='issued' && $row['valid_until']<=gmdate('Y-m-d H:i:s') ? 'expired' : $row['status']); ?></div>
      <?php require __DIR__.'/quotation-content.php'; ?>
      <?php if ($row['internal_reason']): ?><p class="adm-alert">Internal negotiation notes<br><?php echo nl2br(e($row['internal_reason'])); ?></p><?php endif; ?>
      <div class="mod-form-actions">
        <?php if ($row['status']==='draft' && $can('edit')): ?>
          <a class="adm-btn adm-btn--primary" href="<?php echo e($pageUrl.'?id='.$id.'&action=edit'); ?>">Edit Draft</a>
        <?php endif; ?>
        <a class="adm-btn adm-btn--soft" href="<?php echo e($pageUrl.'?id='.$id.'&document=pdf'); ?>">Download Quotation PDF</a>
        <?php if ($row['previous_id']): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e($pageUrl.'?id='.$row['previous_id']); ?>">Previous Version</a><?php endif; ?>
      </div>
      <?php if ($issuedLink): ?>
        <div class="adm-alert" data-quotation-share data-path="<?php echo e(admin_app_base_path().'/quotation.php'); ?>"
          data-token="<?php echo e($issuedLink['token']); ?>" data-mobile="<?php echo e($details['contact']['mobile']); ?>">
          <div class="mod-stack">
            <label>Customer link <input class="adm-input" data-quotation-link readonly></label>
            <p>Verification code <strong><?php echo e($issuedLink['code']); ?></strong>. Share it separately with the intended customer.</p>
            <div class="mod-form-actions"><button class="adm-btn adm-btn--soft" type="button" data-quotation-copy>Copy Link</button>
              <a class="adm-btn adm-btn--soft" target="_blank" rel="noopener noreferrer" data-quotation-whatsapp hidden>Open WhatsApp</a></div>
          </div>
        </div>
      <?php endif; ?>
      <?php if ($row['status']==='converted' && $row['booking_id'] && cab_admin_can($db,$actor,'bookings.all-bookings.view')): ?>
        <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('booking-view.php?id='.$row['booking_id'])); ?>">View Accepted Booking</a>
      <?php endif; ?>
      <?php if ($row['acceptance']): $response=json_decode($row['acceptance'],true,512,JSON_THROW_ON_ERROR); ?>
        <p><?php echo e(ucfirst($response['decision']).' · '.$response['method'].' · '.crm_local($row['responded_at'])); ?></p>
        <?php if (!empty($response['evidence'])): ?><p><?php echo e($response['evidence']); ?></p><?php endif; ?>
      <?php endif; ?>
      <?php if (($row['status']==='issued' || $row['status']==='draft' && $can('issue')) && $can('offline')): ?>
        <details><summary>Record Offline Acceptance</summary><form method="post" class="mod-stack" data-billing-transaction>
          <?php billing_hidden(); ?>
          <input type="hidden" name="revision" value="<?php echo (int)$row['revision']; ?>">
          <input type="hidden" name="operation" value="offline">
          <?php billing_field('method','Acceptance method',[],'select',true,[''=>'Choose','in-person'=>'In person','phone'=>'Phone','whatsapp'=>'WhatsApp']);
          billing_field('evidence','Customer confirmation and reference',[],'textarea',true); ?>
          <button class="adm-btn adm-btn--primary">Accept on Customer’s Behalf</button>
        </form></details>
      <?php endif; ?>
      <?php foreach (['issue'=>'Issue Quotation','withdraw'=>'Withdraw Quotation','revise'=>'Create Revision'] as $operation=>$label):
        $states = ['issue'=>['draft'],'withdraw'=>['draft','issued'],'revise'=>['issued','withdrawn','rejected']][$operation];
        if (!$can($operation) || !in_array($row['status'],$states,true)) {continue;}
        ?><details><summary><?php echo e($label); ?></summary><form method="post" class="mod-stack" data-billing-transaction>
          <?php billing_hidden(); ?>
          <input type="hidden" name="revision" value="<?php echo (int)$row['revision']; ?>">
          <input type="hidden" name="operation" value="<?php echo e($operation); ?>">
          <button class="adm-btn adm-btn--soft">Confirm <?php echo e($label); ?></button>
        </form></details>
      <?php endforeach; ?>
    </div></section>
  <?php else: ?>
    <form id="booking-request-form" method="post" class="adm-card" data-billing-transaction data-special-quotation>
      <div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <input type="hidden" name="operation" value="save">
        <input type="hidden" name="revision" value="<?php echo (int)($row['revision'] ?? 0); ?>">
        <?php foreach (['source_booking_id','enquiry_id'] as $key): ?>
          <?php if (!empty($input[$key])): ?><input type="hidden" name="<?php echo e($key); ?>" value="<?php echo (int)$input[$key]; ?>"><?php endif; ?>
        <?php endforeach; ?>
        <h2 class="adm-card__title">Customer and Trip</h2>
        <div class="mod-form-grid mod-form-grid--3">
          <?php $choices = [''=>'Choose a customer']; foreach ($options['customers'] as $customer) {$choices[$customer['id']]=$customer['name'].' · '.$customer['mobile'];}
          billing_field('customer_id','Customer',$input,'select',true,$choices);
          billing_field('service','Service',$input,'select',true,[''=>'Choose a service']+booking_modes(isset($specialOptions['driver-only'])));
          if ($specialOptions) {billing_field('special_type','Special service',$input,'select',false,[''=>'Standard trip']+$specialOptions);}
          foreach ([
              'pickup_id'=>['Pickup location','locations','one-way round-trip'],
              'drop_id'=>['Destination','locations','one-way round-trip'],
              'location_id'=>['City or locality','locations','in-city hourly airport'],
              'area_id'=>['Service area','areas','in-city hourly'],
              'airport_id'=>['Airport','airports','airport'],
              'terminal_id'=>['Terminal','terminals','airport'],
              'category_id'=>['Vehicle category','categories','one-way round-trip in-city hourly airport'],
              'package_id'=>['Rental package','packages','hourly'],
              'fare_rule_id'=>['Fare package','fare_choices','one-way round-trip in-city airport'],
          ] as $field=>[$label,$source,$modes]): ?>
            <label class="adm-field" data-booking-modes="<?php echo e($modes); ?>"><span class="adm-label"><?php echo e($label); ?></span>
              <select class="adm-input" name="<?php echo e($field); ?>" data-searchable="true"><option value="">Select</option>
              <?php foreach ($options[$source] as $option): ?>
                <option value="<?php echo (int)$option['id']; ?>" <?php echo (int)($input[$field] ?? 0)===(int)$option['id'] ? 'selected' : ''; ?>
                  data-service="<?php echo e($option['service'] ?? ''); ?>" data-airport="<?php echo (int)($option['airport_id'] ?? 0); ?>" data-transfer="<?php echo e($option['transfers'] ?? ''); ?>"
                  data-category="<?php echo (int)($option['category_id'] ?? 0); ?>" data-city="<?php echo (int)($option['location_id'] ?? 0); ?>"
                  data-area="<?php echo (int)($option['area_id'] ?? 0); ?>" data-local="<?php echo (int)($option['local_cab'] ?? 0); ?>"
                  data-hourly="<?php echo (int)($option['hourly_rental'] ?? 0); ?>"><?php echo e($option['name']); ?></option>
              <?php endforeach; ?>
              </select>
            </label>
          <?php endforeach; ?>
          <div data-booking-modes="airport"><?php billing_field('direction','Transfer direction',$input,'select',true,[''=>'Select','pickup'=>'Airport pickup','drop'=>'Airport drop-off']); ?></div>
          <?php foreach ([
              'pickup_at'=>['Pickup date and time','datetime-local',''],'return_at'=>['Return date and time','datetime-local','round-trip'],
              'distance_km'=>['Validated distance in km','number',''],'duration_minutes'=>['Estimated minutes','number','one-way in-city hourly airport driver-only'],
              'waiting_minutes'=>['Estimated waiting minutes','number',''],'coupon'=>['Coupon','text',''],
              'pickup_address'=>['Pickup address','text',''],'drop_address'=>['Drop address','text','one-way round-trip in-city airport'],
              'passengers'=>['Passengers','text','one-way round-trip in-city hourly airport'],'luggage'=>['Bags','text','one-way round-trip in-city hourly airport'],'flight'=>['Flight number','text','airport'],
              'requirements'=>['Trip requirements','text',''],
          ] as $field=>[$label,$type,$modes]): ?>
            <div data-booking-modes="<?php echo e($modes); ?>"><?php billing_field($field,$label,$input,$type); ?></div>
          <?php endforeach; ?>
          <label class="adm-field"><span class="adm-label">Itinerary stops (one per line)</span>
            <textarea class="mod-textarea" name="stops" maxlength="1200" placeholder="Enter each itinerary stop on a new line"><?php echo e((string)($input['stops'] ?? '')); ?></textarea>
          </label>
        </div>
        <?php if ($specialOptions): ?>
          <section class="mod-form-grid mod-form-grid--3">
            <label class="adm-field" data-special-field="requirements"><span class="adm-label">Special trip requirements <span class="mod-req">*</span></span>
              <textarea class="mod-textarea" name="special_requirements" maxlength="1200" placeholder="Enter special trip requirements"><?php echo e((string)($input['special_requirements'] ?? '')); ?></textarea>
            </label>
            <div data-special-field="vehicles"><?php billing_field('vehicle_count','Required vehicles',$input+['vehicle_count'=>'1'],'text',false,[],'Enter number of vehicles'); ?></div>
            <div data-special-field="recurring"><?php billing_field('repeat_until','Recurring end date',$input,'date'); ?></div>
            <div data-special-field="recurring"><?php billing_field('repeat_every','Repeat every N days',$input,'text',false,[],'Enter repeat interval in days'); ?></div>
            <div data-special-field="recurring"><?php billing_field('repeat_exceptions','Skip dates (YYYY-MM-DD, comma separated)',$input,'text',false,[],'e.g. 2026-12-25, 2026-12-31'); ?></div>
            <div data-special-field="railway"><?php billing_field('train_reference','Train number / arrival details',$input,'text',false,[],'Enter train number and arrival details'); ?></div>
            <div data-special-field="school">
              <p><?php echo nl2br(e($specialSettings['school_requirements'] ?? '')); ?></p>
              <label><input type="checkbox" name="school_reviewed" value="1" <?php echo !empty($input['school_reviewed']) ? 'checked' : ''; ?>>
                The school transport requirements were reviewed for this offer</label>
            </div>
          </section>
        <?php endif; ?>
        <?php if (!empty($quoteExpenses)): ?>
          <details><summary>Override Expense Responsibilities</summary><div class="mod-form-grid mod-form-grid--3">
            <?php foreach ($quoteExpenses as $expense): if (!$expense['active']) {continue;}
              $key='expense_'.$expense['code'];
              $amountKey=$key.'_amount';
              $currentExpense=$details['quote']['expense_overrides'][$expense['code']] ?? [];
              $allowed=array_intersect_key(expense_treatments(),array_flip(json_decode($expense['treatments'],true,512,JSON_THROW_ON_ERROR)));
              ?><fieldset data-quotation-expense data-treatment="<?php echo e($key); ?>" data-amount="<?php echo e($amountKey); ?>">
                <?php billing_field($key,$expense['name'],$input+[$key=>$currentExpense['treatment'] ?? ''],'select',false,[''=>'Use package rule']+$allowed);
                billing_field($amountKey,'Fixed extra amount',$input+[$amountKey=>$currentExpense['amount'] ?? ''],'number'); ?>
              </fieldset>
            <?php endforeach; ?>
          </div></details>
        <?php endif; ?>
        <details><summary class="adm-btn adm-btn--ghost">Passenger contact (separate from billing customer)</summary><div class="mod-form-grid mod-form-grid--3">
        <?php billing_field('passenger_name','Passenger name (optional override)',$input);billing_field('passenger_mobile','Passenger mobile (optional override)',$input);billing_field('passenger_email','Passenger email (optional override)',$input,'email'); ?>
        </div></details>
        <h2 class="adm-card__title">Fare and Terms</h2>
        <div class="mod-form-grid mod-form-grid--3">
          <?php billing_field('valid_until','Valid until (company time)',$input,'datetime-local',true);
          if ($can('negotiate')) {billing_field('offered_fare','Negotiated fare (blank uses standard)',$input);}
          if ($can('advance')) {billing_field('advance','Override advance (blank uses policy)',$input);}
          if (cab_admin_can($db,$actor,'bookings.all-bookings.waive-cancellation')) {
              billing_field('cancellation_fee','Agreed cancellation charge (optional)',$input);
          }
          billing_field('internal_reason','Internal negotiation reason',$input,'textarea',false,[],'Enter internal negotiation notes');
          ?>
          <label class="adm-field"><span class="adm-label">Customer-visible terms <span class="mod-req">*</span></span>
            <textarea class="mod-textarea" name="terms_text" maxlength="3000" placeholder="Enter terms visible to the customer" required><?php echo e((string)($input['terms_text'] ?? '')); ?></textarea>
          </label>
        </div>
        <div><button class="adm-btn adm-btn--primary">Calculate and Save Draft</button></div>
      </div>
    </form>
  <?php endif; ?>
</div>
