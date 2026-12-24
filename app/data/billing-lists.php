<?php

require_once __DIR__ . '/billing.php';

function billing_balances_sql(): string
{
    return "SELECT b.id,b.reference booking_reference,b.customer_id,b.customer_name,b.customer_mobile,b.customer_email,
        b.status booking_status,b.starts_at,s.currency,
        CASE WHEN b.status='cancelled' THEN CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.cancellation_finance,'$.fee')),0) AS DECIMAL(12,0))/100
            ELSE COALESCE(t.final_payable,s.payable) END payable,t.final_payable,
        COALESCE(p.received,0) received,COALESCE(r.refunded,0) refunded,
        COALESCE(p.received,0)-COALESCE(r.refunded,0) net,
        GREATEST(0,CASE WHEN b.status='cancelled' THEN CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.cancellation_finance,'$.fee')),0) AS DECIMAL(12,0))/100 ELSE COALESCE(t.final_payable,s.payable) END
            -COALESCE(p.received,0)+COALESCE(r.refunded,0)) outstanding
      FROM bookings b JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(f.id) FROM booking_fare_snapshots f WHERE f.booking_id=b.id)
      LEFT JOIN trip_actuals t ON t.booking_id=b.id
      LEFT JOIN (SELECT credits.booking_id,SUM(credits.amount) received FROM (
        SELECT booking_id,amount FROM payments WHERE corporate_customer_id IS NULL AND status='successful' AND reversed_at IS NULL
        UNION ALL SELECT a.booking_id,a.amount FROM corporate_payment_allocations a JOIN payments cp ON cp.id=a.payment_id
        WHERE a.reversed_at IS NULL AND cp.status='successful' AND cp.reversed_at IS NULL
        ) credits GROUP BY credits.booking_id) p
        ON p.booking_id=b.id
      LEFT JOIN (SELECT p.booking_id,SUM(r.amount) refunded FROM refunds r JOIN payments p ON p.id=r.payment_id
        WHERE r.status='processed' AND p.corporate_customer_id IS NULL GROUP BY p.booking_id) r ON r.booking_id=b.id";
}

function billing_list(PDO $db, string $kind, array $filters, int $page, int $size): array
{
    $columns = [
        'payment'=>["SELECT p.id,p.amount,p.currency,p.method,p.reference,CASE WHEN p.reversed_at IS NULL THEN p.status ELSE 'reversed' END status,
            b.reference booking_reference,b.customer_name,b.customer_id,p.booking_id,p.paid_at date_value
            FROM payments p JOIN bookings b ON b.id=p.booking_id",['pending','successful','failed','cancelled','reversed']],
        'refund'=>["SELECT r.id,r.amount,p.currency,r.status,r.reference,r.method,b.reference booking_reference,b.customer_name,b.customer_id,
            p.booking_id,r.requested_at date_value FROM refunds r JOIN payments p ON p.id=r.payment_id JOIN bookings b ON b.id=p.booking_id",
            ['requested','approved','processed','rejected','failed','cancelled']],
        'invoice'=>["SELECT i.id,i.total amount,i.currency,i.number reference,CASE WHEN i.active_slot=1 THEN 'issued' ELSE 'cancelled' END status,
            b.reference booking_reference,b.customer_name,b.customer_id,i.booking_id,i.issued_at date_value
            FROM invoices i JOIN bookings b ON b.id=i.booking_id",['issued','cancelled']],
        'pending'=>["SELECT a.*,a.id booking_id,a.starts_at date_value,a.outstanding amount,
            CASE WHEN a.net>0 THEN 'partial' ELSE 'unpaid' END status,'' reference FROM (" . billing_balances_sql() . ") a WHERE outstanding>0",
            ['partial','unpaid']],
    ];
    [$source,$statuses] = $columns[$kind];
    $conditions = [];
    $values = [];
    if ($filters['query'] !== '') {
        $word = '%' . $filters['query'] . '%';
        $conditions[] = '(booking_reference LIKE ? OR customer_name LIKE ? OR reference LIKE ?)';
        array_push($values,$word,$word,$word);
    }
    if (in_array($filters['status'],$statuses,true)) {
        $conditions[] = 'status=?';
        $values[] = $filters['status'];
    }
    if ($filters['customer']) {
        $conditions[] = 'customer_id=?';
        $values[] = $filters['customer'];
    }
    if ($filters['booking']) {
        $conditions[] = 'booking_id=?';
        $values[] = $filters['booking'];
    }
    $from = " FROM ($source) ledger" . ($conditions ? ' WHERE '.implode(' AND ',$conditions) : '');
    $query = $db->prepare('SELECT COUNT(*)'.$from);
    $query->execute($values);
    $count = (int)$query->fetchColumn();
    $page = max(1,min($page,(int)ceil($count/$size)));
    $offset = ($page-1)*$size;
    $sorts = ['newest'=>'date_value DESC,id DESC','oldest'=>'date_value,id','amount'=>'amount DESC,id DESC','name'=>'customer_name,id'];
    $sort = $sorts[$filters['sort']] ?? $sorts['newest'];
    $query = $db->prepare('SELECT *'.$from." ORDER BY $sort LIMIT $size OFFSET $offset");
    $query->execute($values);
    return ['rows'=>$query->fetchAll(),'count'=>$count,'page'=>$page,'statuses'=>$statuses];
}

function billing_booking_choices(PDO $db, string $kind, ?int $selected, string $search = ''): array
{
    $condition = $kind === 'invoice' ? "b.status='completed'" : "b.status<>'cancelled'";
    $search = '%'.$search.'%';
    $query = $db->prepare("SELECT b.id,b.reference,b.customer_name FROM bookings b WHERE
        (($condition) AND (b.reference LIKE ? OR b.customer_name LIKE ?)) OR b.id=?
        ORDER BY CASE WHEN b.id=? THEN 0 ELSE 1 END,b.id DESC LIMIT 150");
    $query->execute([$search,$search,$selected,$selected]);
    return $query->fetchAll();
}

function billing_refund_choices(PDO $db, ?int $selected, string $search = ''): array
{
    $query = $db->prepare("SELECT p.id,p.amount,p.currency,p.reference,b.reference booking_reference,b.customer_name,
        (p.amount-COALESCE(SUM(r.amount),0))*100 refundable
        FROM payments p JOIN bookings b ON b.id=p.booking_id
        LEFT JOIN refunds r ON r.payment_id=p.id AND r.status IN ('requested','approved','processed')
        WHERE p.status='successful' AND p.reversed_at IS NULL
        AND (p.id=? OR b.reference LIKE ? OR b.customer_name LIKE ? OR p.reference LIKE ?)
        GROUP BY p.id,p.amount,p.currency,p.reference,b.reference,b.customer_name
        HAVING refundable>0 OR p.id=? ORDER BY CASE WHEN p.id=? THEN 0 ELSE 1 END,p.id DESC LIMIT 150");
    $search = '%'.$search.'%';
    $query->execute([$selected,$search,$search,$search,$selected,$selected]);
    return $query->fetchAll();
}

function billing_dashboard(PDO $db, int $days): array
{
    [$from,$to] = crm_day_window($days);
    $query = $db->prepare("SELECT COALESCE(SUM(amount*100),0) amount,method,currency FROM payments
        WHERE status='successful' AND reversed_at IS NULL AND COALESCE(credited_at,paid_at)>=? AND COALESCE(credited_at,paid_at)<? GROUP BY method,currency");
    $query->execute([$from,$to]);
    $methods = $query->fetchAll();
    $query = $db->prepare("SELECT currency,COALESCE(SUM(amount*100),0) amount FROM (
        SELECT p.currency,r.amount FROM refunds r JOIN payments p ON p.id=r.payment_id
        WHERE r.status='processed' AND r.processed_at>=? AND r.processed_at<?
        ) processed GROUP BY currency");
    $query->execute([$from,$to]);
    $refunds = $query->fetchAll();
    $query = $db->prepare("SELECT currency,SUM(total*100) amount FROM invoices WHERE active_slot=1 AND issued_at>=? AND issued_at<? GROUP BY currency");
    $query->execute([$from,$to]);
    $invoices = $query->fetchAll();
    $pending = $db->query('SELECT currency,SUM(outstanding*100) amount FROM (' . billing_balances_sql() . ') balances WHERE outstanding>0 GROUP BY currency')->fetchAll();
    $exposure=$db->prepare("SELECT a.currency,SUM(s.payable*100) agreed,
        SUM(CASE WHEN a.booking_status='completed' THEN a.outstanding*100 ELSE 0 END) final_due,
        SUM(CASE WHEN a.booking_status='cancelled' THEN LEAST(a.payable,GREATEST(a.net,0))*100 ELSE 0 END) retained,
        SUM(CASE WHEN a.booking_status IN ('new','confirmed') THEN
            COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(s.breakdown,'$.financial_terms.advance.required')) AS DECIMAL(12,0)),0) ELSE 0 END) advance_due,
        SUM(CASE WHEN a.booking_status IN ('new','confirmed') THEN LEAST(GREATEST(a.net*100,0),
            COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(s.breakdown,'$.financial_terms.advance.required')) AS DECIMAL(12,0)),0)) ELSE 0 END) advance_received,
        SUM(CASE WHEN a.booking_status IN ('new','confirmed') AND NOT
            (COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.advance_override,'$.waived')),'false')='true'
                AND JSON_UNQUOTE(JSON_EXTRACT(b.advance_override,'$.snapshot'))=CAST(s.id AS CHAR)) THEN
            GREATEST(COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(s.breakdown,'$.financial_terms.advance.required')) AS DECIMAL(12,0)),0)
                -GREATEST(a.net*100,0),0) ELSE 0 END) advance_remaining
        FROM (".billing_balances_sql().") a JOIN bookings b ON b.id=a.id
        JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(f.id) FROM booking_fare_snapshots f WHERE f.booking_id=a.id)
        WHERE b.created_at>=? AND b.created_at<? GROUP BY a.currency");
    $exposure->execute([$from,$to]);
    $balances=$exposure->fetchAll();
    $verification=(int)$db->query("SELECT (SELECT COUNT(*) FROM payment_proofs WHERE status='pending')
        +(SELECT COUNT(*) FROM payments WHERE status='pending')")->fetchColumn();
    $query = $db->prepare("SELECT currency,occurred,amount FROM (
        SELECT currency,COALESCE(credited_at,paid_at) occurred,amount*100 amount FROM payments
            WHERE status='successful' AND reversed_at IS NULL AND COALESCE(credited_at,paid_at)>=? AND COALESCE(credited_at,paid_at)<?
        UNION ALL SELECT p.currency,r.processed_at,-r.amount*100 FROM refunds r JOIN payments p ON p.id=r.payment_id
            WHERE r.status='processed' AND r.processed_at>=? AND r.processed_at<?
        ) events ORDER BY occurred");
    $query->execute([$from,$to,$from,$to]);
    $series = [];
    foreach ($query as $event) {
        $date = crm_local($event['occurred'],'Y-m-d');
        $series[$event['currency']][$date] = ($series[$event['currency']][$date] ?? 0) + (int)$event['amount'];
    }
    return ['methods'=>$methods,'refunds'=>$refunds,'invoices'=>$invoices,'pending'=>$pending,'series'=>$series,'balances'=>$balances,'verification'=>$verification];
}

function billing_booking_status(PDO $db, string $reference): string
{
    $query = $db->prepare('SELECT * FROM bookings WHERE reference=?');
    $query->execute([$reference]);
    $booking = $query->fetch();
    return $booking ? billing_summary($db,$booking)['status'] : '—';
}
