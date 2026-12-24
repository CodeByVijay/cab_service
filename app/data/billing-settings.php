<?php

require_once __DIR__.'/billing.php';

function billing_setting_values(string $group, array $input,?array $savedDestinations=null): array
{
    if ($group==='payments') {
        if ($savedDestinations!==null) {
            foreach (array_keys($input) as $field) {
                if (strpos($field,'upi_')===0 || strpos($field,'bank_')===0) {unset($input[$field]);}
            }
            foreach (['upi','bank'] as $group) {
                foreach ($savedDestinations[$group] ?? [] as $key=>$value) {
                    if ($value!==false && $value!==null) {$input[$group.'_'.$key]=(string)$value;}
                }
            }
            foreach (['upi','upi-qr','bank','imps','neft','rtgs'] as $method) {
                unset($input['publish_'.$method]);
                if (in_array($method,$savedDestinations['published_methods'] ?? [],true)) {$input['publish_'.$method]='1';}
            }
        }
        $methods = [];
        $published = [];
        $proof = [];
        foreach (billing_methods() as $code=>$name) {
            if (isset($input['method_'.$code])) {
                $methods[] = $code;
                if (isset($input['publish_'.$code]) && $code!=='online') {$published[]=$code;}
            }
            if (in_array($code,['card','cheque','other'],true)) {
                $proof[$code]=['instructions'=>billing_text($input[$code.'_instructions'] ?? null,400),
                    'reference_required'=>isset($input[$code.'_reference_required']),
                    'screenshot_required'=>isset($input[$code.'_screenshot_required'])];
            }
        }
        $upi = [
            'id'=>billing_text($input['upi_id'] ?? null,100),
            'holder'=>billing_text($input['upi_holder'] ?? null,100),
            'qr_id'=>pricing_id($input['upi_qr_id'] ?? null),
            'instructions'=>billing_text($input['upi_instructions'] ?? null,400),
            'reference_required'=>isset($input['upi_reference_required']),
            'screenshot_required'=>isset($input['upi_screenshot_required']),
            'intent'=>isset($input['upi_intent']),
        ];
        if (($upi['id']!=='' && !preg_match('/\A[A-Za-z0-9._-]{2,80}@[A-Za-z0-9.-]{2,30}\z/',$upi['id'])) ||
            ((in_array('upi',$published,true) || $upi['intent']) && ($upi['id']==='' || $upi['holder']==='')) ||
            (in_array('upi-qr',$published,true) && !$upi['qr_id'])) {
            throw new DomainException('Check the published UPI ID, merchant name and QR image.');
        }
        $bank = [
            'name'=>billing_text($input['bank_name'] ?? null,100),
            'holder'=>billing_text($input['bank_holder'] ?? null,100),
            'account'=>billing_text($input['bank_account'] ?? null,34),
            'ifsc'=>strtoupper(billing_text($input['bank_ifsc'] ?? null,11)),
            'branch'=>billing_text($input['bank_branch'] ?? null,100),
            'instructions'=>billing_text($input['bank_instructions'] ?? null,400),
            'reference_required'=>isset($input['bank_reference_required']),
            'screenshot_required'=>isset($input['bank_screenshot_required']),
        ];
        if (array_intersect($published,['bank','imps','neft','rtgs']) &&
            ($bank['name']==='' || $bank['holder']==='' || !preg_match('/\A[0-9]{5,34}\z/',$bank['account'])
                || !preg_match('/\A[A-Z]{4}0[A-Z0-9]{6}\z/',$bank['ifsc']))) {
            throw new DomainException('Enter complete bank details before publishing bank transfer methods.');
        }
        $cashPolicy = $input['cash_policy'] ?? 'independent';
        if (!in_array($cashPolicy,['independent','trusted'],true)) {
            throw new DomainException('Select a cash verification policy.');
        }
        return ['methods'=>$methods,'published_methods'=>$published,'gateway_enabled'=>false,'upi'=>$upi,'bank'=>$bank,
            'proof'=>$proof,'cash_policy'=>$cashPolicy,'other_label'=>billing_text($input['other_label'] ?? null,60)];
    }
    if ($group==='identity') {
        return [
            'business_name'=>billing_text($input['business_name'] ?? null,100,true),
            'website_name'=>billing_text($input['website_name'] ?? null,100,true),
            'legal_name'=>billing_text($input['legal_name'] ?? null,160,true),
            'billing_address'=>billing_text($input['billing_address'] ?? null,400,true),
        ];
    }
    $enabled = isset($input['enabled']);
    $gst = isset($input['gst']);
    $prefix = strtoupper(billing_text($input['prefix'] ?? null,20,true));
    $yearBasis = $input['year_basis'] ?? '';
    $month = filter_var($input['financial_month'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]]);
    if (!preg_match('/\A[A-Z0-9]+(?:-[A-Z0-9]+)*\z/',$prefix) ||
        !in_array($yearBasis,['calendar','financial'],true) || ($yearBasis==='financial' && !$month)) {
        throw new DomainException('Check the invoice prefix and year settings.');
    }
    $state = billing_text($input['state'] ?? null,80,$gst);
    $stateCode = billing_text($input['state_code'] ?? null,2,$gst);
    $gstin = strtoupper(billing_text($input['gstin'] ?? null,15,$gst));
    if ($gst && (!preg_match('/\A[0-9]{2}\z/',$stateCode) ||
        !preg_match('/\A[0-9]{2}[A-Z0-9]{13}\z/',$gstin) || substr($gstin,0,2)!==$stateCode)) {
        throw new DomainException('Check the GSTIN and registration state code.');
    }
    $rate = $enabled ? pricing_decimal($input['rate'] ?? null) : 0;
    $rawCodes = $enabled ? strtolower(billing_text($input['taxable_codes'] ?? null,400,true)) : '';
    $codes = $rawCodes === '' ? [] : preg_split('/\s*,\s*/',$rawCodes);
    foreach ($codes as $code) {
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$code)) {
            throw new DomainException('Use comma-separated charge codes, such as base,extra-km.');
        }
    }
    if ($enabled && ($rate<=0 || $rate>10000 || !isset($input['approved']))) {
        throw new DomainException('Enter the approved tax rate and confirm the inclusive tax treatment.');
    }
    $effectiveFrom=$enabled ? billing_text($input['effective_from'] ?? null,10) : '';
    $effectiveTo=$enabled ? billing_text($input['effective_to'] ?? null,10) : '';
    foreach ([$effectiveFrom,$effectiveTo] as $date) {
        if ($date!=='' && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$date,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]))) {
            throw new DomainException('Enter valid tax effective dates.');
        }
    }
    if ($effectiveFrom!=='' && $effectiveTo!=='' && $effectiveFrom>$effectiveTo) {
        throw new DomainException('Check the tax effective date range.');
    }
    $place=$enabled ? billing_text($input['place'] ?? null,80) : '';
    if ($gst && $place!=='' && !preg_match('/\A[0-9]{2}\z/',$place)) {
        throw new DomainException('Enter a two-digit place-of-supply state code.');
    }
    return [
        'enabled'=>$enabled,'gst'=>$gst,'utgst'=>$gst && isset($input['utgst']),
        'allow_exemption'=>$enabled && isset($input['allow_exemption']),'place'=>$place,'effective_from'=>$effectiveFrom,'effective_to'=>$effectiveTo,'state'=>$state,'state_code'=>$stateCode,'gstin'=>$gstin,
        'sac'=>billing_text($input['sac'] ?? null,30),'taxable_codes'=>array_values(array_unique($codes)),
        'rate'=>$rate,'label'=>billing_text($input['label'] ?? null,50,$enabled && !$gst),
        'prefix'=>$prefix,'year_basis'=>$yearBasis,'financial_month'=>$month ?: 1,
        'terms'=>billing_text($input['terms'] ?? null,400)
    ];
}
