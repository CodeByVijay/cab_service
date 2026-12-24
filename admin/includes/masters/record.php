<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title"><?php echo e($mode === 'add' ? $module['add'] : ($mode === 'edit' ? 'Edit ' . $module['title'] : $module['title'] . ' Details')); ?></h1><p class="mod-head__sub"><?php echo e($module['title']); ?></p></div>
    <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(b2_list_url($module)); ?>"><i data-lucide="arrow-left" aria-hidden="true"></i><span>Back to List</span></a>
  </div>
  <?php if ($error !== ''): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($flash !== ''): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

  <?php if ($mode === 'view'): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <dl class="mod-record-card__grid">
        <?php foreach ($module['fields'] as $key => $field): if (in_array($field[1], ['file', 'document', 'photos'], true)) { continue; } ?>
          <div>
            <dt><?php echo e($field[0]); ?></dt>
            <dd>
              <?php if (in_array($key, ['status', 'availability', 'expiry', 'visible', 'published'], true)): ?>
                <span class="adm-badge adm-badge--<?php echo e(b2_tone((string) ($record[$key] ?? ''))); ?>"><?php echo e(b2_value($module, $record, $key)); ?></span>
              <?php else: ?>
                <strong><?php echo e(b2_value($module, $record, $key)); ?></strong>
              <?php endif; ?>
            </dd>
          </div>
        <?php endforeach; ?>
      </dl>
      <?php if (!empty($record['image_id']) || !empty($record['photo_id'])): ?>
        <div class="mod-upload-previews"><img src="<?php echo e(b2_file_url($b2Module, $id)); ?>" alt="Record photo"></div>
      <?php endif; ?>
      <?php if ($images): ?>
        <div class="mod-upload-previews">
          <?php foreach ($images as $image): ?><img src="<?php echo e(b2_file_url($b2Module, $id, (int) $image['id'])); ?>" alt="<?php echo e($image['original_name']); ?>"><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="mod-form-actions">
        <?php if ($isDocument && $can['download']): ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?php echo e(b2_file_url($b2Module, $id)); ?>"><i data-lucide="download" aria-hidden="true"></i> Download document</a><?php endif; ?>
        <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(b2_record_url($module, 'edit', $id)); ?>"><?php echo $isDocument ? 'Replace document' : 'Edit'; ?></a><?php endif; ?>
        <?php if ($canArchive): ?>
          <form method="post" action="<?php echo e(b2_record_url($module, 'view', $id)); ?>">
            <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
            <button type="submit" name="operation" value="<?php echo $record['status'] === 'inactive' ? 'activate' : 'deactivate'; ?>" class="adm-btn adm-btn--ghost adm-btn--sm"><?php echo $record['status'] === 'inactive' ? 'Activate' : 'Deactivate'; ?></button>
            <?php if ($record['status'] === 'inactive'): ?>
              <details>
                <summary class="adm-btn adm-btn--ghost adm-btn--sm">Delete inactive record</summary>
                <button type="submit" name="operation" value="delete" class="adm-btn adm-btn--ghost adm-btn--sm">Confirm deletion</button>
              </details>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>
    </div></section>
  <?php else: ?>
    <form class="adm-card" id="b2-record-form" data-b2-module="<?php echo e($b2Module); ?>" method="post" enctype="multipart/form-data" action="<?php echo e(b2_record_url($module, $mode, $id)); ?>">
      <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title"><?php echo e($mode === 'add' ? $module['add'] : 'Update ' . $module['title']); ?></h2>
          <p class="adm-card__subtitle">Fields marked with <span class="mod-req">*</span> are required. Changes are saved directly to the database.</p>
        </div>
        <span class="adm-badge adm-badge--<?php echo $mode === 'add' ? 'info' : 'warning'; ?>"><?php echo $mode === 'add' ? 'New Record' : 'Editing #' . (int) $id; ?></span>
      </div>
      <div class="adm-card__body mod-stack">
        <div class="mod-form-grid mod-form-grid--3">
          <?php foreach ($module['fields'] as $key => $field):
              $label = $field[0];
              $type = $field[1];
              $required = !empty($field[2]);
              $isKindLocked = ($b2Module === 'cities' && $key === 'kind' && $mode === 'edit');
              $isFullWidth = in_array($type, ['textarea', 'file', 'document', 'photos'], true);
              $placeholder = '';
              if ($b2Module === 'cities' && $key === 'region') { $placeholder = 'e.g. Madhya Pradesh'; }
              elseif ($b2Module === 'cities' && $key === 'name') { $placeholder = 'Enter city or place name'; }
              elseif ($b2Module === 'airports' && $key === 'code') { $placeholder = 'e.g. IDR'; }
              elseif ($b2Module === 'vehicles' && $key === 'name') { $placeholder = 'e.g. Toyota Innova Crysta'; }
              elseif ($b2Module === 'vehicles' && $key === 'registration') { $placeholder = 'e.g. MP09AB1234'; }
              elseif ($b2Module === 'vehicles' && $key === 'model') { $placeholder = 'e.g. Innova Crysta 2.4 GX'; }
              elseif ($b2Module === 'drivers' && $key === 'name') { $placeholder = 'Enter driver full name'; }
              elseif ($b2Module === 'drivers' && $key === 'license_number') { $placeholder = 'e.g. MP0920200012345'; }
              elseif ($type === 'tel') { $placeholder = 'Enter mobile number'; }
              elseif ($type === 'email') { $placeholder = 'Enter email address'; }
              elseif ($type === 'text') { $placeholder = 'Enter ' . strtolower($label); }
              ?>
            <div class="adm-field<?php echo $isFullWidth ? ' mod-span-full' : ''; ?>" data-b2-field="<?php echo e($key); ?>">
              <?php if ($type === 'checkbox'): ?>
                <span class="adm-label"><?php echo e($label); ?></span>
                <label class="vc-toggle" for="b2-<?php echo e($key); ?>">
                  <input id="b2-<?php echo e($key); ?>" name="<?php echo e($key); ?>" type="checkbox" value="1" data-on-label="Enabled" data-off-label="Disabled" <?php echo $input[$key] === '1' ? 'checked' : ''; ?>>
                  <span class="vc-toggle__track" aria-hidden="true"></span>
                  <span class="vc-toggle__state"><?php echo $input[$key] === '1' ? 'Enabled' : 'Disabled'; ?></span>
                </label>
              <?php else: ?>
                <label class="adm-label" for="b2-<?php echo e($key); ?>"><?php echo e($label); ?><?php if ($required && (!in_array($type, ['file', 'document'], true) || $record === null)): ?> <span class="mod-req" aria-hidden="true">*</span><?php endif; ?></label>
                <?php if ($type === 'readonly' || ($key === 'published' && !$can['publish'])): ?>
                  <strong id="b2-<?php echo e($key); ?>" class="adm-input" style="background:#F1F5F5;color:var(--adm-muted);display:flex;align-items:center;"><?php echo $record === null ? 'Hidden' : e(b2_value($module, $record, $key)); ?></strong>
                <?php elseif ($isKindLocked): ?>
                  <input type="hidden" name="kind" value="<?php echo e($input['kind']); ?>">
                  <div class="adm-input" id="b2-<?php echo e($key); ?>" style="background:#F1F5F5;color:var(--adm-muted);display:flex;align-items:center;justify-content:space-between;">
                    <span><?php echo e($field[3][$input['kind']] ?? $input['kind']); ?></span>
                    <span class="adm-badge adm-badge--neutral">Locked</span>
                  </div>
                  <span class="adm-help">Record type cannot be changed after creation.</span>
                <?php elseif ($type === 'select' || $type === 'ref'): ?>
                  <select class="adm-input" id="b2-<?php echo e($key); ?>" name="<?php echo e($key); ?>" <?php echo $type === 'ref' ? 'data-searchable="true"' : ''; ?> <?php echo $required ? 'required' : ''; ?>>
                    <option value="">Select <?php echo e(strtolower($label)); ?></option>
                    <?php if ($type === 'ref'): ?>
                      <?php foreach ($choices[$key] as $option => $choice): ?>
                        <?php if ($choice['status'] === 'inactive' && (string) $option !== (string) ($record[$key] ?? '')) { continue; } ?>
                        <option value="<?php echo (int) $option; ?>" <?php echo (string) $option === $input[$key] ? 'selected' : ''; ?>><?php echo e($choice['label'] . ($choice['status'] === 'inactive' ? ' (inactive)' : '')); ?></option>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <?php foreach ($field[3] as $option => $optionLabel): ?>
                        <?php if ($key === 'status' && !$canChangeActivation
                                && (($option === 'inactive' && ($record['status'] ?? '') !== 'inactive')
                                    || (($record['status'] ?? '') === 'inactive' && $option !== 'inactive'))) { continue; } ?>
                        <option value="<?php echo e((string) $option); ?>" <?php echo (string) $option === $input[$key] ? 'selected' : ''; ?>><?php echo e($optionLabel); ?></option>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </select>
                <?php elseif ($type === 'textarea'): ?>
                  <textarea class="adm-input mod-textarea" id="b2-<?php echo e($key); ?>" name="<?php echo e($key); ?>" maxlength="<?php echo (int) $field[3]; ?>" placeholder="Enter <?php echo e(strtolower($label)); ?>..."><?php echo e($input[$key]); ?></textarea>
                <?php elseif (in_array($type, ['file', 'document', 'photos'], true)): ?>
                  <div class="mod-upload-zone">
                    <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="<?php echo $type === 'document' ? 'file-text' : 'image-plus'; ?>"></i></span>
                    <span class="mod-upload-zone__title"><?php echo $type === 'document' ? 'Choose a document to upload' : ($type === 'photos' ? 'Choose vehicle photos' : 'Choose an image to upload'); ?></span>
                    <p class="mod-upload-zone__meta"><?php echo $type === 'document' ? 'Supported formats: PDF, JPG, PNG, WebP' : 'Supported formats: JPG, PNG, WebP'; ?> · Max size: 2 MB per file<?php echo $type === 'photos' ? ' · Up to 4 images' : ''; ?></p>
                    <input id="b2-<?php echo e($key); ?>" type="file" name="<?php echo e($key); ?><?php echo $type === 'photos' ? '[]' : ''; ?>" accept=".jpg,.jpeg,.png,.webp<?php echo $type === 'document' ? ',.pdf' : ''; ?>" data-image-preview="#b2-preview-<?php echo e($key); ?>" <?php echo $type === 'photos' ? 'multiple' : ''; ?> <?php echo $required && $record === null ? 'required' : ''; ?>>
                    <span class="mod-upload-zone__selected" data-file-meta hidden></span>
                    <div id="b2-preview-<?php echo e($key); ?>" class="mod-upload-previews"></div>
                    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
                    <?php if (!empty($record[$key])): ?><p class="adm-field__hint">Leave blank to keep the current file.</p><?php endif; ?>
                  </div>
                <?php else: ?>
                  <input class="adm-input" id="b2-<?php echo e($key); ?>" name="<?php echo e($key); ?>"
                         type="<?php echo in_array($type, ['int', 'decimal'], true) ? 'number' : e($type); ?>"
                         value="<?php echo e($input[$key]); ?>" <?php echo $placeholder !== '' ? 'placeholder="' . e($placeholder) . '"' : ''; ?>
                         <?php echo $required ? 'required' : ''; ?>
                         <?php if (in_array($type, ['int', 'decimal'], true)): ?>min="<?php echo e((string) $field[3][0]); ?>" max="<?php echo e((string) $field[3][1]); ?>" step="<?php echo $type === 'decimal' ? '0.01' : '1'; ?>"
                         <?php elseif (isset($field[3])): ?>maxlength="<?php echo (int) $field[3]; ?>"<?php endif; ?>>
                <?php endif; ?>
                <?php if ($b2Module === 'airports' && $key === 'code'): ?>
                  <span class="adm-help">Three-letter airport code (automatically uppercased on save).</span>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="mod-form-actions">
          <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(b2_list_url($module)); ?>">Cancel</a>
          <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm" name="operation" value="save"><?php echo e($mode === 'add' ? $module['add'] : 'Save Changes'); ?></button>
        </div>
      </div>
    </form>

    <?php if (in_array($b2Module, ['cities', 'routes', 'vehicle-documents', 'driver-documents'], true)): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('b2-record-form');
        if (!form) { return; }
        var mod = form.getAttribute('data-b2-module');

        // Cities & Places: sync State/Region vs Parent City based on Record Type
        if (mod === 'cities') {
          var kindEl = form.querySelector('[name="kind"]');
          var regionWrap = form.querySelector('[data-b2-field="region"]');
          var parentWrap = form.querySelector('[data-b2-field="parent_city_id"]');
          var regionInput = form.querySelector('#b2-region');
          var parentSelect = form.querySelector('#b2-parent_city_id');

          function syncCityKind() {
            if (!kindEl || !regionWrap || !parentWrap) { return; }
            var isPlace = kindEl.value === 'place';
            regionWrap.style.display = isPlace ? 'none' : '';
            parentWrap.style.display = isPlace ? '' : 'none';
            if (regionInput) {
              regionInput.disabled = isPlace;
              regionInput.required = !isPlace;
              if (isPlace) { regionInput.value = ''; }
            }
            if (parentSelect) {
              parentSelect.disabled = !isPlace;
              parentSelect.required = isPlace;
              if (!isPlace) { parentSelect.value = ''; }
              if (window.VeloCabAdmin && typeof window.VeloCabAdmin.refreshSelect === 'function') {
                window.VeloCabAdmin.refreshSelect(parentSelect);
              }
            }
          }

          if (kindEl && kindEl.tagName === 'SELECT') {
            kindEl.addEventListener('change', syncCityKind);
          }
          syncCityKind();
        }

        // Routes: inline warning if Origin === Destination
        if (mod === 'routes') {
          var fromEl = form.querySelector('#b2-from_location_id');
          var toEl = form.querySelector('#b2-to_location_id');
          function checkRoutePair() {
            if (!fromEl || !toEl) { return; }
            var same = fromEl.value !== '' && fromEl.value === toEl.value;
            toEl.setCustomValidity(same ? 'Origin and destination must be different locations.' : '');
            var wrap = toEl.closest('.adm-field');
            if (wrap) { wrap.classList.toggle('is-invalid', same); }
          }
          if (fromEl && toEl) {
            fromEl.addEventListener('change', checkRoutePair);
            toEl.addEventListener('change', checkRoutePair);
            checkRoutePair();
          }
        }

        // Documents: inline check that Expiry Date >= Issue Date
        if (mod === 'vehicle-documents' || mod === 'driver-documents') {
          var issuedEl = form.querySelector('#b2-issued_on');
          var expiresEl = form.querySelector('#b2-expires_on');
          function checkDates() {
            if (!issuedEl || !expiresEl) { return; }
            var bad = issuedEl.value !== '' && expiresEl.value !== '' && expiresEl.value < issuedEl.value;
            expiresEl.setCustomValidity(bad ? 'Expiry date must be on or after the issue date.' : '');
            var wrap = expiresEl.closest('.adm-field');
            if (wrap) { wrap.classList.toggle('is-invalid', bad); }
          }
          if (issuedEl && expiresEl) {
            issuedEl.addEventListener('change', checkDates);
            expiresEl.addEventListener('change', checkDates);
            checkDates();
          }
        }
      });
    </script>
    <?php endif; ?>
    <?php if ($images): ?>
      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-label">Saved photos</h2>
        <?php foreach ($images as $image): ?>
          <form class="mod-record-card__actions" method="post" action="<?php echo e(b2_record_url($module, 'edit', $id)); ?>">
            <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
            <input type="hidden" name="image" value="<?php echo (int) $image['id']; ?>">
            <img class="mod-thumb" src="<?php echo e(b2_file_url($b2Module, $id, (int) $image['id'])); ?>" alt="<?php echo e($image['original_name']); ?>">
            <button class="adm-btn adm-btn--ghost adm-btn--sm" type="submit" name="operation" value="remove-image">Remove photo</button>
          </form>
        <?php endforeach; ?>
      </div></section>
    <?php endif; ?>
  <?php endif; ?>
</div>
