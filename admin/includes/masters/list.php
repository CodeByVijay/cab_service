<?php
$tripStates = [];
if ($isAvailability) {
    require_once __DIR__ . '/../../../app/data/booking-dashboard.php';
    $tripStates = trip_resource_states($db, $module['table'], array_column($result['rows'], 'id'));
}
?>
<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title"><?php echo e($module['title']); ?></h1>
      <?php if ($isAvailability): ?><p class="mod-head__sub">Manually maintained readiness and operational status.</p><?php endif; ?>
    </div>
    <?php if ($canAdd): ?>
      <a class="adm-btn adm-btn--primary adm-btn--sm" href="<?php echo e(b2_record_url($module, 'add')); ?>"><i data-lucide="plus" aria-hidden="true"></i><?php echo e($module['add']); ?></a>
    <?php endif; ?>
  </div>

  <?php if ($b2Module === 'airports' || $b2Module === 'terminals'): ?>
    <nav class="mod-tabs" aria-label="Airport records">
      <a class="adm-btn adm-btn--<?php echo $b2Module === 'airports' ? 'primary' : 'ghost'; ?>" href="<?php echo e(admin_page_url('airports.php')); ?>">Airports</a>
      <a class="adm-btn adm-btn--<?php echo $b2Module === 'terminals' ? 'primary' : 'ghost'; ?>" href="<?php echo e(admin_page_url('airports.php?tab=terminals')); ?>">Terminals</a>
    </nav>
  <?php endif; ?>

  <?php if ($flash !== ''): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
  <?php if (!empty($counts)): ?>
    <div class="mod-stats">
      <?php foreach ($module['fields']['availability'][3] + array_diff_key($module['fields']['status'][3], ['active' => true]) as $status => $label): ?>
        <div class="mod-stat"><span class="mod-stat__label"><?php echo e($label); ?></span><strong class="mod-stat__value"><?php echo (int) ($counts[$status] ?? 0); ?></strong></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="adm-card">
    <form method="get" action="<?php echo e(admin_page_url($module['page'])); ?>">
      <?php if (isset($module['tab'])): ?><input type="hidden" name="tab" value="<?php echo e($module['tab']); ?>"><?php endif; ?>
      <div class="mod-toolbar">
        <div class="mod-search">
          <i data-lucide="search" aria-hidden="true"></i>
          <input type="search" id="b2-search-q" name="q" aria-label="Search records" placeholder="Search records..." maxlength="120" value="<?php echo e($search); ?>">
        </div>
        <div class="mod-filters">
          <?php foreach ($filterOptions as $key => [$label, $options]): ?>
            <select class="mod-select" name="<?php echo e($key); ?>" aria-label="<?php echo e($label); ?>">
              <option value="">All <?php echo e($label); ?></option>
              <?php foreach ($options as $option => $optionLabel): ?>
                <option value="<?php echo e((string) $option); ?>" <?php echo $filters[$key] === (string) $option ? 'selected' : ''; ?>><?php echo e($optionLabel); ?></option>
              <?php endforeach; ?>
            </select>
          <?php endforeach; ?>
          <select class="mod-select" name="sort" aria-label="Sort by">
            <?php foreach ($module['columns'] as $column): if ($column === 'services') { continue; } ?>
              <option value="<?php echo e($column); ?>" <?php echo $sort === $column ? 'selected' : ''; ?>><?php echo e(b2_label($module, $column)); ?></option>
            <?php endforeach; ?>
          </select>
          <select class="mod-select" name="dir" aria-label="Sort direction">
            <option value="asc" <?php echo $direction === 'asc' ? 'selected' : ''; ?>>Ascending</option>
            <option value="desc" <?php echo $direction === 'desc' ? 'selected' : ''; ?>>Descending</option>
          </select>
          <div class="mod-page-size">
            <select name="size" aria-label="Rows per page">
              <?php foreach ([10, 25, 50, 100] as $option): ?><option value="<?php echo $option; ?>" <?php echo $size === $option ? 'selected' : ''; ?>><?php echo $option; ?> / page</option><?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="adm-btn adm-btn--soft adm-btn--sm">Apply</button>
        </div>
      </div>
    </form>

    <?php if ($search !== '' || $keptFilters): ?>
      <div class="mod-active-filters">
        <?php if ($search !== ''): ?><span class="mod-chip">Search: <?php echo e($search); ?> <a href="<?php echo e(b2_list_url($module, array_replace($listState, ['q' => '']))); ?>" aria-label="Remove search filter">&times;</a></span><?php endif; ?>
        <?php foreach ($keptFilters as $key => $value): ?>
          <span class="mod-chip"><?php echo e($filterOptions[$key][1][$value]); ?> <a href="<?php echo e(b2_list_url($module, array_replace($listState, [$key => '']))); ?>" aria-label="Remove filter">&times;</a></span>
        <?php endforeach; ?>
        <a class="mod-clear-all" href="<?php echo e(b2_list_url($module, ['size' => $size])); ?>">Clear filters</a>
      </div>
    <?php endif; ?>

    <?php if (!$result['rows']): ?>
      <div class="mod-empty">
        <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="inbox"></i></span>
        <strong>No records found</strong>
        <span><?php echo $search !== '' || $keptFilters ? 'Try clearing your search or filters.' : 'Records will appear here after they are added.'; ?></span>
      </div>
    <?php else: ?>
      <?php if (empty($module['cards'])): ?>
      <div class="mod-desktop-view adm-table-wrap">
        <table class="adm-table">
          <thead><tr>
            <?php foreach ($module['columns'] as $column): ?>
            <th scope="col"<?php if ($column !== 'services'): ?> class="b2-sort-th"<?php endif; ?><?php if ($sort === $column): ?> aria-sort="<?php echo $direction === 'asc' ? 'ascending' : 'descending'; ?>" data-sort-dir="<?php echo e($direction); ?>"<?php endif; ?>>
              <?php if ($column === 'services'): ?><?php echo e(b2_label($module, $column)); ?>
              <?php else: ?>
                <a class="b2-sort-link" href="<?php echo e(b2_list_url($module, array_replace($listState, ['sort' => $column, 'dir' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc']))); ?>"><?php echo e(b2_label($module, $column)); ?></a>
              <?php endif; ?>
            </th>
            <?php endforeach; ?>
            <th scope="col">Actions</th>
          </tr></thead>
          <tbody>
          <?php foreach ($result['rows'] as $row): $rowId = (int) $row['id']; ?>
            <tr data-b2-record="<?php echo $rowId; ?>">
              <?php foreach ($module['columns'] as $index => $column): ?>
                <td>
                  <?php if ($index === 0 && (!empty($row['preview_image']) || !empty($row['photo_id']))): ?>
                    <img class="mod-thumb" src="<?php echo e(b2_file_url($b2Module, $rowId, isset($row['preview_image']) ? (int) $row['preview_image'] : null)); ?>" alt="" loading="lazy">
                  <?php endif; ?>
                  <?php if (in_array($column, ['status', 'availability', 'expiry', 'visible', 'published'], true)): ?>
                    <span class="adm-badge adm-badge--<?php echo e(b2_tone((string) $row[$column])); ?>"><?php echo e(b2_value($module, $row, $column)); ?></span>
                  <?php else: ?><?php echo e(b2_value($module, $row, $column)); ?><?php endif; ?>
                </td>
              <?php endforeach; ?>
              <td>
                <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(b2_record_url($module, 'view', $rowId)); ?>">View</a>
                <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(b2_record_url($module, 'edit', $rowId)); ?>"><?php echo $isDocument ? 'Replace' : 'Edit'; ?></a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <div class="<?php echo !empty($module['cards']) ? 'mod-media-grid' : 'mod-mobile-view'; ?>">
        <?php foreach ($result['rows'] as $row): $rowId = (int) $row['id']; ?>
          <article class="<?php echo !empty($module['cards']) ? 'mod-media-card' : 'mod-record-card'; ?>" data-b2-record="<?php echo $rowId; ?>">
            <?php if (!empty($row['image_id'])): ?><img class="mod-media-card__img" src="<?php echo e(b2_file_url($b2Module, $rowId)); ?>" alt="" loading="lazy"><?php endif; ?>
            <div class="<?php echo !empty($module['cards']) ? 'mod-media-card__body' : 'mod-stack'; ?>">
              <div class="mod-record-card__top">
                <div>
                  <?php if (!empty($row['preview_image']) || !empty($row['photo_id'])): ?><img class="mod-thumb" src="<?php echo e(b2_file_url($b2Module, $rowId, isset($row['preview_image']) ? (int) $row['preview_image'] : null)); ?>" alt="" loading="lazy"><?php endif; ?>
                  <div class="mod-record-card__title"><?php echo e(b2_value($module, $row, $module['columns'][0])); ?></div>
                </div>
                <?php if (isset($row['status'])): ?><span class="adm-badge adm-badge--<?php echo e(b2_tone($row['status'])); ?>"><?php echo e(b2_value($module, $row, 'status')); ?></span><?php endif; ?>
              </div>
              <div class="mod-record-card__grid">
                <?php foreach (array_slice($module['columns'], 1) as $column): if ($column === 'status') { continue; } ?>
                  <div><span><?php echo e(b2_label($module, $column)); ?></span><strong><?php echo e(b2_value($module, $row, $column)); ?></strong></div>
                <?php endforeach; ?>
                <?php if ($isAvailability): ?>
                  <div><span>Trip readiness</span><strong><?php
                    $tripState = (int) ($tripStates[$rowId] ?? 0);
                    echo e($tripState === 2 ? 'On trip' : ($tripState === 1 ? 'Reserved' : 'No active assignment'));
                  ?></strong></div>
                <?php endif; ?>
              </div>
              <div class="mod-record-card__actions">
                <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(b2_record_url($module, 'view', $rowId)); ?>">View</a>
                <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(b2_record_url($module, 'edit', $rowId)); ?>"><?php echo $isDocument ? 'Replace' : 'Edit'; ?></a><?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="mod-pagination">
      <span><?php echo $result['total'] ? 'Showing ' . (($result['page'] - 1) * $size + 1) . '–' . min($result['page'] * $size, $result['total']) . ' of ' : ''; ?><?php echo (int) $result['total']; ?> records</span>
      <nav class="mod-pagination__btns" aria-label="Record pages">
        <?php if ($result['page'] > 1): ?>
          <a class="mod-page-btn" href="<?php echo e(b2_list_url($module, $listState + ['page' => $result['page'] - 1])); ?>">Previous</a>
        <?php else: ?>
          <span class="mod-page-btn is-disabled" aria-disabled="true">Previous</span>
        <?php endif; ?>
        <span class="mod-page-btn is-active" aria-current="page"><?php echo (int) $result['page']; ?> / <?php echo (int) $result['pages']; ?></span>
        <?php if ($result['page'] < $result['pages']): ?>
          <a class="mod-page-btn" href="<?php echo e(b2_list_url($module, $listState + ['page' => $result['page'] + 1])); ?>">Next</a>
        <?php else: ?>
          <span class="mod-page-btn is-disabled" aria-disabled="true">Next</span>
        <?php endif; ?>
      </nav>
    </div>
  </section>
</div>
