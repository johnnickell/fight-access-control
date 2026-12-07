<?php

declare(strict_types=1);

namespace Fight\AccessControl\Tooling\Planning;

/** Reports required checkout paths to the runtime selector before any mutation. */
final class WritePaths
{
    public static function emit(string $root, array $changes, array $moves = []): void
    {
        $paths = [];
        foreach ($moves as $source => $destination) {
            // Keep both sides of a rename under one bind mount.
            $paths[dirname($source)] = 'M';
            $directory = dirname($destination);
            while (!is_dir($directory)) {
                $directory = dirname($directory);
            }

            $paths[$directory] ??= 'D';
        }

        $sources = array_flip($moves);
        foreach (array_keys($changes) as $path) {
            $paths[$sources[$path] ?? $path] = 'F';
        }

        foreach ($paths as $path => $kind) {
            echo $kind, Files::relative($root, $path), "\0";
        }

        // Selected records must not be individually bound; rename needs access to their directory entries.
        foreach (array_keys($moves) as $path) {
            echo 'S', Files::relative($root, $path), "\0";
        }
    }
}
