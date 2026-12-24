<?php

require_once __DIR__ . '/billing.php';

function invoice_discount_share(int $taxable,int $discount,int $subtotal): int
{
    if (!$discount || $taxable <= intdiv(PHP_INT_MAX-intdiv($subtotal,2),$discount)) {
        return pricing_round($taxable,$discount,$subtotal);
    }
    // Count quotient and remainder separately while multiplying in binary to retain exact minor units.
    $quotient = 0;
    $remainder = intdiv($subtotal,2);
    $partQuotient = intdiv($taxable,$subtotal);
    $partRemainder = $taxable % $subtotal;
    while ($discount>0) {
        if ($discount%2) {
            $remainder += $partRemainder;
            $quotient += $partQuotient+intdiv($remainder,$subtotal);
            $remainder %= $subtotal;
        }
        $discount = intdiv($discount,2);
        $partRemainder *= 2;
        $partQuotient = $partQuotient*2+intdiv($partRemainder,$subtotal);
        $partRemainder %= $subtotal;
    }
    return $quotient;
}

function invoice_fare(array $snapshot, array $actual, array $tax, string $place): array
{
    $estimate = json_decode($snapshot['breakdown'], true, 512, JSON_THROW_ON_ERROR);
    $actualLines = json_decode($actual['final_breakdown'], true, 512, JSON_THROW_ON_ERROR);
    $lines = [['code'=>'base','label'=>'Base fare','amount'=>billing_minor($estimate['base_fare'])]];
    foreach ($estimate['charges'] as $charge) {
        if ($charge['amount'] !== null) {
            $lines[] = ['code'=>$charge['code'],'label'=>$charge['name'],'amount'=>billing_minor($charge['amount'])];
        }
    }
    foreach ($actualLines as $code=>$amount) {
        if (billing_minor($amount)) {
            $lines[] = ['code'=>$code,'label'=>ucfirst(str_replace('-', ' ', $code)) . ' · actual','amount'=>billing_minor($amount)];
        }
    }
    $subtotal = array_sum(array_column($lines,'amount'));
    $discount = billing_minor($estimate['discount']['amount'] ?? '0');
    $total = billing_minor($actual['final_payable']);
    if ($subtotal - $discount !== $total) {
        throw new DomainException('The saved fare lines do not reconcile with the final payable.');
    }
    $taxLines = [];
    $includedTax = 0;
    if (!empty($tax['enabled'])) {
        $codes = $tax['taxable_codes'];
        $taxable = 0;
        foreach ($lines as $line) {
            if (in_array($line['code'], $codes, true)) {
                $taxable += $line['amount'];
            }
        }
        $taxable -= $subtotal ? invoice_discount_share($taxable,$discount,$subtotal) : 0;
        $rate = $tax['rate'];
        $includedTax = pricing_round($taxable, $rate, 10000 + $rate);
        if (!empty($tax['gst'])) {
            if (!preg_match('/\A[0-9]{2}\z/', $place)) {
                throw new DomainException('Select the approved two-digit place-of-supply state code.');
            }
            $halfRate = number_format($rate / 200, 3, '.', '');
            if ($place === $tax['state_code']) {
                $central = intdiv($includedTax + 1, 2);
                $taxLines = ['CGST '.$halfRate.'%'=>$central,(!empty($tax['utgst']) ? 'UTGST ' : 'SGST ').$halfRate.'%'=>$includedTax-$central];
            } else {
                $taxLines = ['IGST '.pricing_money($rate).'%'=>$includedTax];
            }
        } else {
            $taxLines = [$tax['label'].' '.pricing_money($rate).'%'=>$includedTax];
        }
    }
    return ['lines'=>$lines,'subtotal'=>$subtotal,'discount'=>$discount,'discount_name'=>$estimate['discount']['name'] ?? '',
        'before_tax'=>$total-$includedTax,'tax'=>$taxLines,'total'=>$total];
}

function invoice_issue(PDO $db, int $bookingId, array $input, int $actor): int
{
    return billing_transaction($db, $bookingId, function (array $booking) use ($db,$bookingId,$input,$actor) {
        $snapshot = booking_snapshot_latest($db, $bookingId);
        $actual = trip_actual_record($db, $bookingId);
        if ($booking['status'] !== 'completed' || !isset($actual['final_payable'])) {
            throw new DomainException('Issue a final invoice after the trip is completed.');
        }
        $key = billing_request_key($input['request_key'] ?? null);
        $query = $db->prepare('SELECT id,booking_id,issued_by FROM invoices WHERE request_key=?');
        $query->execute([$key]);
        if ($existing = $query->fetch()) {
            if ((int)$existing['booking_id'] !== $bookingId || (int)$existing['issued_by'] !== $actor) {
                throw new DomainException('Reload the invoice form and try again.');
            }
            return (int)$existing['id'];
        }
        $summary = billing_summary($db,$booking,$snapshot,$actual);
        if ($summary['invoice_id']) {
            return (int)$summary['invoice_id'];
        }
        $settings = company_settings($db,'tax',true);
        $estimate = json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
        $tax = $estimate['financial_terms']['tax'] ?? $settings;
        $supplyDate=crm_local($booking['starts_at'],'Y-m-d');
        if ((!empty($tax['effective_from']) && $supplyDate<$tax['effective_from'])
            || (!empty($tax['effective_to']) && $supplyDate>$tax['effective_to'])) {
            $tax['enabled']=false;
        }
        $exemption=billing_text($input['exemption'] ?? null,200);
        if ($exemption!=='') {
            if (empty($tax['allow_exemption']) || !cab_admin_can($db,$actor,'settings.tax-invoice-settings.edit')) {
                throw new DomainException('The agreed tax settings and staff permissions must allow an exemption.');
            }
            $tax['enabled']=false;
        }
        $identity = company_settings($db, 'identity');
        $companyName = $identity['legal_name'] ?? '';
        $companyAddress = $identity['billing_address'] ?? '';
        if ($companyName === '' || $companyAddress === '') {
            throw new DomainException('Complete the legal company name and registered billing address in Company Profile.');
        }
        $contact = company_settings($db, 'contact');
        $branding = company_settings($db, 'branding');
        $logo = null;
        if (!empty($branding['logo_dark_id'])) {
            require_once __DIR__.'/cms-media.php';
            $media = cms_media_row($db,(int)$branding['logo_dark_id'],true);
            if ($media && $media['size_bytes']<=524288) {
                $logo = ['mime'=>$media['mime'],'data'=>base64_encode($media['image_data'])];
            }
        }
        $place = billing_text($input['place'] ?? null,80) ?: ($tax['place'] ?? '');
        $billingState=billing_text($input['billing_state'] ?? null,2);
        if ($billingState!=='' && !preg_match('/\A[0-9]{2}\z/',$billingState)) {
            throw new DomainException('Enter the two-digit customer billing state code.');
        }
        $gstin = strtoupper(billing_text($input['gstin'] ?? null, 15));
        if ($gstin !== '' && !preg_match('/\A[0-9]{2}[A-Z0-9]{13}\z/', $gstin)) {
            throw new DomainException('Enter a valid customer GSTIN format.');
        }
        if ($billingState!=='' && $gstin!=='' && substr($gstin,0,2)!==$billingState) {
            throw new DomainException('The customer billing state does not match the GSTIN.');
        }
        $query = $db->prepare('SELECT address FROM customers WHERE id=?');
        $query->execute([$booking['customer_id']]);
        $customerAddress = (string)$query->fetchColumn();
        $fare = invoice_fare($snapshot, $actual, $tax, $place);
        $billingAddress = billing_text($input['billing_address'] ?? null,400) ?: $customerAddress;
        $now = new DateTimeImmutable('now', cab_business_timezone());
        $year = (int)$now->format('Y');
        $prefix = $settings['prefix'] ?? 'INV';
        if (($settings['year_basis'] ?? '') === 'financial') {
            $startMonth = $settings['financial_month'] ?? 1;
            $first = (int)$now->format('n') < $startMonth ? $year-1 : $year;
            $series = $prefix . '-FY' . $first . '-' . ($first+1);
        } else {
            $series = $prefix . '-' . $year;
        }
        $db->prepare('INSERT INTO invoice_sequences(series,last_number) VALUES(?,1)
            ON DUPLICATE KEY UPDATE last_number=last_number+1')->execute([$series]);
        $query = $db->prepare('SELECT last_number FROM invoice_sequences WHERE series=?');
        $query->execute([$series]);
        $number = $series . '-' . str_pad((string)$query->fetchColumn(), 5, '0', STR_PAD_LEFT);
        $details = [
            'fare'=>$fare,'summary'=>$summary,'place'=>$place,'terms'=>$tax['terms'] ?? '',
            'exemption'=>$exemption,'billing_state'=>$billingState,'tax_policy'=>$tax,
            'tax_document'=>!empty($tax['enabled']) && !empty($tax['gst']),
            'company'=>['name'=>$companyName,'brand'=>$identity['business_name'] ?? '', 'address'=>$companyAddress,
                'email'=>$contact['email'] ?? '', 'phone'=>$contact['phone_display'] ?? '', 'logo'=>$logo,'color'=>$branding['colors']['primary'] ?? '#0B2B2E',
                'gstin'=>!empty($tax['gst']) ? $tax['gstin'] : '', 'state'=>$tax['state'] ?? '', 'state_code'=>$tax['state_code'] ?? '',
                'sac'=>$tax['sac'] ?? ''],
            'customer'=>['name'=>$booking['customer_name'],'email'=>$booking['customer_email'],'phone'=>$booking['customer_mobile'],
                'address'=>$billingAddress,'gstin'=>$gstin],
            'trip'=>['reference'=>$booking['reference'],'service'=>booking_modes(true)[$booking['service']],
                'pickup_at'=>crm_local($booking['starts_at']),'ended_at'=>crm_local($actual['ended_at']),
                'pickup'=>$booking['pickup_address'],'drop'=>$booking['drop_address'],
                'package'=>$estimate['package_code'] ?? null,'quotation'=>$estimate['quotation']['reference'] ?? null,
                'agreed_fare'=>$snapshot['payable']],
            'issue_date'=>$now->format('d M Y'),
        ];
        $db->prepare('INSERT INTO invoices(booking_id,request_key,number,snapshot,total,currency,issued_by) VALUES(?,?,?,?,?,?,?)')
            ->execute([$bookingId,$key,$number,json_encode($details,JSON_THROW_ON_ERROR),pricing_money($fare['total']),$summary['currency'],$actor]);
        $id = (int)$db->lastInsertId();
        cab_record_activity($db,$actor,'payments.invoice.issue.'.$id,'success');
        return $id;
    });
}

function invoice_cancel(PDO $db, array $invoice, array $input, int $actor): void
{
    billing_transaction($db,(int)$invoice['booking_id'],function () use ($db,$invoice,$input,$actor) {
        $reason = billing_text($input['reason'] ?? null,400,true);
        $query = $db->prepare('UPDATE invoices SET active_slot=NULL,cancelled_at=UTC_TIMESTAMP(),cancelled_by=?,cancellation_reason=?
            WHERE id=? AND active_slot=1');
        $query->execute([$actor,$reason,$invoice['id']]);
        if (!$query->rowCount()) {
            throw new DomainException('The invoice is already cancelled.');
        }
        cab_record_activity($db,$actor,'payments.invoice.cancel.'.$invoice['id'],'success');
        return (int)$invoice['id'];
    });
}
