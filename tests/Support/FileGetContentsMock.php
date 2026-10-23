<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

function file_get_contents(string $filename): string|false
{
    if ($GLOBALS['mockFileGetContentsFailure'] ?? false) {
        return false;
    }

    return \file_get_contents($filename);
}
