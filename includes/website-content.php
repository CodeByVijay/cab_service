<?php

require_once __DIR__.'/../app/website.php';
require_once __DIR__.'/../app/data/website-catalog.php';

$current_script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$websiteDb = cab_pdo();
$homepage = $current_script==='index.php';
$servicePages = ['outstation-one-way.php'=>'one_way','outstation-round-trip.php'=>'round_trip',
    'local-cab.php'=>'local_cab','local-rental.php'=>'hourly_rental','airport-transfer.php'=>'airport'];
$serviceKey = $servicePages[$current_script] ?? '';
$kinds = ['service','layout','menu','page'];
if ($homepage) {$kinds = array_merge($kinds,['section','hero','occasion','benefit','review','faq']);}
if ($current_script==='faq.php' || $serviceKey) {$kinds[]='faq';}
if ($current_script==='services.php' || $serviceKey) {$kinds[]='occasion';}
$websiteContent = cms_public($websiteDb,$kinds);
$pageContent = $websiteContent['page'][$cms_page_code ?? $current_script] ?? [];
$layoutContent = $websiteContent['layout']['site'] ?? [];
$services = website_services($websiteDb,$websiteContent['service'] ?? []);
$metaContent = $serviceKey ? ($websiteContent['service'][$serviceKey] ?? []) : $pageContent;
$menuGroups = ['header'=>[],'footer'=>[],'legal'=>[]];
$menuChildren = [];
$navKeys = ['index.php'=>'home','services.php'=>'services','fleet.php'=>'fleet','routes.php'=>'routes','about.php'=>'about',
    'contact.php'=>'contact','faq.php'=>'faq','track-booking.php'=>'track'];
foreach ($websiteContent['menu'] ?? [] as $item) {
    $menuRoute = ($item['link_type'] ?? '')==='internal' ? ($item['route'] ?? '') : ($item['url'] ?? '');
    if ($menuRoute==='' || !isset($menuGroups[$item['placement']])) {continue;}
    if (in_array($menuRoute,['terms.php','privacy-policy.php','cancellation-policy.php'],true) && empty($websiteContent['page'][$menuRoute])) {continue;}
    if (in_array($menuRoute,array_keys($servicePages),true) && !in_array($servicePages[$menuRoute],$site['enabled_services'],true)) {continue;}
    $item += ['href'=>website_link($menuRoute),'nav_key'=>$navKeys[$menuRoute] ?? '', 'new_tab'=>'no'];
    if (empty($item['parent_id'])) {
        $menuGroups[$item['placement']][$item['id']] = $item;
    } else {
        $menuChildren[$item['parent_id']][] = $item;
    }
}
$faq_items = [];
foreach ($websiteContent['faq'] ?? [] as $item) {
    if (in_array($item['scope'] ?? 'all',['all','',$current_script],true)) {
        $faq_items[] = ['question'=>$item['title'],'answer'=>$item['description'],'category'=>$item['category'] ?? ''];
    }
}
if ($homepage) {$faq_items = array_slice($faq_items,0,6);}
$faqs = $faq_items;
$occasions = array_filter($websiteContent['occasion'] ?? [],static function (array $item) use ($current_script): bool {
    return in_array($item['scope'] ?? 'index.php',['all','',$current_script],true);
});
$vehicles = in_array($current_script,['index.php','fleet.php','outstation-round-trip.php','local-cab.php'],true) ? website_fleet($websiteDb) : [];
$popular_routes = in_array($current_script,['index.php','routes.php','outstation-one-way.php'],true) ? website_routes($websiteDb) : [];
if ($homepage || in_array($current_script,['local-rental.php','airport-transfer.php'],true)) {
    $publicOptions = booking_options($websiteDb);
    $serviceAreas = array_column($publicOptions['areas'],null,'location_id');
    $coverage_cities = [];
    foreach ($publicOptions['locations'] as $location) {
        if (!isset($serviceAreas[$location['id']])) {continue;}
        $area = $serviceAreas[$location['id']];
        foreach (['one_way','round_trip','local_cab','hourly_rental'] as $mode) {
            if (!empty($area[$mode]) && in_array($mode,$site['enabled_services'],true)) {
                if (in_array($mode,['one_way','round_trip'],true) && $location['coverage']!=='origin-drop') {continue;}
                $coverage_cities[] = ['label'=>$location['name'],'mode'=>$mode];
                break;
            }
        }
    }
    $today = (new DateTimeImmutable('today',cab_business_timezone()))->format('Y-m-d');
    $rental_packages = [];
    foreach ($publicOptions['packages'] as $package) {
        if (isset($vehicles[$package['category_id']]) || !$homepage) {
            if ($package['starts_on']<=$today && (!$package['ends_on'] || $package['ends_on']>=$today)) {$rental_packages[]=$package;}
        }
    }
}
