<?php

require_once __DIR__.'/connection.php';
require_once __DIR__.'/company.php';

function cms_catalog(): array
{
    $heading = ['title'=>'Heading','kicker'=>'Subtitle','description'=>'Description','cta'=>'Button label','url'=>'Button destination','image_id'=>'Image'];
    $seo = ['seo_title'=>'SEO title','meta'=>'Meta description','social_id'=>'Social sharing image','robots'=>'Search visibility'];
    return [
        'section'=>['homepage-sections','homepage-sections.php','Homepage Sections',false,$heading+['items'=>'Section entries (title | description | icon, one per line)']],
        'hero'=>['hero-banners','hero-banners.php','Hero & Banners',true,$heading+['highlight'=>'Highlighted heading',
            'mobile_description'=>'Mobile description','mobile_id'=>'Mobile image','badges'=>'Badges (one per line)',
            'starts'=>'Display from (company time)','ends'=>'Display until (company time)']],
        'service'=>['services','cms-services.php','Services',false,$heading+['short_desc'=>'Short description',
            'icon'=>'Icon','features'=>'Features (one per line)']+$seo],
        'occasion'=>['travel-occasions','travel-occasions.php','Travel Occasions',true,$heading+['icon'=>'Icon','scope'=>'Applicable page']],
        'benefit'=>['why-choose-us','why-choose-us.php','Why Choose Us',true,
            ['title'=>'Feature title','description'=>'Description','icon'=>'Icon']],
        'review'=>['customer-reviews','customer-reviews.php','Customer Reviews',true,
            ['title'=>'Customer display name','description'=>'Review text','rating'=>'Rating','review_date'=>'Review date','image_id'=>'Approved photo',
                'source'=>'Review source','customer_id'=>'Customer ID (optional)','booking_id'=>'Completed booking ID (optional)','approved'=>'Moderation']],
        'faq'=>['faqs','cms-faqs.php','FAQs',true,['title'=>'Question','description'=>'Answer','category'=>'Category','scope'=>'Applicable page or service']],
        'page'=>['static-pages-policies','static-pages.php','Static Pages & Policies',false,
            ['title'=>'Page title','description'=>'Intro','body'=>'Page content (safe HTML)','slug'=>'Optional address alias']+$seo],
        'layout'=>['header-footer','header-footer.php','Header & Footer',false,
            ['title'=>'Layout label','announcement'=>'Header announcement','book_label'=>'Mobile booking button label','desktop_book_label'=>'Desktop booking button label',
             'support_label'=>'Call support label','description'=>'Footer description','services_heading'=>'Services column',
             'links_heading'=>'Links column','contact_heading'=>'Contact column','copyright'=>'Copyright text']],
        'menu'=>['navigation-menus','navigation-menus.php','Navigation Menus',true,
            ['title'=>'Menu label','placement'=>'Menu placement','link_type'=>'Link type','route'=>'Internal page','url'=>'External URL',
             'parent_id'=>'Parent link','new_tab'=>'Open in new tab']],
    ];
}

function cms_internal_pages(): array
{
    return [
        'index.php'=>'Home','index.php#booking-widget'=>'Book a cab','services.php'=>'Services',
        'outstation-one-way.php'=>'One Way','outstation-round-trip.php'=>'Round Trip','local-cab.php'=>'In-City',
        'local-rental.php'=>'Hourly Rental','airport-transfer.php'=>'Airport Transfer','fleet.php'=>'Fleet','routes.php'=>'Routes',
        'about.php'=>'About','contact.php'=>'Contact','faq.php'=>'FAQs','terms.php'=>'Terms',
        'privacy-policy.php'=>'Privacy Policy','cancellation-policy.php'=>'Cancellation & Refunds',
        'track-booking.php'=>'Track Booking',
    ];
}

function cms_icons(): array
{
    return [''=>'Default','car'=>'Car','plane'=>'Plane','map-pin'=>'Map pin','clock'=>'Clock','repeat'=>'Repeat',
        'arrow-right-left'=>'Arrows','palmtree'=>'Palm tree','sparkles'=>'Sparkles','briefcase'=>'Briefcase',
        'heart'=>'Heart','users'=>'Group','shield-check'=>'Shield','mouse-pointer-click'=>'Pointer','headphones'=>'Headphones',
        'receipt'=>'Receipt','snowflake'=>'Snowflake','zap'=>'Lightning','info'=>'Information','route'=>'Route'];
}

function cms_url(string $value): string
{
    if ($value==='' || $value==='#booking-widget' || isset(cms_internal_pages()[$value])) {
        return $value;
    }
    $parts = parse_url($value);
    if (!$parts || !filter_var($value,FILTER_VALIDATE_URL) || !in_array(strtolower($parts['scheme'] ?? ''),['https','http'],true)
        || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\\x00-\\x20\\x7f\\\\]/',$value)) {
        throw new DomainException('Choose an existing internal page or enter a valid HTTP or HTTPS URL.');
    }
    return $value;
}

function cms_rich_text(string $html): string
{
    if (!class_exists('DOMDocument')) {
        throw new DomainException('Rich text requires the PHP DOM extension.');
    }
    $allowed = ['p','br','h2','h3','h4','strong','b','em','i','ul','ol','li','blockquote','a'];
    $document = new DOMDocument('1.0','UTF-8');
    $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $body = $document->getElementsByTagName('body')->item(0);
    $clean = static function (DOMNode $node) use (&$clean,$allowed): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (!in_array($child->tagName,$allowed,true)) {
                    if (in_array($child->tagName,['script','style','iframe','object','svg','math','template'],true)) {
                        $node->removeChild($child);
                    } else {
                        $node->replaceChild($node->ownerDocument->createTextNode($child->textContent),$child);
                    }
                    continue;
                }
                $href = $child->tagName==='a' ? $child->getAttribute('href') : '';
                while ($child->attributes->length) {$child->removeAttributeNode($child->attributes->item(0));}
                if ($href!=='') {
                    try {
                        $child->setAttribute('href',cms_url($href));
                        $child->setAttribute('rel','noopener noreferrer');
                    } catch (DomainException $failure) {
                        // Keep the link label when its destination is invalid.
                    }
                }
                $clean($child);
            } elseif ($child->nodeType!==XML_TEXT_NODE) {
                $node->removeChild($child);
            }
        }
    };
    $clean($body);
    $output = '';
    foreach ($body->childNodes as $child) {$output .= $document->saveHTML($child);}
    return $output;
}

function cms_row(PDO $db, string $kind, int $id, bool $lock = false): ?array
{
    $query = $db->prepare('SELECT * FROM cms_content WHERE kind=? AND id=?'.($lock ? ' FOR UPDATE' : ''));
    $query->execute([$kind,$id]);
    return $query->fetch() ?: null;
}

function cms_public(PDO $db, array $kinds): array
{
    if (!$kinds) {return [];}
    $parameters = implode(',',array_fill(0,count($kinds),'?'));
    $query = $db->prepare("SELECT id,kind,code,published,sort_order FROM cms_content
        WHERE visible=1 AND published IS NOT NULL AND kind IN ($parameters) ORDER BY sort_order,id");
    $query->execute($kinds);
    $content = [];
    foreach ($query as $row) {
        $fields = json_decode($row['published'],true,512,JSON_THROW_ON_ERROR);
        $content[$row['kind']][$row['code']] = $fields+['id'=>(int)$row['id'],'code'=>$row['code'],'sort_order'=>(int)$row['sort_order']];
    }
    return $content;
}

function cms_rows(PDO $db, string $kind, string $search, string $state, string $sort, int $page, int $size): array
{
    $values = [$kind];
    $from = ' FROM cms_content WHERE kind=?';
    if ($search!=='') {
        $from .= ' AND (title LIKE ? OR code LIKE ?)';
        array_push($values,'%'.$search.'%','%'.$search.'%');
    }
    $states = ['draft'=>' AND published IS NULL','published'=>' AND published IS NOT NULL AND visible=1',
        'hidden'=>' AND published IS NOT NULL AND visible=0'];
    $from .= $states[$state] ?? '';
    $query = $db->prepare('SELECT COUNT(*)'.$from);
    $query->execute($values);
    $count = (int)$query->fetchColumn();
    $page = min(max(1,$page),max(1,(int)ceil($count/$size)));
    $offset = ($page-1)*$size;
    $order = ['recent'=>'updated_at DESC,id DESC','title'=>'title,id','display'=>'sort_order,id'][$sort] ?? 'sort_order,id';
    $query = $db->prepare("SELECT id,kind,code,title,visible,sort_order,updated_at,published_at $from ORDER BY $order LIMIT $size OFFSET $offset");
    $query->execute($values);
    return ['rows'=>$query->fetchAll(),'count'=>$count,'page'=>$page];
}

function cms_menu_parents(PDO $db, ?int $except): array
{
    $query = $db->prepare("SELECT id,title,draft FROM cms_content WHERE kind='menu' AND (id<>? OR ? IS NULL) ORDER BY sort_order,id");
    $query->execute([$except,$except]);
    $result = [];
    foreach ($query as $row) {
        $fields = json_decode($row['draft'],true,512,JSON_THROW_ON_ERROR);
        if (empty($fields['parent_id']) && ($fields['placement'] ?? '')==='header') {
            $result[$row['id']] = $row['title'];
        }
    }
    return $result;
}

function cms_protected(string $kind,string $code): bool
{
    return ($kind==='menu' && in_array($code,['header-home','header-services','footer-track'],true))
        || ($kind==='section' && $code==='booking');
}

function cms_save(PDO $db, string $kind, ?int $id, string $operation, array $fields, int $actor, int $revision): int
{
    $db->beginTransaction();
    try {
        company_settings($db,'website',true);
        $record = $id ? cms_row($db,$kind,$id,true) : null;
        if ($id && (!$record || (int)$record['revision']!==$revision)) {
            throw new DomainException('This content has changed. Reload the record before saving.');
        }
        $code = $record['code'] ?? bin2hex(random_bytes(12));
        $protected = cms_protected($kind,$code);
        if ($operation==='hide' || $operation==='archive') {
            if (!$record || $protected || $kind==='menu' && cms_menu_has_children($db,(int)$id)) {
                throw new DomainException('This record is required by the website or another menu entry.');
            }
            $db->prepare('UPDATE cms_content SET visible=0,revision=revision+1,updated_by=? WHERE id=?')->execute([$actor,$id]);
        } else {
            if ($protected) {
                $old = json_decode($record['draft'],true,512,JSON_THROW_ON_ERROR);
                foreach (['placement','link_type','route','url','parent_id','new_tab'] as $key) {
                    if (array_key_exists($key,$old)) {$fields[$key]=$old[$key];}
                }
            }
            foreach (['image_id','mobile_id','social_id'] as $key) {
                if (!empty($fields[$key]) && !cms_media_row($db,(int)$fields[$key],false,true)) {
                    throw new DomainException('Select an existing image.');
                }
            }
            if ($kind==='menu') {
                cms_validate_menu($db,$id,$fields,$operation==='publish');
            }
            if ($kind==='review') {
                cms_validate_review($db,$fields,$operation==='publish');
            }
            if ($kind==='page' && !empty($fields['slug'])) {
                $query = $db->prepare("SELECT id FROM cms_content WHERE kind='page' AND id<>?
                    AND (JSON_UNQUOTE(JSON_EXTRACT(draft,'$.slug'))=? OR JSON_UNQUOTE(JSON_EXTRACT(published,'$.slug'))=?)");
                $query->execute([$id ?? 0,$fields['slug'],$fields['slug']]);
                if ($query->fetchColumn()) {throw new DomainException('Choose a unique address alias.');}
            }
            $data = json_encode($fields,JSON_THROW_ON_ERROR);
            if (!$id) {
                $db->prepare('INSERT INTO cms_content(kind,code,title,draft,updated_by) VALUES(?,?,?,?,?)')
                    ->execute([$kind,$code,$fields['title'],$data,$actor]);
                $id = (int)$db->lastInsertId();
            } else {
                $db->prepare('UPDATE cms_content SET title=?,draft=?,revision=revision+1,updated_by=? WHERE id=?')
                    ->execute([$fields['title'],$data,$actor,$id]);
            }
            if ($operation==='publish') {
                $db->prepare('UPDATE cms_content SET published=?,visible=1,sort_order=?,published_at=UTC_TIMESTAMP() WHERE id=?')
                    ->execute([$data,$fields['order'],$id]);
            }
        }
        cab_record_activity($db,$actor,'website.'.$kind.'.'.$operation.'.'.$id,'success');
        $db->commit();
        return $id;
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function cms_menu_has_children(PDO $db,int $id): bool
{
    $query = $db->prepare("SELECT id FROM cms_content WHERE kind='menu' AND visible=1
        AND JSON_UNQUOTE(JSON_EXTRACT(published,'$.parent_id'))=? LIMIT 1");
    $query->execute([(string)$id]);
    return (bool)$query->fetchColumn();
}

function cms_validate_menu(PDO $db, ?int $id, array $fields,bool $publish): void
{
    if ($fields['parent_id']) {
        $parent = cms_row($db,'menu',$fields['parent_id']);
        $details = $parent ? json_decode($publish ? ($parent['published'] ?? '{}') : $parent['draft'],true,512,JSON_THROW_ON_ERROR) : [];
        if (!$parent || $parent['id']===$id || $fields['placement']!=='header' || !empty($details['parent_id'])
            || ($details['placement'] ?? '')!=='header' || $publish && !$parent['visible']
            || $id && cms_menu_has_children($db,$id)) {
            throw new DomainException('Choose a top-level header parent. A menu entry with children must stay at the top level.');
        }
    } elseif ($id && $fields['placement']!=='header' && cms_menu_has_children($db,$id)) {
        throw new DomainException('Move the child links before changing the parent’s placement.');
    }
    if ($publish) {
        $query = $db->prepare("SELECT id FROM cms_content WHERE kind='menu' AND visible=1 AND id<>? AND sort_order=?
            AND JSON_UNQUOTE(JSON_EXTRACT(published,'$.placement'))=?
            AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(published,'$.parent_id')),'0')=?");
        $query->execute([$id ?? 0,$fields['order'],$fields['placement'],(string)$fields['parent_id']]);
        if ($query->fetchColumn()) {throw new DomainException('Choose an unused display order within this menu group.');}
    }
}

function cms_validate_review(PDO $db,array $fields,bool $publish): void
{
    if ($publish && $fields['approved']!=='approved') {throw new DomainException('Approve the review before publishing.');}
    if ($fields['booking_id']) {
        $query = $db->prepare("SELECT customer_id FROM bookings WHERE id=? AND status='completed'");
        $query->execute([$fields['booking_id']]);
        $customer = $query->fetchColumn();
        if (!$customer || $fields['customer_id'] && $fields['customer_id']!==(int)$customer) {
            throw new DomainException('Select a completed booking belonging to the linked customer.');
        }
    }
    if ($fields['customer_id']) {
        $query = $db->prepare('SELECT id FROM customers WHERE id=?');
        $query->execute([$fields['customer_id']]);
        if (!$query->fetchColumn()) {throw new DomainException('The customer record was not found.');}
    }
}
