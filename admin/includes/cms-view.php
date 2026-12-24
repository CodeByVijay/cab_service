<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
    <?php if ($mode==='list' && $allowCreate && $can($newPermission)): ?>
      <div class="mod-head__actions"><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url($listPage.'?action=add')); ?>"><?php echo $isMedia ? 'Upload Image' : 'Add Content'; ?></a></div>
    <?php elseif ($mode!=='list'): ?>
      <div class="mod-head__actions"><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($listPage)); ?>">Back to list</a></div>
    <?php endif; ?>
  </div>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($mode==='list'): ?>
      <form method="get" class="adm-card mod-filters">
        <?php billing_field('q','Search',['q'=>$q]); ?>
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
    <form method="post" <?php echo $isMedia ? 'enctype="multipart/form-data"' : ''; ?> class="adm-card" data-cms-form="<?php echo e($cmsKind); ?>">
      <div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <?php if (!$isMedia): ?><input type="hidden" name="revision" value="<?php echo (int)($record['revision'] ?? 0); ?>"><?php endif; ?>
        <?php if ($isMedia && !$id): ?><label class="adm-field"><span class="adm-label">Image *</span>
          <input class="adm-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        </label><?php endif; ?>
        <div class="mod-form-grid mod-form-grid--3">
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
          <?php elseif (in_array($key,['description','body','features','badges','caption','items'],true)): ?>
            <label class="adm-field"><span class="adm-label"><?php echo e($label); ?></span>
              <textarea name="<?php echo e($key); ?>" class="mod-textarea" rows="<?php echo $key==='body' ? 12 : 4; ?>"><?php echo e((string)($input[$key] ?? '')); ?></textarea>
            </label>
          <?php else:
            if ($key==='parent_id') {$options[$key]=[''=>'Top level']+cms_menu_parents($db,$id);}
            $types = ['review_date'=>'date','starts'=>'datetime-local','ends'=>'datetime-local'];
            billing_field($key,$label,$input,isset($options[$key]) ? 'select' : ($types[$key] ?? 'text'),$key==='title',$options[$key] ?? []);
          endif;
        endforeach; ?>
        <?php if (!$isMedia && (!in_array($cmsKind,['section','menu'],true) || $can('reorder'))): ?>
          <label class="adm-field"><span class="adm-label">Display order</span>
            <input class="adm-input" type="number" name="order" min="0" max="100000" step="1" value="<?php echo e((string)($input['order'] ?? 10)); ?>">
          </label>
        <?php endif; ?>
        </div>
        <?php if ($cmsKind==='page' && in_array($record['code'] ?? '',['terms.php','privacy-policy.php','cancellation-policy.php'],true)): ?>
          <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" name="policy_approved" value="1" <?php echo !empty($input['policy_approved']) ? 'checked' : ''; ?>> The policy text is approved for publication</label>
        <?php endif; ?>
        <div class="mod-form-actions">
          <button class="adm-btn adm-btn--primary" name="operation" value="<?php echo $isMedia ? ($id ? 'edit' : 'upload') : 'save'; ?>">
            <?php echo $isMedia ? ($id ? 'Save Metadata' : 'Upload Image') : 'Save Draft'; ?>
          </button>
          <?php if (!$isMedia && $id && $can('publish')): ?><button class="adm-btn adm-btn--soft" name="operation" value="publish">Publish Changes</button><?php endif; ?>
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
              <?php if ($can('upload')): ?><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><button class="adm-btn adm-btn--soft" name="operation" value="replace">Replace Image</button><?php endif; ?>
              <?php if ($can('archive')): ?><button class="adm-btn adm-btn--ghost" name="operation" value="delete">Confirm Delete</button><?php endif; ?>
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
