<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\EmailChangeGrant\Repository;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeDelivery;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeDeliveryId;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeGrant;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeGrantId;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeRequestOrigin;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Value\Internet\EmailAddress;

final class FabricatedEmailChangeGrant extends EmailChangeGrant
{
    public static function rehydrateIssued(EmailChangeGrant $grant): self
    {
        $requesterId = $grant->getRequestOrigin()->getRequesterId()->toString();
        $oldMailbox = $grant->getRequestOrigin()->getOldMailbox();

        return new self(
            EmailChangeGrantId::fromString($grant->getId()->toString()),
            UserId::fromString($grant->getUserId()->toString()),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            clone $grant->getDelivery(),
            $grant->getEmailChangeReservationRevision(),
            new EmailChangeRequestOrigin(UserId::fromString($requesterId), EmailAddress::fromString($oldMailbox))
        );
    }

    public static function withDeliveryState(
        EmailChangeGrant $grant,
        DateTimeImmutable $dueAt,
        bool $withMetadata
    ): self {
        return new self(
            $grant->getId(),
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            FabricatedEmailChangeDelivery::malformedPending($grant->getDelivery(), $dueAt, $withMetadata),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin()
        );
    }

    public static function fromGrant(EmailChangeGrant $grant): self
    {
        return new self(
            $grant->getId(),
            $grant->getUserId(),
            str_repeat('f', 64),
            $grant->getExpiresAt(),
            $grant->getDelivery(),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin(),
            $grant->getConsumedAt(),
            $grant->getRevokedAt(),
            $grant->getExpiredAt(),
            $grant->getRevision()
        );
    }

    public static function withDeliveryExpiry(EmailChangeGrant $grant, DateTimeImmutable $expiresAt): self
    {
        $delivery = $grant->getDelivery();
        $material = $delivery->getEncryptedMaterial();
        assert($material !== null);

        return new self(
            $grant->getId(),
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            EmailChangeDelivery::create(
                $delivery->getId(),
                $grant->getUserId(),
                $delivery->getEmail(),
                $material->reveal(),
                $expiresAt,
                $delivery->getDueAt()
            ),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin()
        );
    }

    public static function withGrantId(EmailChangeGrant $grant, EmailChangeGrantId $id): self
    {
        return new self(
            $id,
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            $grant->getDelivery(),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin(),
            $grant->getConsumedAt(),
            $grant->getRevokedAt(),
            $grant->getExpiredAt(),
            $grant->getRevision()
        );
    }

    public static function withReservationRevision(EmailChangeGrant $grant, int $revision): self
    {
        return new self(
            $grant->getId(),
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            $grant->getDelivery(),
            $revision,
            $grant->getRequestOrigin(),
            $grant->getConsumedAt(),
            $grant->getRevokedAt(),
            $grant->getExpiredAt(),
            $grant->getRevision()
        );
    }

    public static function withDeliveryOwner(EmailChangeGrant $grant, UserId $userId): self
    {
        $delivery = $grant->getDelivery();
        $material = $delivery->getEncryptedMaterial();
        assert($material !== null);

        return new self(
            $grant->getId(),
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            EmailChangeDelivery::create(
                $delivery->getId(),
                $userId,
                $delivery->getEmail(),
                $material->reveal(),
                $delivery->getExpiresAt(),
                $delivery->getDueAt()
            ),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin()
        );
    }

    public static function withIdentifiers(
        EmailChangeGrant $grant,
        EmailChangeGrantId $grantId,
        EmailChangeDeliveryId $deliveryId
    ): self {
        $delivery = $grant->getDelivery();
        $material = $delivery->getEncryptedMaterial();
        assert($material !== null);

        return new self(
            $grantId,
            $grant->getUserId(),
            $grant->getCredentialHash(),
            $grant->getExpiresAt(),
            EmailChangeDelivery::create(
                $deliveryId,
                $grant->getUserId(),
                $delivery->getEmail(),
                $material->reveal(),
                $delivery->getExpiresAt(),
                $delivery->getDueAt()
            ),
            $grant->getEmailChangeReservationRevision(),
            $grant->getRequestOrigin()
        );
    }
}
