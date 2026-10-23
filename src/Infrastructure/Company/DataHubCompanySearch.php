<?php

namespace App\Infrastructure\Company;

use App\Application\Contract\CompanySearchInterface;
use App\Application\Exception\CompanyDirectoryUnavailableException;
use App\Domain\Company;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class DataHubCompanySearch implements CompanySearchInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $url,
    ) {
    }

    public function findBySymbol(string $symbol): ?Company
    {
        try {
            $response = $this->httpClient->request('GET', $this->url);
            $companies = $response->toArray();
        } catch (HttpClientException $e) {
            throw new CompanyDirectoryUnavailableException(
                'Company directory is unavailable.',
                previous: $e,
            );
        }

        foreach ($companies as $company) {
            if ($company['Symbol'] === $symbol) {
                return new Company(
                    symbol: $company['Symbol'],
                    name: $company['Company Name'],
                );
            }
        }

        return null;
    }
}
