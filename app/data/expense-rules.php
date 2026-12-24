<?php

require_once __DIR__.'/billing.php';

function expense_treatments(): array
{
    return ['included'=>'Included in package','direct'=>'Customer pays directly','actual'=>'Operator bills actual expense',
        'fixed'=>'Fixed additional charge','na'=>'Not applicable'];
}

function expense_types(PDO $db): array
{
    return $db->query('SELECT * FROM expense_types ORDER BY active DESC,name,id')->fetchAll();
}

function expense_fares(PDO $db): array
{
    return $db->query('SELECT f.id,CONCAT(f.name,\' · \',c.name,\' · \',f.service) AS label
        FROM fare_rules f JOIN vehicle_categories c ON c.id=f.category_id ORDER BY f.name,f.id')->fetchAll();
}

function package_expense_rules(PDO $db,int $fareId): array
{
    $query = $db->prepare('SELECT r.*,t.code,t.name,t.active FROM fare_expense_rules r
        JOIN expense_types t ON t.id=r.expense_type_id WHERE r.fare_rule_id=? ORDER BY t.name,t.id');
    $query->execute([$fareId]);
    return $query->fetchAll();
}

function expense_save_type(PDO $db,?int $id,array $input,int $actor): void
{
    $name = billing_text($input['name'] ?? null,100,true);
    $code = strtolower(billing_text($input['code'] ?? null,40,!$id));
    $treatments = array_keys(array_filter(expense_treatments(),static function (string $key) use ($input): bool {
        return isset($input['allow_'.$key]) && $input['allow_'.$key]==='1';
    },ARRAY_FILTER_USE_KEY));
    if ((!$id && !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$code)) || !$treatments) {
        throw new DomainException('Enter a valid expense code and select at least one allowed treatment.');
    }
    $active = ($input['active'] ?? '')==='1' ? 1 : 0;
    $db->beginTransaction();
    try {
        if ($id) {
            $query = $db->prepare('SELECT id FROM expense_types WHERE id=? FOR UPDATE');
            $query->execute([$id]);
            if (!$query->fetchColumn()) {throw new DomainException('Expense type not found.');}
            $query = $db->prepare('SELECT treatment FROM fare_expense_rules WHERE expense_type_id=?');
            $query->execute([$id]);
            if (array_diff($query->fetchAll(PDO::FETCH_COLUMN),$treatments)) {
                throw new DomainException('Update the fare rules that use a treatment before disallowing it.');
            }
            $db->prepare('UPDATE expense_types SET name=?,treatments=?,active=? WHERE id=?')
                ->execute([$name,json_encode($treatments,JSON_THROW_ON_ERROR),$active,$id]);
        } else {
            $db->prepare('INSERT INTO expense_types(code,name,treatments,active) VALUES(?,?,?,?)')
                ->execute([$code,$name,json_encode($treatments,JSON_THROW_ON_ERROR),$active]);
            $id = (int)$db->lastInsertId();
        }
        cab_record_activity($db,$actor,'pricing.expense-type.save.'.$id,'success');
        $db->commit();
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function expense_save_rule(PDO $db,int $fareId,int $typeId,string $operation,array $input,int $actor): void
{
    $db->beginTransaction();
    try {
        $query = $db->prepare('SELECT id FROM fare_rules WHERE id=? FOR UPDATE');
        $query->execute([$fareId]);
        if (!$query->fetchColumn()) {throw new DomainException('Fare package not found.');}
        $query = $db->prepare('SELECT * FROM expense_types WHERE id=? FOR UPDATE');
        $query->execute([$typeId]);
        $type = $query->fetch();
        if (!$type) {throw new DomainException('Expense type not found.');}
        if ($operation==='remove') {
            $db->prepare('DELETE FROM fare_expense_rules WHERE fare_rule_id=? AND expense_type_id=?')->execute([$fareId,$typeId]);
        } else {
            $treatment = billing_text($input['treatment'] ?? null,16,true);
            $allowed = json_decode($type['treatments'],true,512,JSON_THROW_ON_ERROR);
            if (!$type['active'] || !in_array($treatment,$allowed,true)) {
                throw new DomainException('Select an active expense type and an allowed treatment.');
            }
            $amount = $treatment==='fixed' ? billing_minor($input['amount'] ?? null) : null;
            if ($amount===0) {throw new DomainException('Enter a positive fixed charge.');}
            $remarks = billing_text($input['remarks'] ?? null,400);
            $value = $amount===null ? null : pricing_money($amount);
            $query = $db->prepare('INSERT INTO fare_expense_rules(fare_rule_id,expense_type_id,treatment,amount,remarks,updated_by)
                VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE treatment=?,amount=?,remarks=?,updated_by=?');
            $query->execute([$fareId,$typeId,$treatment,$value,$remarks ?: null,$actor,$treatment,$value,$remarks ?: null,$actor]);
        }
        cab_record_activity($db,$actor,'pricing.expense-responsibility.'.$operation.'.'.$fareId.'.'.$typeId,'success');
        $db->commit();
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}
