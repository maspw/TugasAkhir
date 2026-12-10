<?php

namespace App\Exceptions;

use RuntimeException;

class LegacyAssetImportException extends RuntimeException
{
    /**
     * @param array<int, string> $errors
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('Impor aset lama dibatalkan.');
    }

    /**
     * @return array<int, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
