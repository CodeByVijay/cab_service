<?php

require_once __DIR__.'/data/billing.php';
require_once __DIR__.'/data/cms.php';

function cms_input(string $kind,array $input,?array $current): array
{
    $fields = [];
    foreach (cms_catalog()[$kind][4] as $key=>$label) {
        $limit = ['body'=>30000,'description'=>2000,'meta'=>320,'url'=>400,'features'=>1500,'badges'=>500,'items'=>1800][$key] ?? 180;
        $fields[$key] = billing_text($input[$key] ?? null,$limit,$key==='title');
    }
    foreach (['image_id','mobile_id','social_id','parent_id','customer_id','booking_id'] as $key) {
        if (array_key_exists($key,$fields)) {$fields[$key]=pricing_id($fields[$key]) ?? 0;}
    }
    $order = filter_var($input['order'] ?? '10',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100000]]);
    if ($order===false) {throw new DomainException('Use a display order from 0 to 100000.');}
    $fields['order'] = $order;
    if (isset($fields['body'])) {
        $fields['body']=cms_rich_text($fields['body']);
        if ($fields['slug']!=='' && !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$fields['slug'])) {
            throw new DomainException('Use a lowercase page alias with letters, numbers, or hyphens.');
        }
    }
    if (isset($fields['robots']) && !in_array($fields['robots'],['','index,follow','noindex,follow','noindex,nofollow'],true)) {
        throw new DomainException('Choose a supported search visibility setting.');
    }
    if (isset($fields['icon']) && !array_key_exists($fields['icon'],cms_icons())) {
        throw new DomainException('Select a supported icon.');
    }
    if ($kind==='service') {
        $fields['asset'] = $current['asset'] ?? '';
    }
    if (isset($fields['scope']) && !in_array($fields['scope'],['','all','index.php','faq.php','services.php',
        'outstation-one-way.php','outstation-round-trip.php','local-cab.php','local-rental.php','airport-transfer.php'],true)) {
        throw new DomainException('Select a supported page.');
    }
    if (!empty($fields['items'])) {
        foreach (preg_split('/\R/u',$fields['items'],-1,PREG_SPLIT_NO_EMPTY) as $entry) {
            $parts = array_map('trim',explode('|',$entry));
            if (count($parts)!==3 || $parts[0]==='' || !array_key_exists($parts[2],cms_icons())) {
                throw new DomainException('Enter each section entry as title | description | supported icon.');
            }
        }
    }
    if ($kind==='hero') {
        foreach (['starts','ends'] as $key) {
            if ($fields[$key]!=='') {$fields[$key] = crm_utc($fields[$key]);}
        }
        if ($fields['starts']!=='' && $fields['ends']!=='' && $fields['starts']>=$fields['ends']) {
            throw new DomainException('The banner end must follow its start.');
        }
    }
    if ($kind==='review') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',$fields['review_date']);
        if (!$date || $date->format('Y-m-d')!==$fields['review_date'] ||
            !in_array($fields['rating'],['1','2','3','4','5'],true) || !in_array($fields['source'],['customer','testimonial'],true)
            || !in_array($fields['approved'],['pending','approved','rejected'],true) || $fields['description']==='') {
            throw new DomainException('Set the review date, rating, source, moderation state and text.');
        }
    }
    if ($kind==='menu') {
        if (!in_array($fields['placement'],['header','footer','legal'],true)
            || !in_array($fields['link_type'],['internal','external'],true)
            || !in_array($fields['new_tab'],['yes','no'],true)) {
            throw new DomainException('Select valid navigation options.');
        }
        if ($fields['link_type']==='internal') {
            if (!isset(cms_internal_pages()[$fields['route']])) {throw new DomainException('Select an existing public page.');}
            $fields['url']='';
        } else {
            if (!preg_match('~\Ahttps?://~i',$fields['url'])) {throw new DomainException('Enter a complete external URL.');}
            $fields['route']='';
        }
    }
    if (isset($fields['url'])) {$fields['url']=cms_url($fields['url']);}
    return $fields;
}

function cms_company_fields(string $group): array
{
    return [
        'branding'=>['tagline'=>'Brand tagline','copyright_owner'=>'Copyright owner','logo_dark_id'=>'Logo on light backgrounds',
            'logo_light_id'=>'Logo on dark backgrounds','favicon_id'=>'Favicon','primary'=>'Primary color','secondary'=>'Secondary color',
            'accent'=>'Accent color','accent_hover'=>'Accent hover','surface'=>'Surface color','text'=>'Text color','muted'=>'Muted text color'],
        'contact'=>['phone_display'=>'Support phone label','phone_raw'=>'Support phone in international format',
            'whatsapp_number'=>'WhatsApp number with country code','whatsapp_text'=>'Default WhatsApp message','email'=>'Support email',
            'address'=>'Public office address','support_hours'=>'Support hours','facebook'=>'Facebook URL','instagram'=>'Instagram URL',
            'twitter'=>'X or Twitter URL','linkedin'=>'LinkedIn URL'],
        'seo'=>['seo_title'=>'Default SEO title','canonical_base'=>'Canonical site base URL','meta_description'=>'Default meta description',
            'meta_keywords'=>'Keywords','og_image_id'=>'Default sharing image','robots'=>'Search visibility'],
    ][$group];
}

function cms_company_values(string $group,array $input): array
{
    $result = [];
    foreach (cms_company_fields($group) as $field=>$label) {
        $result[$field] = billing_text($input[$field] ?? null,400);
    }
    if ($group==='branding') {
        $result['colors'] = [];
        foreach (['primary','secondary','accent','accent_hover','surface','text','muted'] as $field) {
            if (!preg_match('/\A#[a-f0-9]{6}\z/i',$result[$field])) {
                throw new DomainException('Enter a six-digit hexadecimal value for each color.');
            }
            $result['colors'][$field] = $result[$field];
            unset($result[$field]);
        }
    }
    if ($group==='contact') {
        if ($result['phone_raw']!=='' && !preg_match('/\A\+[1-9][0-9]{6,14}\z/',$result['phone_raw'])
            || $result['whatsapp_number']!=='' && !preg_match('/\A\+?[1-9][0-9]{6,14}\z/',$result['whatsapp_number'])
            || $result['email']!=='' && !filter_var($result['email'],FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Check the international support and WhatsApp numbers and support email.');
        }
        $result['social'] = [];
        foreach (['facebook','instagram','twitter','linkedin'] as $field) {
            if ($result[$field]!=='' && !preg_match('~\Ahttps?://~i',$result[$field])) {
                throw new DomainException('Enter a full HTTP or HTTPS address for social links.');
            }
            $result['social'][$field]=cms_url($result[$field]);
            unset($result[$field]);
        }
        if ($result['phone_display']==='') {$result['phone_display']=$result['phone_raw'];}
    }
    if ($group==='seo') {
        $base = $result['canonical_base'];
        if ($base!=='' && (!preg_match('~\Ahttps?://~i',$base) || !cms_url($base) ||
            parse_url($base,PHP_URL_QUERY)!==null || parse_url($base,PHP_URL_FRAGMENT)!==null)) {
            throw new DomainException('Enter the public base URL including its deployment folder, without a query or fragment.');
        }
        if (!in_array($result['robots'],['index,follow','noindex,follow','noindex,nofollow'],true)) {
            throw new DomainException('Select a supported robots directive.');
        }
    }
    foreach (['logo_dark_id','logo_light_id','favicon_id','og_image_id'] as $field) {
        if (isset($result[$field])) {$result[$field]=pricing_id($result[$field]) ?? 0;}
    }
    return $result;
}
