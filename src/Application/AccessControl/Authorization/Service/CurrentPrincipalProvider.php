<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\Authorization\Service;

use Fight\AccessControl\Domain\AccessControl\Authorization\AuthenticatedUserPrincipal;

/**
 * Class CurrentPrincipalProvider
 *
 * Resolves and caches the authoritative principal for one request.
 *
 * For each User request, compose a fresh instance with the consumer's trusted AuthenticationContextProvider
 * and the package's AuthoritativePrincipalResolver.
 */
final class CurrentPrincipalProvider
{
    private ?AuthenticatedUserPrincipal $authenticatedPrincipal = null;

    /**
     * Constructs CurrentPrincipalProvider
     *
     * Creates a request-scoped current-principal service.
     */
    public function __construct(
        private readonly AuthenticationContextProvider $authenticationContextProvider,
        private readonly AuthoritativePrincipalResolver $authoritativePrincipalResolver
    ) {
    }

    /**
     * Returns the request's principal after one authoritative resolution
     */
    public function getCurrentPrincipal(): AuthenticatedUserPrincipal
    {
        $this->authenticatedPrincipal ??= $this->authoritativePrincipalResolver->resolve(
            $this->authenticationContextProvider->getAuthenticationContext()
        );

        return $this->authenticatedPrincipal;
    }
}
