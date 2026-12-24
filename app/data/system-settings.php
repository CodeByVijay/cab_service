<?php
/**
 * Data/Model functions for Booking Settings and Integration Settings.
 * Reuses existing company_settings table. No external API calls are made here.
 */

function settings_booking_defaults(): array
{
    return [
        'services' => [
            'one-way'    => true,
            'round-trip' => true,
            'in-city'    => true,
            'hourly'     => true,
            'airport'    => true,
        ],
        'time_rules' => [
            'min_advance_minutes'     => 120,
            'max_future_days'         => 90,
            'same_day_enabled'        => true,
            'same_day_notice_minutes' => 120,
        ],
        'customer_fields' => [
            'name'                 => 'required',
            'mobile'               => 'required',
            'email'                => 'optional',
            'pickup_address'       => 'required',
            'drop_address'         => 'required',
            'passengers'           => 'required',
            'luggage'              => 'optional',
            'special_instructions' => 'optional',
        ],
        'modification' => [
            'modification_enabled' => true,
            'reschedule_enabled'   => true,
            'min_notice_minutes'   => 240,
        ],
        'tracking' => [
            'mobile_reference_enabled' => true,
            'direct_link_enabled'      => true,
            'mobile_otp_enabled'       => false,
        ],
    ];
}

function settings_integration_defaults(): array
{
    return [
        'google_maps' => [
            'enabled'              => false,
            'browser_api_key'      => '',
            'autocomplete_enabled' => false,
            'distance_enabled'     => false,
            'duration_enabled'     => false,
            'country_restriction'  => 'IN',
        ],
        'distance' => [
            'google_maps_enabled'       => false,
            'configured_routes_enabled' => true,
            'manual_entry_enabled'      => true,
        ],
    ];
}

function settings_load(PDO $db, string $code, array $defaults): array
{
    try {
        $stmt = $db->prepare('SELECT details FROM company_settings WHERE code = ?');
        $stmt->execute([$code]);
        $raw = $stmt->fetchColumn();
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }
        $merged = $defaults;
        foreach ($defaults as $section => $sectionDefaults) {
            if (isset($decoded[$section]) && is_array($decoded[$section])) {
                $merged[$section] = array_merge($sectionDefaults, $decoded[$section]);
            }
        }
        return $merged;
    } catch (PDOException $e) {
        return $defaults;
    }
}

function settings_store(PDO $db, string $code, array $data, int $actorId, string $activityAction): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = $db->prepare('INSERT INTO company_settings (code, details) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE details = VALUES(details)');
    $stmt->execute([$code, $json]);
    cab_record_activity($db, $actorId, $activityAction, 'success');
}

function settings_booking_save(PDO $db, array $input, int $actorId): void
{
    $serviceKeys = ['one-way', 'round-trip', 'in-city', 'hourly', 'airport'];
    $services = [];
    $anyEnabled = false;
    foreach ($serviceKeys as $key) {
        $enabled = !empty($input['services'][$key]);
        $services[$key] = $enabled;
        if ($enabled) {
            $anyEnabled = true;
        }
    }
    if (!$anyEnabled) {
        throw new DomainException('At least one cab booking service must remain enabled.');
    }

    $timeInput = is_array($input['time_rules'] ?? null) ? $input['time_rules'] : [];
    $minAdvance = (int) ($timeInput['min_advance_minutes'] ?? 0);
    $maxDays = (int) ($timeInput['max_future_days'] ?? 90);
    $sameDay = !empty($timeInput['same_day_enabled']);
    $sameDayNotice = $sameDay ? (int) ($timeInput['same_day_notice_minutes'] ?? 0) : 0;

    if ($minAdvance < 0 || $minAdvance > 10080) {
        throw new DomainException('Minimum advance booking time must be between 0 and 10,080 minutes.');
    }
    if ($maxDays < 1 || $maxDays > 365) {
        throw new DomainException('Maximum future booking days must be between 1 and 365.');
    }
    if ($sameDay && ($sameDayNotice < 0 || $sameDayNotice > 1440)) {
        throw new DomainException('Same-day minimum notice must be between 0 and 1,440 minutes.');
    }

    // Essential fields (name, mobile, pickup_address) remain locked to required for security & operations.
    $cfInput = is_array($input['customer_fields'] ?? null) ? $input['customer_fields'] : [];
    $lockedRequired = ['name', 'mobile', 'pickup_address'];
    $configurable = ['email', 'drop_address', 'passengers', 'luggage', 'special_instructions'];
    $customerFields = [];
    foreach ($lockedRequired as $field) {
        $customerFields[$field] = 'required';
    }
    foreach ($configurable as $field) {
        $customerFields[$field] = ($cfInput[$field] ?? 'optional') === 'required' ? 'required' : 'optional';
    }

    $modInput = is_array($input['modification'] ?? null) ? $input['modification'] : [];
    $modEnabled = !empty($modInput['modification_enabled']);
    $rescheduleEnabled = $modEnabled && !empty($modInput['reschedule_enabled']);
    $modNotice = ($modEnabled || $rescheduleEnabled) ? (int) ($modInput['min_notice_minutes'] ?? 0) : 0;
    if (($modEnabled || $rescheduleEnabled) && ($modNotice < 0 || $modNotice > 10080)) {
        throw new DomainException('Modification notice period must be between 0 and 10,080 minutes.');
    }

    $trackInput = is_array($input['tracking'] ?? null) ? $input['tracking'] : [];
    $trackMobileRef = !empty($trackInput['mobile_reference_enabled']);
    $trackDirectLink = !empty($trackInput['direct_link_enabled']);
    $trackOtp = !empty($trackInput['mobile_otp_enabled']);
    if (!$trackMobileRef && !$trackDirectLink) {
        throw new DomainException('Keep at least Mobile Number + Booking Reference or Secure Direct Tracking Link enabled. OTP is not operational yet.');
    }

    $data = [
        'services' => $services,
        'time_rules' => [
            'min_advance_minutes'     => $minAdvance,
            'max_future_days'         => $maxDays,
            'same_day_enabled'        => $sameDay,
            'same_day_notice_minutes' => $sameDayNotice,
        ],
        'customer_fields' => $customerFields,
        'modification' => [
            'modification_enabled' => $modEnabled,
            'reschedule_enabled'   => $rescheduleEnabled,
            'min_notice_minutes'   => $modNotice,
        ],
        'tracking' => [
            'mobile_reference_enabled' => $trackMobileRef,
            'direct_link_enabled'      => $trackDirectLink,
            'mobile_otp_enabled'       => $trackOtp,
        ],
    ];
    settings_store($db, 'booking-settings', $data, $actorId, 'settings.booking-settings.edit');
}

function settings_integration_save(PDO $db, array $input, array $existing, int $actorId): void
{
    $mapsInput = is_array($input['google_maps'] ?? null) ? $input['google_maps'] : [];
    $distInput = is_array($input['distance'] ?? null) ? $input['distance'] : [];

    $mapsEnabled = !empty($mapsInput['enabled']);
    $removeBrowserKey = !empty($mapsInput['remove_browser_api_key']);
    $browserKey = (string) ($existing['google_maps']['browser_api_key'] ?? '');
    if ($removeBrowserKey) {
        $browserKey = '';
    } elseif (isset($mapsInput['browser_api_key']) && is_string($mapsInput['browser_api_key']) && trim($mapsInput['browser_api_key']) !== '') {
        $browserKey = mb_substr(trim($mapsInput['browser_api_key']), 0, 120, 'UTF-8');
    }

    $country = strtoupper(trim((string) ($mapsInput['country_restriction'] ?? 'IN')));
    if ($country !== '' && !preg_match('/\A[A-Z]{2}\z/', $country)) {
        throw new DomainException('Country restriction must be a 2-letter ISO code (e.g. IN).');
    }

    $autocomplete = $mapsEnabled && !empty($mapsInput['autocomplete_enabled']);
    $distanceCalc = $mapsEnabled && !empty($mapsInput['distance_enabled']);
    $durationCalc = $mapsEnabled && !empty($mapsInput['duration_enabled']);

    $distGoogle = $mapsEnabled && $distanceCalc && !empty($distInput['google_maps_enabled']);
    $distRoutes = !empty($distInput['configured_routes_enabled']);
    $distManual = !empty($distInput['manual_entry_enabled']);

    if (!$distRoutes && !$distManual && !$distGoogle) {
        throw new DomainException('At least one distance calculation source must remain enabled.');
    }

    // Note: Private server-side API credentials are intentionally NOT persisted here
    // until Codex implements encrypted/environment-backed secret storage in E4.
    $data = [
        'google_maps' => [
            'enabled'              => $mapsEnabled,
            'browser_api_key'      => $browserKey,
            'autocomplete_enabled' => $autocomplete,
            'distance_enabled'     => $distanceCalc,
            'duration_enabled'     => $durationCalc,
            'country_restriction'  => $country,
        ],
        'distance' => [
            'google_maps_enabled'       => $distGoogle,
            'configured_routes_enabled' => $distRoutes,
            'manual_entry_enabled'      => $distManual,
        ],
    ];
    settings_store($db, 'integrations', $data, $actorId, 'settings.integration-settings.edit');
}
