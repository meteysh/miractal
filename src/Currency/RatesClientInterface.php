<?php

declare(strict_types=1);

namespace App\Currency;

interface RatesClientInterface
{
    public function fetchRates(string $date): array;
}
