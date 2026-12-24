<?php

require_once __DIR__.'/data/cms-media.php';
require_once __DIR__.'/data/system-settings.php';

function website_settings(array $site): array
{
    try {
        $db = cab_pdo();
        if (!company_settings_available($db)) {return $site;}
        $identity = company_settings($db,'identity');
        $brand = company_settings($db,'branding');
        $contact = company_settings($db,'contact');
        $seo = company_settings($db,'seo');
        foreach (['business_name','website_name'] as $key) {
            if (!empty($identity[$key])) {$site[$key]=$identity[$key];}
        }
        foreach (['phone_display','phone_raw','whatsapp_number','whatsapp_text','email','address','support_hours','social'] as $key) {
            if (array_key_exists($key,$contact)) {$site[$key]=$contact[$key];}
        }
        foreach (['tagline','copyright_owner'] as $key) {
            if (!empty($brand[$key])) {$site[$key]=$brand[$key];}
        }
        foreach (['logo_dark','logo_light','favicon'] as $key) {
            if (!empty($brand[$key.'_id'])) {$site[$key]=website_image($db,$brand[$key.'_id'],$site[$key]);}
        }
        if (!empty($brand['colors'])) {$site['colors']=array_replace($site['colors'],$brand['colors']);}
        foreach (['canonical_base','meta_description','meta_keywords','seo_title','robots'] as $key) {
            if (array_key_exists($key,$seo)) {$site[$key]=$seo[$key];}
        }
        if (!empty($seo['og_image_id'])) {$site['og_image']=website_image($db,$seo['og_image_id'],$site['og_image']);}
        $bookingSettings = settings_load($db, 'booking-settings', settings_booking_defaults());
        $enabledPublic = settings_enabled_public_services($bookingSettings);
        if ($enabledPublic) {
            $site['enabled_services'] = $enabledPublic;
        }
        $site['demo_mode'] = settings_demo_mode($db);
    } catch (PDOException $failure) {
        // Keep the site configuration available on the installation and database error screens.
    } catch (RuntimeException $failure) {
        // Installation can run before the private database configuration exists.
    }
    return $site;
}

function website_image(PDO $db,$id,string $fallback = ''): string
{
    $media = $id ? cms_media_row($db,(int)$id) : null;
    return $media ? cms_media_url($media) : $fallback;
}

function website_services(PDO $db,array $records): array
{
    $routes = ['one_way'=>['One Way','outstation-one-way.php'],'round_trip'=>['Round Trip','outstation-round-trip.php'],
        'local_cab'=>['In-City','local-cab.php'],'hourly_rental'=>['Hourly Rental','local-rental.php'],
        'airport'=>['Airport','airport-transfer.php']];
    $services = [];
    foreach ($records as $code=>$content) {
        if (!isset($routes[$code])) {continue;}
        [$label,$url]=$routes[$code];
        $media = !empty($content['image_id']) ? cms_media_row($db,(int)$content['image_id']) : null;
        $services[$code]=[
            'key'=>$code,'tab_label'=>$label,'title'=>$content['title'],'url'=>$url,'icon'=>$content['icon'] ?: 'car',
            'description'=>$content['description'] ?? '', 'short_desc'=>$content['short_desc'] ?? '',
            'image'=>$media ? cms_media_url($media) : ($content['asset'] ?? ''),'image_alt'=>$media['alt'] ?? '',
            'highlights'=>preg_split('/\R/u',$content['features'] ?? '',-1,PREG_SPLIT_NO_EMPTY),'cta'=>$content['cta'] ?? '',
        ];
    }
    foreach ($routes as $code=>[$label,$url]) {
        if (!isset($services[$code])) {
            $services[$code]=['key'=>$code,'tab_label'=>$label,'title'=>$label,'url'=>$url,'icon'=>'car',
                'description'=>'','short_desc'=>'','image'=>'','highlights'=>[],'cta'=>''];
        }
    }
    return $services;
}

function website_link(string $destination,string $fallback = ''): string
{
    if ($destination==='') {$destination=$fallback;}
    if ($destination==='' || $destination[0]==='#' || preg_match('~\Ahttps?://~i',$destination)) {return $destination;}
    return page_url($destination);
}
