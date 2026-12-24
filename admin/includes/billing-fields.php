<?php

function billing_field(string $name, string $label, array $input = [], string $type = 'text', bool $required = false, array $options = [], string $placeholder = ''): void
{
    $value = (string)($input[$name] ?? '');
    $defaultPlaceholders = [
        'q' => 'Search by reference, customer, or mobile',
        'amount' => 'Enter payment amount',
        'approved_amount' => 'Enter approved amount',
        'reference' => 'Enter UTR or transaction reference',
        'remarks' => 'Enter payment remarks',
        'reason' => 'Enter reason or remarks',
        'review_reason' => 'Enter review or rejection reason',
        'billing_address' => 'Enter customer billing address',
        'place' => 'Enter place of supply state code',
        'billing_state' => 'Enter customer billing state code',
        'gstin' => 'Enter customer GSTIN',
        'exemption' => 'Enter approved exemption reason',
        'name' => 'Enter name',
        'business_name' => 'Enter business or company name',
        'contact_name' => 'Enter contact person name',
        'mobile' => 'Enter mobile number',
        'alternate_mobile' => 'Enter alternate mobile number',
        'email' => 'Enter email address',
        'city' => 'Enter city name',
        'state' => 'Enter state name',
        'address' => 'Enter full address',
    ];
    if ($placeholder === '' && !in_array($type, ['select', 'date', 'datetime-local', 'time', 'file', 'checkbox', 'radio', 'hidden'], true)) {
        if (isset($defaultPlaceholders[$name])) {
            $placeholder = $defaultPlaceholders[$name];
        } elseif ($label !== '') {
            $placeholder = 'Enter ' . strtolower($label);
        }
    }
    ?>
    <div class="adm-field" data-billing-field="<?php echo e($name); ?>">
      <label class="adm-label" for="billing-<?php echo e($name); ?>"><?php echo e($label); ?><?php echo $required ? ' <span class="mod-req">*</span>' : ''; ?></label>
      <?php if ($type==='select'): ?>
        <select class="adm-input" data-searchable="true" name="<?php echo e($name); ?>" id="billing-<?php echo e($name); ?>" <?php echo $required ? 'required' : ''; ?>>
          <?php foreach ($options as $key=>$title): ?><option value="<?php echo e((string)$key); ?>" <?php echo $value===(string)$key ? 'selected' : ''; ?>><?php echo e($title); ?></option><?php endforeach; ?>
        </select>
      <?php elseif ($type==='textarea'): ?>
        <textarea class="mod-textarea" maxlength="400" name="<?php echo e($name); ?>" id="billing-<?php echo e($name); ?>" <?php echo $placeholder !== '' ? 'placeholder="'.e($placeholder).'"' : ''; ?> <?php echo $required ? 'required' : ''; ?>><?php echo e($value); ?></textarea>
      <?php else: ?>
        <input class="adm-input" type="<?php echo e($type); ?>" name="<?php echo e($name); ?>" id="billing-<?php echo e($name); ?>" value="<?php echo e($value); ?>" <?php echo $placeholder !== '' ? 'placeholder="'.e($placeholder).'"' : ''; ?> <?php echo $required ? 'required' : ''; ?> <?php echo $type==='number' ? 'min="0.01" step="0.01"' : ''; ?>>
      <?php endif; ?>
    </div>
    <?php
}

function billing_hidden(): void
{
    ?><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><?php
}

function billing_status(string $status): void
{
    $tones = ['successful'=>'success','settled'=>'success','processed'=>'success','issued'=>'success','pending'=>'warning',
        'requested'=>'warning','partial'=>'warning','failed'=>'danger','rejected'=>'danger','approved'=>'info','reversed'=>'danger'];
    ?><span class="adm-badge adm-badge--<?php echo e($tones[$status] ?? 'neutral'); ?>"><?php echo e(ucfirst($status)); ?></span><?php
}

function billing_amount(int $minor, string $currency): string
{
    return $currency.' '.($minor<0 ? '-' : '').pricing_money(abs($minor));
}
