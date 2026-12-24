<?php
require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/masters.php';
require_once __DIR__.'/../app/bookings.php';
require_once __DIR__.'/../app/data/corporate.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='bookings';
$active_submenu='create-booking';
$staff=cab_require_admin('bookings.create-booking.view');
$actor=(int)$staff['id'];
$db=cab_pdo();
if (!cab_admin_can($db,$actor,'bookings.create-booking.create')) {http_response_code(403);exit('Access denied.');}
$canConvert=cab_admin_can($db,$actor,'crm.enquiries-leads.convert');
try {
    $enquiry=pricing_id($_POST['enquiry_id'] ?? $_GET['enquiry'] ?? null);
} catch (DomainException $failure) {
    http_response_code(400);
    $page_heading='Record Not Found';
    $breadcrumbs=['Bookings','Invalid Enquiry'];
    $extra_css=['assets/css/modules.css'];
    require __DIR__.'/includes/app-header.php';
    ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('enquiries.php')); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested enquiry identifier is invalid.</p></div></section></div><?php
    require __DIR__.'/includes/app-footer.php';
    exit;
}
$lead=null;
if ($enquiry!==null) {
    if (!$canConvert) {http_response_code(403);exit('Access denied.');}
    $lead=booking_enquiry($db,$enquiry);
    if (!$lead) {
        http_response_code(404);
        $page_heading='Record Not Found';
        $breadcrumbs=['Bookings','Record Not Found'];
        $extra_css=['assets/css/modules.css'];
        require __DIR__.'/includes/app-header.php';
        ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('enquiries.php')); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested enquiry could not be found.</p></div></section></div><?php
        require __DIR__.'/includes/app-footer.php';
        exit;
    }
}
$options=booking_admin_options($db);
$input=[];
if ($lead) {
    $input=['service'=>$lead['service'],'pickup_id'=>$lead['pickup_id'],'drop_id'=>$lead['drop_id'],
        'category_id'=>$lead['category_id'],'name'=>$lead['name'],'mobile'=>$lead['mobile'],'email'=>$lead['email'],
        'requirements'=>$lead['requirements'],'customer_id'=>$lead['customer_id'],
        'pickup_at'=>$lead['pickup_at']?crm_local($lead['pickup_at'],'Y-m-d\TH:i'):'',
        'return_at'=>$lead['return_at']?crm_local($lead['return_at'],'Y-m-d\TH:i'):''];
} elseif (isset($_GET['customer'])) {
    $customerId=pricing_id($_GET['customer']);
    $prefill=array_column($options['customers'],null,'id')[$customerId ?? 0] ?? null;
    if ($prefill) {
        $input=['customer_id'=>$prefill['id'],'name'=>$prefill['name'],'mobile'=>$prefill['mobile'],'email'=>$prefill['email']];
    }
}
$error='';
$quote=null;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    try {
        foreach (['service','pickup_id','drop_id','location_id','area_id','airport_id','terminal_id','direction','category_id','package_id','fare_rule_id',
            'pickup_at','return_at','distance_km','duration_minutes','waiting_minutes','coupon','customer_id','name','mobile','email',
            'pickup_address','drop_address','passengers','luggage','flight','requirements','terms','corporate_contact_id','payment_arrangement','corporate_advance',
            'corp_employee_name','corp_employee_id','corp_department','corp_cost_centre','corp_po_number','corp_project_reference','corp_booking_reference','corp_billing_email'] as $field) {
            $input[$field]=pricing_text($_POST[$field] ?? null);
        }
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);throw new DomainException('Your form expired. Reload it and try again.');}
        if (($_POST['operation'] ?? '')==='submit') {
            $token=pricing_text($_POST['quote'] ?? null);
            $stored=booking_session_quote($token,true);
            $quote=['token'=>$token,'estimate'=>$stored['estimate'],'input'=>$stored['input']];
            $result=booking_submit_quote($db,$token,pricing_text($_POST['accepted'] ?? null),$input,$site['currency_code'],$actor,$enquiry,pricing_id($input['customer_id']));
            if (!empty($result['changed'])) {
                $quote['estimate']=$result['estimate'];
                http_response_code(409);
                $error='The fare changed. Review and accept the updated estimate.';
            } else {
                header('Location: '.admin_page_url('booking-view.php?id='.$result['id']),true,303);
                exit;
            }
        } else {
            $quote=booking_issue_quote($db,$input,$site['currency_code'],true);
        }
    } catch (DomainException $failure) {
        if (http_response_code()<400) {http_response_code(422);}
        $error=$failure->getMessage();
    } catch (Throwable $failure) {
        cab_auth_unavailable();
    }
}
$page_heading='Create Booking';
$breadcrumbs=['Bookings',$page_heading];
$extra_css=['assets/css/modules.css'];
$extra_js=['assets/js/crm-booking.js','assets/js/corporate-billing.js'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title">Create Booking</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('bookings.php')); ?>">Back to bookings</a></div>
  <?php if ($error): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($lead): ?><p>Converting enquiry <?php echo e($lead['reference']); ?></p><?php endif; ?>
  <form id="booking-request-form" class="adm-card" method="post"><div class="adm-card__header"><h2 class="adm-card__title">Trip and passenger details</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <?php if ($enquiry): ?><input type="hidden" name="enquiry_id" value="<?php echo $enquiry; ?>"><?php endif; ?>
    <div class="mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Service</span><select class="adm-input" name="service" required><option value="">Choose a service</option><?php foreach (booking_modes() as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo ($input['service']??'')===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select></label>
      <?php foreach ([
          'pickup_id'=>['Pickup location','locations','one-way round-trip'],
          'drop_id'=>['Destination','locations','one-way round-trip'],
          'location_id'=>['City or locality','locations','in-city hourly airport'],
          'area_id'=>['Service area','areas','in-city hourly'],
          'airport_id'=>['Airport','airports','airport'],
          'terminal_id'=>['Terminal','terminals','airport'],
          'category_id'=>['Vehicle category','categories',''],
          'package_id'=>['Rental package','packages','hourly'],
          'fare_rule_id'=>['Fare package','fare_choices','one-way round-trip in-city airport'],
          'customer_id'=>['Existing customer','customers',''],
        ] as $field=>[$label,$source,$modes]): ?>
        <label class="adm-field" data-booking-modes="<?php echo e($modes); ?>"><span class="adm-label"><?php echo e($label); ?></span><select class="adm-input" name="<?php echo e($field); ?>">
          <option value="">Select</option>
          <?php foreach ($options[$source] as $option): ?>
            <option value="<?php echo (int)$option['id']; ?>" <?php echo (string)($input[$field]??'')===(string)$option['id']?'selected':''; ?>
              data-customer-type="<?php echo e($option['customer_type'] ?? ''); ?>" data-service="<?php echo e($option['service']??''); ?>" data-airport="<?php echo (int)($option['airport_id']??0); ?>" data-transfer="<?php echo e($option['transfers']??''); ?>"
              data-category="<?php echo (int)($option['category_id']??0); ?>" data-city="<?php echo (int)($option['location_id']??0); ?>"
              data-area="<?php echo (int)($option['area_id']??0); ?>" data-local="<?php echo (int)($option['local_cab']??0); ?>"
              data-hourly="<?php echo (int)($option['hourly_rental']??0); ?>" data-included="<?php echo isset($option['included_minutes'])?e($option['included_minutes'].' min / '.$option['included_km'].' km'):''; ?>"
              data-contact="<?php echo e(isset($option['mobile'])?json_encode(array_intersect_key($option,array_flip(['name','mobile','email']))):''); ?>"><?php echo e($option['name'].(isset($option['mobile'])?' · '.$option['mobile']:'')); ?></option>
          <?php endforeach; ?>
        </select><?php if ($field==='package_id'): ?><small id="package-included" aria-live="polite"></small><?php endif; ?></label>
      <?php endforeach; ?>
      <label class="adm-field" data-booking-modes="airport"><span class="adm-label">Airport direction</span><select class="adm-input" name="direction"><option value="">Select</option><?php foreach (['pickup'=>'Airport pickup','drop'=>'Airport drop-off'] as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo ($input['direction']??'')===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select></label>
      <?php foreach ([
        'pickup_at'=>['Pickup date and time','datetime-local','',''],
        'return_at'=>['Return date and time','datetime-local','round-trip',''],
        'distance_km'=>['Validated road distance (km)','number','','e.g. 120'],
        'duration_minutes'=>['Estimated minutes','number','one-way in-city hourly airport','e.g. 90'],
        'waiting_minutes'=>['Estimated waiting minutes','number','','e.g. 0'],
        'coupon'=>['Coupon','text','','Enter coupon code (optional)'],
        'name'=>['Passenger name','text','','Enter passenger full name'],
        'mobile'=>['Mobile','tel','','Enter mobile number'],
        'email'=>['Email','email','','Enter email address'],
        'pickup_address'=>['Pickup address','text','','Enter full pickup address'],
        'drop_address'=>['Drop address','text','one-way round-trip in-city airport','Enter full drop address'],
        'passengers'=>['Passengers','number','','e.g. 4'],
        'luggage'=>['Bags','number','','e.g. 2'],
        'flight'=>['Flight number','text','airport','e.g. 6E 204'],
        'requirements'=>['Special requirements','text','','Child seat, luggage carrier, or notes'],
      ] as $field=>[$label,$type,$modes,$ph]): ?>
        <label class="adm-field" data-booking-modes="<?php echo e($modes); ?>"><span class="adm-label"><?php echo e($label); ?></span><input class="adm-input" type="<?php echo e($type); ?>" name="<?php echo e($field); ?>" value="<?php echo e($input[$field]??''); ?>" <?php echo $ph!==''?'placeholder="'.e($ph).'"':''; ?> <?php echo $field==='distance_km'?'step="0.01"':''; ?>></label>
      <?php endforeach; ?>
    </div>
    <?php $corporateInput=$input;$corporateContacts=$options['corporate_contacts'];$corporateFixed=false;require __DIR__.'/includes/corporate-booking-fields.php'; ?>
    <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" name="terms" value="1" <?php echo ($input['terms']??'')==='1'?'checked':''; ?>> Customer accepted the booking terms</label>
    <?php if ($quote): $estimate=$quote['estimate']; ?>
      <input type="hidden" name="quote" value="<?php echo e($quote['token']); ?>"><input type="hidden" name="accepted" value="<?php echo e(booking_fare_fingerprint($estimate)); ?>">
      <section class="mod-stack"><h3 class="adm-card__title">Estimate: <?php echo e($estimate['currency'].' '.$estimate['payable']); ?></h3>
      <?php include __DIR__.'/../includes/booking-estimate.php'; ?><p>Changes to trip or fare fields require a refreshed estimate.</p></section>
    <?php endif; ?>
    <div class="mod-form-actions"><button class="adm-btn adm-btn--soft" name="operation" value="preview" formnovalidate>Calculate Fare</button>
      <?php if ($quote): ?><button id="submit-booking-request" class="adm-btn adm-btn--primary" name="operation" value="submit">Accept Fare and Create Request</button><?php endif; ?></div>
  </div></form>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
