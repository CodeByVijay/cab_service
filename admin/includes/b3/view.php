<?php
function pricing_display(array $module, array $choices, array $row, string $field): string
{
    $value = $row[$field] ?? null;
    if ($value === null || $value === '') {
        return '—';
    }
    $definition = $module['fields'][$field];
    if ($definition[1] === 'ref') {
        $choice = $choices[$field][$value] ?? null;
        return $choice === null ? (string) $value : $choice['label'] . ($choice['status'] !== 'active' ? ' (inactive)' : '');
    }
    return b2_value($module, $row, $field);
}

function pricing_choice_attrs(string $field, string $label): string
{
    if ($field === 'airport_id') {
        $parts = explode(' · ', $label);
        if (count($parts) >= 2) {
            return ' data-airport-code="' . e(trim(end($parts))) . '"';
        }
    } elseif ($field === 'terminal_id') {
        $parts = explode(' · ', $label);
        if (count($parts) >= 2) {
            return ' data-airport-code="' . e(trim($parts[0])) . '"';
        }
    } elseif ($field === 'fare_rule_id') {
        $parts = explode(' · ', $label);
        if (count($parts) >= 3) {
            $service = trim(array_pop($parts));
            $category = trim(array_pop($parts));
            return ' data-rule-service="' . e($service) . '" data-rule-category="' . e($category) . '"';
        }
    }
    return '';
}

function pricing_form_groups(string $pricingKey, string $mode, array $fields): array
{
    if ($mode === 'preview') {
        if ($pricingKey === 'airport') {
            $raw = [
                ['Trip & Vehicle', 'Select vehicle category, pickup time and transfer direction.', ['category_id', 'pickup_at', 'direction']],
                ['Airport & Location', 'Choose the airport, optional terminal and city/location scope.', ['airport_id', 'terminal_id', 'location_id']],
                ['Distance, Duration & Offer', 'Provide estimated usage to preview distance-based or extra charges.', ['distance_km', 'duration_minutes', 'waiting_minutes', 'coupon']],
            ];
        } elseif ($pricingKey === 'hourly') {
            $raw = [
                ['Package & Vehicle', 'Select the hourly package, vehicle category and pickup time.', ['category_id', 'package_id', 'pickup_at']],
                ['Service Area / Location', 'Pick either a location or a service area for scope matching.', ['location_id', 'area_id']],
                ['Estimated Usage & Offer', 'Supply expected distance and duration to estimate overages.', ['distance_km', 'duration_minutes', 'waiting_minutes', 'coupon']],
            ];
        } elseif ($pricingKey === 'round-trip') {
            $raw = [
                ['Trip & Vehicle', 'Round trips require pickup, return time and total itinerary distance for distance-based rules.', ['category_id', 'pickup_at', 'return_at']],
                ['Route', 'Choose different pickup and destination locations.', ['pickup_id', 'drop_id']],
                ['Distance, Waiting & Offer', 'Enter total round-trip distance in kilometres and optional coupon.', ['distance_km', 'waiting_minutes', 'coupon']],
            ];
        } else {
            $raw = [
                ['Trip & Vehicle', 'Select vehicle category and scheduled pickup time.', ['category_id', 'pickup_at']],
                ['Locations', 'Choose the applicable route or city/service-area scope.', ['pickup_id', 'drop_id', 'location_id', 'area_id']],
                ['Distance, Duration & Offer', 'Optional distance falls back to configured directed routes when available.', ['distance_km', 'duration_minutes', 'waiting_minutes', 'coupon']],
            ];
        }
    } elseif ($pricingKey === 'charges') {
        $raw = [
            ['Basic Details', 'Identify the charge with a clear name and unique lowercase code.', ['name', 'code']],
            ['Calculation & Treatment', 'Choose how this charge is computed and whether it is included in the estimate.', ['kind', 'billing', 'amount', 'night_from', 'night_to']],
            ['Applicability', 'Limit to a service, category, or at most one location, route or fare rule.', ['service', 'category_id', 'location_id', 'route_id', 'fare_rule_id']],
            ['Validity', 'Define the inclusive effective dates for this charge.', ['starts_on', 'ends_on']],
        ];
    } elseif ($pricingKey === 'discounts') {
        $raw = [
            ['Basic Details', 'Leave the coupon code blank to create an automatic offer.', ['name', 'coupon']],
            ['Discount Configuration', 'Configure fixed or percentage discount rules and caps.', ['kind', 'amount', 'minimum_fare', 'maximum_discount', 'usage_limit']],
            ['Applicability', 'Restrict to a service, category, location or directed route.', ['service', 'category_id', 'location_id', 'route_id']],
            ['Validity', 'Define the inclusive effective dates for this offer.', ['starts_on', 'ends_on']],
        ];
    } elseif ($pricingKey === 'one-way') {
        $raw = [
            ['Basic Details', 'Name this fare rule and assign a vehicle category.', ['name', 'category_id']],
            ['Route & Locations', 'Pickup and destination must be different active locations.', ['pickup_id', 'drop_id']],
            ['Fare Configuration', 'Choose fixed or distance-based pricing. Only relevant fields are submitted.', ['method', 'base_amount', 'km_rate', 'min_km', 'min_fare', 'included_km', 'extra_km_rate']],
            ['Validity', 'Effective date range for this rule.', ['starts_on', 'ends_on']],
        ];
    } elseif ($pricingKey === 'round-trip') {
        $raw = [
            ['Basic Details', 'Name this round-trip fare rule and assign a vehicle category.', ['name', 'category_id']],
            ['Route & Locations', 'Pickup and destination must be different active locations.', ['pickup_id', 'drop_id']],
            ['Fare Configuration', 'Choose fixed or distance-based pricing. Only relevant fields are submitted.', ['method', 'base_amount', 'km_rate', 'min_km', 'min_fare', 'included_km', 'extra_km_rate']],
            ['Billing Basis & Driver Allowances', 'Billing basis is mandatory with no automatic default.', ['day_basis', 'min_daily_km', 'daily_allowance', 'overnight_rate']],
            ['Validity', 'Effective date range for this rule.', ['starts_on', 'ends_on']],
        ];
    } elseif ($pricingKey === 'in-city') {
        $raw = [
            ['Basic Details', 'Name this in-city fare rule and assign a vehicle category.', ['name', 'category_id']],
            ['Location & Service Area', 'Select either a location or a service area (not both).', ['location_id', 'area_id']],
            ['Fare Configuration', 'Choose fixed or distance-based pricing and waiting rate.', ['method', 'base_amount', 'km_rate', 'min_km', 'min_fare', 'included_km', 'extra_km_rate', 'waiting_hour_rate']],
            ['Validity', 'Effective date range for this rule.', ['starts_on', 'ends_on']],
        ];
    } elseif ($pricingKey === 'hourly') {
        $raw = [
            ['Basic Details', 'Name this rental package and assign a vehicle category.', ['name', 'category_id']],
            ['Location & Service Area', 'Select either a location or a service area (not both).', ['location_id', 'area_id']],
            ['Package Configuration', 'Define included duration, included distance, package fare and overage rates.', ['base_amount', 'included_minutes', 'included_km', 'extra_hour_rate', 'extra_km_rate']],
            ['Validity', 'Effective date range for this package.', ['starts_on', 'ends_on']],
        ];
    } else {
        $raw = [
            ['Basic Details', 'Name this airport transfer fare rule and assign a vehicle category.', ['name', 'category_id']],
            ['Airport & Transfer Scope', 'Select the airport, direction, optional terminal and city/location.', ['location_id', 'airport_id', 'terminal_id', 'direction']],
            ['Fare Configuration', 'Choose fixed or distance-based pricing. Only relevant fields are submitted.', ['method', 'base_amount', 'km_rate', 'min_km', 'min_fare', 'included_km', 'extra_km_rate']],
            ['Validity', 'Effective date range for this rule.', ['starts_on', 'ends_on']],
        ];
    }

    $groups = [];
    $assigned = [];
    foreach ($raw as $entry) {
        $groupFields = [];
        foreach ($entry[2] as $field) {
            if (isset($fields[$field]) && $field !== 'status') {
                $groupFields[] = $field;
                $assigned[$field] = true;
            }
        }
        if ($groupFields) {
            $groups[] = ['title' => $entry[0], 'sub' => $entry[1], 'fields' => $groupFields];
        }
    }
    $extra = [];
    foreach ($fields as $field => $def) {
        if ($field !== 'status' && !isset($assigned[$field])) {
            $extra[] = $field;
        }
    }
    if ($extra) {
        $groups[] = ['title' => 'Additional Fields', 'sub' => '', 'fields' => $extra];
    }
    return $groups;
}

function pricing_field_meta(string $pricingKey, string $field, string $mode, string $currency): array
{
    $meta = ['placeholder' => '', 'help' => '', 'prefix' => '', 'suffix' => '', 'radio' => false, 'span2' => false];
    if ($field === 'name') {
        $meta['placeholder'] = $pricingKey === 'hourly' ? 'e.g. 8 hr / 80 km Local' : ($pricingKey === 'charges' ? 'e.g. Night Pickup Charge' : ($pricingKey === 'discounts' ? 'e.g. Festive Flat Offer' : 'e.g. City Sedan Standard'));
    } elseif ($field === 'code') {
        $meta['placeholder'] = 'e.g. night, toll, parking';
        $meta['help'] = 'Lowercase letters, digits, hyphens or underscores. Use "night" for time-window charges.';
    } elseif ($field === 'coupon') {
        $meta['placeholder'] = $mode === 'preview' ? 'Optional coupon code' : 'Blank for automatic offer';
        $meta['help'] = $mode === 'preview' ? 'Leave blank to test automatic offers only.' : 'Letters, digits, hyphens or underscores (saved uppercase).';
    } elseif (in_array($field, ['base_amount', 'km_rate', 'min_fare', 'extra_km_rate', 'extra_hour_rate', 'daily_allowance', 'overnight_rate', 'waiting_hour_rate', 'minimum_fare', 'maximum_discount'], true)) {
        $meta['prefix'] = $currency;
        $meta['placeholder'] = '0.00';
    } elseif ($field === 'amount') {
        $meta['prefix'] = $currency;
        $meta['placeholder'] = '0.00';
    } elseif (in_array($field, ['min_km', 'included_km', 'min_daily_km', 'distance_km'], true)) {
        $meta['suffix'] = 'km';
        $meta['placeholder'] = '0.00';
    } elseif (in_array($field, ['included_minutes', 'duration_minutes', 'waiting_minutes'], true)) {
        $meta['suffix'] = 'min';
        $meta['placeholder'] = $field === 'included_minutes' ? 'e.g. 480' : 'e.g. 60';
    } elseif ($field === 'usage_limit') {
        $meta['placeholder'] = 'Optional limit';
        $meta['help'] = 'Enforced when booking is integrated.';
    }

    if ($mode !== 'preview') {
        if ($field === 'method' || $field === 'direction') {
            $meta['radio'] = true;
            $meta['span2'] = true;
        } elseif ($field === 'day_basis') {
            $meta['radio'] = true;
            $meta['span2'] = true;
            $meta['help'] = 'Required. No automatic default is applied.';
        } elseif ($pricingKey === 'discounts' && $field === 'kind') {
            $meta['radio'] = true;
        } elseif ($field === 'extra_km_rate' && $pricingKey !== 'hourly') {
            $meta['help'] = 'Applies to distance above included/minimum km on fixed fares.';
        } elseif ($field === 'km_rate') {
            $meta['help'] = 'Must be greater than 0 for distance-based fares.';
        } elseif ($field === 'night_from' || $field === 'night_to') {
            $meta['help'] = '24-hour local time. Both times required and must differ.';
        } elseif ($field === 'terminal_id') {
            $meta['help'] = 'Leave blank for airport-level pricing.';
        } elseif ($field === 'ends_on') {
            $meta['help'] = 'Optional inclusive end date.';
        } elseif ($field === 'area_id') {
            $meta['help'] = 'Choose either location or service area.';
        }
    } else {
        if ($field === 'distance_km' && $pricingKey === 'round-trip') {
            $meta['help'] = 'Enter total itinerary distance for both directions.';
        } elseif ($field === 'distance_km') {
            $meta['help'] = 'Leave blank to use an active configured route if available.';
        } elseif ($field === 'terminal_id') {
            $meta['help'] = 'Optional. Filtered by the selected airport.';
        }
    }
    return $meta;
}

$listUrl = pricing_page_url($page, $base);
$createLabel = $isFare ? ($pricingKey === 'hourly' ? 'Package' : 'Fare Rule') : ($pricingKey === 'charges' ? 'Charge' : 'Offer');
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
      <p class="mod-head__sub"><?php echo e($currency); ?> · <?php echo e($timezone->getName()); ?></p>
    </div>
    <div class="mod-head__actions">
      <?php if ($mode !== 'list'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($listUrl); ?>"><i data-lucide="arrow-left" aria-hidden="true"></i><span>Back to list</span></a><?php endif; ?>
      <?php if ($mode === 'list' && $isFare): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'preview'])); ?>"><i data-lucide="calculator" aria-hidden="true"></i><span>Preview Fare</span></a><?php endif; ?>
      <?php if ($mode === 'list' && $canCreate): ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'add'])); ?>"><i data-lucide="plus" aria-hidden="true"></i><span>Add <?php echo e($createLabel); ?></span></a><?php endif; ?>
    </div>
  </div>

  <?php if ($isFare): ?>
    <nav class="adm-tabs" aria-label="Fare types">
      <?php foreach (pricing_modes() as $key => [$title]): ?><a class="adm-tab<?php echo $key === $pricingKey ? ' is-active' : ''; ?>" href="<?php echo e(pricing_page_url($page, ['type'=>$key])); ?>"<?php if ($key === $pricingKey): ?> aria-current="page"<?php endif; ?>><?php echo e($title); ?></a><?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if ($flash !== ''): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>

  <?php if ($mode === 'list'): ?>
    <?php if ($isFare): ?>
      <div class="mod-stats">
        <div class="mod-stat mod-stat--success"><span class="mod-stat__label">Active rules</span><strong class="mod-stat__value"><?php echo (int) ($totals['active'] ?? 0); ?></strong></div>
        <div class="mod-stat mod-stat--warning"><span class="mod-stat__label">Inactive rules</span><strong class="mod-stat__value"><?php echo (int) ($totals['inactive'] ?? 0); ?></strong></div>
      </div>
    <?php endif; ?>

    <section class="adm-card">
      <form method="get" action="<?php echo e(admin_page_url($page)); ?>">
        <?php foreach ($base as $name => $value): ?><input type="hidden" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>"><?php endforeach; ?>
        <div class="mod-toolbar">
          <div class="mod-search">
            <i data-lucide="search" aria-hidden="true"></i>
            <input type="search" id="pricing-search-q" class="pricing-search-input" name="q" value="<?php echo e($search); ?>" maxlength="120" aria-label="Search pricing" placeholder="Search pricing...">
            <?php if ($search !== ''): ?>
              <a class="pricing-search-clear" href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, ['q'=>'']))); ?>" aria-label="Clear search">&times;</a>
            <?php endif; ?>
          </div>
          <div class="mod-filters">
            <?php foreach ($filterState as $field => [$options, $value]): ?>
              <select name="<?php echo e($field); ?>" class="mod-select" aria-label="<?php echo e($fields[$field][0]); ?>">
                <option value="">All <?php echo e($fields[$field][0]); ?></option>
                <?php foreach ($options as $option => $label): ?><option value="<?php echo e((string) $option); ?>" <?php echo (string) $option === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option><?php endforeach; ?>
              </select>
            <?php endforeach; ?>
            <select name="sort" class="mod-select" aria-label="Sort by">
              <?php foreach ($module['columns'] as $field): ?><option value="<?php echo e($field); ?>" <?php echo $sort === $field ? 'selected' : ''; ?>><?php echo e($fields[$field][0]); ?></option><?php endforeach; ?>
            </select>
            <select name="dir" class="mod-select" aria-label="Sort direction">
              <option value="asc" <?php echo $direction === 'asc' ? 'selected' : ''; ?>>Ascending</option>
              <option value="desc" <?php echo $direction === 'desc' ? 'selected' : ''; ?>>Descending</option>
            </select>
            <div class="mod-page-size">
              <select name="size" aria-label="Rows per page">
                <?php foreach ([10,25,50,100] as $option): ?><option value="<?php echo $option; ?>" <?php echo $option === $size ? 'selected' : ''; ?>><?php echo $option; ?> / page</option><?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--soft adm-btn--sm">Apply</button>
          </div>
        </div>
      </form>

      <?php $activeFilters = array_filter($filterState, static function ($entry) { return $entry[1] !== ''; }); ?>
      <?php if ($search !== '' || $activeFilters): ?>
        <div class="mod-active-filters">
          <?php if ($search !== ''): ?>
            <span class="mod-chip">Search: <?php echo e($search); ?> <a href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, ['q'=>'']))); ?>" aria-label="Remove search filter">&times;</a></span>
          <?php endif; ?>
          <?php foreach ($activeFilters as $field => [$options, $value]): ?>
            <span class="mod-chip"><?php echo e($fields[$field][0] . ': ' . ($options[$value] ?? $value)); ?> <a href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, [$field=>'']))); ?>" aria-label="Remove <?php echo e($fields[$field][0]); ?> filter">&times;</a></span>
          <?php endforeach; ?>
          <a class="mod-clear-all" href="<?php echo e(pricing_page_url($page, $base, ['size'=>$size])); ?>">Clear search and filters</a>
        </div>
      <?php endif; ?>

      <?php if (!$result['rows']): ?>
        <div class="mod-empty">
          <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="inbox"></i></span>
          <strong>No pricing records found</strong>
          <span><?php echo ($search !== '' || $activeFilters) ? 'Try clearing your search or filters.' : 'Add a record to begin configuring pricing.'; ?></span>
        </div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap"><table class="adm-table">
          <thead><tr>
            <?php foreach ($module['columns'] as $field): ?>
              <th scope="col" class="b2-sort-th"<?php if ($sort === $field): ?> aria-sort="<?php echo $direction === 'asc' ? 'ascending' : 'descending'; ?>" data-sort-dir="<?php echo e($direction); ?>"<?php endif; ?>>
                <a class="b2-sort-link" href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, ['sort'=>$field,'dir'=>$sort === $field && $direction === 'asc' ? 'desc' : 'asc']))); ?>"><?php echo e($fields[$field][0]); ?></a>
              </th>
            <?php endforeach; ?><th scope="col">Actions</th>
          </tr></thead>
          <tbody>
            <?php foreach ($result['rows'] as $row): ?>
              <tr data-pricing-record="<?php echo (int) $row['id']; ?>">
                <?php foreach ($module['columns'] as $field): ?><td>
                  <?php if ($field === 'status'): ?><span class="adm-badge adm-badge--<?php echo e(b2_tone($row['status'])); ?>"><?php echo e(pricing_display($module, $choices, $row, $field)); ?></span>
                  <?php else: ?><?php echo e(pricing_display($module, $choices, $row, $field)); ?><?php endif; ?>
                </td><?php endforeach; ?>
                <td>
                  <div class="mod-row-actions">
                    <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'view','id'=>$row['id']])); ?>">View</a>
                    <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'edit','id'=>$row['id']])); ?>">Edit</a><?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>

        <div class="mod-mobile-view">
          <?php foreach ($result['rows'] as $row): ?>
            <article class="mod-record-card" data-pricing-record="<?php echo (int) $row['id']; ?>">
              <div class="mod-record-card__top">
                <div class="mod-record-card__title"><?php echo e($row['name']); ?></div>
                <span class="adm-badge adm-badge--<?php echo e(b2_tone($row['status'])); ?>"><?php echo e(pricing_display($module, $choices, $row, 'status')); ?></span>
              </div>
              <div class="mod-record-card__grid">
                <?php foreach ($module['columns'] as $field): if (in_array($field, ['name','status'], true)) { continue; } ?>
                  <div><span><?php echo e($fields[$field][0]); ?></span><strong><?php echo e(pricing_display($module, $choices, $row, $field)); ?></strong></div>
                <?php endforeach; ?>
              </div>
              <div class="mod-record-card__actions">
                <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'view','id'=>$row['id']])); ?>">View</a>
                <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'edit','id'=>$row['id']])); ?>">Edit</a><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="mod-pagination">
        <span><?php echo $result['total'] ? (($result['page'] - 1) * $size + 1) . '–' . min($result['page'] * $size, $result['total']) . ' of ' : ''; ?><?php echo $result['total']; ?> records</span>
        <nav class="mod-pagination__btns" aria-label="Pricing pages">
          <?php if ($result['page'] > 1): ?>
            <a class="mod-page-btn" href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, ['page'=>$result['page'] - 1]))); ?>">Previous</a>
          <?php else: ?>
            <span class="mod-page-btn is-disabled" aria-disabled="true">Previous</span>
          <?php endif; ?>
          <span class="mod-page-btn is-active" aria-current="page"><?php echo $result['page']; ?> / <?php echo $result['pages']; ?></span>
          <?php if ($result['page'] < $result['pages']): ?>
            <a class="mod-page-btn" href="<?php echo e(pricing_page_url($page, $base, array_replace($listState, ['page'=>$result['page'] + 1]))); ?>">Next</a>
          <?php else: ?>
            <span class="mod-page-btn is-disabled" aria-disabled="true">Next</span>
          <?php endif; ?>
        </nav>
      </div>
    </section>

  <?php elseif ($mode === 'view'): ?>
    <?php $viewGroups = pricing_form_groups($pricingKey, 'view', $fields); ?>
    <section class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title"><?php echo e($record['name']); ?></h2>
          <p class="adm-card__subtitle"><?php echo e($page_heading); ?> · #<?php echo (int) $id; ?></p>
        </div>
        <span class="adm-badge adm-badge--<?php echo e(b2_tone($record['status'])); ?>"><?php echo e(pricing_display($module, $choices, $record, 'status')); ?></span>
      </div>
      <div class="adm-card__body mod-stack">
        <?php foreach ($viewGroups as $group): ?>
          <div class="pricing-section">
            <div class="pricing-section__head">
              <h3 class="pricing-section__title"><?php echo e($group['title']); ?></h3>
            </div>
            <dl class="mod-kv-grid">
              <?php foreach ($group['fields'] as $field): ?>
                <div class="mod-kv">
                  <dt><span><?php echo e($fields[$field][0]); ?></span></dt>
                  <dd><strong><?php echo e(pricing_display($module, $choices, $record, $field)); ?></strong></dd>
                </div>
              <?php endforeach; ?>
            </dl>
          </div>
        <?php endforeach; ?>

        <div class="mod-form-actions pricing-view-actions">
          <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(pricing_page_url($page, $base, ['action'=>'edit','id'=>$id])); ?>"><i data-lucide="pencil" aria-hidden="true"></i><span>Edit</span></a><?php endif; ?>
          <form method="post" action="<?php echo e(pricing_page_url($page, $base, ['action'=>'view','id'=>$id])); ?>">
            <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
            <?php if ($record['status'] === 'inactive' && $canPublish): ?><button class="adm-btn adm-btn--primary adm-btn--sm" type="submit" name="operation" value="activate">Activate</button><?php endif; ?>
            <?php if ($record['status'] === 'active' && $canArchive): ?><button class="adm-btn adm-btn--ghost adm-btn--sm" type="submit" name="operation" value="deactivate">Deactivate</button><?php endif; ?>
            <?php if ($record['status'] === 'inactive' && $canArchive): ?>
              <details class="pricing-delete-confirm">
                <summary class="adm-btn adm-btn--ghost adm-btn--sm">Delete inactive record</summary>
                <button class="adm-btn adm-btn--ghost adm-btn--sm" type="submit" name="operation" value="delete">Confirm deletion</button>
              </details>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </section>

  <?php else: ?>
    <?php $groups = pricing_form_groups($pricingKey, $mode, $fields); ?>
    <form class="adm-card" id="pricing-pricing-form" data-pricing-form data-pricing-key="<?php echo e($pricingKey); ?>" data-pricing-mode="<?php echo e($mode); ?>" data-pricing-currency="<?php echo e($currency); ?>" method="post" action="<?php echo e(pricing_page_url($page, $base, ['action'=>$mode] + ($id === null ? [] : ['id'=>$id]))); ?>" novalidate>
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title"><?php echo $mode === 'preview' ? 'Fare Calculation Preview' : ($mode === 'add' ? 'Create ' . e($createLabel) : 'Edit ' . e($createLabel)); ?></h2>
          <p class="adm-card__subtitle">
            <?php if ($mode === 'add'): ?>
              Fields marked with <span class="mod-req">*</span> are required. New pricing starts inactive until you activate it.
            <?php elseif ($mode === 'preview'): ?>
              Calculated by the server-side pricing engine. Estimate only — no booking or coupon redemption is recorded.
            <?php else: ?>
              Fields marked with <span class="mod-req">*</span> are required. Changes are saved directly to the database.
            <?php endif; ?>
          </p>
        </div>
        <?php if ($mode === 'add'): ?>
          <span class="adm-badge adm-badge--info">New Record</span>
        <?php elseif ($mode === 'edit'): ?>
          <span class="adm-badge adm-badge--<?php echo e(b2_tone($record['status'] ?? 'inactive')); ?>">Editing #<?php echo (int) $id; ?></span>
        <?php else: ?>
          <span class="adm-badge adm-badge--neutral">Estimate Only</span>
        <?php endif; ?>
      </div>

      <div class="adm-card__body mod-stack">
        <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <?php foreach ($groups as $group): ?>
          <div class="pricing-section">
            <div class="pricing-section__head">
              <h3 class="pricing-section__title"><?php echo e($group['title']); ?></h3>
              <?php if ($group['sub'] !== ''): ?><p class="pricing-section__sub"><?php echo e($group['sub']); ?></p><?php endif; ?>
            </div>
            <div class="mod-form-grid mod-form-grid--3">
              <?php foreach ($group['fields'] as $field):
                $definition = $fields[$field];
                [$label, $type, $required] = $definition;
                $meta = pricing_field_meta($pricingKey, $field, $mode, $currency);
                $fieldId = 'pricing-' . $field;
              ?>
                <div class="adm-field<?php echo $meta['span2'] ? ' mod-span-2' : ''; ?>" data-pricing-field="<?php echo e($field); ?>" data-pricing-required="<?php echo $required ? '1' : '0'; ?>">
                  <?php if ($meta['radio'] && $type === 'select'): ?>
                    <span class="adm-label" id="<?php echo e($fieldId); ?>-label"><?php echo e($label); ?><?php if ($required): ?> <span class="mod-req" aria-hidden="true">*</span><?php endif; ?></span>
                    <div class="vc-radio-group pricing-radio-group" role="radiogroup" aria-labelledby="<?php echo e($fieldId); ?>-label">
                      <?php foreach ($definition[3] as $option => $text):
                        $optId = $fieldId . '-' . preg_replace('/[^a-z0-9_-]/i', '-', (string) $option);
                      ?>
                        <label class="vc-radio-pill" for="<?php echo e($optId); ?>">
                          <input id="<?php echo e($optId); ?>" type="radio" name="<?php echo e($field); ?>" value="<?php echo e((string) $option); ?>" <?php echo $input[$field] === (string) $option ? 'checked' : ''; ?> <?php echo $required ? 'required' : ''; ?>>
                          <span><?php echo e($text); ?></span>
                        </label>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <label class="adm-label" for="<?php echo e($fieldId); ?>"><?php echo e($label); ?><?php if ($required): ?> <span class="mod-req" aria-hidden="true">*</span><?php endif; ?></label>
                    <?php if ($type === 'select' || $type === 'ref'): ?>
                      <select id="<?php echo e($fieldId); ?>" class="adm-input" name="<?php echo e($field); ?>" <?php echo $type === 'ref' ? 'data-searchable="true"' : ''; ?> <?php echo $required ? 'required' : ''; ?>>
                        <option value="">Select <?php echo e(strtolower($label)); ?></option>
                        <?php if ($type === 'ref'): ?>
                          <?php foreach ($choices[$field] as $option => $choice):
                            if ($choice['status'] !== 'active' && (string) $option !== (string) ($record[$field] ?? '')) { continue; }
                          ?>
                            <option value="<?php echo (int) $option; ?>"<?php echo pricing_choice_attrs($field, $choice['label']); ?> <?php echo (string) $option === $input[$field] ? 'selected' : ''; ?>><?php echo e($choice['label'] . ($choice['status'] === 'active' ? '' : ' (inactive)')); ?></option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <?php foreach ($definition[3] as $option => $text): ?>
                            <option value="<?php echo e((string) $option); ?>" <?php echo $input[$field] === (string) $option ? 'selected' : ''; ?>><?php echo e($text); ?></option>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </select>
                    <?php else: ?>
                      <?php
                        $inputType = in_array($type, ['int', 'decimal'], true) ? 'number' : $type;
                        $hasPrefix = $meta['prefix'] !== '';
                        $hasSuffix = $meta['suffix'] !== '';
                      ?>
                      <?php if ($hasPrefix || $hasSuffix): ?>
                        <div class="pricing-input-group<?php echo $hasPrefix ? ' pricing-input-group--prefix' : ''; ?><?php echo $hasSuffix ? ' pricing-input-group--suffix' : ''; ?>">
                          <?php if ($hasPrefix): ?><span class="pricing-input-group__addon pricing-input-group__addon--prefix" data-pricing-addon-for="<?php echo e($field); ?>"><?php echo e($meta['prefix']); ?></span><?php endif; ?>
                          <input id="<?php echo e($fieldId); ?>" class="adm-input" name="<?php echo e($field); ?>"
                                 type="<?php echo e($inputType); ?>"
                                 value="<?php echo e($input[$field]); ?>"
                                 placeholder="<?php echo e($meta['placeholder']); ?>"
                                 <?php echo $required ? 'required' : ''; ?>
                                 <?php if (in_array($type, ['int', 'decimal'], true)): ?>min="0" step="<?php echo $type === 'int' ? '1' : '0.01'; ?>"<?php endif; ?>
                                 <?php if ($type === 'text'): ?>maxlength="<?php echo (int) $definition[3]; ?>"<?php endif; ?>>
                          <?php if ($hasSuffix): ?><span class="pricing-input-group__addon pricing-input-group__addon--suffix" data-pricing-addon-for="<?php echo e($field); ?>"><?php echo e($meta['suffix']); ?></span><?php endif; ?>
                        </div>
                      <?php else: ?>
                        <input id="<?php echo e($fieldId); ?>" class="adm-input" name="<?php echo e($field); ?>"
                               type="<?php echo e($inputType); ?>"
                               value="<?php echo e($input[$field]); ?>"
                               placeholder="<?php echo e($meta['placeholder']); ?>"
                               <?php echo $required ? 'required' : ''; ?>
                               <?php if (in_array($type, ['int', 'decimal'], true)): ?>min="0" step="<?php echo $type === 'int' ? '1' : '0.01'; ?>"<?php endif; ?>
                               <?php if ($type === 'text'): ?>maxlength="<?php echo (int) $definition[3]; ?>"<?php endif; ?>>
                      <?php endif; ?>
                    <?php endif; ?>
                  <?php endif; ?>
                  <?php if ($meta['help'] !== ''): ?><span class="adm-help"><?php echo e($meta['help']); ?></span><?php endif; ?>
                  <span class="pricing-field-error" data-pricing-error-for="<?php echo e($field); ?>" hidden></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="mod-form-actions">
          <a class="adm-btn adm-btn--ghost" href="<?php echo e($listUrl); ?>">Cancel</a>
          <button type="submit" class="adm-btn adm-btn--primary" id="pricing-submit-btn" name="operation" value="<?php echo $mode === 'preview' ? 'estimate' : 'save'; ?>">
            <?php echo $mode === 'preview' ? 'Calculate Estimate' : ($mode === 'add' ? 'Create ' . e($createLabel) : 'Save Changes'); ?>
          </button>
        </div>
      </div>
    </form>

    <?php if ($estimate !== null): ?>
      <?php if (!$estimate['available']): ?>
        <div class="adm-alert adm-alert--warning" role="status">
          <strong>Fare unavailable:</strong> <?php echo e($estimate['reason']); ?>
        </div>
      <?php else: ?>
        <section class="adm-card" aria-label="Fare calculation breakdown">
          <div class="adm-card__body mod-stack">
            <div class="pricing-estimate-hero">
              <div>
                <span class="pricing-estimate-hero__label">Estimated Payable (Not Final Invoice)</span>
                <strong class="pricing-estimate-hero__amount"><?php echo e($estimate['currency'] . ' ' . $estimate['payable']); ?></strong>
              </div>
              <div class="pricing-estimate-hero__meta">
                <div>Matched: <strong><?php echo e($estimate['rule']['name']); ?></strong> (#<?php echo (int) $estimate['rule']['id']; ?>, <?php echo e($estimate['rule']['method']); ?>)</div>
                <div><?php echo e($estimate['pickup_date'] . ' · ' . $estimate['timezone']); ?></div>
              </div>
            </div>

            <div class="mod-kv-grid">
              <div class="mod-kv"><span>Distance / Billable km</span><strong><?php echo e(($estimate['distance_km'] ?? 'Unavailable') . ' / ' . ($estimate['billable_km'] ?? 'Unavailable')); ?></strong></div>
              <div class="mod-kv"><span>Distance source</span><strong><?php echo e(['unavailable'=>'Unavailable','supplied-estimate'=>'Supplied estimate','configured-directed-route'=>'Configured directed route'][$estimate['distance_source']]); ?></strong></div>
              <div class="mod-kv"><span>Included km / hours</span><strong><?php echo e($estimate['included_km'] . ' km / ' . $estimate['included_hours'] . ' hrs'); ?></strong></div>
              <div class="mod-kv"><span>Trip minutes / billed days</span><strong><?php echo e(($estimate['trip_minutes'] ?? 'Unavailable') . ' / ' . $estimate['trip_days']); ?></strong></div>
            </div>

            <div class="pricing-breakdown">
              <div class="pricing-breakdown__row">
                <span>Base fare</span>
                <strong><?php echo e($estimate['currency'] . ' ' . $estimate['base_fare']); ?></strong>
              </div>
              <?php foreach ($estimate['charges'] as $line): ?>
                <div class="pricing-breakdown__row">
                  <span><?php echo e($line['name']); ?></span>
                  <strong><?php echo e($line['amount'] === null ? 'Included' : $estimate['currency'] . ' ' . $line['amount']); ?></strong>
                </div>
              <?php endforeach; ?>
              <div class="pricing-breakdown__row pricing-breakdown__row--sub">
                <span>Subtotal</span>
                <strong><?php echo e($estimate['currency'] . ' ' . $estimate['subtotal']); ?></strong>
              </div>
              <div class="pricing-breakdown__row">
                <span>Discount<?php echo $estimate['discount'] === null ? '' : ' (' . e($estimate['discount']['name']) . ')'; ?></span>
                <strong><?php echo $estimate['discount'] === null ? 'None' : '-' . e($estimate['currency'] . ' ' . $estimate['discount']['amount']); ?></strong>
              </div>
              <div class="pricing-breakdown__row pricing-breakdown__row--total">
                <span>Estimated payable</span>
                <strong><?php echo e($estimate['currency'] . ' ' . $estimate['payable']); ?></strong>
              </div>
            </div>

            <?php if ($estimate['separate_charges']): ?>
              <div class="pricing-separate-box">
                <h3>Separate or After-Trip Charges (Not Included Above)</h3>
                <div class="pricing-breakdown">
                  <?php foreach ($estimate['separate_charges'] as $line): ?>
                    <div class="pricing-breakdown__row">
                      <span><?php echo e($line['name']); ?> · <?php echo e($line['treatment'] === 'after-trip' ? 'After trip' : 'Pay separately'); ?></span>
                      <strong><?php echo e($line['amount'] === null ? 'Amount pending' : $estimate['currency'] . ' ' . $line['amount']); ?></strong>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php foreach ($estimate['warnings'] as $warning): ?>
              <div class="adm-alert adm-alert--info" role="status"><?php echo e($warning); ?></div>
            <?php endforeach; ?>
            <p class="adm-help">Estimate only. Final payable amount may differ based on actual distance, duration, waiting time, tolls, taxes and separate charges. No booking or coupon redemption was recorded.</p>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>
