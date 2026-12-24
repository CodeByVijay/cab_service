<?php

require_once __DIR__ . '/../admin-config.php';
require_once __DIR__ . '/../../../app/auth.php';
require_once __DIR__ . '/../../../app/pricing-validation.php';
require_once __DIR__ . '/../masters/view-helpers.php';

$module = pricing_catalog($pricingKey);
$isFare = isset(pricing_modes()[$pricingKey]);
$active_menu = 'pricing';
$active_submenu = substr($module['permission'], strlen('pricing.'));
$admin = cab_require_admin($module['permission'] . '.view');
$actor = (int) $admin['id'];
$page_heading = $module['title'];
$breadcrumbs = ['Pricing & Packages', $page_heading];
$extra_css = ['assets/css/modules.css'];
$extra_js = ['assets/js/pricing.js'];
$page = $isFare ? 'fares.php' : ($pricingKey === 'charges' ? 'additional-charges.php' : 'discounts.php');
$base = $isFare ? ['type'=>$pricingKey] : [];

function pricing_page_url(string $page, array $base, array $params = []): string
{
    $query = $base + $params;
    return admin_page_url($page . ($query ? '?' . http_build_query($query) : ''));
}

try {
    $db = cab_pdo();
    $permission = $module['permission'];
    $canCreate = cab_admin_can($db, $actor, $permission . '.create');
    $canEdit = cab_admin_can($db, $actor, $permission . '.edit');
    $canArchive = cab_admin_can($db, $actor, $permission . '.archive');
    $canPublish = $pricingKey === 'charges' ? $canEdit : cab_admin_can($db, $actor, $permission . '.publish');
    $mode = $_GET['action'] ?? 'list';
    $invalidId = false;
    try {
        $id = pricing_id($_GET['id'] ?? null);
    } catch (DomainException $failure) {
        $id = null;
        $invalidId = true;
    }
    $record = (!$invalidId && $id !== null) ? pricing_find($db, $pricingKey, $id) : null;
    if ($invalidId || !in_array($mode, ['list','view','edit','add','preview'], true)
        || (in_array($mode, ['view','edit'], true) && ($id === null || $record === null))
        || (in_array($mode, ['list','add','preview'], true) && $id !== null)
        || ($mode === 'preview' && !$isFare)) {
        http_response_code(404);
        $page_heading = 'Record Not Found';
        $breadcrumbs = ['Pricing & Packages', $module['title'], 'Record Not Found'];
        require __DIR__ . '/../app-header.php';
        ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(pricing_page_url($page, $base)); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested record does not exist or the identifier is invalid.</p></div></section></div><?php
        require __DIR__ . '/../app-footer.php';
        exit;
    }
    if (($mode === 'add' && !$canCreate) || ($mode === 'edit' && !$canEdit)) {
        http_response_code(403);
        exit('Access denied.');
    }

    $error = '';
    $input = [];
    $estimate = null;
    $flash = $_SESSION['b3_flash'][$pricingKey] ?? '';
    unset($_SESSION['b3_flash'][$pricingKey]);
    $timezone = cab_business_timezone();
    $currency = strtoupper((string) ($site['currency_code'] ?? ''));
    $fields = $mode === 'preview' ? pricing_preview_fields($pricingKey) : $module['fields'];
    $choices = [];
    foreach ($fields as $field => $definition) {
        if ($definition[1] === 'ref' && ($mode !== 'list' || in_array($field, $module['columns'], true) || in_array($field, $module['filters'], true))) {
            $choices[$field] = array_column(pricing_options($db, $definition[3]), null, 'id');
        }
        $input[$field] = (string) ($record[$field] ?? $definition[4] ?? '');
        if ($field==='weekday_mask' && $record) {
            $days=[];
            for ($day=1;$day<=7;$day++) {if ((int)$record['weekday_mask'] & (1 << ($day-1))) {$days[]=$day;}}
            $input[$field]=implode(',',$days);
        }
        if ($definition[1] === 'time') {
            $input[$field] = substr($input[$field], 0, 5);
        }
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $operation = $_POST['operation'] ?? '';
        $save = $operation === 'save' && in_array($mode, ['add','edit'], true);
        $preview = $operation === 'estimate' && $mode === 'preview';
        $publish = $operation === 'activate' && $mode === 'view' && $canPublish;
        $archive = in_array($operation, ['deactivate','delete'], true) && $mode === 'view' && $canArchive;
        if (!$save && !$preview && !$publish && !$archive) {
            http_response_code(403);
            exit('Access denied.');
        }
        if ($save || $preview) {
            foreach ($fields as $field => $definition) {
                $input[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
            }
        }
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $error = 'Your form expired. Reload the page and try again.';
        } else {
            try {
                if ($preview) {
                    $db->beginTransaction();
                    try {
                        $estimate = pricing_calculate($db, $input + ['service'=>$pricingKey], $currency, $timezone);
                        $db->commit();
                    } catch (Throwable $failure) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        throw $failure;
                    }
                } else {
                    if ($save) {
                        // Publishing and archiving are explicit actions, separate from ordinary editing.
                        $values = pricing_validate_config($db, $pricingKey, array_replace($input, ['status'=>$record['status'] ?? 'inactive']), $record ?? []);
                    } elseif ($operation === 'delete') {
                        $values = [];
                    } else {
                        $values = ['status'=>$publish ? 'active' : 'inactive'];
                    }
                    pricing_write($db, $pricingKey, $id, $values, $save ? ($id === null ? 'create' : 'update') : $operation, $actor, $canPublish);
                    $_SESSION['b3_flash'][$pricingKey] = $operation === 'delete' ? 'Pricing record deleted.' : 'Pricing changes saved.';
                    header('Location: ' . pricing_page_url($page, $base), true, 303);
                    exit;
                }
            } catch (DomainException $failure) {
                http_response_code(422);
                $error = $failure->getMessage();
            } catch (PDOException $failure) {
                $code = (int) ($failure->errorInfo[1] ?? 0);
                if ($code === 1062) {
                    http_response_code(409);
                    $error = 'This coupon code already exists.';
                } elseif (in_array($code, [1451,1452], true)) {
                    http_response_code(409);
                    $error = 'A related record prevents this change. Deactivate referenced records instead of deleting them.';
                } else {
                    throw $failure;
                }
            }
        }
    }

    if ($mode === 'list') {
        $filters = $isFare ? ['service'=>$pricingKey] : [];
        $filterState = [];
        foreach ($module['filters'] as $field) {
            $options = $module['fields'][$field][1] === 'ref'
                ? array_column($choices[$field], 'label', 'id') : $module['fields'][$field][3];
            $raw = $_GET[$field] ?? '';
            $value = is_string($raw) && array_key_exists($raw, $options) ? $raw : '';
            $filters[$field] = $value;
            $filterState[$field] = [$options, $value];
        }
        $raw = $_GET['q'] ?? '';
        $search = is_string($raw) && mb_check_encoding($raw, 'UTF-8') ? mb_substr(trim($raw), 0, 120, 'UTF-8') : '';
        $sort = in_array($_GET['sort'] ?? '', $module['columns'], true) ? $_GET['sort'] : 'name';
        $direction = ($_GET['dir'] ?? '') === 'desc' ? 'desc' : 'asc';
        $size = (int) ($_GET['size'] ?? 10);
        $size = in_array($size, [10,25,50,100], true) ? $size : 10;
        $current = max(1, (int) ($_GET['page'] ?? 1));
        $module['sort'] = 'name';
        $result = b2_list($db, $module, $search, $filters, $sort, $direction, $current, $size);
        if ($isFare) {
            // Scope the dashboard totals to this pricing menu.
            $totals = pricing_status_totals($db, $pricingKey);
        }
        $listState = ['q'=>$search, 'sort'=>$sort, 'dir'=>$direction, 'size'=>$size];
        foreach ($filterState as $field => $entry) {
            $listState[$field] = $entry[1];
        }
    }
} catch (DomainException $failure) {
    http_response_code(400);
    exit(e($failure->getMessage()));
} catch (Throwable $failure) {
    cab_auth_unavailable();
}

require __DIR__ . '/../app-header.php';
require __DIR__ . '/view.php';
require __DIR__ . '/../app-footer.php';
