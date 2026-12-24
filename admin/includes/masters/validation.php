<?php

function b2_id($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function b2_read_upload(array $file, bool $document): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('The upload failed. Select the file again and check the hosting upload limit.');
    }
    $path = $file['tmp_name'];
    $size = filesize($path);
    if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
        throw new DomainException('Each uploaded file must be no larger than 2 MB.');
    }
    $extensions = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
    if ($document) {
        $extensions['application/pdf'] = ['pdf'];
    }
    $name = is_string($file['name'] ?? null) ? basename(str_replace('\\', '/', $file['name'])) : '';
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!isset($extensions[$type]) || !in_array($extension, $extensions[$type], true)) {
        throw new DomainException('Use JPG, PNG or WebP images, or PDF for documents.');
    }
    if ($type !== 'application/pdf') {
        $image = @getimagesize($path);
        if ($image === false || $image['mime'] !== $type || $image[0] > 8000 || $image[1] > 8000) {
            throw new DomainException('Select a valid image up to 8000 pixels on each side.');
        }
    }
    $data = file_get_contents($path);
    if ($data === false || strlen($data) !== $size) {
        throw new DomainException('The uploaded file could not be read.');
    }
    $cleanName = preg_replace('/[\x00-\x1F\x7F]/', '', $name);
    if ($cleanName === '' || !mb_check_encoding($cleanName, 'UTF-8')) {
        $cleanName = 'upload.' . $extension;
    }
    return ['name' => mb_substr($cleanName, 0, 180, 'UTF-8'), 'mime' => $type, 'data' => $data];
}

function b2_uploads(array $module, ?array $record): array
{
    $uploads = [];
    foreach ($module['fields'] as $key => $field) {
        if (!in_array($field[1], ['file', 'document', 'photos'], true)) {
            continue;
        }
        $file = $_FILES[$key] ?? [];
        if ($field[1] === 'photos') {
            $errors = $file['error'] ?? [];
            if (!is_array($errors) || count($errors) > 4) {
                throw new DomainException('You can upload up to four vehicle photos at a time.');
            }
            foreach ($errors as $index => $error) {
                if ($error !== UPLOAD_ERR_NO_FILE) {
                    $uploads[$key][] = b2_read_upload([
                        'name' => $file['name'][$index] ?? null, 'tmp_name' => $file['tmp_name'][$index] ?? null,
                        'error' => $error,
                    ], false);
                }
            }
        } elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploads[$key][] = b2_read_upload($file, $field[1] === 'document');
        } elseif ($field[2] && empty($record[$key])) {
            throw new DomainException($field[0] . ' is required.');
        }
    }
    return $uploads;
}

function b2_validate_value(string $value, array $field, array $choices, $previous)
{
    [$label, $type, $required] = $field;
    if ($type === 'checkbox') {
        return $value === '1' ? 1 : 0;
    }
    if ($value === '') {
        if ($required) {
            throw new DomainException($label . ' is required.');
        }
        return null;
    }
    if ($type === 'ref') {
        $id = b2_id($value);
        if ($id === null || !isset($choices[$id])
            || ($choices[$id]['status'] === 'inactive' && (string) $previous !== $value)) {
            throw new DomainException('Select a valid ' . strtolower($label) . '.');
        }
        return $id;
    }
    if ($type === 'select') {
        if (!array_key_exists($value, $field[3])) {
            throw new DomainException('Select a valid ' . strtolower($label) . '.');
        }
    } elseif ($type === 'date') {
        $date = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $value < '1000-01-01') {
            throw new DomainException($label . ' must be a valid date.');
        }
    } elseif ($type === 'int' || $type === 'decimal') {
        $pattern = $type === 'int' ? '/\A[0-9]{1,10}\z/' : '/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/';
        if (!preg_match($pattern, $value) || $value < $field[3][0] || $value > $field[3][1]) {
            throw new DomainException($label . ' is outside the allowed range.');
        }
    } else {
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $field[3]) {
            throw new DomainException($label . ' exceeds the allowed length.');
        }
        if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }
        if ($type === 'tel' && (!preg_match('/\A[+0-9(). -]+\z/', $value) || strlen(preg_replace('/\D/', '', $value)) < 7)) {
            throw new DomainException('Enter a valid phone number.');
        }
    }
    return $value;
}

function b2_validate_record(string $key, array $values, ?array $record): array
{
    if ($key === 'cities') {
        if ($record !== null && $record['kind'] !== $values['kind']) {
            throw new DomainException('City and place types cannot be changed after creation.');
        }
        if ($values['kind'] === 'city') {
            if ($values['region'] === null || $values['parent_city_id'] !== null) {
                throw new DomainException('Enter a state or region for a city and leave its parent city blank.');
            }
            $values['scope_key'] = 'city';
        } else {
            if ($values['parent_city_id'] === null) {
                throw new DomainException('Select the parent city for this place.');
            }
            $values['scope_key'] = 'city:' . $values['parent_city_id'];
            $values['region'] = '';
        }
    }
    if ($key === 'service-areas' && !array_sum(array_intersect_key($values, array_flip(['one_way', 'round_trip', 'local_cab', 'hourly_rental', 'airport'])))) {
        throw new DomainException('Select at least one service mode.');
    }
    if ($key === 'routes' && $values['from_location_id'] === $values['to_location_id']) {
        throw new DomainException('Select different locations for the origin and destination.');
    }
    if ($key === 'airports') {
        $values['code'] = strtoupper($values['code']);
        if (!preg_match('/\A[A-Z]{3}\z/', $values['code'])) {
            throw new DomainException('Enter a three-letter IATA code.');
        }
    }
    if ($key === 'vehicles' || $key === 'drivers') {
        $column = $key === 'vehicles' ? 'registration' : 'licence';
        $normalized = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $values[$column]));
        if (!preg_match('/\A[A-Za-z0-9 .\/-]+\z/', $values[$column]) || strlen($normalized) < 3) {
            throw new DomainException('Enter a valid registration or licence number.');
        }
        $values[$column . '_key'] = $normalized;
    }
    if (isset($values['issued_on'], $values['expires_on']) && $values['expires_on'] < $values['issued_on']) {
        throw new DomainException('The expiry date must be on or after the issue date.');
    }
    return $values;
}
