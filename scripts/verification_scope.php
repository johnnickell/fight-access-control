<?php

declare(strict_types=1);

use Fight\Tooling\VerificationSelection;

if (
    $argc < 2 || $argc > 3 || preg_match('/^[0-9a-f]{40}$/D', $argv[1]) !== 1
    || ($argc === 3 && preg_match('/^[0-9a-f]{40}$/D', $argv[2]) !== 1)
) {
    fwrite(STDERR, "Usage: verification_scope.php BASE_OID [CANDIDATE_OID]\n");
    exit(2);
}

require getenv('FIGHT_PHP_TOOLING').'/bootstrap.php';

$head = $argv[2] ?? null;
$passes = ['planning', 'package'];
$records = '(?:tasks|tickets|epics)/(?:archive/)?[0-9]{5}-(?:TASK|TICKET|EPIC)';
$maps = 'wayfinder/(?:archive/maps/)?[a-z0-9-]+-map';
$decisions = 'wayfinder/tickets/(?:archive/)?WF-[0-9]{3}-[a-z0-9]+(?:-[a-z0-9]+)*';
$views = 'tasks/BOARD|(?:tickets|epics)/README|ROADMAP';
$pattern = '~^planning/(?:'.$records.'|'.$maps.'|'.$decisions.'|'.$views.')\.md$~D';
$planning = static fn (string $path): bool => preg_match($pattern, $path) === 1;
$report = VerificationSelection::report(
    $argv[1],
    $head,
    $passes,
    static fn (string $path): array => $planning($path) ? ['planning'] : $passes,
    $planning
);
if (
    $report['planning_only']
    && !VerificationSelection::whitespace($report['comparison_base'], $report['candidate'], $head === null)
) {
    fwrite(STDERR, "Planning whitespace failed.\n");
    exit(1);
}

echo json_encode($report, JSON_THROW_ON_ERROR), PHP_EOL;
