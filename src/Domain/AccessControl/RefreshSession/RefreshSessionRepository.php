<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\RefreshSession;

use DateTimeImmutable;
use Exception;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Repository\Pagination;
use Fight\Common\Domain\Repository\ResultSet;

/**
 * Interface RefreshSessionRepository
 *
 * Provides authoritative refresh-session persistence.
 *
 * A digest may identify at most one stored session across current credentials and retained used history,
 * including history retained for sessions that are no longer usable.
 */
interface RefreshSessionRepository
{
    /**
     * Retrieves a refresh session by its stable identifier
     *
     * @throws Exception When an error occurs
     */
    public function getById(RefreshSessionId $id): ?RefreshSession;

    /**
     * Retrieves one page of usable refresh sessions owned by a user
     *
     * @return ResultSet<RefreshSession>
     *
     * @throws Exception When an error occurs
     */
    public function getByUserId(UserId $userId, DateTimeImmutable $at, Pagination $pagination): ResultSet;

    /**
     * Retrieves every usable refresh session owned by a user for complete mutation
     *
     * @return list<RefreshSession>
     *
     * @throws Exception When an error occurs
     */
    public function getAllActiveByUserId(UserId $userId, DateTimeImmutable $at): array;

    /**
     * Retrieves a refresh session by a presented opaque credential
     *
     * @throws Exception When an error occurs
     */
    public function getByCredential(RefreshCredential $refreshCredential): ?RefreshSession;

    /**
     * Retrieves a refresh session by any one-way digest used during its lifetime
     *
     * @throws Exception When an error occurs
     */
    public function getByUsedCredential(RefreshCredential $refreshCredential): ?RefreshSession;

    /**
     * Replaces the session atomically only while its expected revision remains current
     *
     * The replacement must advance the expected revision by exactly one. Enforce digest uniqueness against other
     * sessions' current and retained used digests in the same atomic write as the revision check and replacement.
     * The same session may move its current digest to its used history during rotation.
     * Returns false without changing the session when the expected predecessor has lost authority, the successor
     * is invalid, or a digest conflicts.
     *
     * @throws Exception When an error occurs
     */
    public function replace(RefreshSession $expected, RefreshSession $replacement): bool;
}
