<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Domain\AccessControl\Agent;

use Fight\AccessControl\Domain\AccessControl\Agent\Agent;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentCredentialId;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentState;

class ExtensibleAgent extends Agent
{
    public static function withEmptySuccessorEnvelope(Agent $predecessor): self
    {
        return new self(
            $predecessor->getId(),
            $predecessor->getName(),
            AgentState::ACTIVE,
            AgentCredentialId::generate(),
            $predecessor->getCredentialRevision() + 1,
            '',
            $predecessor->getPermissionIds(),
            $predecessor->getPermissionAssignmentRevision(),
            $predecessor->getCreatedAt(),
            $predecessor->getUpdatedAt()
        );
    }
}
