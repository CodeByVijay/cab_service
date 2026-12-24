<?php

function b2_list_url(array $module, array $params = []): string
{
    if (isset($module['tab'])) {
        $params['tab'] = $module['tab'];
    }
    return admin_page_url($module['page'] . ($params ? '?' . http_build_query($params) : ''));
}

function b2_record_url(array $module, string $action, ?int $id = null): string
{
    $params = ['action' => $action];
    if ($id !== null) {
        $params['id'] = $id;
    }
    if (isset($module['form']) && $action !== 'view') {
        return admin_page_url($module['form'] . '?' . http_build_query($params));
    }
    return b2_list_url($module, $params);
}

function b2_file_url(string $module, int $id, ?int $image = null): string
{
    return admin_page_url('record-file.php?' . http_build_query(['module' => $module, 'id' => $id, 'image' => $image]));
}

function b2_label(array $module, string $column): string
{
    $labels = ['route' => 'Route', 'services' => 'Services', 'expiry' => 'Expiry status'];
    return $module['fields'][$column][0] ?? $labels[$column];
}

function b2_value(array $module, array $row, string $column): string
{
    if ($column === 'route') {
        return $row['label_from_location_id'] . ' → ' . $row['label_to_location_id'];
    }
    if ($column === 'services') {
        $labels = [];
        foreach ($module['fields'] as $key => $field) {
            if ($field[1] === 'checkbox' && !empty($row[$key])) {
                $labels[] = $field[0];
            }
        }
        return implode(', ', $labels);
    }
    if ($column === 'expiry') {
        return ['valid' => 'Valid', 'expiring' => 'Expiring in 30 days', 'expired' => 'Expired', 'undated' => 'No expiry date'][$row['expiry']];
    }
    $field = $module['fields'][$column];
    $value = $row['label_' . $column] ?? $row[$column] ?? null;
    if ($value === null || $value === '') {
        return '—';
    }
    if ($field[1] === 'select') {
        return $field[3][$value] ?? (string) $value;
    }
    if ($field[1] === 'checkbox') {
        return $value ? 'Yes' : 'No';
    }
    return (string) $value;
}

function b2_tone(string $status): string
{
    $tones = [
        'active' => 'success', 'available' => 'success', 'valid' => 'success', '1' => 'success',
        'maintenance' => 'warning', 'on-leave' => 'warning', 'expiring' => 'warning', 'expired' => 'danger',
    ];
    return $tones[$status] ?? 'neutral';
}
