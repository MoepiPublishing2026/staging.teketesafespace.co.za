<?php

// Explicit opt-in only. Never boot Laravel or read application .env/config/data.
require dirname(__DIR__, 2).'/vendor/autoload.php';

$host = getenv('H8_MYSQL_HOST');
$database = getenv('H8_MYSQL_DATABASE');
if (getenv('H8_MYSQL_TEST') !== '1' || ! $host || ! $database || ! str_starts_with($database, 'h8_review_')) {
    throw new RuntimeException('Explicit disposable host and h8_review_ database required.');
}

$capsule = new Illuminate\Database\Capsule\Manager;
$capsule->addConnection([
    'driver' => 'mysql',
    'host' => $host,
    'port' => getenv('H8_MYSQL_PORT') ?: 3306,
    'database' => $database,
    'username' => getenv('H8_MYSQL_USERNAME') ?: 'root',
    'password' => getenv('H8_MYSQL_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
]);
$capsule->setAsGlobal();
$container = $capsule->getContainer();
$container->instance('db', $capsule->getDatabaseManager());
$container->bind('db.schema', fn () => $capsule->getConnection()->getSchemaBuilder());
Illuminate\Support\Facades\Facade::setFacadeApplication($container);
