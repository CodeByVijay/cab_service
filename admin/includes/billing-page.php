<?php

require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/billing-lists.php';
require_once __DIR__.'/../../app/data/invoices.php';
require_once __DIR__.'/../../app/data/payment-proofs.php';
require_once __DIR__.'/../../app/data/cash-collections.php';

$modules = [
    'payment'=>['payment-transactions','Payment Transactions','payments.php','record','Record Payment'],
    'pending'=>['pending-payments','Pending Payments','pending-payments.php','',''],
    'refund'=>['refunds','Refunds','refunds.php','request','Request Refund'],
    'invoice'=>['invoices','Invoices','invoices.php','issue','Issue Invoice'],
];
[$active_submenu,$page_heading,$listPage,$create,$createLabel] = $modules[$billingKind];
$active_menu = 'payments';
$permission = 'payments.'.$active_submenu.'.';
$staff = cab_require_admin($permission.'view');
$actor = (int)$staff['id'];
$db = cab_pdo();
$can = static function (string $verb) use ($db,$actor,$permission): bool {
    return cab_admin_can($db,$actor,$permission.$verb);
};
$viewPage = $billingKind === 'invoice' ? 'invoice-view.php' : $listPage;
$extra_css = ['assets/css/modules.css','assets/css/billing.css'];
$extra_js = ['assets/js/modules.js','assets/js/billing.js'];
$breadcrumbs = ['Payments & Billing',$page_heading];
$actions = [
    'payment'=>['record'=>'record','successful'=>'verify','failed'=>'verify','cancelled'=>'verify','reverse'=>'reverse','send-document'=>'receipt'],
    'refund'=>['request'=>'request','approved'=>'approve','rejected'=>'approve','processed'=>'process','failed'=>'process','cancelled'=>'approve','send-document'=>'download'],
    'invoice'=>['issue'=>'issue','cancel'=>'cancel','send-document'=>'download'],
    'pending'=>[],
][$billingKind];

try {
    $id = pricing_id($_GET['id'] ?? null);
    $selectedBooking = pricing_id($_GET['booking'] ?? null);
    $selectedPayment = pricing_id($_GET['payment'] ?? null);
    $customer = pricing_id($_GET['customer'] ?? null);
} catch (DomainException $failure) {
    http_response_code(400);
    exit('Invalid record identifier.');
}
$legacyInvoiceView = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'invoice-view.php';
$mode = $_GET['action'] ?? ($id || $legacyInvoiceView ? 'view' : 'list');
$row = $id && $billingKind !== 'pending' ? billing_row($db,$billingKind,$id) : null;
if (!in_array($mode,['list','add','view'],true) || ($mode==='view' && !$row) ||
    ($mode!=='view' && $id) || ($mode==='add' && !$create)) {
    http_response_code(404);
    exit('Billing record not found.');
}
if ($mode==='add' && !$can($create)) {
    http_response_code(403);
    exit('Access denied.');
}

if ($mode==='add' && isset($_GET['lookup'])) {
    $search = is_string($_GET['lookup']) ? trim(mb_substr($_GET['lookup'],0,100)) : '';
    $options = [];
    if ($billingKind==='refund') {
        foreach (billing_refund_choices($db,$selectedPayment,$search) as $choice) {
            $options[] = ['id'=>$choice['id'],'label'=>$choice['booking_reference'].' · '.$choice['customer_name']
                .' · '.($choice['reference'] ?: 'Receipt '.$choice['id']).' · '.$choice['currency'].' '.pricing_money((int)$choice['refundable']).' recorded payment remaining'];
        }
    } else {
        foreach (billing_booking_choices($db,$billingKind,$selectedBooking,$search) as $choice) {
            $options[] = ['id'=>$choice['id'],'label'=>$choice['reference'].' · '.$choice['customer_name']];
        }
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($options,JSON_THROW_ON_ERROR);
    exit;
}

if ($mode==='add' && isset($_GET['balance'])) {
    $balance = null;
    if ($billingKind==='refund' && $selectedPayment) {
        $payment = billing_row($db,'payment',$selectedPayment);
        if ($payment) {
            $balance = ['label'=>'Available to refund','amount'=>pricing_money(billing_refundable($db,$selectedPayment)),
                'currency'=>$payment['currency']];
        }
    } elseif ($selectedBooking) {
        $booking = booking_detail($db,$selectedBooking);
        if ($booking) {
            $summary = billing_summary($db,$booking);
            $balance = ['label'=>$summary['final']===null ? 'Estimated outstanding' : 'Final outstanding',
                'amount'=>pricing_money($summary['outstanding']),'currency'=>$summary['currency'],'status'=>$booking['status']];
            $balance['corporate_identity']=corporate_booking_profile($db,$booking,false);
            $balance['corporate_details']=json_decode($booking['corporate_details'] ?? 'null',true);
        }
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($balance,JSON_THROW_ON_ERROR);
    exit;
}

$error = '';
$notice = $_SESSION['billing_notice'] ?? '';
unset($_SESSION['billing_notice']);
$input = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['operation'] ?? '';
    if (!is_string($action) || !isset($actions[$action]) || !$can($actions[$action]) ||
        !($mode==='add' && $action===$create || $mode==='view' && $action!==$create)) {
        http_response_code(403);
        exit('Access denied.');
    }
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('The form expired. Reload the page and try again.');
    }
    foreach ($_POST as $field=>$value) {
        if (is_string($value)) {
            $input[$field] = $value;
        }
    }
    try {
        if ($action === 'send-document' && $row) {
            require_once __DIR__ . '/../../app/notification-delivery.php';
            $docChannel = $input['doc_channel'] ?? 'email';
            $recipientType = $input['doc_recipient_type'] ?? 'registered';
            $docBooking = booking_detail($db, (int) $row['booking_id']);
            if ($docChannel === 'whatsapp') {
                $targetContact = trim((string) ($input['doc_whatsapp'] ?? ($docBooking['customer_mobile'] ?? '')));
            } elseif ($recipientType === 'alternate') {
                $targetContact = trim((string) ($input['doc_alternate_email'] ?? ''));
            } elseif ($recipientType === 'corporate') {
                $targetContact = trim((string) ($input['doc_corporate_email'] ?? ''));
            } else {
                $targetContact = trim((string) ($docBooking['customer_email'] ?? ''));
            }
            // Enforce document eligibility before queueing manual Send/Resend
            if ($billingKind === 'payment' && (($row['status'] ?? '') !== 'successful' || !empty($row['reversed_at']))) {
                throw new DomainException('Receipts can only be sent for verified, non-reversed payments.');
            }
            if ($billingKind === 'refund' && ($row['status'] ?? '') !== 'processed') {
                throw new DomainException('Refund acknowledgements can only be sent for processed refunds.');
            }
            if ($billingKind === 'invoice' && empty($row['active_slot'])) {
                throw new DomainException('Cancelled invoices cannot be sent.');
            }
            $recipientName = (string) ($row['customer_name'] ?? ($docBooking['customer_name'] ?? 'Customer'));
            $docOpts = ['variables' => [
                'booking_number' => (string) ($row['booking_reference'] ?? ($docBooking['reference'] ?? '')),
                'invoice_number' => (string) ($row['number'] ?? ''),
            ]];
            $queuedId = notif_queue_document($db, $billingKind, (int) $row['id'], (int) $row['booking_id'], $docChannel, $targetContact, $recipientName, $actor, $docOpts);
            $_SESSION['billing_notice'] = notif_demo_blocked()
                ? 'Notification #' . $queuedId . ' recorded as skipped (blocked on dedicated demo installation).'
                : 'Document queued for ' . strtoupper($docChannel) . ' delivery (Notification #' . $queuedId . ').';
            header('Location: ' . admin_page_url($viewPage . '?id=' . (int) $row['id']), true, 303);
            exit;
        }
        if ($billingKind === 'payment') {
            $bookingId = $row ? (int)$row['booking_id'] : pricing_id($input['booking_id'] ?? null);
            if (!$bookingId) {
                throw new DomainException('Select a booking.');
            }
            $id = billing_payment($db,$bookingId,$id,$action,$input,$actor);
        } elseif ($billingKind === 'refund') {
            $paymentId = $row ? (int)$row['payment_id'] : pricing_id($input['payment_id'] ?? null);
            if (!$paymentId) {
                throw new DomainException('Select the original payment.');
            }
            $input['proof'] = $_FILES['proof'] ?? null;
            $id = billing_refund($db,$paymentId,$id,$action,$input,$actor);
        } elseif ($action === 'issue') {
            $bookingId = pricing_id($input['booking_id'] ?? null);
            if (!$bookingId) {
                throw new DomainException('Select a completed booking.');
            }
            $id = invoice_issue($db,$bookingId,$input,$actor);
        } else {
            invoice_cancel($db,$row,$input,$actor);
        }
        $_SESSION['billing_notice'] = 'Billing record saved.';
        header('Location: '.admin_page_url($viewPage.'?id='.$id),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    } catch (PDOException $failure) {
        $code = (int)($failure->errorInfo[1] ?? 0);
        if (!in_array($code,[1062,1205,1213],true)) {
            cab_auth_unavailable();
        }
        http_response_code(409);
        $error = $code===1062 ? 'This reference or request is already recorded.' : 'A concurrent update affected the booking. Review the latest balance and retry.';
    }
}

$document = $_GET['document'] ?? '';
if ($document !== '') {
    $allowed = $row && (
        $billingKind==='invoice' && in_array($document,['print','pdf','correction'],true) && $can('download') ||
        $billingKind==='payment' && in_array($document,['receipt','pdf'],true) && $can('receipt') ||
        $billingKind==='refund' && in_array($document,['pdf','proof'],true) && $can('download')
    );
    if (!$allowed) {http_response_code(403);exit('Access denied.');}
    if ($billingKind==='payment' && ($row['status']!=='successful' || $row['reversed_at'])
        || $billingKind==='refund' && $row['status']!=='processed'
        || $document==='correction' && !$row['cancelled_at']) {
        http_response_code(404);exit('Document unavailable.');
    }
    if ($document==='proof') {
        $file=billing_refund_file($db,(int)$row['id']);
        if (!$file) {http_response_code(404);exit('Document unavailable.');}
        payment_send_private_image($file,'refund-proof');
        exit;
    }
    require __DIR__.'/billing-document.php';
    exit;
}

if ($mode==='add') {
    $input += ['request_key'=>bin2hex(random_bytes(32)),'booking_id'=>(string)$selectedBooking,
        'payment_id'=>(string)$selectedPayment,'paid_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')];
    try {
        $selectedBooking = pricing_id($input['booking_id']);
        $selectedPayment = pricing_id($input['payment_id']);
    } catch (DomainException $failure) {
        $selectedBooking = $selectedPayment = null;
    }
    if ($selectedBooking && !booking_detail($db,$selectedBooking) || $selectedPayment && !billing_row($db,'payment',$selectedPayment)) {
        http_response_code(404);
        exit('Record not found.');
    }
}
$listQuery = [];
if ($mode==='list') {
    $filters = ['query'=>trim(is_string($_GET['q'] ?? null) ? mb_substr($_GET['q'],0,100) : ''),
        'status'=>is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
        'sort'=>is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '',
        'customer'=>$customer,'booking'=>$selectedBooking];
    $size = (int)($_GET['size'] ?? 25);
    $size = in_array($size,[10,25,50,100],true) ? $size : 25;
    $list = billing_list($db,$billingKind,$filters,max(1,(int)($_GET['page'] ?? 1)),$size);
    $listQuery = ['q'=>$filters['query'],'status'=>$filters['status'],'sort'=>$filters['sort'],
        'size'=>$size,'customer'=>$customer,'booking'=>$selectedBooking];
}

require __DIR__.'/billing-fields.php';
require __DIR__.'/app-header.php';
require __DIR__.'/billing-view.php';
require __DIR__.'/app-footer.php';
