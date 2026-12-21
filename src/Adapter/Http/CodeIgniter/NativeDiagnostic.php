<?php

declare(strict_types=1);

namespace Fight\AccessControl\Adapter\Http\CodeIgniter;

use RuntimeException;

/**
 * Class NativeDiagnostic
 *
 * A native record without an original Throwable, not a recovered routing exception.
 * The bounded, uninterpolated message remains private input to the redaction owner.
 */
final class NativeDiagnostic extends RuntimeException
{
    /**
     * Constructs NativeDiagnostic
     *
     * @phpstan-param array<string, string> $nativeContext
     */
    public function __construct(
        private readonly ?string $nativeMessage,
        private readonly array $nativeContext = []
    ) {
        parent::__construct('CodeIgniter native diagnostic.');
    }

    /**
     * Returns the uninterpolated native message for diagnostic redaction
     */
    public function getNativeMessage(): ?string
    {
        return $this->nativeMessage;
    }

    /**
     * Returns the native context for diagnostic redaction
     *
     * @phpstan-return array<string, string>
     */
    public function getNativeContext(): array
    {
        return $this->nativeContext;
    }
}
