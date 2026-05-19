<?php

declare(strict_types=1);

namespace App\Auth\Repositories;

use App\Auth\Entities\ClientEntity;
use App\Database;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;

readonly class ClientRepository implements ClientRepositoryInterface
{
    public function __construct(private Database $db)
    {
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        $stmt = $this->db->getPdo()
            ->prepare('SELECT * FROM oauth_clients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $clientIdentifier]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return new ClientEntity(
            $row['id'],
            $row['name'],
            $row['redirect_uri'] ?? '',
            (bool)$row['is_confidential']
        );
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        $stmt = $this->db->getPdo()
            ->prepare('SELECT secret, is_confidential FROM oauth_clients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $clientIdentifier]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        if ($row['is_confidential'] && !hash_equals($row['secret'], (string)$clientSecret)) {
            return false;
        }

        return true;
    }
}
