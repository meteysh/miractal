<?php

declare(strict_types=1);

namespace App\Currency;

use DateTime;
use InvalidArgumentException;
use RuntimeException;
use App\Currency\RatesClientInterface;

class CurrencyService
{
    private const int MAX_BUSINESS_DAYS = 10;

    public function __construct(private readonly RatesClientInterface $client)
    {
    }

    public function getRates(string $dateFrom, ?string $dateTo, ?string $currencyCode): array
    {
        $from = $this->parseDate($dateFrom);
        $to = $dateTo ? $this->parseDate($dateTo) : clone $from;

        if ($from > $to) {
            throw new InvalidArgumentException('date_from must not be after date_to');
        }

        $businessDays = $this->collectBusinessDays($from, $to);

        if (empty($businessDays)) {
            throw new InvalidArgumentException('No business days in the requested date range');
        }

        $result = [];
        foreach ($businessDays as $date) {
            $cbrDate = $date->format('d/m/Y');
            $isoDate = $date->format('Y-m-d');

            try {
                $rates = $this->client->fetchRates($cbrDate);

                if ($currencyCode !== null) {
                    $result[$isoDate] = isset($rates[$currencyCode])
                        ? [$currencyCode => $rates[$currencyCode]]
                        : ['error' => "Currency $currencyCode not found for $isoDate"];
                } else {
                    $result[$isoDate] = $rates;
                }
            } catch (RuntimeException $e) {
                $result[$isoDate] = ['error' => $e->getMessage()];
            }
        }

        return $result;
    }

    private function collectBusinessDays(DateTime $from, DateTime $to): array
    {
        $days = [];
        $current = clone $from;

        while ($current <= $to && count($days) < self::MAX_BUSINESS_DAYS) {
            if ((int)$current->format('N') < 6) {
                $days[] = clone $current;
            }
            $current->modify('+1 day');
        }

        return $days;
    }

    private function parseDate(string $date): DateTime
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);

        if ($dt === false || $dt->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Invalid date format: '$date'. Expected YYYY-MM-DD");
        }

        $dt->setTime(0, 0, 0);
        return $dt;
    }
}
