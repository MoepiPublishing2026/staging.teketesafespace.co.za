<?php

require __DIR__.'/mysql-bootstrap.php';

$direction = $argv[1] ?? '';
if (! in_array($direction, ['up', 'down'], true)) {
    throw new RuntimeException('Specify up or down.');
}
$migration = require dirname(__DIR__, 2).'/database/migrations/2026_11_17_000000_add_report_scope_to_users_table.php';
$migration->$direction();
