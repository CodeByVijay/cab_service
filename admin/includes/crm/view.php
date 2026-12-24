<?php
function crm_display(array $module, array $row, string $key): string
{
    $value=$row[$key] ?? null;
    if (!isset($module['fields'][$key])) {
        return (string)($value ?? '—');
    }
    if (($module['fields'][$key][1] ?? '') === 'datetime-local' && $value !== null) {
        return crm_local($value);
    }
    return b2_value($module,$row,$key);
}
$base=admin_page_url($module['page']);
?>
<div class="mod-stack">
  <?php if ($crmKey==='customers' && $mode==='view' && cab_admin_can($db,$actor,'payments.payment-transactions.view')): ?>
    <div><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('payments.php?customer='.$id)); ?>">Payment History</a></div>
  <?php endif; ?>

  <?php if ($crmKey==='customers' && $mode==='view' && $record['customer_type']==='corporate' && cab_admin_can($db,$actor,'crm.corporate-accounts.view')): ?><div><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('corporate-accounts.php?customer='.$id)); ?>">Corporate Contacts & Billing</a></div><?php endif; ?>
  <div class="mod-head"><div><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
    <?php if ($mode !== 'list'): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e($base); ?>">Back to list</a>
    <?php elseif ($allowed['create']): ?><a class="adm-btn adm-btn--primary" href="<?php echo e($base.'?action=add'); ?>"><?php echo e($module['add']); ?></a><?php endif; ?>
  </div>
  <?php if ($notice !== ''): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?>
    <?php if ($duplicate): ?><a href="<?php echo e(admin_page_url('customer-view.php?id='.$duplicate['id'])); ?>">Open existing customer</a><?php endif; ?></div><?php endif; ?>
  <?php if ($mode === 'list'): ?>
    <?php if ($crmKey === 'follow-ups'): ?><nav class="adm-tabs" aria-label="Follow-up queues">
      <?php foreach ([''=>'All','today'=>'Today','upcoming'=>'Upcoming','overdue'=>'Overdue','completed'=>'Completed'] as $key=>$label): ?>
      <a class="adm-tab<?php echo $bucket===$key?' is-active':''; ?>" href="<?php echo e($base.'?bucket='.$key); ?>"><?php echo e($label); ?></a><?php endforeach; ?></nav><?php endif; ?>
    <section class="adm-card">
      <form method="get" action="<?php echo e($base); ?>"><div class="mod-toolbar">
        <input type="hidden" name="bucket" value="<?php echo e($bucket); ?>">
        <div class="mod-search"><input type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search records…" aria-label="Search records"></div>
        <div class="mod-filters">
          <?php foreach ($module['filters'] as $field): ?><select class="mod-select" name="<?php echo e($field); ?>" aria-label="<?php echo e($fields[$field][0]); ?>">
            <option value="">All <?php echo e($fields[$field][0]); ?></option>
            <?php foreach ($fields[$field][3] as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo $filterValues[$field]===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?>
          </select><?php endforeach; ?>
          <select name="sort" class="mod-select" aria-label="Sort by">
            <?php foreach ($module['columns'] as $field): ?><option value="<?php echo e($field); ?>" <?php echo $sort===$field?'selected':''; ?>><?php echo e($fields[$field][0] ?? 'Reference'); ?></option><?php endforeach; ?>
          </select>
          <select name="dir" class="mod-select" aria-label="Sort direction"><option value="desc">Descending</option><option value="asc" <?php echo $direction==='asc'?'selected':''; ?>>Ascending</option></select>
          <select name="size" class="mod-select" aria-label="Rows per page"><?php foreach ([10,25,50,100] as $n): ?><option <?php echo $size===$n?'selected':''; ?>><?php echo $n; ?></option><?php endforeach; ?></select>
          <button class="adm-btn adm-btn--soft">Apply</button><a class="adm-btn adm-btn--ghost" href="<?php echo e($base); ?>">Clear filters</a>
        </div></div></form>
      <?php if (!$result['rows']): ?><div class="mod-empty"><strong>No matching records</strong></div><?php else: ?>
        <?php if ($crmKey !== 'follow-ups'): ?><div class="mod-desktop-view adm-table-wrap"><table class="adm-table"><thead><tr>
          <?php foreach ($module['columns'] as $field): ?><th><?php echo e($fields[$field][0] ?? 'Reference'); ?></th><?php endforeach; ?><th>Actions</th>
        </tr></thead><tbody>
          <?php foreach ($result['rows'] as $row): ?><tr data-crm-id="<?php echo (int)$row['id']; ?>">
            <?php foreach ($module['columns'] as $field): ?><td><?php echo e(crm_display($module,$row,$field)); ?></td><?php endforeach; ?>
            <td><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($base.'?id='.$row['id']); ?>">View</a></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <div class="<?php echo $crmKey==='follow-ups'?'mod-followup-grid adm-card__body':'mod-mobile-view'; ?>">
          <?php foreach ($result['rows'] as $row): ?><article data-crm-id="<?php echo (int)$row['id']; ?>" class="<?php echo $crmKey==='follow-ups'?'mod-fu-card':'mod-record-card'; ?>">
            <div class="mod-record-card__title"><?php echo e(crm_display($module,$row,$module['columns'][0])); ?></div>
            <div class="mod-record-card__grid"><?php foreach (array_slice($module['columns'],1) as $field): ?><div><span><?php echo e($fields[$field][0] ?? 'Reference'); ?></span><strong><?php echo e(crm_display($module,$row,$field)); ?></strong></div><?php endforeach; ?></div>
            <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($base.'?id='.$row['id']); ?>">View details</a>
          </article><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="mod-pagination"><span><?php echo $result['total']; ?> records</span><nav class="mod-pagination__btns">
        <?php foreach (['Previous'=>$result['page']-1,'Next'=>$result['page']+1] as $label=>$p): if ($p<1 || $p>$result['pages']) {continue;} ?>
          <a class="mod-page-btn" href="<?php echo e($base.'?'.http_build_query(['q'=>$search,'sort'=>$sort,'dir'=>$direction,'bucket'=>$bucket,'size'=>$size,'page'=>$p]+$filterValues)); ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?><span aria-current="page"><?php echo $result['page'].' / '.$result['pages']; ?></span></nav></div>
    </section>
  <?php elseif ($mode === 'view'): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <?php if (isset($record['reference'])): ?><h2 class="adm-card__title"><?php echo e($record['reference']); ?></h2><?php endif; ?>
      <dl class="mod-record-card__grid"><?php foreach ($fields as $field=>$definition): ?><div><dt><?php echo e($definition[0]); ?></dt><dd><?php echo e(crm_display($module,$record,$field)); ?></dd></div><?php endforeach; ?></dl>
      <div class="mod-form-actions">
        <?php if (($crmKey==='customers' && $record['status']==='active'
                || $crmKey==='enquiries' && !in_array($record['status'],['converted','lost'],true))
            && cab_admin_can($db,$actor,'bookings.quotations.view') && cab_admin_can($db,$actor,'bookings.quotations.create')): ?>
          <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('quotations.php?action=add&'.($crmKey==='customers' ? 'customer' : 'enquiry').'='.$id)); ?>">Create Quotation</a>
        <?php endif; ?>
        <?php if ($allowed['edit'] && $crmKey !== 'communications'): ?><a class="adm-btn adm-btn--soft" href="<?php echo e($base.'?action=edit&id='.$id); ?>">Edit</a><?php endif; ?>
        <?php if (!empty($record['mobile'])): ?><a class="adm-btn adm-btn--ghost" href="tel:<?php echo e($record['mobile']); ?>">Call</a><a class="adm-btn adm-btn--ghost" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?php echo e(ltrim($record['mobile'],'+')); ?>">WhatsApp</a><?php endif; ?>
        <?php if (($crmKey==='customers' && $allowed['archive']) || ($crmKey==='follow-ups' && $record['status']==='open' && ($allowed['complete'] || $allowed['edit']))): ?>
        <form method="post" class="mod-stack"><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
          <?php if ($crmKey==='customers'): ?><div><button class="adm-btn adm-btn--ghost" name="operation" value="<?php echo $record['status']==='active'?'deactivate':'activate'; ?>"><?php echo $record['status']==='active'?'Deactivate':'Activate'; ?></button>
            <?php if ($record['status']==='inactive'): ?><details><summary>Delete inactive customer</summary><button class="adm-btn adm-btn--ghost" name="operation" value="delete">Confirm deletion</button></details><?php endif; ?></div>
          <?php else: ?><label class="adm-field"><span class="adm-label">Completion or cancellation remarks</span><input name="completion_remarks" class="adm-input" maxlength="400" placeholder="Enter completion or cancellation remarks"></label><div class="mod-form-actions">
            <?php if ($allowed['complete']): ?><button name="operation" value="complete" class="adm-btn adm-btn--primary">Mark complete</button><?php endif; ?>
            <?php if ($allowed['edit']): ?><button name="operation" value="cancel" class="adm-btn adm-btn--ghost">Cancel follow-up</button><?php endif; ?></div>
          <?php endif; ?>
        </form><?php endif; ?>
      </div>
    </div></section>
    <?php if ($crmKey==='enquiries'): ?><section class="adm-card"><div class="adm-card__body">
      <?php if (!in_array($record['status'],['converted','lost'],true) && $allowed['convert'] && cab_admin_can($db,$actor,'bookings.create-booking.create')): ?>
      <a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('booking-create.php?enquiry='.$id)); ?>">Convert to Booking</a><?php endif; ?>
      <?php if ($record['status']==='converted'): ?>
        <?php if ($canSeeBookings && ($convertedBooking=booking_for_enquiry($db,$id))): ?>
          <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('booking-view.php?id='.$convertedBooking['id'])); ?>">Open <?php echo e($convertedBooking['reference']); ?></a>
        <?php endif; ?>
        <?php if (cab_admin_can($db,$actor,'bookings.create-booking.create')): ?>
          <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-create.php?customer='.$record['customer_id'])); ?>">Create a separate booking</a>
        <?php endif; ?>
      <?php endif; ?>
      <h2>Status history</h2><ul><?php foreach (crm_history($db,$id) as $event): ?><li><?php echo e(crm_local($event['created_at']).' · '.ucfirst($event['status']).' · '.($event['display_name'] ?? 'Website').($event['reason'] ? ' · '.$event['reason'] : '')); ?></li><?php endforeach; ?></ul>
    </div></section><?php endif; ?>
    <?php if ($crmKey==='customers'): foreach (['enquiries','follow-ups','communications'] as $historyKey):
      $historyModule=crm_catalog()[$historyKey];
      if (!cab_admin_can($db,$actor,$historyModule['permission'].'.view')) {continue;}
      $history=crm_list($db,$historyModule,'',[],$historyModule['sort'],'desc',1,10,'',$id);
    ?><section class="adm-card"><div class="adm-card__body"><h2><?php echo e($historyModule['title']); ?> · <?php echo $history['total']; ?></h2>
      <?php if (!$history['rows']): ?><p>No records yet.</p><?php endif; ?>
      <ul><?php foreach ($history['rows'] as $item): ?><li><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($historyModule['page'].'?id='.$item['id'])); ?>"><?php echo e($item['reference'] ?? $item['purpose'] ?? $item['subject']); ?></a></li><?php endforeach; ?></ul>
    </div></section><?php endforeach; endif; ?>
    <?php if ($crmKey==='customers' && $canSeeBookings): $bookingHistory=booking_rows_for_customer($db,$id); ?>
    <section class="adm-card"><div class="adm-card__body"><h2>Recent bookings</h2>
      <?php if (!$bookingHistory): ?><p>No bookings yet.</p><?php endif; ?>
      <ul><?php foreach ($bookingHistory as $item): ?><li><a href="<?php echo e(admin_page_url('booking-view.php?id='.$item['id'])); ?>"><?php echo e($item['reference'].' · '.crm_local($item['starts_at']).' · '.$item['status']); ?></a></li><?php endforeach; ?></ul>
    </div></section><?php endif; ?>
  <?php else: ?>
    <form id="crm-form" class="adm-card" method="post"><div class="adm-card__header"><h2 class="adm-card__title"><?php echo e($mode==='add'?$module['add']:'Edit '.$module['title']); ?></h2></div><div class="adm-card__body mod-stack">
      <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
      <div class="mod-form-grid mod-form-grid--3">
        <?php foreach ($fields as $field=>[$label,$type,$required,$limit]):
          if ($field==='recorded_by' || $field==='completion_remarks' || ($field==='status' && ($crmKey!=='enquiries'||$mode==='add')) || ($field==='lost_reason' && $mode==='add')) {continue;}
          if ($crmKey==='enquiries' && $mode==='edit' && $field==='customer_id'): ?>
            <input type="hidden" name="customer_id" value="<?php echo (int)$record['customer_id']; ?>">
          <?php continue; endif;
          $crmPh = $type==='mobile' ? 'Enter mobile number'
              : ($type==='email' ? 'Enter email address'
              : ($field==='name' ? 'Enter full name'
              : ($field==='city' ? 'Enter city name'
              : ($field==='notes' || $field==='remarks' ? 'Enter additional notes'
              : ($field==='address' ? 'Enter full address'
              : (in_array($type,['text','textarea'],true) ? 'Enter '.strtolower($label) : ''))))));
          ?>
          <div class="adm-field<?php echo $type==='textarea' ? ' mod-span-full' : ''; ?>"><label class="adm-label" for="crm-<?php echo e($field); ?>"><?php echo e($label); ?><?php echo $required?' <span class="mod-req">*</span>':''; ?></label>
            <?php if (in_array($type,['select','ref'],true)): ?><select <?php echo $crmKey==='customers' && in_array($field,['credit_status','payment_terms_days'],true) && !cab_admin_can($db,$actor,'payments.corporate-billing.credit')?'data-permission-locked="1" disabled':''; ?> id="crm-<?php echo e($field); ?>" class="adm-input" name="<?php echo e($field); ?>" <?php echo $required?'required':''; ?>><option value="">Select</option>
              <?php if ($type==='ref'): foreach ($choices[$field] as $option): if ($option['status']==='inactive' && (string)$option['id']!==$input[$field]) {continue;} ?>
                <option value="<?php echo (int)$option['id']; ?>" data-parent="<?php echo (int)($option['customer_id'] ?? 0); ?>" <?php echo (string)$option['id']===$input[$field]?'selected':''; ?>><?php echo e($option['label']); ?></option>
              <?php endforeach; else: foreach ($limit as $key=>$text): if ($key==='converted') {continue;} ?>
                <option value="<?php echo e($key); ?>" <?php echo $input[$field]===$key?'selected':''; ?>><?php echo e($text); ?></option>
              <?php endforeach; endif; ?></select>
            <?php elseif ($type==='textarea'): ?><textarea class="mod-textarea" id="crm-<?php echo e($field); ?>" name="<?php echo e($field); ?>" rows="3" placeholder="<?php echo e($crmPh); ?>" <?php echo $required?'required':''; ?>><?php echo e($input[$field]); ?></textarea>
            <?php else: ?><input <?php echo $crmKey==='customers' && in_array($field,['credit_limit','payment_terms_days'],true) && !cab_admin_can($db,$actor,'payments.corporate-billing.credit')?'data-permission-locked="1" disabled':''; ?> class="adm-input" id="crm-<?php echo e($field); ?>" type="<?php echo e($type==='mobile'?'tel':($type==='decimal'?'number':$type)); ?>" name="<?php echo e($field); ?>" value="<?php echo e($input[$field]); ?>" <?php echo $crmPh!==''?'placeholder="'.e($crmPh).'"':''; ?> <?php echo $required?'required':''; ?> <?php echo $type==='decimal'?'step="0.01" min="0"':''; ?>><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="mod-form-actions"><a class="adm-btn adm-btn--ghost" href="<?php echo e($base.($id?'?id='.$id:'')); ?>">Cancel</a><button name="operation" value="save" class="adm-btn adm-btn--primary"><?php echo e($mode==='add'?$module['add']:'Save Changes'); ?></button></div>
    </div></form>
  <?php endif; ?>
</div>
