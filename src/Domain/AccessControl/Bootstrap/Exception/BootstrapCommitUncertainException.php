<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap\Exception;

use Fight\AccessControl\Domain\AccessControl\User\UserId;
use RuntimeException;

/**
 * Class BootstrapCommitUncertainException
 */
final class BootstrapCommitUncertainException extends RuntimeException
{
    /**
     * Constructs BootstrapCommitUncertainException
     */
    public function __construct(public readonly UserId $userId)
    {
        parent::__construct('Bootstrap may have committed; inspect the original attempt before any retry.');
    }
}
