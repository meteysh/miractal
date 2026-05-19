<?php

declare(strict_types=1);

namespace App\Auth\Entities;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\Traits\ClientTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;

class ClientEntity implements ClientEntityInterface
{
    use EntityTrait, ClientTrait;

    public function __construct(string $id, string $name, string $redirectUri, bool $isConfidential = true)
    {
        $this->setIdentifier($id);
        $this->name           = $name;
        $this->redirectUri    = $redirectUri;
        $this->isConfidential = $isConfidential;
    }
}
