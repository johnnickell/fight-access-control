<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\User\Security;

use DateInterval;
use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\User\Security\AuthenticationTokenPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AuthenticationTokenPolicy::class)]
final class AuthenticationTokenPolicyTest extends TestCase
{
    public function test_keeps_configured_deadlines_when_callers_change_their_intervals(): void
    {
        $issuedAt = new DateTimeImmutable('2030-01-01T00:00:00+00:00');
        $access = new DateInterval('PT10M');
        $ordinaryIdle = new DateInterval('PT12H');
        $ordinaryAbsolute = new DateInterval('P3D');
        $rememberedIdle = new DateInterval('P7D');
        $rememberedAbsolute = new DateInterval('P14D');
        $conflict = new DateInterval('PT4S');
        $policy = new AuthenticationTokenPolicy(
            accessLifetime: $access,
            ordinaryIdleLifetime: $ordinaryIdle,
            ordinaryAbsoluteLifetime: $ordinaryAbsolute,
            rememberedIdleLifetime: $rememberedIdle,
            rememberedAbsoluteLifetime: $rememberedAbsolute,
            refreshConflictWindow: $conflict
        );

        $access->i = 1;
        $ordinaryIdle->h = 1;
        $ordinaryAbsolute->d = 1;
        $rememberedIdle->d = 1;
        $rememberedAbsolute->d = 1;
        $conflict->s = 1;

        self::assertEquals($issuedAt->modify('+10 minutes'), $policy->accessExpiresAt($issuedAt));
        self::assertEquals($issuedAt->modify('+12 hours'), $policy->refreshIdleExpiresAt($issuedAt, false));
        self::assertEquals($issuedAt->modify('+3 days'), $policy->refreshAbsoluteExpiresAt($issuedAt, false));
        self::assertEquals($issuedAt->modify('+7 days'), $policy->refreshIdleExpiresAt($issuedAt, true));
        self::assertEquals($issuedAt->modify('+14 days'), $policy->refreshAbsoluteExpiresAt($issuedAt, true));
        self::assertEquals($issuedAt->modify('+4 seconds'), $issuedAt->add($policy->refreshConflictWindow()));
    }

    public function test_keeps_the_conflict_deadline_when_a_returned_interval_changes(): void
    {
        $rotatedAt = new DateTimeImmutable('2030-01-01T00:00:00+00:00');
        $policy = AuthenticationTokenPolicy::starterDefaults(new DateInterval('PT5S'));

        $returnedWindow = $policy->refreshConflictWindow();
        $returnedWindow->s = 1;

        self::assertEquals($rotatedAt->modify('+5 seconds'), $rotatedAt->add($policy->refreshConflictWindow()));
    }

    public function test_keeps_the_starter_token_lifetimes(): void
    {
        $issuedAt = new DateTimeImmutable('2030-01-01T00:00:00+00:00');
        $policy = AuthenticationTokenPolicy::starterDefaults(new DateInterval('PT5S'));

        self::assertEquals($issuedAt->modify('+15 minutes'), $policy->accessExpiresAt($issuedAt));
        self::assertEquals($issuedAt->modify('+1 day'), $policy->refreshIdleExpiresAt($issuedAt, false));
        self::assertEquals($issuedAt->modify('+2 days'), $policy->refreshAbsoluteExpiresAt($issuedAt, false));
        self::assertEquals($issuedAt->modify('+15 days'), $policy->refreshIdleExpiresAt($issuedAt, true));
        self::assertEquals($issuedAt->modify('+30 days'), $policy->refreshAbsoluteExpiresAt($issuedAt, true));
    }
}
