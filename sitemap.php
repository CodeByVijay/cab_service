<?php

require_once __DIR__.'/config/site.php';

$base = rtrim($site['canonical_base'],'/');
$pages = [];
if ($base!=='' && ($site['robots'] ?? 'index,follow')==='index,follow') {
    $content = cms_public(cab_pdo(),['page','service']);
    $services = website_services(cab_pdo(),$content['service'] ?? []);
    $pages = ['index.php'=>[]];
    foreach ($content['page'] ?? [] as $path=>$fields) {
        if (isset(cms_internal_pages()[$path])) {$pages[$path]=$fields;}
    }
    foreach ($services as $key=>$service) {
        if (in_array($key,$site['enabled_services'],true) && isset($content['service'][$key])) {
            $pages[$service['url']]=$content['service'][$key];
        }
    }
}
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($pages as $path=>$fields): if (strpos($fields['robots'] ?? '','noindex')===0) {continue;} ?>
  <url><loc><?php echo htmlspecialchars($base.'/'.($path==='index.php' ? '' : $path),ENT_QUOTES|ENT_XML1,'UTF-8'); ?></loc></url>
<?php endforeach; ?>
</urlset>
