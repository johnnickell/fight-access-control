<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\QueryHandler;

use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\QueryHandler\{
    FindPendingInvitationDeliveryStatusHandler
};
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationCredential;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\FindPendingInvitationDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\InvitationDeliveryStatusView;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryClaimToken;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\Query\CredentialDeliveryAbsent;
use Fight\AccessControl\Domain\AccessControl\User\PasswordHash;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Query\QueryMessage;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Repository\InMemoryActivationGrantRepository;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FindPendingInvitationDeliveryStatusHandler::class)]
#[CoversClass(FindPendingInvitationDeliveryStatus::class)]
final class FindPendingInvitationDeliveryStatusHandlerTest extends TestCase
{
    public static function recordedOutcomes(): iterable
    {
        yield 'delivered' => ['delivered'];
        yield 'permanent failure' => ['permanent_failure'];
        yield 'expired' => ['expired'];
    }

    #[DataProvider('recordedOutcomes')]
    public function test_returns_only_the_latest_generation_and_its_recorded_outcome(string $outcome): void
    {
        $at = new DateTimeImmutable('2026-08-18T12:00:00Z');
        $user = User::invite(UserId::generate(), EmailAddress::fromString('pending@example.test'), $at);
        $initial = self::issue($user, $at);
        $repository = new InMemoryActivationGrantRepository();
        self::assertTrue($repository->add($initial));
        $successor = self::issue($user, $at->modify('+1 hour'));
        self::assertTrue($repository->replaceWithSuccessor($initial, $initial->revoke($at), $successor));
        $claimAt = $at->modify('+2 hours');
        $claim = CredentialDeliveryClaimToken::generate();
        $claimed = $successor->claimDelivery($claim, $claimAt, $claimAt->modify('+1 minute'));
        self::assertTrue($repository->replace($successor, $claimed));
        $recorded = match ($outcome) {
            'delivered' => $claimed->confirmDelivery($claim, $claimAt),
            'permanent_failure' => $claimed->failDeliveryPermanently($claim, $claimAt),
            'expired' => $claimed->expireDeliveryAt($claimed->getExpiresAt())
        };
        self::assertTrue($repository->replace($claimed, $recorded));

        $view = $this->read($user->getId(), $user, $repository);

        self::assertInstanceOf(InvitationDeliveryStatusView::class, $view);
        self::assertSame([
            'user_id'                => $user->getId()->toString(),
            'status'                 => $outcome,
            'expires_at'             => '2026-08-25T13:00:00+00:00',
            'activation_delivery_id' => $successor->getDelivery()->getId()->toString(),
            'origin'                 => 'private_invitation'
        ], $view->toArray());
        self::assertTrue($recorded->sameStateAs($repository->getLatestByUserId($user->getId())));
    }

    public static function ineligibleTargets(): iterable
    {
        yield 'no User' => ['no User'];
        yield 'no grant' => ['no grant'];
        yield 'activated User' => ['activated User'];
        yield 'registration' => ['registration'];
        yield 'bootstrap' => ['bootstrap'];
        yield 'revoked' => ['revoked'];
        yield 'superseded address' => ['superseded address'];
    }

    #[DataProvider('ineligibleTargets')]
    public function test_returns_the_same_absence_for_missing_and_ineligible_targets(string $scenario): void
    {
        $at = new DateTimeImmutable('2026-08-18T12:00:00Z');
        $user = User::invite(UserId::generate(), EmailAddress::fromString('pending@example.test'), $at);
        $grant = self::issue(
            $user,
            $at,
            $scenario === 'registration' ? ActivationOrigin::REGISTRATION : ActivationOrigin::PRIVATE_INVITATION,
            $scenario === 'bootstrap'
        );
        $repository = new InMemoryActivationGrantRepository();
        if ($scenario !== 'no grant') {
            self::assertTrue($repository->add($grant));
        }

        if ($scenario === 'activated User') {
            $hash = password_hash('synthetic-password', PASSWORD_BCRYPT, ['cost' => 4]);
            $user->activate(PasswordHash::fromString($hash), $at);
        } elseif ($scenario === 'revoked') {
            self::assertTrue($repository->replace($grant, $grant->revoke($at)));
        } elseif ($scenario === 'superseded address') {
            $user->correctPendingInvitationEmail(EmailAddress::fromString('corrected@example.test'), $at);
        }

        $result = $this->read($user->getId(), $scenario === 'no User' ? null : $user, $repository);

        self::assertInstanceOf(CredentialDeliveryAbsent::class, $result);
    }

    public function test_rejects_a_repository_user_from_outside_the_requested_identity(): void
    {
        $user = User::invite(
            UserId::generate(),
            EmailAddress::fromString('pending@example.test'),
            new DateTimeImmutable('2026-08-18T12:00:00Z')
        );
        $repository = $this->createMock(ActivationGrantRepository::class);
        $repository->expects($this->never())->method('getLatestByUserId');

        $this->expectException(LogicException::class);
        $this->read(UserId::generate(), $user, $repository);
    }

    public function test_rejects_a_latest_grant_from_outside_the_requested_identity(): void
    {
        $at = new DateTimeImmutable('2026-08-18T12:00:00Z');
        $email = EmailAddress::fromString('pending@example.test');
        $user = User::invite(UserId::generate(), $email, $at);
        $unrelated = User::invite(UserId::generate(), $email, $at);
        $repository = $this->createStub(ActivationGrantRepository::class);
        $repository->method('getLatestByUserId')->willReturn(self::issue($unrelated, $at));

        $this->expectException(LogicException::class);
        $this->read($user->getId(), $user, $repository);
    }

    public function test_query_round_trips_the_exact_user_id(): void
    {
        $userId = UserId::generate();
        $payload = ['user_id' => $userId->toString()];
        $query = FindPendingInvitationDeliveryStatus::fromArray($payload);

        self::assertSame($payload, $query->toArray());
    }

    public function test_query_requires_a_user_id(): void
    {
        $this->expectException(DomainException::class);
        FindPendingInvitationDeliveryStatus::fromArray([]);
    }

    private static function issue(
        User $user,
        DateTimeImmutable $at,
        ActivationOrigin $origin = ActivationOrigin::PRIVATE_INVITATION,
        bool $bootstrap = false
    ): ActivationGrant {
        return ActivationGrant::issue(
            $origin,
            $user->getId(),
            ActivationCredential::fromString('activate-'.$at->getTimestamp()),
            $at,
            $at->modify('+7 days'),
            $user->getEmail(),
            'synthetic-ciphertext',
            $bootstrap
        );
    }

    private function read(
        UserId $userId,
        ?User $user,
        ActivationGrantRepository $repository
    ): InvitationDeliveryStatusView|CredentialDeliveryAbsent {
        $users = $this->createMock(UserRepository::class);
        $users->expects($this->once())->method('getById')->with($userId)->willReturn($user);
        $handler = new FindPendingInvitationDeliveryStatusHandler($users, $repository);

        return $handler->handle(QueryMessage::create(new FindPendingInvitationDeliveryStatus($userId)));
    }
}
