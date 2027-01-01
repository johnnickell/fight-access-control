<?php

declare(strict_types=1);

use Fight\AccessControl\Tooling\BuildCache;

// Bootstrap still works before the development autoloader exists.
require __DIR__.'/BuildEvidence.php';
require __DIR__.'/BuildCache.php';

set_error_handler(static function (int $severity, string $message): never {
    throw new RuntimeException($message);
});
try {
    umask(0077);
    // This is the verified host evidence worker. Compose admits package PHP separately.
    exit(BuildCache::run(getcwd(), array_slice($argv, 1)));
} catch (Throwable $throwable) {
    fwrite(STDERR, 'Build incomplete: '.$throwable->getMessage()."\n");
    exit(1);
}
