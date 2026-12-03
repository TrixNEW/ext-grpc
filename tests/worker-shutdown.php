<?php

declare(strict_types=1);

use pmmp\thread\Thread;

if (!extension_loaded('grpc') || !extension_loaded('pmmpthread')) {
    throw new RuntimeException('This test requires gRPC and pmmpthread');
}

const WORKERS = 4;

final class GrpcWorker extends Thread {
    public function run(): void {}
}

if (($argv[1] ?? '') === '--worker') {
    for ($i = 0; $i < WORKERS; ++$i) {
        $worker = new GrpcWorker();
        if (!$worker->start(0) || !$worker->join()) {
            throw new RuntimeException('Could not start and join a PHP worker');
        }
    }
    exit;
}

$ini = php_ini_loaded_file();
if ($ini === false) throw new RuntimeException('Load gRPC and pmmpthread from a PHP ini file');

$env = getenv();
$env['GRPC_VERBOSITY'] = 'DEBUG';
$env['GRPC_TRACE'] = 'api';
$process = proc_open([PHP_BINARY, '-c', $ini, __FILE__, '--worker'], [2 => ['pipe', 'w']], $pipes, null, $env);
if ($process === false) throw new RuntimeException('Could not start the worker subprocess');
$trace = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$exit = proc_close($process);
$shutdowns = substr_count($trace, 'grpc_shutdown(void)');
if ($exit !== 0 || $shutdowns !== WORKERS + 1) {
    throw new RuntimeException("Expected one gRPC shutdown per worker and one for the main thread, got $shutdowns (exit $exit)");
}
echo "gRPC worker shutdown passed\n";
