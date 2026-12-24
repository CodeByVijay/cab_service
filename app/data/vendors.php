<?php

require_once __DIR__.'/billing.php';

function vendor_row(PDO $db,int $id,bool $lock=false): ?array
{
    $query=$db->prepare('SELECT * FROM vendors WHERE id=?'.($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function vendor_save(PDO $db,?int $id,array $input,int $actor): int
{
    if (!cab_admin_can($db,$actor,'vendors.master.edit')) {
        throw new DomainException('Vendor management permission is required.');
    }
    $db->beginTransaction();
    try {
        $previous=$id ? vendor_row($db,$id,true) : null;
        if ($id && !$previous) {throw new DomainException('Vendor not found.');}
        $type=billing_text($input['vendor_type'] ?? null,20,true);
        $status=billing_text($input['status'] ?? null,12,true);
        if (!in_array($type,['individual','operator','fleet'],true) || !in_array($status,['active','inactive'],true)) {
            throw new DomainException('Select a valid vendor type and status.');
        }
        $values=['name'=>billing_text($input['name'] ?? null,160,true),'vendor_type'=>$type,
            'business_name'=>billing_text($input['business_name'] ?? null,160),
            'contact_name'=>billing_text($input['contact_name'] ?? null,120),
            'mobile'=>billing_text($input['mobile'] ?? null,24,true),
            'alternate_mobile'=>billing_text($input['alternate_mobile'] ?? null,24),
            'email'=>billing_text($input['email'] ?? null,254),'address'=>billing_text($input['address'] ?? null,400),
            'city'=>billing_text($input['city'] ?? null,100),'state'=>billing_text($input['state'] ?? null,100),
            'payment_terms'=>billing_text($input['payment_terms'] ?? null,400),'remarks'=>billing_text($input['remarks'] ?? null,400),
            'status'=>$status];
        foreach (['mobile','alternate_mobile'] as $key) {
            if ($values[$key]!=='' && (!preg_match('/\A[+0-9(). -]+\z/',$values[$key]) ||
                strlen(preg_replace('/\D/','',$values[$key]))<7)) {throw new DomainException('Enter a valid phone number.');}
        }
        if ($values['email']!=='' && !filter_var($values['email'],FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }
        if (cab_admin_can($db,$actor,'vendors.master.bank')) {
            foreach (['pan'=>10,'gstin'=>15,'bank_holder'=>120,'bank_name'=>120,'bank_account'=>34,'bank_ifsc'=>11,'upi_id'=>100] as $key=>$limit) {
                $values[$key]=billing_text($input[$key] ?? null,$limit);
            }
            $values['pan']=strtoupper($values['pan']);$values['gstin']=strtoupper($values['gstin']);$values['bank_ifsc']=strtoupper($values['bank_ifsc']);
            if (($values['pan']!=='' && !preg_match('/\A[A-Z]{5}[0-9]{4}[A-Z]\z/',$values['pan']))
                || ($values['gstin']!=='' && !preg_match('/\A[0-9]{2}[A-Z0-9]{13}\z/',$values['gstin']))
                || ($values['bank_ifsc']!=='' && !preg_match('/\A[A-Z]{4}0[A-Z0-9]{6}\z/',$values['bank_ifsc']))
                || ($values['bank_account']!=='' && !preg_match('/\A[0-9]{5,34}\z/',$values['bank_account']))
                || ($values['upi_id']!=='' && !preg_match('/\A[A-Za-z0-9._-]{2,80}@[A-Za-z0-9.-]{2,30}\z/',$values['upi_id']))) {
                throw new DomainException('Check the tax and payment identifiers.');
            }
        }
        if (isset($input['commercial_method'])) {
            if (!cab_admin_can($db,$actor,'vendors.terms.manage')) {throw new DomainException('Vendor commercial permission is required.');}
            require_once __DIR__.'/vendor-commercials.php';
            $values['terms']=json_encode(vendor_commercial_values($input),JSON_THROW_ON_ERROR);
        }
        if ($id) {
            $sets=[];foreach (array_keys($values) as $key) {$sets[]=$key.'=?';}
            $db->prepare('UPDATE vendors SET '.implode(',',$sets).' WHERE id=?')->execute(array_merge(array_values($values),[$id]));
        } else {
            $columns=array_keys($values);
            $db->prepare('INSERT INTO vendors('.implode(',',$columns).') VALUES('.implode(',',array_fill(0,count($columns),'?')).')')->execute(array_values($values));
            $id=(int)$db->lastInsertId();
        }
        cab_record_activity($db,$actor,'vendors.master.save.'.$id,'success');
        $db->commit();return $id;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function vendor_list(PDO $db,string $search,int $page): array
{
    $term='%'.billing_text($search,100).'%';
    $query=$db->prepare('SELECT COUNT(*) FROM vendors WHERE name LIKE ? OR mobile LIKE ? OR business_name LIKE ?');
    $query->execute([$term,$term,$term]);
    $count=(int)$query->fetchColumn();$pages=max(1,(int)ceil($count/25));$page=max(1,min($page,$pages));$offset=($page-1)*25;
    $query=$db->prepare("SELECT id,name,vendor_type,business_name,mobile,status FROM vendors WHERE name LIKE ? OR mobile LIKE ? OR business_name LIKE ? ORDER BY name,id LIMIT 25 OFFSET $offset");
    $query->execute([$term,$term,$term]);return ['rows'=>$query->fetchAll(),'page'=>$page,'pages'=>$pages];
}
