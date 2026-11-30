<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\RefreshSession\Repository;

use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use Fight\Test\AccessControl\Application\AccessControl\User\Repository\InMemoryUserRepository;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class InMemoryRefreshCredentialUniquenessConformanceTest extends RefreshCredentialUniquenessConformance
{
    private InMemoryUnitOfWork $unitOfWork;

    protected function repositories(User $owner, User $user): array
    {
        $this->unitOfWork = new InMemoryUnitOfWork();
        $refreshSessionRepository = new InMemoryRefreshSessionRepository($this->unitOfWork);
        $userRepository = new InMemoryUserRepository($this->unitOfWork);
        $userRepository->bindRefreshSessionRepository($refreshSessionRepository);

        $this->unitOfWork->commitTransactional(static function () use ($userRepository, $owner, $user): void {
            $userRepository->add($owner);
            $userRepository->add($user);
        });

        return [$userRepository, $refreshSessionRepository];
    }

    protected function write(callable $operation): bool
    {
        return $this->unitOfWork->commitTransactional($operation);
    }
}
