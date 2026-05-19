<?php

declare(strict_types=1);

namespace App\Auth\Entities;

use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\ScopeTrait;

class ScopeEntity implements ScopeEntityInterface
{
    use EntityTrait, ScopeTrait;

    public function __construct(string $identifier)
    {
        $this->setIdentifier($identifier);
    }
}
