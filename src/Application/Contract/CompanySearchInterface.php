<?php

declare(strict_types=1);

namespace App\Application\Contract;

use App\Domain\Company;

interface CompanySearchInterface
{
    public function findBySymbol(string $symbol): ?Company;
}
