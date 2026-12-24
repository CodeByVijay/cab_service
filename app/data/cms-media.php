<?php

require_once __DIR__.'/cms.php';

function cms_media_file_name(string $key,string $mime): string
{
    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!preg_match('/\A[a-f0-9]{32}\z/',$key) || !isset($extensions[$mime])) {
        throw new DomainException('Invalid media file metadata.');
    }
    return $key.'.'.$extensions[$mime];
}

function cms_media_file_path(string $name,string $storage='cms-media'): string
{
    if (!in_array($storage,['cms-media','payment-evidence'],true)) {
        throw new RuntimeException('Unknown protected media directory.');
    }
    $directory = dirname(__DIR__).'/storage/'.$storage;
    $root = realpath($directory);
    if ($root!==$directory || !is_dir($root) || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/',$name)) {
        throw new RuntimeException('The protected media directory is unavailable.');
    }
    $path = $root.'/'.$name;
    if (is_link($path)) {
        throw new RuntimeException('Invalid CMS media file path.');
    }
    return $path;
}

function cms_media_file_bytes(array $media): ?string
{
    if ($media['file_path']!==cms_media_file_name($media['public_key'],$media['mime'])) {
        return null;
    }
    $path = cms_media_file_path($media['file_path']);
    $size = (int)$media['size_bytes'];
    if ($size<=0 || $size>2*1024*1024 || !is_file($path)) {
        return null;
    }
    $bytes = @file_get_contents($path,false,null,0,$size+1);
    return is_string($bytes) && strlen($bytes)===$size ? $bytes : null;
}

function cms_media_write_file(string $name,string $bytes,string $storage='cms-media'): void
{
    $path = cms_media_file_path($name,$storage);
    $mode = umask(0027);
    try {
        $file = @fopen($path,'xb');
    } finally {
        umask($mode);
    }
    if (!$file) {
        throw new RuntimeException('Unable to create the CMS media file.');
    }
    try {
        if (fwrite($file,$bytes)!==strlen($bytes) || !fflush($file)) {
            throw new RuntimeException('Unable to write the complete CMS media file.');
        }
    } catch (Throwable $failure) {
        fclose($file);
        @unlink($path);
        throw $failure;
    }
    fclose($file);
}

function cms_media_row(PDO $db,int $id,bool $bytes=false,bool $lock=false): ?array
{
    $fields = 'id,public_key,original_name,mime,width,height,size_bytes,alt,caption,created_at,file_path';
    $query = $db->prepare('SELECT '.$fields.' FROM cms_media WHERE id=?'.($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    $media = $query->fetch();
    if (!$media) {
        return null;
    }
    if ($bytes) {
        $media['image_data'] = cms_media_file_bytes($media);
        if ($media['image_data']===null) {
            return null;
        }
    }
    return $media;
}

function cms_media_public(PDO $db,string $key): ?array
{
    $query = $db->prepare('SELECT public_key,mime,size_bytes,file_path FROM cms_media WHERE public_key=?');
    $query->execute([$key]);
    $media = $query->fetch();
    if (!$media) {
        return null;
    }
    $media['image_data'] = cms_media_file_bytes($media);
    return $media['image_data']===null ? null : $media;
}

function cms_media_list(PDO $db,string $search,string $mime,int $page,int $size): array
{
    $values = [];
    $from = ' FROM cms_media WHERE 1=1';
    if ($search!=='') {
        $from .= ' AND (original_name LIKE ? OR alt LIKE ?)';
        $values = ['%'.$search.'%','%'.$search.'%'];
    }
    if (in_array($mime,['image/jpeg','image/png','image/webp'],true)) {
        $from .= ' AND mime=?';
        $values[] = $mime;
    }
    $query = $db->prepare('SELECT COUNT(*)'.$from);
    $query->execute($values);
    $count = (int)$query->fetchColumn();
    $page = min(max(1,$page),max(1,(int)ceil($count/$size)));
    $offset = ($page-1)*$size;
    $query = $db->prepare("SELECT id,public_key,original_name,mime,width,height,size_bytes,alt,caption,created_at
        $from ORDER BY created_at DESC,id DESC LIMIT $size OFFSET $offset");
    $query->execute($values);
    return ['rows'=>$query->fetchAll(),'page'=>$page,'count'=>$count];
}

function cms_media_options(PDO $db): array
{
    return $db->query('SELECT id,public_key,original_name,alt FROM cms_media ORDER BY original_name,id')->fetchAll();
}

function cms_media_url(array $media): string
{
    return 'cms-image.php?key='.$media['public_key'];
}

function cms_media_usage(PDO $db,int $id): array
{
    $query = $db->prepare("SELECT kind,code,title FROM cms_content WHERE
        ? IN (JSON_UNQUOTE(JSON_EXTRACT(draft,'$.image_id')),JSON_UNQUOTE(JSON_EXTRACT(draft,'$.mobile_id')),
        JSON_UNQUOTE(JSON_EXTRACT(draft,'$.social_id')),JSON_UNQUOTE(JSON_EXTRACT(published,'$.image_id')),
        JSON_UNQUOTE(JSON_EXTRACT(published,'$.mobile_id')),JSON_UNQUOTE(JSON_EXTRACT(published,'$.social_id')))");
    $query->execute([(string)$id]);
    $uses = $query->fetchAll();
    foreach (['branding','seo'] as $group) {
        $settings=company_settings($db,$group);
        foreach (['logo_dark_id','logo_light_id','favicon_id','og_image_id'] as $field) {
            if ((int)($settings[$field] ?? 0)===$id) {
                $uses[] = ['kind'=>'settings','code'=>$field,'title'=>ucfirst($group)];
            }
        }
    }
    if ((int)(company_settings($db,'payments')['upi']['qr_id'] ?? 0)===$id) {
        $uses[] = ['kind'=>'settings','code'=>'upi_qr_id','title'=>'Payment Settings'];
    }
    return $uses;
}

function cms_media_upload_values(?array $upload): array
{
    if (!$upload || ($upload['error'] ?? null)!==UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        throw new DomainException('Choose a valid image upload.');
    }
    $name = mb_substr(basename(str_replace('\\','/',$upload['name'])),0,180);
    $extension = strtolower(pathinfo($name,PATHINFO_EXTENSION));
    $extensions = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    $size = filesize($upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $dimensions = @getimagesize($upload['tmp_name']);
    if (!$size || $size>2*1024*1024 || ($extensions[$extension] ?? null)!==$mime || !$dimensions
        || $dimensions['mime']!==$mime || !$dimensions[0] || !$dimensions[1] || max($dimensions[0],$dimensions[1])>6000
        || $dimensions[0]*$dimensions[1]>20000000) {
        throw new DomainException('Use a valid JPEG, PNG, or WebP under 2 MB and within the image dimension limits.');
    }
    $bytes = file_get_contents($upload['tmp_name']);
    if ($bytes===false || strlen($bytes)!==$size ||
        ($mime==='image/jpeg' && substr($bytes,-2)!=="\xFF\xD9") ||
        ($mime==='image/png' && substr($bytes,-8)!=="IEND\xAE\x42\x60\x82") ||
        ($mime==='image/webp' && (substr($bytes,0,4)!=='RIFF' || unpack('V',substr($bytes,4,4))[1]+8!==$size))) {
        throw new DomainException('The uploaded image is incomplete or has invalid content.');
    }
    if (function_exists('imagecreatefromstring') && !@imagecreatefromstring($bytes)) {
        throw new DomainException('The uploaded image could not be decoded.');
    }
    return [$name,$mime,$size,$dimensions[0],$dimensions[1],$bytes];
}

function cms_media_save(PDO $db,?int $id,string $operation,array $input,?array $upload,int $actor): int
{
    $image = null;
    $alt = billing_text($input['alt'] ?? null,180);
    $caption = billing_text($input['caption'] ?? null,400);
    if ($operation==='upload' || $operation==='replace') {
        $image = array_merge([bin2hex(random_bytes(16))],cms_media_upload_values($upload));
    }
    $oldFile = null;
    $newFile = null;
    $db->beginTransaction();
    try {
        company_settings($db,'website',true);
        if ($id) {
            $current = cms_media_row($db,$id,false,true);
            if (!$current) {throw new DomainException('Media record not found.');}
            if (in_array($operation,['replace','delete'],true) && cms_media_usage($db,$id)) {
                throw new DomainException('Remove all content and settings references before replacing or deleting this image.');
            }
            if (in_array($operation,['replace','delete'],true)) {
                $oldFile = cms_media_file_path($current['file_path']);
            }
        }
        if ($image) {
            $name = cms_media_file_name($image[0],$image[2]);
            cms_media_write_file($name,$image[6]);
            $newFile = cms_media_file_path($name);
            $image[6] = $name;
        }
        if ($operation==='upload') {
            $db->prepare('INSERT INTO cms_media(public_key,original_name,mime,size_bytes,width,height,file_path,alt,caption,created_by)
                VALUES(?,?,?,?,?,?,?,?,?,?)')->execute(array_merge($image,[$alt,$caption,$actor]));
            $id = (int)$db->lastInsertId();
        } elseif ($operation==='replace') {
            $db->prepare('UPDATE cms_media SET public_key=?,original_name=?,mime=?,size_bytes=?,width=?,height=?,file_path=?,alt=?,caption=? WHERE id=?')
                ->execute(array_merge($image,[$alt,$caption,$id]));
        } elseif ($operation==='delete') {
            $db->prepare('DELETE FROM cms_media WHERE id=?')->execute([$id]);
        } else {
            $db->prepare('UPDATE cms_media SET alt=?,caption=? WHERE id=?')->execute([$alt,$caption,$id]);
        }
        cab_record_activity($db,$actor,'website.media.'.$operation.'.'.$id,'success');
        $db->commit();
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
            if ($newFile) {
                @unlink($newFile);
            }
        }
        throw $failure;
    }
    if ($oldFile && is_file($oldFile) && !@unlink($oldFile)) {
        error_log('Unable to remove a retired VeloCab CMS media file.');
    }
    return $id;
}
