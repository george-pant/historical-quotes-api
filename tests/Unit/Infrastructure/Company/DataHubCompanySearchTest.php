<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Company;

use App\Application\Exception\CompanyDirectoryUnavailableException;
use App\Infrastructure\Company\DataHubCompanySearch;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DataHubCompanySearchTest extends TestCase
{
    public const URL = "https://pkgstore.datahub.io/core/nasdaq-listings/nasdaq-listed_json/data/a5bc7580d6176d60ac0b2142ca8d7df6/nasdaq-listed_json.json";
    private const array COMPANIES = [
        ['Symbol' => 'AAPL', 'Company Name' => 'Apple Inc.'],
        ['Symbol' => 'MSFT', 'Company Name' => 'Microsoft Corporation'],
    ];

    public function testFindsCompanyBySymbol(): void
    {
        $client = new MockHttpClient([
            new MockResponse(json_encode(self::COMPANIES, JSON_THROW_ON_ERROR)),
        ]);

        $search = new DataHubCompanySearch($client, self::URL);

        $company = $search->findBySymbol('AAPL');

        self::assertNotNull($company);
        self::assertSame('AAPL', $company->symbol);
        self::assertSame('Apple Inc.', $company->name);
    }

    public function testReturnNullIfNoSymbol(): void
    {
        $client = new MockHttpClient([
            new MockResponse(json_encode(self::COMPANIES, JSON_THROW_ON_ERROR)),
        ]);

        $search = new DataHubCompanySearch($client, self::URL);

        $company = $search->findBySymbol('NONSYMBOL');

        self::assertNull($company);
    }

    public function testThrowsExceptionWhenProviderIsUnavailable(): void
    {
        $client = new MockHttpClient([
            new MockResponse('', ['http_code' => 503]),
        ]);

        $search = new DataHubCompanySearch($client, self::URL);
        $this->expectException(CompanyDirectoryUnavailableException::class);
        $search->findBySymbol('AAPL');
    }

}
