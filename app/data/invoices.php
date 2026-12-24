<?php

require_once __DIR__ . '/billing.php';
require_once __DIR__ . '/corporate.php';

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
    $issuedNumber = '';
    $issuedId = billing_transaction($db, $bookingId, function (array $booking) use ($db,$bookingId,$input,$actor,&$issuedNumber) {
        require_once __DIR__.'/corporate.php';
        $corporate=json_decode($booking['corporate_snapshot'] ?? 'null',true);
        if (!$corporate) {
            $q=$db->prepare("SELECT * FROM customers WHERE id=? AND customer_type='corporate'");$q->execute([$booking['customer_id']]);$corporate=$q->fetch() ?: null;
        }
        if ($corporate) {corporate_require($db,$actor,'payments.corporate-billing.issue');}
        $key = billing_request_key($input['request_key'] ?? null);
        $query = $db->prepare('SELECT id,booking_id,issued_by FROM invoices WHERE request_key=?');
        $query->execute([$key]);
        if ($existing = $query->fetch()) {
            if ((int)$existing['booking_id'] !== $bookingId || (int)$existing['issued_by'] !== $actor) {
                throw new DomainException('Reload the invoice form and try again.');
            }
            return (int)$existing['id'];
        }
        $batch=[$booking];
        $ids=$input['corporate_booking_ids'] ?? [];
        if ($ids) {
            if (!$corporate || !is_array($ids) || count($ids)>100) {throw new DomainException('Select up to 100 corporate trips.');}
            $ids=array_unique(array_map('pricing_id',$ids));sort($ids,SORT_NUMERIC);
            if (!in_array($bookingId,$ids,true)) {throw new DomainException('Include the selected booking.');}
            corporate_dates($input['period_start'] ?? '',$input['period_end'] ?? '');
            $eligible=array_column(corporate_eligible($db,(int)$booking['customer_id'],$input['period_start'],$input['period_end']),null,'id');
            $batch=[];
            foreach ($ids as $tripId) {
                if (!isset($eligible[$tripId])) {throw new DomainException('A selected trip is not eligible. Use a statement for trips already invoiced.');}
                $batch[]=booking_detail($db,$tripId,true);
            }
        }
        $snapshot = booking_snapshot_latest($db, $bookingId);
        $actual = trip_actual_record($db, $bookingId);
        if ($booking['status'] !== 'completed' || !isset($actual['final_payable'],$actual['completed_by'])) {
            throw new DomainException('Issue a final invoice after the trip is completed.');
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
        $gstin = strtoupper(billing_text($corporate ? ($corporate['gstin'] ?? null) : ($input['gstin'] ?? null), 15));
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
        $billingAddress = $corporate ? ($corporate['billing_address'] ?: ($corporate['registered_address'] ?: '')) : (billing_text($input['billing_address'] ?? null,400) ?: $customerAddress);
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
        if ($corporate) {
            $details['customer']['name']=$corporate['company_legal_name'] ?: $corporate['name'];
            $details['customer']['email']=$corporate['accounts_email'] ?: ($corporate['email'] ?? '');
            $details['customer']['phone']=$corporate['mobile'] ?? '';
            $details['corporate']=$corporate;
            $references=json_decode($booking['corporate_details'] ?? 'null',true) ?: [];
            foreach (corporate_booking_fields() as $field=>$label) {$details['customer'][substr($field,5)]=$references[$field] ?? '';}
            if (!empty($references['corp_billing_email'])) {$details['customer']['email']=$references['corp_billing_email'];}
            if (!empty($references['authorized_contact'])) {$details['customer']['authorized_contact']=$references['authorized_contact']['name'];}
            $details['due_date']=$now->modify('+'.(int)$corporate['payment_terms_days'].' days')->format('Y-m-d');
            $details['trips']=[];
            $combined=['lines'=>[],'subtotal'=>0,'discount'=>0,'discount_name'=>'Agreed trip discounts','before_tax'=>0,'tax'=>[],'total'=>0];
            $paid=0;
            foreach ($batch as $tripBooking) {
                $tripSnapshot=booking_snapshot_latest($db,(int)$tripBooking['id']);
                $tripActual=trip_actual_record($db,(int)$tripBooking['id']);
                $tripEstimate=json_decode($tripSnapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
                if ($tripSnapshot['currency']!==$summary['currency']) {throw new DomainException('All selected trips must use the same currency.');}
                $tripCorporate=json_decode($tripBooking['corporate_snapshot'] ?? 'null',true) ?: $corporate;
                foreach (['company_legal_name','gstin','billing_address','registered_address'] as $field) {
                    if (($tripCorporate[$field] ?? '')!==($corporate[$field] ?? '')) {throw new DomainException('Bill trips with different billing identities separately.');}
                }
                $tripTax=$tripEstimate['financial_terms']['tax'] ?? $settings;
                $tripDate=crm_local($tripBooking['starts_at'],'Y-m-d');
                if ((!empty($tripTax['effective_from']) && $tripDate<$tripTax['effective_from']) || (!empty($tripTax['effective_to']) && $tripDate>$tripTax['effective_to']) || $exemption!=='') {$tripTax['enabled']=false;}
                foreach (['enabled','gst','gstin','state_code','rate'] as $field) {
                    if (($tripTax[$field] ?? null)!==($tax[$field] ?? null)) {throw new DomainException('Bill trips with different tax policies separately.');}
                }
                $tripFare=invoice_fare($tripSnapshot,$tripActual,$tripTax,$place);
                $tripRefs=json_decode($tripBooking['corporate_details'] ?? 'null',true) ?: [];
                $tripSummary=billing_summary($db,$tripBooking,$tripSnapshot,$tripActual);$paid+=$tripSummary['net'];
                $details['trips'][]=['reference'=>$tripBooking['reference'],'pickup_at'=>crm_local($tripBooking['starts_at']),
                    'ended_at'=>crm_local($tripActual['ended_at']),'pickup'=>$tripBooking['pickup_address'],'drop'=>$tripBooking['drop_address'],
                    'service'=>booking_modes(true)[$tripBooking['service']],'details'=>$tripRefs,'fare'=>$tripFare];
                foreach (['subtotal','discount','before_tax','total'] as $field) {$combined[$field]+=$tripFare[$field];}
                foreach ($tripFare['lines'] as $line) {$line['label']=$tripBooking['reference'].' · '.$line['label'];$combined['lines'][]=$line;}
                foreach ($tripFare['tax'] as $label=>$amount) {$combined['tax'][$label]=($combined['tax'][$label] ?? 0)+$amount;}
            }
            $fare=$combined;$details['fare']=$fare;
            $details['summary']['net']=$paid;$details['summary']['outstanding']=max(0,$fare['total']-$paid);
            $details['period_start']=$input['period_start'] ?? null;$details['period_end']=$input['period_end'] ?? null;
        }
        if ($fare['total']>999999999999) {throw new DomainException('The combined invoice exceeds the supported amount. Select fewer trips.');}
        $db->prepare('INSERT INTO invoices(booking_id,request_key,number,snapshot,total,currency,issued_by) VALUES(?,?,?,?,?,?,?)')
            ->execute([$bookingId,$key,$number,json_encode($details,JSON_THROW_ON_ERROR),pricing_money($fare['total']),$summary['currency'],$actor]);
        $id = (int)$db->lastInsertId();
        if ($corporate) {
            $db->prepare('UPDATE invoices SET corporate_customer_id=?,due_date=?,period_start=?,period_end=? WHERE id=?')->execute([
                $booking['customer_id'],$details['due_date'],$details['period_start'],$details['period_end'],$id]);
            foreach ($batch as $tripBooking) {$db->prepare('INSERT INTO corporate_invoice_trips(invoice_id,booking_id) VALUES(?,?)')->execute([$id,$tripBooking['id']]);}
        }
        $issuedNumber = (string) $number;
        cab_record_activity($db,$actor,'payments.invoice.issue.'.$id,'success');
        return $id;
    });
    if ($issuedId > 0) {
        require_once __DIR__ . '/../notification-delivery.php';
        $iCtx = notif_booking_context($db, $bookingId, [
            'reference_type' => 'invoice',
            'reference_id'   => $issuedId,
            'document'       => ['type' => 'invoice', 'id' => $issuedId, 'booking_id' => $bookingId],
            'variables'      => ['invoice_number' => $issuedNumber],
        ]);
        notif_queue_event_safe($db, 'invoice.generated', $iCtx);
    }
    return $issuedId;
}

function invoice_cancel(PDO $db, array $invoice, array $input, int $actor): void
{
    billing_transaction($db,(int)$invoice['booking_id'],function () use ($db,$invoice,$input,$actor) {
        if (!empty($invoice['corporate_customer_id'])) {
            corporate_require($db,$actor,'payments.invoices.cancel');
        }
        $q=$db->prepare('SELECT id FROM corporate_payment_allocations WHERE invoice_id=? AND reversed_at IS NULL LIMIT 1');$q->execute([$invoice['id']]);
        if ($q->fetchColumn()) {throw new DomainException('Reverse the invoice allocations before cancelling this invoice.');}
        $reason = billing_text($input['reason'] ?? null,400,true);
        $query = $db->prepare('UPDATE invoices SET active_slot=NULL,cancelled_at=UTC_TIMESTAMP(),cancelled_by=?,cancellation_reason=?
            WHERE id=? AND active_slot=1');
        $query->execute([$actor,$reason,$invoice['id']]);
        if (!$query->rowCount()) {
            throw new DomainException('The invoice is already cancelled.');
        }
        $db->prepare('UPDATE corporate_invoice_trips SET active_slot=NULL WHERE invoice_id=?')->execute([$invoice['id']]);
        cab_record_activity($db,$actor,'payments.invoice.cancel.'.$invoice['id'],'success');
        return (int)$invoice['id'];
    });
}

function invoice_tracking_document_allowed(PDO $db, array $invoice, int $bookingId): bool
{
    if ((int)($invoice['booking_id'] ?? 0) !== $bookingId) {
        return false;
    }
    $query = $db->prepare('SELECT COUNT(*) FROM corporate_invoice_trips WHERE invoice_id=? AND active_slot=1');
    $query->execute([(int)$invoice['id']]);
    return (int)$query->fetchColumn() <= 1;
}

function invoice_auto_record_state(PDO $db, int $bookingId, string $status, ?string $error = null): void
{
    $safeError = $error !== null ? mb_substr(trim($error), 0, 255, 'UTF-8') : null;
    $db->prepare('UPDATE bookings SET auto_invoice_status=?, auto_invoice_error=?, auto_invoice_attempted_at=UTC_TIMESTAMP() WHERE id=?')
        ->execute([$status, $safeError, $bookingId]);
}

function invoice_auto_issue(PDO $db, int $bookingId, int $actor): array
{
    try {
        $booking = booking_detail($db, $bookingId);
        if (!$booking) {
            return ['status' => 'failed', 'invoice_id' => null, 'error' => 'Booking not found.'];
        }
        $actual = trip_actual_record($db, $bookingId);
        if ($booking['status'] !== 'completed' || !isset($actual['final_payable'], $actual['completed_by'])) {
            return ['status' => 'skipped', 'invoice_id' => null, 'error' => 'Trip is not completed with an approved final fare.'];
        }
        $summary = billing_summary($db, $booking, null, $actual);
        if ($summary['invoice_id']) {
            invoice_auto_record_state($db, $bookingId, 'issued', null);
            return ['status' => 'issued', 'invoice_id' => (int)$summary['invoice_id'], 'error' => null];
        }
        // Corporate trips configured for consolidated/periodic billing must not auto-issue individual invoices.
        $corporate = json_decode($booking['corporate_snapshot'] ?? 'null', true);
        if (!$corporate) {
            $q = $db->prepare("SELECT * FROM customers WHERE id=? AND customer_type='corporate' LIMIT 1");
            $q->execute([$booking['customer_id']]);
            $corporate = $q->fetch() ?: null;
        }
        if ($corporate) {
            $period = $corporate['billing_period'] ?? 'monthly';
            // Consolidated billing eligibility is determined strictly by billing_period,
            // never by payment_arrangement ('credit' per-trip accounts still receive individual invoices).
            if ($period !== 'per-trip') {
                $msg = 'Corporate consolidated billing: issue via Corporate Billing.';
                invoice_auto_record_state($db, $bookingId, 'skipped', $msg);
                return ['status' => 'skipped', 'invoice_id' => null, 'error' => $msg];
            }
        }
        // Deterministic request key prevents duplicate invoices across retries or concurrent requests.
        $requestKeyHex = hash('sha256', 'auto-invoice:' . $bookingId);
        $invoiceId = invoice_issue($db, $bookingId, ['request_key' => $requestKeyHex], $actor);
        invoice_auto_record_state($db, $bookingId, 'issued', null);
        return ['status' => 'issued', 'invoice_id' => $invoiceId, 'error' => null];
    } catch (DomainException $failure) {
        $msg = $failure->getMessage();
        invoice_auto_record_state($db, $bookingId, 'failed', $msg);
        return ['status' => 'failed', 'invoice_id' => null, 'error' => $msg];
    } catch (Throwable $failure) {
        $msg = 'Automatic invoice generation failed. Retry from booking billing actions.';
        error_log('VeloCab: auto invoice failed for booking ' . $bookingId);
        try {
            invoice_auto_record_state($db, $bookingId, 'failed', $msg);
        } catch (Throwable $ignored) {
        }
        return ['status' => 'failed', 'invoice_id' => null, 'error' => $msg];
    }
}
