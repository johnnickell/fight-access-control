<?php

declare(strict_types=1);

use function Fight\AccessControl\Tooling\ReleaseDocs\validate;

require __DIR__.'/ReleaseDocs/metadata.php';

if ($argc === 2 && in_array($argv[1], ['-h', '--help'], true)) {
    echo "usage: check_release_docs.php [-h] version\n\nRead-only release metadata preflight.\n";
    exit(0);
}

$headingOnly = $argc === 3 && $argv[1] === '--heading';
if ($argc !== 2 && !$headingOnly) {
    fwrite(STDERR, "usage: check_release_docs.php [-h] version\n");
    exit(2);
}

$version = $argv[$headingOnly ? 2 : 1];
$output = $headingOnly ? STDERR : STDOUT;
$errors = validate(dirname(__DIR__), $version, $heading);
if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite($output, "release docs: $error\n");
    }

    exit(3);
}

fwrite($output, "Release documentation is consistent for v$version; publication is not verified.\n");
if ($headingOnly) {
    echo "$heading\n";
}
