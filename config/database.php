<?php

function cab_database_config(): array
{
    static $config;
    if ($config === null) {
        $path = __DIR__ . '/database.local.php';
        if (!is_readable($path)) {
            throw new RuntimeException('Database configuration unavailable.');
        }

        $settings = require $path;
        if (!is_array($settings) || !isset(
            $settings['host'],
            $settings['port'],
            $settings['name'],
            $settings['user'],
            $settings['password'],
            $settings['charset']
        )) {
            throw new RuntimeException('Database configuration is incomplete.');
        }
        $config = $settings;
    }

    return $config;
}
