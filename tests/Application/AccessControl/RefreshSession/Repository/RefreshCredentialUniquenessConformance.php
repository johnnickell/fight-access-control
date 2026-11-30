<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\RefreshSession\Repository;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\RefreshSession\RefreshCredential;
use Fight\AccessControl\Domain\AccessControl\RefreshSession\RefreshSession;
use Fight\AccessControl\Domain\AccessControl\RefreshSession\RefreshSessionId;
use Fight\AccessControl\Domain\AccessControl\RefreshSession\RefreshSessionRepository;
use Fight\AccessControl\Domain\AccessControl\User\PasswordHash;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
abstract class RefreshCredentialUniquenessConformance extends TestCase
{
    #[TestWith([false, false], 'current against current')]
    #[TestWith([true, false], 'current against retained history')]
    #[TestWith([false, true], 'incoming history against current')]
    #[TestWith([true, true], 'incoming history against retained history')]
    public function test_duplicate_digest_rejects_the_coupled_user_and_session_insert(
        bool $retainedByOwner,
        bool $retainedByCandidate
    ): void {
        $owner = $this->user('owner@example.test');
        $user = $this->user('candidate@example.test');
        [$userRepository, $sessionRepository] = $this->repositories($owner, $user);
        $sharedCredential = $this->credential('shared');
        $ownerSession = $this->storeOwnerSession($userRepository, $sessionRepository, $owner, $retainedByOwner);
        $expected = clone $user;
        $replacement = $this->afterLogin($expected);
        $candidate = $this->session($replacement, $sharedCredential);
        $candidateCurrent = $this->credential('candidate-current');
        if ($retainedByCandidate) {
            $candidate = $this->rotate($candidate, $candidateCurrent);
        }

        $inserted = $this->insertSession($userRepository, $expected, $replacement, $candidate);

        self::assertFalse($inserted);
        self::assertEquals($expected, $userRepository->getById($expected->getId()));
        self::assertNull($sessionRepository->getById($candidate->getId()));
        self::assertNull($sessionRepository->getByCredential($candidateCurrent));
        $this->assertLookupOwner($sessionRepository, $ownerSession, $sharedCredential, $retainedByOwner);
    }

    #[TestWith([false], 'current')]
    #[TestWith([true], 'older retained history')]
    public function test_duplicate_digest_rejects_rotation_without_changing_either_session(bool $retainedByOwner): void
    {
        $owner = $this->user('owner@example.test');
        $user = $this->user('candidate@example.test');
        [$userRepository, $sessionRepository] = $this->repositories($owner, $user);
        $sharedCredential = $this->credential('shared');
        $ownerSession = $this->storeOwnerSession($userRepository, $sessionRepository, $owner, $retainedByOwner);
        $candidateCurrent = $this->credential('candidate-current');
        $replacement = $this->afterLogin($user);
        $session = $this->session($replacement, $candidateCurrent);
        self::assertTrue($this->insertSession($userRepository, $user, $replacement, $session));
        $rotated = $this->rotate($session, $sharedCredential);

        $replaced = $this->write(static fn(): bool => $sessionRepository->replace($session, $rotated));

        self::assertFalse($replaced);
        self::assertEquals($session, $sessionRepository->getById($session->getId()));
        $this->assertLookupOwner($sessionRepository, $session, $candidateCurrent, false);
        $this->assertLookupOwner($sessionRepository, $ownerSession, $sharedCredential, $retainedByOwner);
    }

    /**
     * Commits both Users into isolated storage and returns the repositories bound to that storage
     *
     * @return array{UserRepository, RefreshSessionRepository}
     */
    abstract protected function repositories(User $owner, User $user): array;

    /**
     * Commits a normal return (including false) and returns the write result
     *
     * @param callable(): bool $operation
     */
    abstract protected function write(callable $operation): bool;

    private function storeOwnerSession(
        UserRepository $userRepository,
        RefreshSessionRepository $sessionRepository,
        User $owner,
        bool $retainedByOwner
    ): RefreshSession {
        $replacement = $this->afterLogin($owner);
        $session = $this->session($replacement, $this->credential('shared'));
        self::assertTrue($this->insertSession($userRepository, $owner, $replacement, $session));
        if (!$retainedByOwner) {
            return $session;
        }

        $rotated = $this->rotate($session, $this->credential('owner-second'));
        $current = $this->rotate($rotated, $this->credential('owner-current'));
        self::assertTrue($this->write(static fn(): bool => $sessionRepository->replace($session, $rotated)));
        self::assertTrue($this->write(static fn(): bool => $sessionRepository->replace($rotated, $current)));

        return $current;
    }

    private function insertSession(
        UserRepository $userRepository,
        User $expected,
        User $replacement,
        RefreshSession $session
    ): bool {
        return $this->write(
            static fn(): bool => $userRepository->replaceAuthenticationAuthorityAndAddRefreshSession(
                $expected,
                $replacement,
                $session
            )
        );
    }

    private function assertLookupOwner(
        RefreshSessionRepository $sessionRepository,
        RefreshSession $expected,
        RefreshCredential $credential,
        bool $retained
    ): void {
        self::assertEquals($retained ? null : $expected, $sessionRepository->getByCredential($credential));
        self::assertEquals($retained ? $expected : null, $sessionRepository->getByUsedCredential($credential));
    }

    private function credential(string $label): RefreshCredential
    {
        return RefreshCredential::fromString(hash('sha256', 'refresh-uniqueness:'.$label));
    }

    private function user(string $email): User
    {
        $at = new DateTimeImmutable('2030-01-01T10:00:00Z');
        $user = User::invite(UserId::generate(), EmailAddress::fromString($email), $at);
        $user->activate(PasswordHash::fromString(password_hash('conformance-password', PASSWORD_DEFAULT)), $at);

        return $user;
    }

    private function afterLogin(User $user): User
    {
        $replacement = clone $user;
        $replacement->recordSuccessfulLogin(new DateTimeImmutable('2030-01-01T11:00:00Z'));

        return $replacement;
    }

    private function session(User $user, RefreshCredential $credential): RefreshSession
    {
        return RefreshSession::start(
            RefreshSessionId::generate(),
            $user->getId(),
            $credential,
            new DateTimeImmutable('2030-01-01T11:00:00Z'),
            new DateTimeImmutable('2030-01-02T11:00:00Z'),
            new DateTimeImmutable('2030-01-03T11:00:00Z'),
            $user->getAuthenticationVersion(),
            false
        );
    }

    private function rotate(RefreshSession $session, RefreshCredential $credential): RefreshSession
    {
        $at = $session->getLastActivityAt()->modify('+1 minute');

        return $session->rotate($credential, $at, $at->modify('+1 day'));
    }
}
