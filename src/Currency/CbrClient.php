<?php

declare(strict_types=1);

namespace App\Currency;

use RuntimeException;

class CbrClient implements RatesClientInterface
{
    private const string BASE_URL = 'http://www.cbr.ru/scripts/XML_daily.asp';
    private const int TIMEOUT = 10;

    public function fetchRates(string $date): array
    {
        $url = self::BASE_URL . '?date_req=' . urlencode($date);
        $context = stream_context_create(['http' => ['timeout' => self::TIMEOUT]]);

        $xml = @file_get_contents($url, false, $context);

        if ($xml === false) {
            throw new RuntimeException("CBR service unavailable for date $date");
        }

        $xml = mb_convert_encoding($xml, 'UTF-8', 'Windows-1251');
        $xml = str_replace('encoding="windows-1251"', 'encoding="UTF-8"', $xml);

        libxml_use_internal_errors(true);
        $parsed = simplexml_load_string($xml);

        if ($parsed === false) {
            throw new RuntimeException("Failed to parse CBR response for date $date");
        }

        $rates = [];
        foreach ($parsed->Valute as $valute) {
            $charCode = (string)$valute->CharCode;
            $nominal = (int)$valute->Nominal;
            $value = (float)str_replace(',', '.', (string)$valute->Value);

            $rates[$charCode] = [
                'char_code' => $charCode,
                'num_code' => (string)$valute->NumCode,
                'name' => (string)$valute->Name,
                'nominal' => $nominal,
                'rate' => $value,
                'rate_per_unit' => round($value / $nominal, 4),
            ];
        }

        if (empty($rates)) {
            throw new RuntimeException("No rates returned by CBR for date $date");
        }

        return $rates;
    }
}
