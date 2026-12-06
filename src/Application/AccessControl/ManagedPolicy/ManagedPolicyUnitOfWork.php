<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\ManagedPolicy;

use Fight\Common\Application\Error\Exception\StateConflict;
use SensitiveParameter;

/**
 * Interface ManagedPolicyUnitOfWork
 *
 * Host transaction boundary for applying a complete managed policy.
 */
interface ManagedPolicyUnitOfWork
{
    /**
     * Runs one complete managed-policy apply and returns its committed result
     *
     * Run the callback in the owning transaction. From its first managed inventory read until commit,
     * concurrent applies against the same store must either be ordered with fresh reads or one must
     * roll back as a conflict. This guarantee covers empty inventories and inserts as well as existing
     * rows. All reads, writes and enabled audit evidence join the transaction. Return only after
     * confirmed commit, not after a savepoint or while an outer transaction can still roll back.
     *
     * @throws StateConflict When concurrent apply contention prevents a confirmed apply with known rollback
     */
    public function commitManagedPolicy(#[SensitiveParameter] callable $operation): mixed;
}
