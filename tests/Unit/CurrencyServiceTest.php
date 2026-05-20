<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Currency\RatesClientInterface;
use App\Currency\CurrencyService;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class CurrencyServiceTest extends TestCase
{
    private RatesClientInterface&MockObject $client;
    private CurrencyService $service;

    protected function setUp(): void
    {
        $this->client = $this->createMock(RatesClientInterface::class);
        $this->service = new CurrencyService($this->client);
    }

    public function testNoEndDateFetchesOnlyStartDate(): void
    {
        $this->client->expects($this->once())
            ->method('fetchRates')
            ->with('10/01/2024')
            ->willReturn($this->usdRates());

        $result = $this->service->getRates('2024-01-10', null, null);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('2024-01-10', $result);
    }

    public function testDateRangeReturnsMultipleBusinessDays(): void
    {
        $this->client->expects($this->exactly(3))
            ->method('fetchRates')
            ->willReturn($this->usdRates());

        $result = $this->service->getRates('2024-01-10', '2024-01-12', null);

        $this->assertArrayHasKey('2024-01-10', $result);
        $this->assertArrayHasKey('2024-01-11', $result);
        $this->assertArrayHasKey('2024-01-12', $result);
    }

    public function testWeekendsAreSkipped(): void
    {
        // 2024-01-12 = Friday, 2024-01-13 = Saturday, 2024-01-14 = Sunday, 2024-01-15 = Monday
        $this->client->expects($this->exactly(2))
            ->method('fetchRates')
            ->willReturn($this->usdRates());

        $result = $this->service->getRates('2024-01-12', '2024-01-15', null);

        $this->assertArrayHasKey('2024-01-12', $result);
        $this->assertArrayNotHasKey('2024-01-13', $result);
        $this->assertArrayNotHasKey('2024-01-14', $result);
        $this->assertArrayHasKey('2024-01-15', $result);
    }

    public function testMaxTenBusinessDaysEnforced(): void
    {
        $this->client->expects($this->exactly(10))
            ->method('fetchRates')
            ->willReturn($this->usdRates());

        $result = $this->service->getRates('2024-01-08', '2024-02-08', null);

        $this->assertCount(10, $result);
    }

    public function testFilterByCurrencyCode(): void
    {
        $this->client->method('fetchRates')->willReturn([
            'USD' => ['char_code' => 'USD', 'rate' => 90.4],
            'EUR' => ['char_code' => 'EUR', 'rate' => 99.1],
        ]);

        $result = $this->service->getRates('2024-01-10', null, 'USD');

        $this->assertArrayHasKey('USD', $result['2024-01-10']);
        $this->assertArrayNotHasKey('EUR', $result['2024-01-10']);
    }

    public function testCurrencyNotFoundReturnsError(): void
    {
        $this->client->method('fetchRates')->willReturn([
            'EUR' => ['char_code' => 'EUR', 'rate' => 99.1],
        ]);

        $result = $this->service->getRates('2024-01-10', null, 'USD');

        $this->assertArrayHasKey('error', $result['2024-01-10']);
    }

    public function testCbrErrorIsolatedToDate(): void
    {
        $this->client->method('fetchRates')
            ->willReturnOnConsecutiveCalls(
                $this->usdRates(),
                $this->throwException(new RuntimeException('CBR unavailable')),
                $this->usdRates()
            );

        $result = $this->service->getRates('2024-01-10', '2024-01-12', null);

        $this->assertArrayHasKey('USD', $result['2024-01-10']);
        $this->assertArrayHasKey('error', $result['2024-01-11']);
        $this->assertArrayHasKey('USD', $result['2024-01-12']);
    }

    public function testEmptyRatesFromCbrReturnsError(): void
    {
        $this->client->method('fetchRates')
            ->willThrowException(new RuntimeException('No rates returned by CBR for date 10/01/2024'));

        $result = $this->service->getRates('2024-01-10', null, null);

        $this->assertArrayHasKey('error', $result['2024-01-10']);
    }

    public function testAllWeekendsRangeThrowsException(): void
    {
        /** 2024-01-13 = Saturday, 2024-01-14 = Sunday */
        $this->client->expects($this->never())->method('fetchRates');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No business days in the requested date range');

        $this->service->getRates('2024-01-13', '2024-01-14', null);
    }

    public function testInvalidDateFormatThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->getRates('10-01-2024', null, null);
    }

    public function testDateFromAfterDateToThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->getRates('2024-01-15', '2024-01-10', null);
    }

    private function usdRates(): array
    {
        return [
            'USD' => [
                'char_code' => 'USD',
                'num_code' => '840',
                'name' => 'Доллар США',
                'nominal' => 1,
                'rate' => 90.404,
                'rate_per_unit' => 90.404,
            ],
        ];
    }
}
