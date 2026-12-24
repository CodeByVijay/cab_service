<?php

require_once __DIR__ . '/../crm.php';

function crm_catalog(): array
{
    $ref = static function ($label,$table,$column,$required = true): array { return [$label,'ref',$required,[$table,$column]]; };
    $text = static function ($label,$max,$required = false): array { return [$label,'text',$required,$max]; };
    $source = ['web'=>'Website','contact'=>'Contact form','phone'=>'Phone','whatsapp'=>'WhatsApp','email'=>'Email','walk-in'=>'Walk-in','other'=>'Other'];
    $channel = ['phone'=>'Phone','whatsapp'=>'WhatsApp','email'=>'Email','other'=>'Other'];
    $priority = ['Priority','select',true,['low'=>'Low','normal'=>'Normal','high'=>'High']];
    $notes = ['Internal notes','textarea',false,4000];
    $customer = $ref('Customer','customers','name');
    $enquiry = $ref('Enquiry','enquiries','reference',false);
    $staff = $ref('Assigned staff','admin_users','display_name',false);
    $services = ['one-way'=>'One Way','round-trip'=>'Round Trip','in-city'=>'In-City','hourly'=>'Hourly Rental','airport'=>'Airport Transfer'];
    return [
        'customers'=>['table'=>'customers','page'=>'customers.php','title'=>'Customer Directory','permission'=>'crm.customer-directory','add'=>'Add Customer','sort'=>'name','filters'=>['status','source'],
            'fields'=>[
                'name'=>$text('Display / full name',120,true),'mobile'=>['Mobile','mobile',true,16],'alternate_mobile'=>['Alternate mobile','mobile',false,16],
                'email'=>['Email','email',false,254],'address'=>$text('Address',400),'city_id'=>$ref('City','locations','name',false),
                'customer_type'=>['Customer type','select',true,['individual'=>'Personal','corporate'=>'Corporate','agent'=>'Agent']],
                'company_legal_name'=>$text('Company legal name',180),'gstin'=>$text('GSTIN',15),'pan'=>$text('PAN',10),
                'registered_address'=>$text('Registered address',400),'billing_address'=>$text('Billing address',400),
                'contact_person'=>$text('Contact person',120),'accounts_email'=>['Accounts email','email',false,254],
                'corporate_code'=>$text('Corporate customer code',40),
                'payment_terms_days'=>['Payment due period (days)','text',false,4],
                'billing_period'=>['Billing period','select',false,['weekly'=>'Weekly','monthly'=>'Monthly','manual'=>'Manual']],
                'credit_limit'=>['Credit limit','decimal',false,0],
                'credit_status'=>['Credit facility','select',false,['disabled'=>'Disabled','enabled'=>'Enabled','suspended'=>'Suspended']],
                'source'=>['Source','select',true,$source],'notes'=>$notes,
                'status'=>['Status','select',true,['active'=>'Active','inactive'=>'Inactive']]],
            'columns'=>['name','mobile','email','city_id','customer_type','source','status']],
        'enquiries'=>['table'=>'enquiries','page'=>'enquiries.php','title'=>'Enquiries & Leads','permission'=>'crm.enquiries-leads','add'=>'Add Enquiry','sort'=>'id','filters'=>['status','source','priority'],
            'fields'=>[
                'customer_id'=>$customer,'source'=>['Source','select',true,$source],'service'=>['Service','select',false,$services],
                'pickup_id'=>$ref('Pickup','locations','name',false),'drop_id'=>$ref('Destination','locations','name',false),
                'pickup_at'=>['Travel date and time','datetime-local',false,0],'return_at'=>['Return date and time','datetime-local',false,0],
                'category_id'=>$ref('Vehicle category','vehicle_categories','name',false),'estimated_fare'=>['Estimated fare','decimal',false,0],
                'subject'=>$text('Subject',120),'requirements'=>['Requirements','textarea',true,4000],'assigned_to'=>$staff,'priority'=>$priority,'notes'=>$notes,
                'status'=>['Status','select',true,['new'=>'New','contacted'=>'Contacted','quoted'=>'Quoted','converted'=>'Converted','lost'=>'Lost']],
                'lost_reason'=>$text('Lost reason',400)],
            'columns'=>['reference','customer_id','source','service','pickup_at','assigned_to','priority','status']],
        'follow-ups'=>['table'=>'follow_ups','page'=>'follow-ups.php','title'=>'Follow-ups','permission'=>'crm.follow-ups','add'=>'Schedule Follow-up','sort'=>'scheduled_at','filters'=>['channel','priority','status'],
            'fields'=>['customer_id'=>$customer,'enquiry_id'=>$enquiry,'assigned_to'=>$ref('Assigned staff','admin_users','display_name'),
                'purpose'=>$text('Purpose',160,true),'scheduled_at'=>['Schedule','datetime-local',true,0],'channel'=>['Channel','select',true,$channel],
                'priority'=>$priority,'notes'=>$notes,'status'=>['Status','select',true,['open'=>'Open','completed'=>'Completed','cancelled'=>'Cancelled']],
                'completion_remarks'=>$text('Completion remarks',400)],
            'columns'=>['purpose','customer_id','scheduled_at','channel','assigned_to','priority','status']],
        'communications'=>['table'=>'communication_logs','page'=>'communication-logs.php','title'=>'Call & WhatsApp Logs','permission'=>'crm.call-whatsapp-logs','add'=>'Log Communication','sort'=>'occurred_at','filters'=>['channel','direction'],
            'fields'=>['customer_id'=>$customer,'enquiry_id'=>$enquiry,'booking_id'=>$ref('Booking','bookings','reference',false),'channel'=>['Channel','select',true,$channel],
                'direction'=>['Direction','select',true,['in'=>'Incoming','out'=>'Outgoing']],'occurred_at'=>['Communication time','datetime-local',true,0],
                'contact_number'=>['Contact number','mobile',false,16],'subject'=>$text('Subject',160,true),'notes'=>$notes,'outcome'=>$text('Outcome',240),
                'recorded_by'=>$ref('Recorded by','admin_users','display_name',false)],
            'columns'=>['subject','customer_id','channel','direction','occurred_at','outcome','recorded_by']],
    ];
}

function crm_record(PDO $db, string $module, int $id): ?array
{
    return b2_find($db, crm_catalog()[$module], $id);
}

function crm_queue_sql(string $bucket): array
{
    [$first,$last] = crm_day_window();
    $now = gmdate('Y-m-d H:i:s');
    switch ($bucket) {
        case 'today': return ["m.status='open' AND m.scheduled_at >= ? AND m.scheduled_at < ?",[$first,$last]];
        case 'upcoming': return ["m.status='open' AND m.scheduled_at >= ?",[$last]];
        case 'overdue': return ["m.status='open' AND m.scheduled_at < ?",[$now]];
        case 'completed': return ["m.status='completed'",[]];
        default: return ['1=1',[]];
    }
}

function crm_list(PDO $db, array $module, string $search, array $filters, string $sort, string $direction, int $page, int $size, string $bucket, ?int $customer = null): array
{
    [$select,$from,$searchFields,$sorts] = b2_query_parts($module);
    [$queue,$values] = crm_queue_sql($bucket);
    $where = [$queue];
    if ($module['table'] === 'customers' || $module['table'] === 'enquiries') {
        $searchFields[] = 'm.reference';
    }
    if ($search !== '') {
        $terms = [];
        foreach ($searchFields as $column) {
            $terms[] = "$column LIKE ? ESCAPE '!'";
            $values[] = '%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        }
        $where[] = '('.implode(' OR ',$terms).')';
    }
    if ($customer !== null) {
        $where[] = 'm.customer_id = ?';
        $values[] = $customer;
    }
    foreach ($filters as $field => $value) {
        if ($value !== '') {
            $where[] = 'm.'.$field.' = ?';
            $values[] = $value;
        }
    }
    $where = ' WHERE '.implode(' AND ',$where);
    $count = $db->prepare("SELECT COUNT(*) FROM $from$where");
    $count->execute($values);
    $total = (int) $count->fetchColumn();
    $pages = max(1,(int)ceil($total/$size));
    $page = min($page,$pages);
    $offset = ($page-1)*$size;
    $order = $sorts[$sort] ?? ($sort === 'reference' ? 'm.reference' : 'm.id');
    $direction = $direction === 'asc' ? 'ASC' : 'DESC';
    $query = $db->prepare('SELECT '.implode(', ',$select)." FROM $from$where ORDER BY $order $direction,m.id DESC LIMIT $size OFFSET $offset");
    $query->execute($values);
    return ['rows'=>$query->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages];
}

function crm_phone_customer(PDO $db, string $phone): ?array
{
    $query = $db->prepare('SELECT id,status FROM customers WHERE mobile=?');
    $query->execute([$phone]);
    return $query->fetch() ?: null;
}

// Preserve the profile when a public enquiry or booking matches an existing customer.
function crm_resolve_customer(PDO $db, array $contact, string $source): int
{
    if (!$db->inTransaction()) {
        throw new LogicException('Customer resolution requires a transaction.');
    }
    $query = $db->prepare("INSERT INTO customers(reference,name,mobile,email,source)
                           VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
    $query->execute(['CU-'.strtoupper(bin2hex(random_bytes(10))),$contact['name'],$contact['mobile'],$contact['email'],$source]);
    $id = (int)$db->lastInsertId();
    $locked = $db->prepare('SELECT id,status FROM customers WHERE mobile=? FOR UPDATE');
    $locked->execute([$contact['mobile']]);
    $customer = $locked->fetch();
    if (!$customer || (int)$customer['id'] !== $id || $customer['status'] !== 'active') {
        throw new DomainException('We could not accept this request. Please contact support.');
    }
    return $id;
}

function crm_enquiry_history(PDO $db, int $id, ?int $actor, ?string $before, string $after, ?string $reason = null): void
{
    $db->prepare('INSERT INTO enquiry_history(enquiry_id,actor_id,previous_status,status,reason) VALUES(?,?,?,?,?)')
        ->execute([$id,$actor,$before,$after,$reason]);
}

function crm_public_enquiry(PDO $db, array $contact, string $subject, string $message): void
{
    $db->beginTransaction();
    try {
        $customer = crm_resolve_customer($db,$contact,'contact');
        $db->prepare("INSERT INTO enquiries(reference,customer_id,name,mobile,email,source,subject,requirements)
                      VALUES(?,?,?,?,?,'contact',?,?)")->execute([
            'EN-'.strtoupper(bin2hex(random_bytes(10))),$customer,$contact['name'],$contact['mobile'],$contact['email'],$subject,$message
        ]);
        crm_enquiry_history($db,(int)$db->lastInsertId(),null,null,'new');
        $db->commit();
    } catch (Throwable $problem) {
        $db->rollBack();
        throw $problem;
    }
}

function crm_link_check(PDO $db, array $values): void
{
    if (!empty($values['customer_id'])) {
        $query=$db->prepare("SELECT 1 FROM customers WHERE id=? AND status='active'");
        $query->execute([$values['customer_id']]);
        if (!$query->fetchColumn()) {
            throw new DomainException('Select an active customer.');
        }
    }
    if (!empty($values['enquiry_id'])) {
        $query=$db->prepare('SELECT customer_id FROM enquiries WHERE id=?');
        $query->execute([$values['enquiry_id']]);
        if ((int)$query->fetchColumn() !== (int)$values['customer_id']) {
            throw new DomainException('The enquiry must belong to the selected customer.');
        }
    }
    if (!empty($values['booking_id'])) {
        $query=$db->prepare('SELECT customer_id,enquiry_id FROM bookings WHERE id=?');
        $query->execute([$values['booking_id']]);
        $booking=$query->fetch();
        if (!$booking || (int)$booking['customer_id']!==(int)$values['customer_id']
            || (!empty($values['enquiry_id']) && (int)$booking['enquiry_id']!==(int)$values['enquiry_id'])) {
            throw new DomainException('The booking must belong to the selected customer and enquiry.');
        }
    }
    if (!empty($values['assigned_to']) && cab_authenticated_admin($db,(int)$values['assigned_to']) === null) {
        throw new DomainException('Select an active administrator.');
    }
    foreach (['city_id'=>'locations','pickup_id'=>'locations','drop_id'=>'locations','category_id'=>'vehicle_categories'] as $field=>$table) {
        if (!empty($values[$field])) {
            $reference=pricing_active_master($db,$table,(int)$values[$field]);
            if ($field === 'city_id' && $reference['kind'] !== 'city') {
                throw new DomainException('Select a city.');
            }
        }
    }
}

function crm_save(PDO $db, string $key, ?int $id, array $input, string $operation, int $actor): int
{
    $module=crm_catalog()[$key];
    $table=$module['table'];
    $db->beginTransaction();
    try {
        $before=null;
        if ($id !== null) {
            $lock=$db->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE");
            $lock->execute([$id]);
            $before=$lock->fetch() ?: null;
            if ($before === null) {
                throw new DomainException('Record no longer exists.');
            }
        }
        if ($key === 'customers' && in_array($operation,['activate','deactivate','delete'],true)) {
            if ($operation === 'delete') {
                if ($before['status'] !== 'inactive') {
                    throw new DomainException('Deactivate the customer before deleting.');
                }
                $db->prepare('DELETE FROM customers WHERE id=?')->execute([$id]);
            } else {
                $db->prepare('UPDATE customers SET status=? WHERE id=?')->execute([$operation === 'activate' ? 'active' : 'inactive',$id]);
            }
        } else {
            if ($key==='customers' && !cab_admin_can($db,$actor,'payments.corporate-billing.credit')) {
                foreach (['credit_limit'=>'0.00','credit_status'=>'disabled','payment_terms_days'=>'30'] as $field=>$default) {$input[$field]=(string)($before[$field] ?? $default);}
            }
            $fields=$module['fields'];
            if ($key==='customers' && ($input['customer_type'] ?? '')!=='corporate') {
                foreach (['company_legal_name','gstin','pan','registered_address','billing_address','contact_person','accounts_email','corporate_code','payment_terms_days','billing_period','credit_limit','credit_status'] as $field) {unset($fields[$field]);}
            }
            unset($fields['status'],$fields['recorded_by'],$fields['completion_remarks']);
            if ($key === 'enquiries') {
                unset($fields['lost_reason']);
                if ($before === null) {
                    $values=crm_fields($fields,$input)+['status'=>'new'];
                } else {
                    if ($before['status'] === 'converted') {
                        throw new DomainException('A converted enquiry is read-only.');
                    }
                    $values=crm_fields($fields,$input);
                    $values['status']=$input['status'] ?? $before['status'];
                    if (!in_array($values['status'],['new','contacted','quoted','lost'],true)) {
                        throw new DomainException('An enquiry can be converted only by creating a booking.');
                    }
                    $reason=pricing_text($input['lost_reason'] ?? null);
                    if ($values['status'] === 'lost' && ($reason === '' || mb_strlen($reason,'UTF-8') > 400)) {
                        throw new DomainException('Provide a lost reason of up to 400 characters.');
                    }
                    $values['lost_reason']=$values['status'] === 'lost' ? $reason : null;
                    if ((int)$before['customer_id'] !== $values['customer_id']) {
                        throw new DomainException('The enquiry customer cannot be changed after creation.');
                    }
                }
                if ($values['return_at'] !== null && (!$values['pickup_at'] || $values['return_at'] <= $values['pickup_at'])) {
                    throw new DomainException('Return time must be after pickup.');
                }
                $client=$db->prepare('SELECT name,mobile,email FROM customers WHERE id=?');
                $client->execute([$values['customer_id']]);
                $contact=$client->fetch();
                if (!$contact) {
                    throw new DomainException('Select an active customer.');
                }
                $values += $before === null ? $contact : array_intersect_key($before,$contact);
            } elseif ($key === 'follow-ups' && in_array($operation,['complete','cancel'],true)) {
                if (($before['status'] ?? '') !== 'open') {
                    throw new DomainException('Only open follow-ups can be completed or cancelled.');
                }
                $remarks=pricing_text($input['completion_remarks'] ?? null);
                if (mb_strlen($remarks,'UTF-8') > 400) {
                    throw new DomainException('Remarks must be at most 400 characters.');
                }
                $values=['status'=>$operation === 'complete' ? 'completed' : 'cancelled','completion_remarks'=>$remarks ?: null,
                    'completed_at'=>$operation === 'complete' ? gmdate('Y-m-d H:i:s') : null];
            } else {
                if ($key === 'follow-ups' && $before !== null && $before['status'] !== 'open') {
                    throw new DomainException('Only open follow-ups can be edited or rescheduled.');
                }
                $values=crm_fields($fields,$input);
            }
            if ($key === 'customers') {
                require_once __DIR__.'/corporate.php';
                $values=corporate_customer_values($db,$values,$before,$actor);
            }
            crm_link_check($db,$values);
            if ($key === 'communications') {
                $values['recorded_by']=$actor;
            }
            if ($id === null) {
                if ($key === 'customers' || $key === 'enquiries') {
                    $values['reference']=($key === 'customers'?'CU-':'EN-').strtoupper(bin2hex(random_bytes(10)));
                }
                $columns=implode(', ',array_keys($values));
                $slots=implode(', ',array_fill(0,count($values),'?'));
                $db->prepare("INSERT INTO $table ($columns) VALUES ($slots)")->execute(array_values($values));
                $id=(int)$db->lastInsertId();
            } else {
                $assign=implode(' = ?, ',array_keys($values)).' = ?';
                $db->prepare("UPDATE $table SET $assign WHERE id=?")->execute(array_merge(array_values($values),[$id]));
            }
            if ($key === 'enquiries' && ($before['status'] ?? null) !== $values['status']) {
                crm_enquiry_history($db,$id,$actor,$before['status'] ?? null,$values['status'],$values['lost_reason'] ?? null);
            }
        }
        cab_record_activity($db,$actor,$module['permission'].'.'.$operation,'success');
        $db->commit();
        return $id;
    } catch (Throwable $problem) {
        $db->rollBack();
        throw $problem;
    }
}

function crm_history(PDO $db, int $enquiry): array
{
    $query=$db->prepare('SELECT h.*,a.display_name FROM enquiry_history h LEFT JOIN admin_users a ON a.id=h.actor_id WHERE h.enquiry_id=? ORDER BY h.id DESC');
    $query->execute([$enquiry]);
    return $query->fetchAll();
}

function crm_summary(PDO $db, int $days): array
{
    [$from,$tomorrow]=crm_day_window($days);
    [$today]=crm_day_window();
    $lead=$db->prepare("SELECT COUNT(*) total, COALESCE(SUM(status='new'),0) new_enquiries,
                       COALESCE(SUM(status IN ('new','contacted','quoted')),0) pending_enquiries,
                       COALESCE(SUM(status='converted'),0) converted FROM enquiries WHERE created_at>=? AND created_at<?");
    $lead->execute([$from,$tomorrow]);
    $stats=$lead->fetch();
    $follow=$db->prepare("SELECT COALESCE(SUM(scheduled_at>=? AND scheduled_at<?),0) today_followups,
                         COALESCE(SUM(scheduled_at < UTC_TIMESTAMP()),0) overdue_followups,COUNT(*) pending_followups
                         FROM follow_ups WHERE status='open'");
    $follow->execute([$today,$tomorrow]);
    return $stats + $follow->fetch() + [
        'customers'=>(int)$db->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'conversion_rate'=>$stats['total'] ? (int)round(100*$stats['converted']/$stats['total']) : 0,
    ];
}

function crm_recent_activity(PDO $db): array
{
    return $db->query('SELECT reference,source,status,created_at FROM enquiries ORDER BY id DESC LIMIT 4')->fetchAll();
}

function crm_related_choices(PDO $db,string $type): array
{
    if ($type!=='enquiries' && $type!=='bookings') {
        throw new LogicException('Unsupported CRM relationship.');
    }
    return $db->query("SELECT id,reference AS label,customer_id,status FROM $type ORDER BY id DESC")->fetchAll();
}
