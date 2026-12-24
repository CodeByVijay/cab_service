<?php
$cmsPlaceholders = [
    'title' => 'Enter a clear title',
    'highlight' => 'Enter a short highlight phrase',
    'subtitle' => 'Enter an optional subtitle',
    'description' => 'Enter a concise description',
    'mobile_description' => 'Enter shorter text for mobile screens (optional)',
    'body' => 'Enter the full page content',
    'features' => 'Enter one feature per line',
    'badges' => 'Enter badge labels',
    'items' => 'Enter one item per line',
    'cta' => 'e.g. Book Now',
    'url' => 'https://example.com/page',
    'alt' => 'Describe the image for accessibility',
    'caption' => 'Enter an optional image caption',
    'author' => 'Enter reviewer name',
    'reviewer_name' => 'Enter reviewer name',
    'location' => 'e.g. Indore',
    'meta_title' => 'Enter SEO page title',
    'meta_description' => 'Enter concise search engine description',
    'question' => 'Enter the frequently asked question',
    'answer' => 'Enter the clear answer',
];
$cmsHints = [
    'alt' => 'Shown to screen readers and when the image cannot load. Max 180 characters.',
    'caption' => 'Optional text displayed below the image. Max 400 characters.',
    'order' => 'Lower numbers appear first (0–100000).',
    'url' => 'Use a complete URL starting with https:// or http://.',
    'meta_description' => 'Keep concise for search engine snippets.',
];
if ($mode === 'add') {
    $cmsHeading = $isMedia ? 'Upload Image' : 'Add ' . rtrim($page_heading, 's');
} elseif ($mode === 'edit') {
    $cmsHeading = $isMedia ? 'Edit Image Details' : 'Edit ' . rtrim($page_heading, 's');
} elseif ($mode === 'preview') {
    $cmsHeading = 'Preview ' . rtrim($page_heading, 's');
} else {
    $cmsHeading = $page_heading;
}
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo e($cmsHeading); ?></h1>
      <?php if ($isMedia && $mode === 'add'): ?>
        <p class="mod-head__sub">Upload an image to the shared media library for website pages, banners, and branding.</p>
      <?php elseif ($isMedia && $mode === 'edit'): ?>
        <p class="mod-head__sub">Update accessibility text and optional caption for this image.</p>
      <?php endif; ?>
    </div>
    <?php if ($mode==='list' && $allowCreate && $can($newPermission)): ?>
      <div class="mod-head__actions"><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url($listPage.'?action=add')); ?>"><?php echo $isMedia ? 'Upload Image' : 'Add Content'; ?></a></div>
    <?php elseif ($mode!=='list'): ?>
      <div class="mod-head__actions"><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Back to List</a></div>
    <?php endif; ?>
  </div>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($mode==='list'): ?>
      <form method="get" class="adm-card mod-filters">
        <div class="adm-field" data-billing-field="q">
          <label class="adm-label" for="billing-q">Search</label>
          <input class="adm-input" type="search" name="q" id="billing-q" value="<?php echo e($q); ?>" placeholder="<?php echo $isMedia ? 'Search by filename or alt text' : 'Search by title'; ?>">
        </div>
        <?php billing_field('status',$isMedia ? 'Format' : 'Publication',['status'=>$status],'select',false,$isMedia
            ? [''=>'All formats','image/jpeg'=>'JPEG','image/png'=>'PNG','image/webp'=>'WebP']
            : [''=>'All states','draft'=>'Draft','published'=>'Published','hidden'=>'Hidden']); ?>
        <?php if (!$isMedia): billing_field('sort','Sort',['sort'=>$sort],'select',false,
            ['display'=>'Display order','recent'=>'Recently changed','title'=>'Title']); endif; ?>
        <?php billing_field('size','Rows per page',['size'=>$size],'select',false,[10=>'10',25=>'25',50=>'50',100=>'100']); ?>
        <div class="mod-filters__actions">
          <button class="adm-btn adm-btn--primary">Apply</button>
          <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Clear filters</a>
        </div>
      </form>
      <?php if ($q!=='' || $status!==''): ?><div class="mod-status-row">
        <?php foreach ([$q,$status] as $filter): if ($filter!==''): ?><span class="adm-badge adm-badge--info"><?php echo e($filter); ?></span><?php endif; endforeach; ?>
      </div><?php endif; ?>
      <?php if (!$list['rows']): ?><div class="adm-card mod-empty">
        <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="<?php echo $isMedia ? 'images' : 'inbox'; ?>"></i></span>
        <strong><?php echo $isMedia ? 'No matching images' : 'No matching records'; ?></strong>
        <p class="mod-empty__hint"><?php echo ($q!=='' || $status!=='') ? 'Try clearing or adjusting your search filters.' : ($isMedia ? 'Upload an image to start building your media library.' : 'Records will appear here once added.'); ?></p>
      </div><?php else:
        $display = static function (array $row) use ($isMedia): array {
            return $isMedia ? [$row['original_name'],$row['mime'],$row['width'].' × '.$row['height'],crm_local($row['created_at'])]
                : [$row['title'],$row['published_at'] ? ($row['visible'] ? 'Published' : 'Hidden') : 'Draft',
                    'Order '.$row['sort_order'],crm_local($row['updated_at'])];
        };
      ?>
      <div class="adm-card adm-table-wrap mod-desktop-view"><table class="adm-table">
        <thead><tr><th>Title</th><th><?php echo $isMedia ? 'Type' : 'Status'; ?></th><th><?php echo $isMedia ? 'Dimensions' : 'Display Order'; ?></th><th>Updated</th><th>Action</th></tr></thead>
        <tbody><?php foreach ($list['rows'] as $entry): ?><tr><?php foreach ($display($entry) as $value): ?><td><?php echo e($value); ?></td><?php endforeach; ?>
          <td><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url($listPage.'?id='.$entry['id'])); ?>">View</a></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
      <div class="mod-stack mod-mobile-view"><?php foreach ($list['rows'] as $entry): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack">
          <strong><?php echo e(implode(' · ',$display($entry))); ?></strong>
          <div><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url($listPage.'?id='.$entry['id'])); ?>">View</a></div>
        </div></article>
      <?php endforeach; ?></div>
      <nav class="mod-pagination" aria-label="Content pages">
        <span><?php echo (int)$list['count']; ?> records · Page <?php echo (int)$list['page']; ?></span>
        <div class="mod-pagination__btns"><?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
          $next=$list['page']+$step;
          if ($next<1 || $next>ceil($list['count']/$size)) {continue;}
          ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url($listPage.'?'.http_build_query([
              'q'=>$q,'status'=>$status,'size'=>$size,'sort'=>$sort,'page'=>$next]))); ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?></div>
      </nav>
      <?php endif; ?>
  <?php elseif (in_array($mode,['edit','add'],true)): ?>
    <form method="post" <?php echo $isMedia ? 'enctype="multipart/form-data"' : ''; ?> class="adm-card<?php echo $isMedia ? ' mod-form-card--compact' : ''; ?>" data-cms-form="<?php echo e($cmsKind); ?>">
      <div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <?php if (!$isMedia): ?><input type="hidden" name="revision" value="<?php echo (int)($record['revision'] ?? 0); ?>"><?php endif; ?>
        <?php if ($isMedia && !$id): ?>
          <div class="adm-field">
            <label class="adm-label" for="cms-image-upload">Image File <span class="mod-req">*</span></label>
            <div class="mod-upload-zone">
              <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
              <span class="mod-upload-zone__title">Choose an image to upload</span>
              <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB · Max dimensions: 6000 × 6000 px (20 MP)</p>
              <input id="cms-image-upload" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#cms-upload-preview" required>
              <span class="mod-upload-zone__selected" data-file-meta hidden></span>
              <div class="mod-upload-previews" id="cms-upload-preview"></div>
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
            </div>
          </div>
        <?php elseif ($isMedia && $record): ?>
          <div class="adm-field">
            <span class="adm-label">Current Image</span>
            <div class="mod-upload-zone">
              <img class="cms-record-image" src="<?php echo e(admin_shared_asset_url(cms_media_url($record))); ?>" alt="<?php echo e($record['alt']); ?>">
              <p class="mod-upload-zone__meta"><?php echo e($record['original_name'].' · '.$record['mime'].' · '.$record['width'].' × '.$record['height'].' px · '.number_format((float)$record['size_bytes']/1024,1).' KB'); ?></p>
            </div>
          </div>
        <?php endif; ?>
        <div class="mod-form-grid<?php echo $isMedia ? '' : ' mod-form-grid--3'; ?>">
        <?php foreach ($fields as $key=>$label):
          if ($protected && $cmsKind==='menu' && $key!=='title' || $key==='approved' && !$can('moderate')
              || $key==='items' && !in_array($record['code'] ?? '',['journey','reassurance'],true)) {continue;}
          $options = [
              'icon'=>cms_icons(),'placement'=>['header'=>'Header','footer'=>'Footer','legal'=>'Footer legal'],
              'link_type'=>['internal'=>'Internal page','external'=>'External URL'],'route'=>[''=>'Select a page']+cms_internal_pages(),
              'new_tab'=>['no'=>'Same tab','yes'=>'New tab'],'source'=>['customer'=>'Customer-submitted','testimonial'=>'Administrator-entered testimonial'],
              'approved'=>['pending'=>'Pending review','approved'=>'Approved','rejected'=>'Rejected'],
              'rating'=>[''=>'Choose a rating',1=>'1',2=>'2',3=>'3',4=>'4',5=>'5'],
              'robots'=>[''=>'Site default','index,follow'=>'Index and follow','noindex,follow'=>'Exclude from indexing','noindex,nofollow'=>'Exclude and disallow following'],
              'scope'=>['all'=>'All applicable pages','index.php'=>'Homepage','faq.php'=>'FAQ page','services.php'=>'Service listing',
                'outstation-one-way.php'=>'One Way','outstation-round-trip.php'=>'Round Trip','local-cab.php'=>'In-City',
                'local-rental.php'=>'Hourly Rental','airport-transfer.php'=>'Airport Transfer'],
          ];
          $ph = $cmsPlaceholders[$key] ?? ('Enter '.strtolower($label));
          $hint = $cmsHints[$key] ?? '';
          if (in_array($key,['image_id','mobile_id','social_id'],true)):
            $selectedMedia = $mediaOptions[$input[$key] ?? 0] ?? null;?>
            <div class="adm-field" data-cms-media>
              <label for="cms-<?php echo e($key); ?>" class="adm-label"><?php echo e($label); ?></label>
              <select class="adm-input" name="<?php echo e($key); ?>" id="cms-<?php echo e($key); ?>" data-searchable="true">
                <option value="">Use default image</option>
                <?php foreach ($mediaOptions as $media): ?>
                  <option value="<?php echo (int)$media['id']; ?>" data-preview="<?php echo e(admin_shared_asset_url(cms_media_url($media))); ?>"
                    <?php echo (int)($input[$key] ?? 0)===(int)$media['id'] ? 'selected' : ''; ?>><?php echo e($media['original_name']); ?></option>
                <?php endforeach; ?>
              </select>
              <img loading="lazy" class="cms-thumbnail" alt="" <?php if ($selectedMedia): ?>src="<?php echo e(admin_shared_asset_url(cms_media_url($selectedMedia))); ?>"<?php else: ?>hidden<?php endif; ?>>
            </div>
          <?php elseif (in_array($key,['description','body','features','badges','caption','items','answer'],true)):
            $isLong = in_array($key,['body','answer'],true);
            $isShort = ($key === 'caption');
          ?>
            <div class="adm-field mod-span-full" data-billing-field="<?php echo e($key); ?>">
              <label for="cms-<?php echo e($key); ?>" class="adm-label"><?php echo e($label); ?></label>
              <textarea id="cms-<?php echo e($key); ?>" name="<?php echo e($key); ?>" class="mod-textarea<?php echo $isLong ? ' mod-textarea--lg' : ($isShort ? ' mod-textarea--sm' : ''); ?>" rows="<?php echo $isLong ? 10 : ($isShort ? 3 : 4); ?>" <?php echo $isShort ? 'maxlength="400"' : ''; ?> placeholder="<?php echo e($ph); ?>"><?php echo e((string)($input[$key] ?? '')); ?></textarea>
              <?php if ($hint): ?><p class="adm-field__hint"><?php echo e($hint); ?></p><?php endif; ?>
            </div>
          <?php else:
            if ($key==='parent_id') {$options[$key]=[''=>'Top level']+cms_menu_parents($db,$id);}
            $types = ['review_date'=>'date','starts'=>'datetime-local','ends'=>'datetime-local','url'=>'url'];
            $fieldType = isset($options[$key]) ? 'select' : ($types[$key] ?? 'text');
            $isReq = ($key === 'title');
            $fieldSpan = ($isMedia && $key === 'alt') ? ' mod-span-full' : '';
          ?>
            <div class="adm-field<?php echo $fieldSpan; ?>" data-billing-field="<?php echo e($key); ?>">
              <label class="adm-label" for="billing-<?php echo e($key); ?>"><?php echo e($label); ?><?php echo $isReq ? ' <span class="mod-req">*</span>' : ''; ?></label>
              <?php if ($fieldType === 'select'): ?>
                <select class="adm-input" data-searchable="true" name="<?php echo e($key); ?>" id="billing-<?php echo e($key); ?>" <?php echo $isReq ? 'required' : ''; ?>>
                  <?php foreach ($options[$key] as $optKey=>$optTitle): ?><option value="<?php echo e((string)$optKey); ?>" <?php echo (string)($input[$key] ?? '')===(string)$optKey ? 'selected' : ''; ?>><?php echo e($optTitle); ?></option><?php endforeach; ?>
                </select>
              <?php else: ?>
                <input class="adm-input" type="<?php echo e($fieldType); ?>" name="<?php echo e($key); ?>" id="billing-<?php echo e($key); ?>" value="<?php echo e((string)($input[$key] ?? '')); ?>" <?php echo $isMedia && $key === 'alt' ? 'maxlength="180"' : ''; ?> <?php echo in_array($fieldType,['text','url'],true) ? 'placeholder="'.e($ph).'"' : ''; ?> <?php echo $isReq ? 'required' : ''; ?>>
              <?php endif; ?>
              <?php if ($hint): ?><p class="adm-field__hint"><?php echo e($hint); ?></p><?php endif; ?>
            </div>
          <?php endif;
        endforeach; ?>
        <?php if (!$isMedia && (!in_array($cmsKind,['section','menu'],true) || $can('reorder'))): ?>
          <div class="adm-field">
            <label class="adm-label" for="cms-order">Display order</label>
            <input id="cms-order" class="adm-input" type="number" name="order" min="0" max="100000" step="1" value="<?php echo e((string)($input['order'] ?? 10)); ?>" placeholder="e.g. 10">
            <p class="adm-field__hint"><?php echo e($cmsHints['order']); ?></p>
          </div>
        <?php endif; ?>
        </div>
        <?php if ($cmsKind==='page' && in_array($record['code'] ?? '',['terms.php','privacy-policy.php','cancellation-policy.php'],true)): ?>
          <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" name="policy_approved" value="1" <?php echo !empty($input['policy_approved']) ? 'checked' : ''; ?>> The policy text is approved for publication</label>
        <?php endif; ?>
        <div class="mod-form-actions">
          <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage.($id ? '?id='.$id : ''))); ?>">Cancel</a>
          <?php if (!$isMedia && $id && $can('publish')): ?><button class="adm-btn adm-btn--soft" name="operation" value="publish">Publish Changes</button><?php endif; ?>
          <button class="adm-btn adm-btn--primary" name="operation" value="<?php echo $isMedia ? ($id ? 'edit' : 'upload') : 'save'; ?>">
            <?php echo $isMedia ? ($id ? 'Save Changes' : 'Upload Image') : 'Save Draft'; ?>
          </button>
        </div>
      </div>
    </form>
  <?php elseif ($mode==='preview'): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <div class="mod-form-actions">
        <button type="button" class="adm-btn adm-btn--soft" data-cms-width="desktop">Desktop</button>
        <button type="button" class="adm-btn adm-btn--soft" data-cms-width="mobile">Mobile</button>
        <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage.'?id='.$id)); ?>">Back to record</a>
      </div>
      <div class="cms-preview" data-cms-preview>
        <?php $desktop = website_image($db,$input['image_id'] ?? null,$input['asset'] ?? ($cmsKind==='hero' ? $site['hero_image'] : ''));
        $mobile = website_image($db,$input['mobile_id'] ?? null,$desktop); ?>
        <?php if ($desktop): ?><img src="<?php echo e(admin_shared_asset_url($desktop)); ?>" alt=""
            data-desktop="<?php echo e(admin_shared_asset_url($desktop)); ?>" data-mobile="<?php echo e(admin_shared_asset_url($mobile)); ?>"><?php endif; ?>
        <h2><?php echo e($input['title'] ?? ''); ?></h2>
        <?php if (!empty($input['highlight'])): ?><h3><?php echo e($input['highlight']); ?></h3><?php endif; ?>
        <p data-desktop-copy="<?php echo e($input['description'] ?? ''); ?>" data-mobile-copy="<?php echo e(($input['mobile_description'] ?? '') ?: ($input['description'] ?? '')); ?>"><?php echo e($input['description'] ?? ''); ?></p>
        <?php if (!empty($input['body'])): ?><div><?php echo cms_rich_text($input['body']); ?></div><?php endif; ?>
        <?php if (!empty($input['cta'])): ?><span class="adm-btn adm-btn--primary"><?php echo e($input['cta']); ?></span><?php endif; ?>
      </div>
    </div></section>
  <?php else: ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title"><?php echo e($record['title'] ?? $record['original_name']); ?></h2>
      <?php if ($isMedia): ?>
        <img class="cms-record-image" src="<?php echo e(admin_shared_asset_url(cms_media_url($record))); ?>" alt="<?php echo e($record['alt']); ?>">
        <p><?php echo e($record['mime'].' · '.$record['width'].' × '.$record['height'].' · '.$record['size_bytes'].' bytes'); ?></p>
        <p><?php echo e($record['caption']); ?></p>
        <?php $usage=cms_media_usage($db,$id); ?>
        <p><?php echo $usage ? 'Used by '.e(implode(', ',array_column($usage,'title'))) : 'No saved content references this image.'; ?></p>
      <?php else: ?>
        <p><?php echo e(($record['published_at'] ? ($record['visible'] ? 'Published' : 'Hidden') : 'Draft').' · Updated '.crm_local($record['updated_at'])); ?></p>
        <?php if (!empty($input['description'])): ?><p><?php echo e($input['description']); ?></p><?php endif; ?>
      <?php endif; ?>
      <div class="mod-form-actions">
        <?php if ($can($editPermission)): ?><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url($listPage.'?id='.$id.'&action=edit')); ?>">Edit</a><?php endif; ?>
        <?php if (!$isMedia && $can($editPermission)): ?><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url($listPage.'?id='.$id.'&action=preview')); ?>">Preview Draft</a><?php endif; ?>
      </div>
      <?php if (!$protected && (!$isMedia && $record['visible'] && $can('publish') || $isMedia && !$usage && ($can('archive') || $can('upload')))): ?>
        <details><summary><?php echo $isMedia ? 'Manage image file' : 'Hide this content'; ?></summary>
          <form method="post" class="mod-stack" <?php echo $isMedia ? 'enctype="multipart/form-data"' : ''; ?>>
            <?php billing_hidden(); ?>
            <?php if ($isMedia): ?>
              <input type="hidden" name="alt" value="<?php echo e($record['alt']); ?>">
              <input type="hidden" name="caption" value="<?php echo e($record['caption']); ?>">
              <?php if ($can('upload')): ?>
                <div class="mod-upload-zone">
                  <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
                  <span class="mod-upload-zone__title">Replace this image file</span>
                  <p class="mod-upload-zone__meta">JPEG, PNG, or WebP · Max size: 2 MB · Max dimensions: 6000 × 6000 px</p>
                  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#cms-replace-preview">
                  <span class="mod-upload-zone__selected" data-file-meta hidden></span>
                  <div class="mod-upload-previews" id="cms-replace-preview"></div>
                  <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
                </div>
              <?php endif; ?>
              <div class="mod-form-actions">
                <?php if ($can('upload')): ?><button class="adm-btn adm-btn--soft" name="operation" value="replace">Replace Image</button><?php endif; ?>
                <?php if ($can('archive')): ?><button class="adm-btn adm-btn--ghost" name="operation" value="delete">Confirm Delete</button><?php endif; ?>
              </div>
            <?php else: ?>
              <input type="hidden" name="revision" value="<?php echo (int)$record['revision']; ?>">
              <button class="adm-btn adm-btn--ghost" name="operation" value="hide">Confirm Hide</button>
            <?php endif; ?>
          </form>
        </details>
      <?php endif; ?>
    </div></section>
  <?php endif; ?>
</div>
