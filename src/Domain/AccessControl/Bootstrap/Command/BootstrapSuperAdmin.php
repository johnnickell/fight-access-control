<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap\Command;

use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Command\Command;
use Fight\Common\Domain\Value\Internet\EmailAddress;

use function Fight\Common\Domain\email;

/**
 * Class BootstrapSuperAdmin
 *
 * Requests first-admin setup after trusted local admission. The System ID is attribution only.
 */
final readonly class BootstrapSuperAdmin implements Command
{
    /**
     * Constructs BootstrapSuperAdmin
     */
    public function __construct(
        private SystemId $systemId,
        private UserId $userId,
        private EmailAddress $email
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        if (
            count($data) !== 3
            || !isset($data['system_id'], $data['user_id'], $data['email'])
            || !is_string($data['system_id'])
            || !is_string($data['user_id'])
            || !is_string($data['email'])
        ) {
            throw new DomainException('Bootstrap requires only a System ID, User ID and email address.');
        }

        return new static(SystemId::fromString($data['system_id']), UserId::fromString($data['user_id']), email(
            $data['email']
        ));
    }

    /**
     * Returns the canonical bootstrap payload
     *
     * @phpstan-return array{system_id: string, user_id: string, email: string}
     */
    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId->toString(),
            'user_id'   => $this->userId->toString(),
            'email'     => $this->email->toString()
        ];
    }

    /**
     * Returns the trusted host's configured attribution
     */
    public function getSystemId(): SystemId
    {
        return $this->systemId;
    }

    /**
     * Returns the identity allocated for this attempt
     */
    public function getUserId(): UserId
    {
        return $this->userId;
    }

    /**
     * Returns the address for the pending account
     */
    public function getEmail(): EmailAddress
    {
        return $this->email;
    }
}
