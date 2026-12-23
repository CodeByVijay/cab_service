<?php

require_once __DIR__ . '/../admin-config.php';
require_once __DIR__ . '/../../../app/auth.php';
require_once __DIR__ . '/../../../app/data/b2-masters.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/view-helpers.php';

$module = b2_catalog()[$b2Module];
$permission = $module['permission'];
[$active_menu, $active_submenu] = explode('.', $permission, 2);
$admin = cab_require_admin($permission . '.view');
$actor = (int) $admin['id'];
$db = cab_pdo();

$isDocument = !empty($module['documents']);
$isAvailability = !empty($module['availability']);
$can = [];
foreach (['create', 'edit', 'archive', 'publish', 'upload', 'replace', 'download'] as $right) {
    $can[$right] = cab_admin_can($db, $actor, $permission . '.' . $right);
}
$canAdd = isset($module['add']) && $can[$isDocument ? 'upload' : 'create'];
$canEdit = $can[$isDocument ? 'replace' : 'edit'];
$canArchive = !$isDocument && !$isAvailability && $can['archive'];
$canChangeActivation = $canArchive;
if ($isAvailability) {
    $masterPermission = $module['table'] === 'vehicles' ? 'fleet.vehicle-master.archive' : 'drivers.driver-master.archive';
    $canChangeActivation = cab_admin_can($db, $actor, $masterPermission);
}

$id = b2_id($_GET['id'] ?? null);
$mode = $_GET['action'] ?? ($id !== null ? 'view' : 'list');
if (!empty($b2Form) && !isset($_GET['action'])) {
    $mode = isset($_GET['id']) ? 'edit' : 'add';
}
$record = $id === null ? null : b2_find($db, $module, $id);
if (!in_array($mode, ['list', 'view', 'add', 'edit'], true)
    || (isset($_GET['id']) && $id === null)
    || (in_array($mode, ['view', 'edit'], true) && ($id === null || $record === null))
    || ($mode === 'add' && $id !== null)) {
    http_response_code(404);
    $page_heading = 'Record Not Found';
    $breadcrumbs = [$module['title'], 'Record Not Found'];
    $extra_css = ['assets/css/modules.css'];
    require __DIR__ . '/../app-header.php';
    ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($module['page'])); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested record does not exist or the identifier is invalid.</p></div></section></div><?php
    require __DIR__ . '/../app-footer.php';
    exit;
}
if (($mode === 'add' && !$canAdd) || ($mode === 'edit' && !$canEdit)) {
    http_response_code(403);
    exit('Access denied.');
}

$choices = [];
$input = [];
foreach ($module['fields'] as $key => $field) {
    if ($field[1] === 'ref' && ($mode !== 'list' || in_array($key, $module['filters'], true))) {
        $choices[$key] = array_column(b2_choices($db, $field[3]), null, 'id');
    }
    $input[$key] = (string) ($record[$key] ?? $field[4] ?? '');
}

$error = '';
$flash = $_SESSION['b2_flash'][$b2Module] ?? '';
unset($_SESSION['b2_flash'][$b2Module]);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['operation'] ?? '';
    $isSave = $action === 'save' && ($mode === 'add' || $mode === 'edit');
    $isArchive = in_array($action, ['activate', 'deactivate', 'delete'], true) && $id !== null && $canArchive;
    $isImageRemoval = $action === 'remove-image' && $b2Module === 'vehicles' && $mode === 'edit' && $canEdit;
    if (!$isSave && !$isArchive && !$isImageRemoval) {
        http_response_code(403);
        exit('Access denied.');
    }
    if ($isSave) {
        foreach ($module['fields'] as $key => $field) {
            if ($field[1] !== 'readonly' && ($key !== 'published' || $can['publish'])) {
                $input[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            }
        }
    }
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Your form expired. Reload it and try again.';
    } else {
        try {
            $uploads = [];
            $values = [];
            if ($isSave) {
                $auditAction = $mode === 'add' ? ($isDocument ? 'upload' : 'create') : ($isDocument ? 'replace' : 'edit');
                foreach ($module['fields'] as $key => $field) {
                    if (in_array($field[1], ['readonly', 'file', 'document', 'photos'], true)
                        || ($key === 'published' && !$can['publish'])) {
                        continue;
                    }
                    $values[$key] = b2_validate_value($input[$key], $field, $choices[$key] ?? [], $record[$key] ?? null);
                }
                $oldStatus = $record['status'] ?? 'active';
                if (!$canChangeActivation && isset($values['status']) && $oldStatus !== $values['status']
                    && in_array('inactive', [$oldStatus, $values['status']], true)) {
                    http_response_code(403);
                    exit('Changing activation status requires archive permission.');
                }
                $values = b2_validate_record($b2Module, $values, $record);
                $uploads = b2_uploads($module, $record);
            } elseif ($isImageRemoval) {
                $auditAction = 'remove-image';
                $image = b2_id($_POST['image'] ?? null);
                if ($image === null) {
                    throw new DomainException('Select a valid photo.');
                }
                $values['image'] = $image;
            } else {
                $auditAction = $action;
                if ($action !== 'delete') {
                    $values['status'] = $action === 'activate' ? 'active' : 'inactive';
                }
            }
            $savedId = b2_write($db, $module, $id, $values, $uploads, $auditAction, $actor);
            $_SESSION['b2_flash'][$b2Module] = $isImageRemoval ? 'Photo removed.' : ($action === 'delete' ? 'Record deleted.' : 'Changes saved.');
            $destination = $isImageRemoval ? b2_record_url($module, 'edit', $savedId) : b2_list_url($module);
            header('Location: ' . $destination, true, 303);
            exit;
        } catch (DomainException $failure) {
            http_response_code(422);
            $error = $failure->getMessage();
        } catch (PDOException $failure) {
            $mysqlCode = (int) ($failure->errorInfo[1] ?? 0);
            http_response_code(409);
            if ($mysqlCode === 1062) {
                $error = 'A record with the same identifying details already exists.';
            } elseif ($mysqlCode === 1451 || $mysqlCode === 1452) {
                $error = 'A related record prevents this change. Check the selected records or deactivate this record instead.';
            } else {
                cab_auth_unavailable();
            }
        }
    }
}

$expiryLabels = ['valid' => 'Valid', 'expiring' => 'Expiring in 30 days', 'expired' => 'Expired', 'undated' => 'No expiry date'];
$filterOptions = [];
$filters = [];
foreach ($module['filters'] as $key) {
    $field = $module['fields'][$key] ?? ['Expiry', 'select', false, $expiryLabels];
    $options = $field[1] === 'ref' ? array_column($choices[$key] ?? [], 'label', 'id') : $field[3];
    $filterOptions[$key] = [$field[0], $options];
    $value = $_GET[$key] ?? '';
    $filters[$key] = is_string($value) && array_key_exists($value, $options) ? $value : '';
}
$search = $_GET['q'] ?? '';
$search = is_string($search) && mb_check_encoding($search, 'UTF-8') ? mb_substr(trim($search), 0, 120, 'UTF-8') : '';
$sort = in_array($_GET['sort'] ?? '', $module['columns'], true) ? $_GET['sort'] : $module['sort'];
if (in_array($sort, ['services'], true)) {
    $sort = $module['sort'];
}
$direction = ($_GET['dir'] ?? '') === 'desc' ? 'desc' : 'asc';
$size = b2_id($_GET['size'] ?? null) ?? 10;
$size = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
$keptFilters = array_filter($filters, static function ($value) { return $value !== ''; });
$listState = ['q' => $search, 'sort' => $sort, 'dir' => $direction, 'size' => $size] + $keptFilters;
if ($mode === 'list') {
    $result = b2_list($db, $module, $search, $filters, $sort, $direction, b2_id($_GET['page'] ?? null) ?? 1, $size);
    $counts = $isAvailability ? b2_availability_counts($db, $module) : [];
}
$images = $b2Module === 'vehicles' && $id !== null ? b2_vehicle_images($db, $id) : [];

$page_heading = $mode === 'add' ? $module['add'] : $module['title'];
$breadcrumbs = [$module['section'], $module['title']];
$extra_css = ['assets/css/modules.css'];
$extra_js = ['assets/js/modules.js'];
require __DIR__ . '/../app-header.php';
require __DIR__ . ($mode === 'list' ? '/list.php' : '/record.php');
require __DIR__ . '/../app-footer.php';
