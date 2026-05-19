<?php

declare(strict_types=1);

namespace App\Auth\Repositories;

use App\Auth\Entities\ScopeEntity;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;

class ScopeRepository implements ScopeRepositoryInterface
{
    private const SCOPES = ['currencies'];

    public function getScopeEntityByIdentifier($identifier): ?ScopeEntityInterface
    {
        if (!in_array($identifier, self::SCOPES, true)) {
            return null;
        }
        return new ScopeEntity($identifier);
    }

    public function finalizeScopes(
        array $scopes,
        $grantType,
        ClientEntityInterface $clientEntity,
        $userIdentifier = null
    ): array {
        if (empty($scopes)) {
            return [new ScopeEntity('currencies')];
        }
        return $scopes;
    }
}
