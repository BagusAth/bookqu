<?php

declare(strict_types=1);

/*
 * Writes the database login of the running configuration to the given MySQL client file and prints the database name,
 * so backup.sh and restore-check.sh never show a password on a command line.
 */

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = config('database.connections.'.config('database.default'));
$lines = ['[client]'];
foreach (['user' => 'username', 'password' => 'password', 'host' => 'host', 'port' => 'port'] as $option => $key) {
    $lines[] = $option.'="'.addcslashes((string) $database[$key], '\\"').'"';
}

if (! isset($argv[1]) || file_put_contents($argv[1], implode("\n", $lines)."\n") === false) {
    fwrite(STDERR, "The client file could not be written.\n");
    exit(1);
}

echo $database['database'];
