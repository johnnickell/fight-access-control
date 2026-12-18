<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\EmailChangeGrant;

use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Value\Internet\EmailAddress;

/**
 * Class EmailChangeRequestOrigin
 *
 * Retains the original requester and canonical old mailbox on the exact grant generation.
 * The mailbox is protected personal data, not an audit or message field.
 */
final readonly class EmailChangeRequestOrigin
{
    private string $oldMailbox;

    /**
     * Constructs EmailChangeRequestOrigin
     */
    public function __construct(private UserId $requesterId, EmailAddress $oldMailbox)
    {
        $this->oldMailbox = $oldMailbox->canonical();
    }

    /**
     * Returns the original requester identifier
     */
    public function getRequesterId(): UserId
    {
        return $this->requesterId;
    }

    /**
     * Returns the canonical old mailbox
     */
    public function getOldMailbox(): string
    {
        return $this->oldMailbox;
    }
}
