<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\Feature\QueryHandler;

use Fight\AccessControl\Application\AccessControl\Feature\Discovery\FeatureReferenceDiscovery;
use Fight\AccessControl\Application\AccessControl\Feature\Discovery\FeatureReferenceScope;
use Fight\AccessControl\Domain\AccessControl\Feature\Exception\FeatureStateException;
use Fight\AccessControl\Domain\AccessControl\Feature\FeatureRepository;
use Fight\AccessControl\Domain\AccessControl\Feature\Query\FeaturePreparationIssue;
use Fight\AccessControl\Domain\AccessControl\Feature\Query\FeaturePreparationProblem;
use Fight\AccessControl\Domain\AccessControl\Feature\Query\FeaturePreparationResult;
use Fight\AccessControl\Domain\AccessControl\Feature\Query\ValidateFeaturePreparation;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionRepository;
use Fight\Common\Application\Messaging\Query\QueryHandler;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Query\QueryMessage;
use UnexpectedValueException;

/**
 * Class ValidateFeaturePreparationHandler
 *
 * Reads every candidate reference without mutating configuration or deciding availability.
 */
final readonly class ValidateFeaturePreparationHandler implements QueryHandler
{
    /**
     * Constructs ValidateFeaturePreparationHandler
     */
    public function __construct(
        private FeatureReferenceDiscovery $discovery,
        private FeatureRepository $featureRepository,
        private PermissionRepository $permissionRepository
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function queryRegistration(): string
    {
        return ValidateFeaturePreparation::class;
    }

    /**
     * @inheritDoc
     */
    public function handle(QueryMessage $queryMessage): FeaturePreparationResult
    {
        /** @var ValidateFeaturePreparation $query */
        $query = $queryMessage->payload();
        if (!is_a($query, self::queryRegistration())) {
            throw new DomainException('Unexpected Feature preparation query.');
        }

        $references = $this->discovery->discover(FeatureReferenceScope::CANDIDATE)
            ->getReferences(FeatureReferenceScope::CANDIDATE);
        $issues = [];
        $bindingProblemsByPermissionId = [];

        foreach ($references->getNames() as $name) {
            try {
                $feature = $this->featureRepository->getByName($name);
                if ($feature === null) {
                    $issues[] = new FeaturePreparationIssue($name, FeaturePreparationProblem::MISSING_FEATURE);
                    continue;
                }

                if (!$feature->getName()->equals($name)) {
                    throw new UnexpectedValueException('Feature lookup returned a different name.');
                }

                $permissionId = $feature->getPermissionId();
                $key = $permissionId->toString();
                if (!array_key_exists($key, $bindingProblemsByPermissionId)) {
                    $bindingProblemsByPermissionId[$key] = $this->getPermissionBindingProblem($permissionId);
                }

                $problem = $bindingProblemsByPermissionId[$key];
                if ($problem !== null) {
                    $issues[] = new FeaturePreparationIssue($name, $problem);
                }
            } catch (FeatureStateException) {
                // Adapters signal malformed persisted definitions explicitly; outages propagate unchanged.
                $issues[] = new FeaturePreparationIssue($name, FeaturePreparationProblem::INVALID_DEFINITION);
            }
        }

        return new FeaturePreparationResult(...$issues);
    }

    /**
     * Returns the problem with the bound Permission, if any
     */
    private function getPermissionBindingProblem(PermissionId $permissionId): ?FeaturePreparationProblem
    {
        try {
            $permission = $this->permissionRepository->getById($permissionId);
        } catch (FeatureStateException) {
            return FeaturePreparationProblem::INVALID_DEFINITION;
        }

        if ($permission === null) {
            return FeaturePreparationProblem::BROKEN_BINDING;
        }

        if (!$permission->getId()->equals($permissionId)) {
            throw new UnexpectedValueException('Permission lookup returned a different identity.');
        }

        return null;
    }
}
