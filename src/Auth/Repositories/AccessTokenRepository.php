<?php

declare(strict_types=1);

namespace App\Auth\Repositories;

use App\Auth\Entities\AccessTokenEntity;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    public function getNewToken(
        ClientEntityInterface $clientEntity,
        array $scopes,
        $userIdentifier = null
    ): AccessTokenEntityInterface {
        $token = new AccessTokenEntity();
        $token->setClient($clientEntity);
        foreach ($scopes as $scope) {
            $token->addScope($scope);
        }
        $token->setUserIdentifier($userIdentifier);
        return $token;
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        // stateless — JWT is self-contained, nothing to persist
    }

    public function revokeAccessToken($tokenId): void
    {
        // stateless — no revocation store
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        return false; // validity is enforced by JWT expiry
    }
}
