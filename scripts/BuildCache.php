<?php

declare(strict_types=1);

namespace Fight\AccessControl\Tooling;

use stdClass;
use Throwable;

final class BuildCache
{
    // Receipts from before the PHP 8.5.14 floor cannot prove a gate ran under it.
    private const int SCHEMA = 3;
    private const string READY = '/var/build.ready.d';

    public static function run(string $root, array $arguments): int
    {
        $configuration = BuildEvidence::read($root.'/etc/local-tooling.json');
        BuildEvidence::require(
            array_diff($arguments, ['--force', ...($configuration->build_options ?? [])]) === [],
            'Usage: ./bin/build [--force]'
        );
        $cache = $root.'/var/build.json';
        $force = in_array('--force', $arguments, true);
        if ($force) {
            self::invalidate($root, $cache);
        }

        $evidence = new BuildEvidence($root, $configuration->outputs ?? [], getenv('FIGHT_BUILD_OUTPUT_ROOT') ?: null);
        $planning = $evidence->planning();
        self::notify('PLAN');
        $tracked = self::receive();
        BuildEvidence::require($planning === $evidence->planning(), 'Planning changed during validation');
        $source = self::fingerprint($evidence, $tracked);
        $reason = $force ? 'Explicit --force' : 'No qualifying successful receipt';
        if (!$force && $source !== null && is_file($cache)) {
            try {
                $original = self::reusable($root, $cache, $source, $evidence);
                self::notify('RECHECK');
                $tracked = self::receive();
                BuildEvidence::require(
                    $source === self::source($evidence, $tracked),
                    'Inputs changed during reuse checks'
                );
                BuildEvidence::require($planning === $evidence->planning(), 'Planning changed during reuse checks');
                self::notify('HIT '.$original);

                return 0;
            } catch (Throwable $error) {
                $reason = $error->getMessage();
            }
        }

        self::invalidate($root, $cache);
        self::notify('MISS '.$reason);
        if (!empty($configuration->build_prepare)) {
            $source = self::fingerprint($evidence, self::receive(), true);
        }

        self::recordGate($root, $cache, $configuration, $evidence, $planning, $source, $reason);

        return 0;
    }

    private static function reusable(string $root, string $cache, string $source, BuildEvidence $evidence): string
    {
        $ready = $root.self::READY;
        BuildEvidence::require(is_dir($ready) && !is_link($ready), 'Host did not complete the original build');
        $pointer = BuildEvidence::read($cache);
        $original = $root.'/'.$pointer->receipt;
        $resolved = realpath($original);
        BuildEvidence::require(
            $resolved !== false && str_starts_with($resolved, $root.'/.runs/build/'),
            'Invalid receipt path'
        );
        $receipt = BuildEvidence::read($original);
        BuildEvidence::require(
            $pointer->schema === self::SCHEMA && $receipt->schema === self::SCHEMA
                && $receipt->exit === 0 && $receipt->verification_exit === 0,
            'Invalid original receipt'
        );
        BuildEvidence::require($pointer->receipt_sha256 === BuildEvidence::tree($original), 'Original receipt changed');
        BuildEvidence::require($receipt->source === $source, 'Source/dependencies/instructions changed');
        BuildEvidence::require(
            BuildEvidence::digest($receipt->outputs) === BuildEvidence::digest($evidence->artifacts()),
            'Generated artifacts changed or missing'
        );
        BuildEvidence::require(
            $receipt->log_sha256 === BuildEvidence::tree(dirname($original).'/build.log'),
            'Original evidence changed'
        );

        return $original;
    }

    private static function recordGate(
        string $root,
        string $cache,
        stdClass $configuration,
        BuildEvidence $evidence,
        string $planning,
        ?string $source,
        string $reason
    ): void {
        BuildEvidence::require(
            !is_link($root.'/.runs') && !is_link($root.'/.runs/build'),
            'Refusing aliased build evidence'
        );
        $run = '.runs/build/'.gmdate('Ymd\THis\Z').'-'.getmypid().'-'.bin2hex(random_bytes(4));
        mkdir($root.'/'.$run, 0700, true);
        $receiptPath = $root.'/'.$run.'/receipt.json';
        $receipt = [
            'schema'     => self::SCHEMA,
            'command'    => $configuration->gate,
            'started'    => microtime(true),
            'exit'       => null,
            'cache_miss' => $reason
        ];
        BuildEvidence::write($receiptPath, $receipt);
        self::notify('GATE '.$run.'/build.log');
        $result = self::receive();
        $status = $result->status;
        $receipt['exit'] = $status;
        $receipt['finished'] = microtime(true);
        $cacheable = $status === 0 && $source !== null;
        if ($result->log_exit !== 0 || $cacheable) {
            try {
                BuildEvidence::require($result->log_exit === 0, 'Could not save the complete gate log');
                BuildEvidence::require(
                    $source === self::source($evidence, $result->tracked),
                    'Build inputs changed during execution; no cache published'
                );
                BuildEvidence::require(
                    $planning === $evidence->planning(),
                    'Planning changed during execution; no cache published'
                );
                $receipt['source'] = $source;
                $receipt['outputs'] = $evidence->artifacts();
                $receipt['log_sha256'] = BuildEvidence::tree($root.'/'.$run.'/build.log');
            } catch (Throwable $error) {
                $receipt['verification_error'] = $error->getMessage();
                fwrite(STDERR, 'Build verification incomplete: '.$error->getMessage()."\n");
                $cacheable = false;
                $status = $status === 0 ? 1 : $status;
            }
        }

        $receipt['verification_exit'] = $status;
        $receipt['cacheable'] = $cacheable;
        BuildEvidence::write($receiptPath, $receipt);
        if ($cacheable) {
            BuildEvidence::write($cache, [
                'schema'         => self::SCHEMA,
                'receipt'        => $run.'/receipt.json',
                'receipt_sha256' => BuildEvidence::tree($receiptPath)
            ]);
        }

        self::notify('RECEIPT '.$status.' '.($cacheable ? 'yes' : 'no'));
    }

    private static function notify(string $message): void
    {
        fwrite(STDOUT, $message."\n");
        fflush(STDOUT);
    }

    private static function receive(): mixed
    {
        $value = fgets(STDIN);
        BuildEvidence::require($value !== false, 'Host build ended before reporting its result');

        return json_decode($value, flags: JSON_THROW_ON_ERROR);
    }

    private static function invalidate(string $root, string $cache): void
    {
        clearstatcache(true);
        $ready = $root.self::READY;
        if (file_exists($ready) || is_link($ready)) {
            rmdir($ready);
        }
        if (file_exists($cache) || is_link($cache)) {
            unlink($cache);
        }
    }

    private static function source(BuildEvidence $evidence, ?array $tracked): string
    {
        BuildEvidence::require($tracked !== null, 'Git input snapshot unavailable');

        return $evidence->source($tracked);
    }

    private static function fingerprint(BuildEvidence $evidence, ?array $tracked, bool $prepared = false): ?string
    {
        try {
            return self::source($evidence, $tracked);
        } catch (Throwable $throwable) {
            $when = $prepared ? ' after preparation' : '';
            $next = $prepared ? '' : '; executing full gate';
            fwrite(STDERR, 'Build cache unavailable'.$when.': '.$throwable->getMessage().$next."\n");

            return null;
        }
    }
}
