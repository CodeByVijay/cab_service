<?php

require_once __DIR__ . '/../../config/database.php';

function cab_pdo(): PDO
{
    static $connection;
    if ($connection === null) {
        $config = cab_database_config();
        $connection = new PDO(
            'mysql:host=' . $config['host'] . ';port=' . $config['port']
                . ';dbname=' . $config['name'] . ';charset=' . $config['charset'],
            $config['user'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
            ]
        );
    }

    return $connection;
}
