<?php

declare(strict_types=1);

namespace Fight\AccessControl\Tooling\Planning;

/** Presents the checkout as it will look after archive moves and link repair, without writing it. */
final readonly class PlanningSnapshot
{
    private array $sources;

    public function __construct(private array $moves = [], private array $changes = [])
    {
        $this->sources = array_flip($moves);
    }

    public function read(string $path): string
    {
        return $this->changes[$path] ?? Files::read($this->sources[$path] ?? $path);
    }

    public function isFile(string $path): bool
    {
        return isset($this->sources[$path]) || (!isset($this->moves[$path]) && is_file($path));
    }

    public function records(string $directory, string $suffix, bool $archived): array
    {
        if (!$archived) {
            return array_diff(glob("$directory/*$suffix") ?: [], array_keys($this->moves));
        }

        return $this->markdown("$directory/archive", $suffix);
    }

    public function markdown(string $directory, string $suffix = '.md'): array
    {
        $paths = array_diff(Files::markdown($directory, $suffix), array_keys($this->moves));
        foreach ($this->moves as $destination) {
            if (str_starts_with($destination, "$directory/") && str_ends_with($destination, $suffix)) {
                $paths[] = $destination;
            }
        }

        sort($paths, SORT_STRING);

        return $paths;
    }
}
